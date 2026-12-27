<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Collects the outcome of one price calculation and exposes only public data.
 */
final class PriceCalculation
{
    /** @var list<array{field: string, code: string, params: array<string, mixed>}> */
    private array $errors = [];
    /** @var list<string> */
    private array $manualReasons = [];
    /** @var list<array<string, mixed>> */
    private array $lines = [];
    /** @var array<string, mixed>|null */
    private ?array $option = null;
    /** @var array{en: string, ar: string}|null */
    private ?array $slot = null;
    private bool $rejected = false;
    private bool $incomplete = false;

    public function __construct(private int $people)
    {
    }

    /** @param array<string, mixed> $params */
    public function reject(string $field, string $code, array $params = []): self
    {
        $this->rejected = true;
        $this->errors[] = ['field' => $field, 'code' => $code, 'params' => $params];

        return $this;
    }

    /** The customer still has to choose something before a price can be given. */
    public function missing(string $field, string $code): self
    {
        $this->incomplete = true;
        $this->errors[] = ['field' => $field, 'code' => $code, 'params' => []];

        return $this;
    }

    /** A problem that does not change the price, such as an unknown promo code. */
    public function warn(string $field, string $code): self
    {
        $this->errors[] = ['field' => $field, 'code' => $code, 'params' => []];

        return $this;
    }

    public function needsTeam(string $reason): self
    {
        if (!in_array($reason, $this->manualReasons, true)) {
            $this->manualReasons[] = $reason;
        }

        return $this;
    }

    /** @param array<string, mixed> $params */
    public function addLine(
        string $type,
        int $quantity,
        float $unitPrice,
        string $currency,
        ?float $percent = null,
        array $params = []
    ): void {
        $this->lines[] = [
            'type' => $type,
            'qty' => $quantity,
            'unit_price' => round($unitPrice, 2),
            'percent' => $percent,
            'currency' => strtoupper($currency),
            'amount' => round($unitPrice * $quantity, 2),
            'params' => $params,
        ];
    }

    /** @return list<array<string, mixed>> */
    public function lines(): array
    {
        return $this->lines;
    }

    /** @param array<string, mixed> $option */
    public function setOption(array $option): void
    {
        $this->option = $option;
    }

    /** @param array{code: string, en: string, ar: string} $slot */
    public function setSlot(array $slot): void
    {
        $this->slot = $slot;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $status = match (true) {
            $this->rejected => 'rejected',
            $this->incomplete => 'incomplete',
            $this->manualReasons !== [] => 'manual',
            default => 'ok',
        };

        $lines = $status === 'ok' ? $this->lines : [];
        $totals = [];
        foreach ($lines as $line) {
            $currency = $line['currency'];
            $totals[$currency] = round(($totals[$currency] ?? 0.0) + $line['amount'], 2);
        }

        $option = $this->option;
        if ($option !== null && $status !== 'ok') {
            $option['unit_price'] = null;
        }

        return [
            'status' => $status,
            'errors' => $this->errors,
            'manual_reasons' => $status === 'manual' ? $this->manualReasons : [],
            'option' => $option,
            'slot' => $this->slot,
            'lines' => $lines,
            'totals' => $totals,
            'people' => $this->people,
        ];
    }
}
