<?php

declare(strict_types=1);

namespace App\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Services\BookingPresenter;
use App\Services\PriceService;

final class BookingsController extends Controller
{
    private const EXPORT_LIMIT = 10000;

    public function index(Request $request): Response
    {
        [$filters, $from, $params] = $this->search($request);
        $list = $this->paginate(
            $request,
            'b.id, b.reference, b.status, b.customer_name, b.whatsapp_normalized, b.created_at, i.trip_date, i.adults_count,
             JSON_LENGTH(i.children_json) AS children, tr.name AS trip_name,
             (SELECT GROUP_CONCAT(CONCAT(bt.amount, \' \', bt.currency) SEPARATOR \'|\') FROM booking_totals bt WHERE bt.booking_id = b.id) AS totals,
             JSON_UNQUOTE(JSON_EXTRACT(b.price_snapshot_json, \'$.price.status\')) AS price_status',
            $from,
            $params,
            'b.created_at DESC, b.id DESC'
        );

        return $this->panel->page('bookings', 'الحجوزات', $list + [
            'filters' => $filters,
            'trips' => $this->db->rows(
                "SELECT DISTINCT i.trip_id AS id, tr.name FROM booking_items i
                 INNER JOIN trip_translations tr ON tr.trip_id = i.trip_id AND tr.locale = 'ar' ORDER BY tr.name"
            ),
        ]);
    }

    public function export(Request $request): Response
    {
        [, $from, $params] = $this->search($request);
        $rows = $this->db->rows(
            "SELECT b.reference, b.status, b.created_at, i.trip_date, i.time_slot, tr.name AS trip_name, i.tier, i.transfer,
                    i.adults_count, JSON_LENGTH(i.children_json) AS children, b.customer_name, b.whatsapp_normalized,
                    b.hotel_name, b.notes, b.id
             {$from} ORDER BY b.created_at DESC, b.id DESC LIMIT " . self::EXPORT_LIMIT,
            $params
        );
        $totals = [];
        foreach ($rows === [] ? [] : $this->db->rows(
            'SELECT booking_id, currency, amount FROM booking_totals WHERE booking_id IN (' . implode(',', array_map(static fn (array $row): int => (int) $row['id'], $rows)) . ')'
        ) as $total) {
            $totals[$total['booking_id']][$total['currency']] = $total['amount'];
        }
        $this->panel->audit('bookings_exported', '', null, ['rows' => count($rows)]);

        return Csv::download('bookings-' . date('Y-m-d') . '.csv', [
            'الرقم المرجعي', 'الحالة', 'تاريخ الحجز', 'تاريخ الرحلة', 'الموعد', 'الرحلة', 'الباقة', 'النقل', 'الكبار', 'الأطفال',
            'العميل', 'واتساب', 'الفندق', 'ملاحظات العميل', 'EGP', 'USD', 'EUR',
        ], array_map(static fn (array $row): array => [
            $row['reference'], Labels::BOOKING_STATUS[$row['status']], $row['created_at'], $row['trip_date'], $row['time_slot'],
            $row['trip_name'], Labels::TIERS[$row['tier']] ?? $row['tier'], Labels::TRANSFERS[$row['transfer']], $row['adults_count'],
            (int) $row['children'], $row['customer_name'], $row['whatsapp_normalized'], $row['hotel_name'], $row['notes'],
            $totals[$row['id']]['EGP'] ?? '', $totals[$row['id']]['USD'] ?? '', $totals[$row['id']]['EUR'] ?? '',
        ], $rows));
    }

    /** @param array<string, string> $errors */
    public function show(Request $request, array $params, array $errors = []): Response
    {
        $booking = $this->db->find('bookings', self::id($params));
        if ($booking === null) {
            return $this->panel->notFound();
        }
        $snapshot = json_decode((string) $booking['price_snapshot_json'], true, 512, JSON_THROW_ON_ERROR);
        $presenter = new BookingPresenter($this->panel->lang);

        return $this->panel->page('booking', 'حجز ' . $booking['reference'], [
            'booking' => $booking,
            'errors' => $errors,
            'details' => $presenter->details($snapshot),
            'priceLines' => $presenter->priceLines($snapshot['price']),
            'totals' => $presenter->totals($snapshot['price']),
            'notes' => $presenter->manualNotes($snapshot['price']),
            'needsPrice' => $snapshot['price']['status'] !== 'ok',
            'history' => $this->db->rows(
                'SELECT l.*, u.name AS user_name FROM booking_status_log l LEFT JOIN users u ON u.id = l.changed_by
                 WHERE l.booking_id = ? ORDER BY l.id DESC',
                [$booking['id']]
            ),
        ], $errors !== [] ? 422 : 200);
    }

    public function status(Request $request, array $params): Response
    {
        $id = self::id($params);
        $status = self::typed($request, 'status');
        $note = mb_substr(self::typed($request, 'note'), 0, 1000);
        if (!isset(Labels::BOOKING_STATUS[$status])) {
            return $this->show($request, $params, ['status' => 'اختر الحالة.']);
        }
        $changed = $this->db->transaction(function () use ($id, $status, $note): ?bool {
            // The lock keeps two people from recording the same change twice.
            $current = $this->db->value('SELECT status FROM bookings WHERE id = ? FOR UPDATE', [$id]);
            if ($current === null) {
                return null;
            }
            if ($current === $status) {
                return false;
            }
            $this->db->update('bookings', $id, ['status' => $status]);
            $this->log($id, (string) $current, $status, $note);

            return true;
        });
        if ($changed === null) {
            return $this->panel->notFound();
        }

        return $changed
            ? $this->panel->redirect('bookings/' . $id, 'تم تغيير حالة الحجز إلى «' . Labels::BOOKING_STATUS[$status] . '».')
            : $this->panel->redirect('bookings/' . $id, 'الحجز على هذه الحالة بالفعل.', 'info');
    }

    public function notes(Request $request, array $params): Response
    {
        $id = self::id($params);
        if ($this->db->find('bookings', $id) === null) {
            return $this->panel->notFound();
        }
        $notes = self::typed($request, 'internal_notes');
        $this->db->update('bookings', $id, ['internal_notes' => $notes !== '' ? mb_substr($notes, 0, 5000) : null]);

        return $this->panel->redirect('bookings/' . $id, 'تم حفظ الملاحظات الداخلية.');
    }

    /** Records the price agreed with the customer for a booking that was saved without a final price. */
    public function price(Request $request, array $params): Response
    {
        $id = self::id($params);
        [$values, $errors] = Fields::read([
            'amount' => ['label' => '', 'type' => 'decimal', 'required' => true, 'min' => 0.01],
            'currency' => ['label' => '', 'type' => 'select', 'required' => true, 'options' => Labels::CURRENCIES],
        ], $request->postAll());
        if ($errors !== []) {
            return $this->show($request, $params, $errors);
        }
        $saved = $this->db->transaction(function () use ($id, $values): bool {
            $booking = $this->db->row('SELECT status, price_snapshot_json FROM bookings WHERE id = ? FOR UPDATE', [$id]);
            $snapshot = $booking === null ? [] : json_decode((string) $booking['price_snapshot_json'], true, 512, JSON_THROW_ON_ERROR);
            if ($booking === null || $snapshot['price']['status'] === 'ok') {
                return false;
            }
            $amount = round((float) $values['amount'], 2);
            $snapshot['price'] = ['status' => 'ok', 'manual_reasons' => [], 'lines' => [], 'totals' => [$values['currency'] => $amount]];
            $this->db->update('bookings', $id, ['price_snapshot_json' => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
            $this->db->run('DELETE FROM booking_totals WHERE booking_id = ?', [$id]);
            $this->db->insert('booking_totals', ['booking_id' => $id, 'currency' => $values['currency'], 'amount' => $amount]);
            $this->log($id, (string) $booking['status'], (string) $booking['status'], 'السعر المتفق عليه: ' . PriceService::formatMoney($amount, $values['currency'], 'ar'));

            return true;
        });

        return $saved
            ? $this->panel->redirect('bookings/' . $id, 'تم حفظ السعر، ويظهر الآن للعميل في صفحة الحجز.')
            : $this->panel->notFound();
    }

    private function log(int $bookingId, string $old, string $new, string $note): void
    {
        $this->db->insert('booking_status_log', [
            'booking_id' => $bookingId,
            'old_status' => $old,
            'new_status' => $new,
            'changed_by' => $this->userId(),
            'note' => $note !== '' ? $note : null,
        ]);
    }

    /** @return array{0: array<string, string>, 1: string, 2: list<mixed>} */
    private function search(Request $request): array
    {
        $filters = [
            'q' => self::filter($request, 'q'),
            'status' => self::filter($request, 'status', 20),
            'trip' => self::filter($request, 'trip', 9),
            'from' => self::filter($request, 'from', 10),
            'to' => self::filter($request, 'to', 10),
        ];
        $where = ['1 = 1'];
        $params = [];
        if ($filters['q'] !== '') {
            $where[] = '(b.reference LIKE ? OR b.customer_name LIKE ? OR b.whatsapp_normalized LIKE ?)';
            $digits = ltrim(preg_replace('/\D+/', '', $filters['q']) ?? '', '0');
            array_push($params, self::like($filters['q']), self::like($filters['q']), self::like($digits !== '' ? $digits : $filters['q']));
        }
        if (isset(Labels::BOOKING_STATUS[$filters['status']])) {
            $where[] = 'b.status = ?';
            $params[] = $filters['status'];
        }
        if (ctype_digit($filters['trip'])) {
            $where[] = 'i.trip_id = ?';
            $params[] = (int) $filters['trip'];
        }
        if (self::isDate($filters['from'])) {
            $where[] = 'i.trip_date >= ?';
            $params[] = $filters['from'];
        }
        if (self::isDate($filters['to'])) {
            $where[] = 'i.trip_date <= ?';
            $params[] = $filters['to'];
        }

        return [
            $filters,
            "FROM bookings b
             INNER JOIN booking_items i ON i.booking_id = b.id
             INNER JOIN trip_translations tr ON tr.trip_id = i.trip_id AND tr.locale = 'ar'
             WHERE " . implode(' AND ', $where),
            $params,
        ];
    }
}
