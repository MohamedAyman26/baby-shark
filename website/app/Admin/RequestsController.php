<?php

declare(strict_types=1);

namespace App\Admin;

use App\Core\Request;
use App\Core\Response;

/** Hotel, transfer, city experience and price requests. */
final class RequestsController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = ['q' => self::filter($request, 'q'), 'type' => self::filter($request, 'type', 30), 'status' => self::filter($request, 'status', 20)];
        $where = ['1 = 1'];
        $params = [];
        if ($filters['q'] !== '') {
            $where[] = '(q.reference LIKE ? OR q.customer_name LIKE ? OR q.whatsapp_normalized LIKE ?)';
            $digits = ltrim(preg_replace('/\D+/', '', $filters['q']) ?? '', '0');
            array_push($params, self::like($filters['q']), self::like($filters['q']), self::like($digits !== '' ? $digits : $filters['q']));
        }
        if (isset(Labels::REQUEST_TYPES[$filters['type']])) {
            $where[] = 'q.request_type = ?';
            $params[] = $filters['type'];
        }
        if (isset(Labels::REQUEST_STATUS[$filters['status']])) {
            $where[] = 'q.status = ?';
            $params[] = $filters['status'];
        }
        $list = $this->paginate($request, 'q.*', 'FROM quote_requests q WHERE ' . implode(' AND ', $where), $params, 'q.id DESC');

        return $this->panel->page('requests', 'طلبات الأسعار والانتقالات', $list + ['filters' => $filters]);
    }

    public function show(Request $request, array $params): Response
    {
        $row = $this->db->row(
            "SELECT q.*, tr.name AS trip_name, z.name_ar AS zone_name FROM quote_requests q
             LEFT JOIN trip_translations tr ON tr.trip_id = q.trip_id AND tr.locale = 'ar'
             LEFT JOIN transfer_zones z ON z.id = q.transfer_zone_id WHERE q.id = ?",
            [self::id($params)]
        );
        if ($row === null) {
            return $this->panel->notFound();
        }
        $details = [
            'النوع' => Labels::REQUEST_TYPES[$row['request_type']],
            'الرحلة' => $row['trip_name'],
            'العميل' => $row['customer_name'],
            'واتساب' => "\u{200E}+" . $row['whatsapp_normalized'],
            'البريد' => $row['email'],
            'التاريخ' => $row['preferred_date'],
            'رقم الرحلة الجوية' => $row['flight_number'],
            'عدد الأفراد' => $row['passengers'],
            'عدد الحقائب' => $row['luggage_count'],
            'نوع السيارة' => Labels::REQUEST_VALUES['vehicle'][$row['vehicle_type']] ?? $row['vehicle_type'],
            'من' => $row['pickup_location'],
            'إلى' => $row['dropoff_location'],
            'المنطقة' => $row['zone_name'],
        ];
        $more = json_decode((string) ($row['details_json'] ?? ''), true);
        foreach (is_array($more) ? $more : [] as $name => $value) {
            $value = is_scalar($value) ? (string) $value : '';
            $details[Labels::REQUEST_DETAILS[$name] ?? (string) $name] = Labels::REQUEST_VALUES[$name][$value] ?? $value;
        }
        $details['رسالة العميل'] = $row['message'];

        return $this->panel->page('request', 'طلب ' . $row['reference'], [
            'row' => $row,
            'details' => array_filter($details, static fn (mixed $value): bool => $value !== null && $value !== ''),
        ]);
    }

    public function save(Request $request, array $params): Response
    {
        $id = self::id($params);
        $status = self::typed($request, 'status');
        if ($this->db->find('quote_requests', $id) === null || !isset(Labels::REQUEST_STATUS[$status])) {
            return $this->panel->notFound();
        }
        $notes = self::typed($request, 'internal_notes');
        $this->db->update('quote_requests', $id, ['status' => $status, 'internal_notes' => $notes !== '' ? mb_substr($notes, 0, 5000) : null]);

        return $this->panel->redirect('requests/' . $id, 'تم حفظ الطلب.');
    }
}
