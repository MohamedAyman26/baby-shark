<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Lang;

/** Text the customer sends from their own WhatsApp; it holds nothing they have not already seen. */
final class WhatsAppMessage
{
    public function __construct(private Lang $lang, private BookingPresenter $presenter)
    {
    }

    /** @param array<string, mixed> $snapshot */
    public function booking(string $reference, array $snapshot): string
    {
        $totals = $this->presenter->totals($snapshot['price']);
        $rows = array_merge(
            [['label' => $this->lang->get('booking_label_reference'), 'value' => $reference]],
            $this->presenter->details($snapshot),
            [[
                'label' => $this->lang->get('booking_label_total'),
                'value' => $totals !== [] ? implode(' + ', $totals) : $this->lang->get('booking_price_by_team'),
            ]]
        );

        return $this->compose($this->lang->get('whatsapp_booking_intro'), $rows);
    }

    /** @param list<array{label: string, value: string}> $rows */
    public function compose(string $intro, array $rows): string
    {
        $lines = [$intro, ''];
        foreach ($rows as $row) {
            if ($row['value'] !== '') {
                $lines[] = $row['label'] . ': ' . $row['value'];
            }
        }

        return implode("\n", $lines);
    }
}
