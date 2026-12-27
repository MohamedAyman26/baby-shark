<?php

declare(strict_types=1);

namespace App\Admin;

use App\Core\Request;
use App\Core\Response;

/** Room availability by date. It informs the team only: requests are never confirmed automatically. */
final class RoomsController extends Controller
{
    private const MAX_DAYS = 366;

    /** @return array<string, array<string, mixed>> */
    private static function fields(): array
    {
        return [
            'from' => ['label' => 'من تاريخ', 'type' => 'date', 'required' => true],
            'to' => ['label' => 'إلى تاريخ', 'type' => 'date', 'required' => true],
            'is_available' => ['label' => 'الحالة', 'type' => 'select', 'required' => true, 'options' => ['1' => 'متاحة', '0' => 'غير متاحة']],
            'rooms_count' => ['label' => 'عدد الغرف المتاحة', 'type' => 'int', 'max' => 9999],
            'note' => ['label' => 'ملاحظة داخلية', 'type' => 'text'],
        ];
    }

    /** @param array<string, string> $errors */
    public function availability(Request $request, array $params, array $errors = []): Response
    {
        $room = $this->db->row(
            'SELECT r.*, h.name_ar AS hotel_name FROM hotel_rooms r INNER JOIN hotels h ON h.id = r.hotel_id WHERE r.id = ?',
            [self::id($params)]
        );
        if ($room === null) {
            return $this->panel->notFound();
        }

        return $this->panel->page('availability', 'توافر ' . $room['name_ar'], [
            'room' => $room,
            'fields' => self::fields(),
            'values' => Fields::display(self::fields(), [], $errors !== [] ? $request->postAll() : null),
            'errors' => $errors,
            'days' => $this->db->rows(
                'SELECT * FROM room_availability WHERE room_id = ? AND available_date >= CURDATE() ORDER BY available_date LIMIT 120',
                [$room['id']]
            ),
        ], $errors !== [] ? 422 : 200);
    }

    public function saveAvailability(Request $request, array $params): Response
    {
        $id = self::id($params);
        if ($this->db->find('hotel_rooms', $id) === null) {
            return $this->panel->notFound();
        }
        [$values, $errors] = Fields::read(self::fields(), $request->postAll());
        $days = $errors === [] ? (int) round((strtotime($values['to']) - strtotime($values['from'])) / 86400) + 1 : 0;
        if ($errors === [] && ($days < 1 || $days > self::MAX_DAYS)) {
            $errors['to'] = 'اختر فترة من يوم إلى سنة، ونهايتها بعد بدايتها.';
        }
        if ($errors !== []) {
            return $this->availability($request, $params, $errors);
        }
        $this->db->transaction(function () use ($id, $values, $days): void {
            $date = new \DateTimeImmutable($values['from']);
            for ($day = 0; $day < $days; $day++) {
                $this->db->run(
                    'INSERT INTO room_availability (room_id, available_date, is_available, rooms_count, note) VALUES (?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE is_available = VALUES(is_available), rooms_count = VALUES(rooms_count), note = VALUES(note)',
                    [$id, $date->modify("+{$day} days")->format('Y-m-d'), $values['is_available'], $values['rooms_count'], $values['note']]
                );
            }
        });

        return $this->panel->redirect("rooms/{$id}/availability", "تم تحديث {$days} يوم.");
    }
}
