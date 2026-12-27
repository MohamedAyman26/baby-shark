<?php

declare(strict_types=1);

namespace App\Admin;

/**
 * Reads and validates a form described as data.
 *
 * A field is ['label' => string, 'type' => string] plus optional keys:
 * required, max, min, options (value => label), hint, default, wide.
 * Types: text, textarea, lines, int, decimal, select, bool, date, datetime, email, url, slug, digits, image.
 */
final class Fields
{
    private const DEFAULT_MAX = ['text' => 255, 'textarea' => 20000, 'lines' => 20000, 'email' => 191, 'url' => 255, 'slug' => 191, 'digits' => 20];

    /**
     * @param array<string, array<string, mixed>> $fields
     * @param array<string, mixed> $post
     * @return array{0: array<string, mixed>, 1: array<string, string>} database values and errors by field
     */
    public static function read(array $fields, array $post): array
    {
        $values = [];
        $errors = [];
        foreach ($fields as $name => $field) {
            if ($field['type'] === 'image') {
                continue;
            }
            if ($field['type'] === 'bool') {
                $values[$name] = ($post[$name] ?? '') === '1' ? 1 : 0;
                continue;
            }
            $raw = is_scalar($post[$name] ?? null) ? trim(str_replace("\r\n", "\n", (string) $post[$name])) : '';
            if ($raw === '') {
                $values[$name] = self::emptyValue($field);
                if (!empty($field['required'])) {
                    $errors[$name] = 'هذا الحقل مطلوب.';
                }
                continue;
            }
            [$values[$name], $error] = self::parse($field, $raw);
            if ($error !== null) {
                $errors[$name] = $error;
            }
        }

        return [$values, $errors];
    }

    /**
     * Text shown in each control: what was just typed, otherwise the stored value.
     *
     * @param array<string, array<string, mixed>> $fields
     * @param array<string, mixed> $row
     * @param array<string, mixed>|null $post
     * @return array<string, string>
     */
    public static function display(array $fields, array $row, ?array $post = null): array
    {
        $shown = [];
        foreach ($fields as $name => $field) {
            if ($post !== null && $field['type'] !== 'image') {
                $shown[$name] = is_scalar($post[$name] ?? null) ? (string) $post[$name] : '';
                continue;
            }
            $value = array_key_exists($name, $row) ? $row[$name] : ($field['default'] ?? '');
            $shown[$name] = match ($field['type']) {
                'lines' => implode("\n", json_decode((string) ($value ?? ''), true) ?: []),
                'decimal' => $value === null || $value === '' ? '' : self::number((float) $value),
                'datetime' => $value ? str_replace(' ', 'T', substr((string) $value, 0, 16)) : '',
                default => (string) ($value ?? ''),
            };
        }

        return $shown;
    }

    /** @return array{0: mixed, 1: ?string} */
    private static function parse(array $field, string $raw): array
    {
        $type = $field['type'];
        $max = $field['max'] ?? self::DEFAULT_MAX[$type] ?? null;
        if (isset(self::DEFAULT_MAX[$type]) && mb_strlen($raw) > $max) {
            return [null, "الحد الأقصى {$max} حرفًا."];
        }

        return match ($type) {
            'text', 'textarea' => [$raw, null],
            'lines' => [
                json_encode(
                    array_values(array_filter(array_map(trim(...), explode("\n", $raw)), static fn (string $line): bool => $line !== '')),
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                ),
                null,
            ],
            'select' => array_key_exists($raw, $field['options']) ? [$raw, null] : [null, 'اختر قيمة من القائمة.'],
            'int', 'decimal' => self::parseNumber($field, $raw),
            'date' => self::parseDate($raw, 'Y-m-d', 'Y-m-d'),
            'datetime' => self::parseDate($raw, 'Y-m-d\TH:i', 'Y-m-d H:i:s'),
            'email' => filter_var($raw, FILTER_VALIDATE_EMAIL) !== false ? [mb_strtolower($raw), null] : [null, 'البريد الإلكتروني غير صحيح.'],
            'url' => filter_var($raw, FILTER_VALIDATE_URL) !== false && preg_match('#^https?://#i', $raw) === 1
                ? [$raw, null]
                : [null, 'اكتب الرابط كاملًا ويبدأ بـ https://'],
            'slug' => preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $raw) === 1
                ? [$raw, null]
                : [null, 'حروف إنجليزية صغيرة وأرقام وشرطات فقط، مثل: sunset-cruise'],
            'digits' => preg_match('/^\+?[1-9][0-9]{7,14}$/', preg_replace('/[\s()-]+/', '', $raw) ?? '') === 1
                ? [preg_replace('/\D+/', '', $raw), null]
                : [null, 'اكتب الرقم بكود الدولة، مثل: 201001234567'],
        };
    }

    /** @return array{0: mixed, 1: ?string} */
    private static function parseNumber(array $field, string $raw): array
    {
        $raw = strtr($raw, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '٫' => '.']);
        $pattern = $field['type'] === 'int' ? '/^-?\d{1,9}$/' : '/^-?\d{1,9}(\.\d{1,4})?$/';
        if (preg_match($pattern, $raw) !== 1) {
            return [null, $field['type'] === 'int' ? 'اكتب رقمًا صحيحًا.' : 'اكتب رقمًا بدون فواصل، مثل: 1250.50'];
        }
        $min = $field['min'] ?? 0;
        if ((float) $raw < $min || (isset($field['max']) && (float) $raw > $field['max'])) {
            return [null, isset($field['max']) ? "القيمة بين {$min} و{$field['max']}." : "أقل قيمة مسموحة {$min}."];
        }

        return [$field['type'] === 'int' ? (int) $raw : $raw, null];
    }

    /** @return array{0: mixed, 1: ?string} */
    private static function parseDate(string $raw, string $format, string $stored): array
    {
        $date = \DateTimeImmutable::createFromFormat('!' . $format, $raw);

        return $date !== false && $date->format($format) === $raw ? [$date->format($stored), null] : [null, 'التاريخ غير صحيح.'];
    }

    private static function emptyValue(array $field): mixed
    {
        return match (true) {
            array_key_exists('empty', $field) => $field['empty'],
            $field['type'] === 'lines' => '[]',
            default => null,
        };
    }

    private static function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');
    }
}
