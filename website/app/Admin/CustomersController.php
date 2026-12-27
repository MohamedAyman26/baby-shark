<?php

declare(strict_types=1);

namespace App\Admin;

use App\Core\Request;
use App\Core\Response;

final class CustomersController extends Controller
{
    public function index(Request $request): Response
    {
        [$search, $from, $params] = $this->search($request);
        $list = $this->paginate(
            $request,
            'c.*, (SELECT COUNT(*) FROM bookings b WHERE b.customer_id = c.id) AS bookings',
            $from,
            $params,
            'c.id DESC'
        );

        return $this->panel->page('customers', 'العملاء', $list + ['search' => $search]);
    }

    public function export(Request $request): Response
    {
        [, $from, $params] = $this->search($request);
        $rows = $this->db->rows(
            "SELECT c.full_name, c.whatsapp_normalized, c.email, c.preferred_locale, c.created_at,
                    (SELECT COUNT(*) FROM bookings b WHERE b.customer_id = c.id) AS bookings
             {$from} ORDER BY c.id DESC LIMIT 10000",
            $params
        );
        $this->panel->audit('customers_exported', '', null, ['rows' => count($rows)]);

        return Csv::download(
            'customers-' . date('Y-m-d') . '.csv',
            ['الاسم', 'واتساب', 'البريد', 'اللغة', 'أول حجز', 'عدد الحجوزات'],
            array_map(array_values(...), $rows)
        );
    }

    public function show(Request $request, array $params): Response
    {
        $customer = $this->db->find('customers', self::id($params));
        if ($customer === null) {
            return $this->panel->notFound();
        }

        return $this->panel->page('customer', (string) $customer['full_name'], [
            'customer' => $customer,
            'bookings' => $this->db->rows(
                "SELECT b.id, b.reference, b.status, i.trip_date, tr.name AS trip_name FROM bookings b
                 INNER JOIN booking_items i ON i.booking_id = b.id
                 INNER JOIN trip_translations tr ON tr.trip_id = i.trip_id AND tr.locale = 'ar'
                 WHERE b.customer_id = ? ORDER BY b.id DESC",
                [$customer['id']]
            ),
        ]);
    }

    public function save(Request $request, array $params): Response
    {
        $id = self::id($params);
        if ($this->db->find('customers', $id) === null) {
            return $this->panel->notFound();
        }
        $notes = self::typed($request, 'internal_notes');
        $this->db->update('customers', $id, ['internal_notes' => $notes !== '' ? mb_substr($notes, 0, 5000) : null]);

        return $this->panel->redirect('customers/' . $id, 'تم حفظ الملاحظات الداخلية.');
    }

    /** @return array{0: string, 1: string, 2: list<string>} */
    private function search(Request $request): array
    {
        $search = self::filter($request, 'q');
        if ($search === '') {
            return ['', 'FROM customers c', []];
        }
        $digits = ltrim(preg_replace('/\D+/', '', $search) ?? '', '0');

        return [
            $search,
            'FROM customers c WHERE c.full_name LIKE ? OR c.email LIKE ? OR c.whatsapp_normalized LIKE ?',
            [self::like($search), self::like($search), self::like($digits !== '' ? $digits : $search)],
        ];
    }
}
