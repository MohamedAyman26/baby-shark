<?php

declare(strict_types=1);

namespace App\Admin;

use App\Core\Request;
use App\Core\Response;

/** Shared list and form for every record type described in Resources. */
final class RecordController extends Controller
{
    /** Tables that mark rows edited by an administrator so a new import never overwrites them. */
    private const MARKS_EDITS = ['trip_options', 'trip_extras', 'child_rules', 'trip_slots', 'transfer_zones'];

    public function index(Request $request, array $params): Response
    {
        $resource = $this->resource($params);
        if ($resource === null || $resource['parent'] !== null) {
            return $this->panel->notFound();
        }

        return $this->panel->page('records', $resource['title'], [
            'resource' => $resource + ['rows' => $this->db->rows("SELECT * FROM {$resource['table']} ORDER BY {$resource['order']}")],
        ]);
    }

    /** @param array<string, string> $errors */
    public function form(Request $request, array $params, array $errors = []): Response
    {
        $resource = $this->resource($params);
        $row = $resource !== null ? $this->row($resource, $request, $params) : null;
        if ($row === null) {
            return $this->panel->notFound();
        }
        $isNew = !isset($row['id']);
        $children = [];
        foreach ($isNew ? [] : $resource['children'] as $name) {
            $child = $this->resources()->get($name);
            $children[] = $child + [
                'rows' => $this->db->rows("SELECT * FROM {$child['table']} WHERE {$child['parent']} = ? ORDER BY {$child['order']}", [$row['id']]),
                'parent_id' => (int) $row['id'],
            ];
        }

        return $this->panel->page('record', $isNew ? $resource['add'] : 'تعديل ' . $resource['singular'], [
            'resource' => $resource,
            'row' => $row,
            'isNew' => $isNew,
            'back' => ($resource['back'])($row),
            'values' => Fields::display($resource['fields'], $row, $errors !== [] ? $request->postAll() : null),
            'errors' => $errors,
            'children' => $children,
        ], $errors !== [] ? 422 : 200);
    }

    public function save(Request $request, array $params): Response
    {
        $resource = $this->resource($params);
        $row = $resource !== null ? $this->row($resource, $request, $params) : null;
        if ($row === null) {
            return $this->panel->notFound();
        }
        $isNew = !isset($row['id']);
        $parentId = $resource['parent'] !== null ? (int) $row[$resource['parent']] : 0;
        [$values, $errors] = Fields::read($resource['fields'], $request->postAll());
        if ($errors === [] && $resource['check'] !== null) {
            $errors = ($resource['check'])($values, $isNew ? null : $row, $parentId);
        }
        $newImage = $this->takeImage($resource['fields'], $request, $row, $values, $errors);
        if ($errors !== []) {
            $this->imageStore()->remove($newImage);

            return $this->form($request, $params, $errors);
        }

        if (in_array($resource['table'], self::MARKS_EDITS, true)) {
            $values['admin_edited'] = 1;
        }
        $id = $this->db->transaction(function () use ($resource, $row, $values, $isNew): int {
            if ($isNew) {
                $id = $this->db->insert($resource['table'], $values + $row + $resource['create']);
            } else {
                $id = (int) $row['id'];
                $this->db->update($resource['table'], $id, $values);
            }
            if ($resource['price'] !== null) {
                $this->rules()->record($resource['price'], $id, $row, $values, $this->userId());
            }
            $this->panel->audit($isNew ? 'record_created' : 'record_updated', $resource['table'], $id);

            return $id;
        });
        if ($newImage !== null) {
            $this->imageStore()->remove($row[$this->imageField($resource['fields'])] ?? null);
        }

        // A new hotel opens again so its rooms can be added.
        return $isNew && $resource['children'] !== []
            ? $this->panel->redirect("data/{$resource['name']}/{$id}", 'تم الحفظ. أضف الآن: ' . $this->resources()->get($resource['children'][0])['title'] . '.')
            : $this->panel->redirect(($resource['back'])(['id' => $id] + $row), 'تم الحفظ.');
    }

    public function delete(Request $request, array $params): Response
    {
        $resource = $this->resource($params);
        $row = $resource !== null ? $this->db->find($resource['table'], self::id($params)) : null;
        if ($row === null || !$resource['deletable']) {
            return $this->panel->notFound();
        }
        $this->db->transaction(function () use ($resource, $row): void {
            $this->db->delete($resource['table'], (int) $row['id']);
            if ($resource['price'] !== null) {
                $this->rules()->record($resource['price'], (int) $row['id'], $row, array_fill_keys(array_intersect(PriceRules::TRACKED, array_keys($row)), null), $this->userId());
            }
            $this->panel->audit('record_deleted', $resource['table'], (int) $row['id']);
        });
        $image = $this->imageField($resource['fields']);
        if ($image !== null) {
            $this->imageStore()->remove($row[$image]);
        }

        return $this->panel->redirect(($resource['back'])($row), 'تم الحذف.');
    }

    /** @return array<string, mixed>|null */
    private function resource(array $params): ?array
    {
        return $this->resources()->get((string) ($params['resource'] ?? ''));
    }

    private function resources(): Resources
    {
        return new Resources($this->db, $this->rules());
    }

    /** @return array<string, mixed>|null the stored row, or for a new one just its owner */
    private function row(array $resource, Request $request, array $params): ?array
    {
        if (($params['id'] ?? '') !== 'new') {
            return $this->db->find($resource['table'], self::id($params));
        }
        if (!$resource['creatable']) {
            return null;
        }
        if ($resource['parent'] === null) {
            return [];
        }
        $parentId = self::id(['id' => self::filter($request, 'parent', 9)]);
        $parentTable = $resource['parent'] === 'hotel_id' ? 'hotels' : 'trips';

        return $this->db->find($parentTable, $parentId) !== null ? [$resource['parent'] => $parentId] : null;
    }

    private function imageField(array $fields): ?string
    {
        foreach ($fields as $name => $field) {
            if ($field['type'] === 'image') {
                return $name;
            }
        }

        return null;
    }

    /**
     * Stores an uploaded picture and returns its path; an empty upload keeps the current one.
     *
     * @param array<string, mixed> $values
     * @param array<string, string> $errors
     */
    private function takeImage(array $fields, Request $request, array $row, array &$values, array &$errors): ?string
    {
        $name = $this->imageField($fields);
        if ($name === null) {
            return null;
        }
        $file = $request->files($name)[0] ?? null;
        if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
            if (!empty($fields[$name]['required']) && empty($row[$name])) {
                $errors[$name] = 'اختر صورة.';
            }

            return null;
        }
        [$path, $error] = $this->imageStore()->save($file, $fields[$name]['folder']);
        if ($error !== null) {
            $errors[$name] = $error;

            return null;
        }

        return $values[$name] = $path;
    }
}
