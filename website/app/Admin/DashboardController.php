<?php

declare(strict_types=1);

namespace App\Admin;

use App\Core\Request;
use App\Core\Response;

/** Figures computed from saved bookings only; currencies are never added together. */
final class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $from = self::filter($request, 'from', 10);
        $to = self::filter($request, 'to', 10);
        $from = self::isDate($from) ? $from : date('Y-m-01');
        $to = self::isDate($to) ? $to : date('Y-m-d');
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }
        $range = [$from . ' 00:00:00', $to . ' 23:59:59'];
        $isAdmin = $this->panel->auth->isAdmin();

        $statuses = array_column($this->db->rows(
            'SELECT status, COUNT(*) AS total FROM bookings WHERE created_at BETWEEN ? AND ? GROUP BY status',
            $range
        ), 'total', 'status');

        return $this->panel->page('dashboard', 'نظرة عامة', [
            'from' => $from,
            'to' => $to,
            'isAdmin' => $isAdmin,
            'statuses' => array_map(static fn (string $status): int => (int) ($statuses[$status] ?? 0), array_combine(
                array_keys(Labels::BOOKING_STATUS),
                array_keys(Labels::BOOKING_STATUS)
            )),
            'waiting' => [
                'bookings' => (int) $this->db->value("SELECT COUNT(*) FROM bookings WHERE status = 'pending'"),
                'requests' => (int) $this->db->value("SELECT COUNT(*) FROM quote_requests WHERE status = 'new'"),
                'review' => (int) $this->db->value(
                    "SELECT (SELECT COUNT(*) FROM review_items r INNER JOIN trips t ON t.id = r.trip_id AND t.archived_at IS NULL WHERE r.status = 'open')
                          + (SELECT COUNT(*) FROM trips WHERE price_status = 'needs_review' AND archived_at IS NULL)"
                ),
            ],
            'trips' => $this->db->rows(
                "SELECT tr.name, COUNT(DISTINCT b.id) AS total, COUNT(DISTINCT CASE WHEN b.status = 'confirmed' THEN b.id END) AS confirmed
                 FROM bookings b
                 INNER JOIN booking_items i ON i.booking_id = b.id
                 INNER JOIN trip_translations tr ON tr.trip_id = i.trip_id AND tr.locale = 'ar'
                 WHERE b.created_at BETWEEN ? AND ?
                 GROUP BY i.trip_id, tr.name ORDER BY total DESC, tr.name LIMIT 10",
                $range
            ),
            'months' => $this->db->rows(
                "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS total, SUM(status = 'confirmed') AS confirmed, SUM(status = 'cancelled') AS cancelled
                 FROM bookings WHERE created_at BETWEEN ? AND ? GROUP BY month ORDER BY month DESC LIMIT 24",
                $range
            ),
            'revenue' => $isAdmin ? $this->db->rows(
                "SELECT t.currency, SUM(t.amount) AS amount, COUNT(DISTINCT b.id) AS bookings
                 FROM booking_totals t INNER JOIN bookings b ON b.id = t.booking_id AND b.status = 'confirmed'
                 WHERE b.created_at BETWEEN ? AND ? GROUP BY t.currency ORDER BY t.currency",
                $range
            ) : [],
            'unpriced' => $isAdmin ? (int) $this->db->value(
                "SELECT COUNT(*) FROM bookings b WHERE b.status = 'confirmed' AND b.created_at BETWEEN ? AND ?
                 AND JSON_UNQUOTE(JSON_EXTRACT(b.price_snapshot_json, '$.price.status')) <> 'ok'",
                $range
            ) : 0,
        ]);
    }
}
