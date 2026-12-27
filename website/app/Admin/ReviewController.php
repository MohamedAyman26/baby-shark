<?php

declare(strict_types=1);

namespace App\Admin;

use App\Core\Request;
use App\Core\Response;

/** What the company must confirm before it is relied on: unapproved prices and import notes. */
final class ReviewController extends Controller
{
    public function index(): Response
    {
        return $this->panel->page('review', 'للمراجعة', [
            'trips' => array_map(
                fn (array $trip): array => $trip + ['problem' => $this->approvalProblem((int) $trip['id'])],
                $this->db->rows(
                    "SELECT t.id, tr.name FROM trips t INNER JOIN trip_translations tr ON tr.trip_id = t.id AND tr.locale = 'ar'
                     WHERE t.price_status = 'needs_review' AND t.archived_at IS NULL ORDER BY t.sort_order, t.id"
                )
            ),
            'notes' => $this->db->rows(
                "SELECT r.id, r.note_ar, r.trip_id, tr.name FROM review_items r
                 INNER JOIN trips t ON t.id = r.trip_id AND t.archived_at IS NULL
                 INNER JOIN trip_translations tr ON tr.trip_id = t.id AND tr.locale = 'ar'
                 WHERE r.status = 'open' ORDER BY t.sort_order, t.id, r.id"
            ),
        ]);
    }

    public function approvePrice(Request $request, array $params): Response
    {
        $id = self::id($params);
        $trip = $this->db->find('trips', $id);
        if ($trip === null) {
            return $this->panel->notFound();
        }
        $status = self::typed($request, 'price_status') === 'needs_review' ? 'needs_review' : 'ready';
        $problem = $status === 'ready' ? $this->approvalProblem($id) : null;
        if ($problem !== null) {
            return $this->panel->redirect("trips/{$id}/prices", 'لم يُعتمد السعر: ' . $problem, 'danger');
        }
        $this->db->transaction(function () use ($id, $trip, $status): void {
            $this->db->update('trips', $id, ['price_status' => $status, 'admin_edited' => 1]);
            $this->rules()->record('trip', $id, $trip, ['price_status' => $status], $this->userId(), ['price_status']);
            $this->panel->audit('price_status_' . $status, 'trips', $id);
        });

        return $this->panel->redirect(
            $status === 'ready' ? 'review' : "trips/{$id}/prices",
            $status === 'ready' ? 'تم اعتماد السعر وأصبح الحجز به متاحًا.' : 'أصبحت الرحلة بعرض سعر فقط حتى تعتمدها.'
        );
    }

    public function resolveNote(Request $request, array $params): Response
    {
        $done = $this->db->run(
            "UPDATE review_items SET status = 'resolved', resolved_by = ?, resolved_at = NOW() WHERE id = ? AND status = 'open'",
            [$this->userId(), self::id($params)]
        );
        if ($done !== 1) {
            return $this->panel->notFound();
        }
        $this->panel->audit('review_note_resolved', 'review_items', self::id($params));

        return $this->panel->redirect('review', 'تم اعتماد الملاحظة.');
    }

    public function priceHistory(Request $request): Response
    {
        $list = $this->paginate(
            $request,
            "h.*, u.name AS user_name, COALESCE(tr.name, z.name_ar, 'الموقع كله') AS target",
            "FROM price_history h
             LEFT JOIN users u ON u.id = h.changed_by
             LEFT JOIN trip_options o ON h.entity_type = 'trip_option' AND o.id = h.entity_id
             LEFT JOIN trip_extras x ON h.entity_type = 'trip_extra' AND x.id = h.entity_id
             LEFT JOIN child_rules c ON h.entity_type = 'child_rule' AND c.id = h.entity_id
             LEFT JOIN transfer_zones z ON h.entity_type = 'transfer_zone' AND z.id = h.entity_id
             LEFT JOIN trip_translations tr ON tr.locale = 'ar'
                AND tr.trip_id = COALESCE(o.trip_id, x.trip_id, c.trip_id, IF(h.entity_type = 'trip', h.entity_id, NULL))",
            [],
            'h.id DESC'
        );

        return $this->panel->page('price-history', 'سجل تغيير الأسعار', $list);
    }

    private function approvalProblem(int $tripId): ?string
    {
        $units = array_column($this->db->rows('SELECT unit FROM trip_options WHERE trip_id = ? AND is_active = 1', [$tripId]), 'unit');
        if ($units === []) {
            return 'أضف باقة واحدة مفعّلة على الأقل.';
        }

        return in_array('unconfirmed', $units, true) ? 'حدّد في كل باقة هل السعر للفرد أم للمجموعة.' : null;
    }
}
