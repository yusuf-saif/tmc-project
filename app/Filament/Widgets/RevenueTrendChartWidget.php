<?php

namespace App\Filament\Widgets;

use App\Models\PaymentRecord;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Schema;

class RevenueTrendChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Monthly Revenue (Paystack vs Manual)';

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        if (! Schema::hasTable('payment_records')) {
            return [
                'datasets' => [],
                'labels' => [],
            ];
        }

        $months = collect(range(5, 0))
            ->map(fn (int $offset): Carbon => now()->startOfMonth()->subMonths($offset));

        $startDate = $months->first()->copy()->startOfMonth();

        $records = PaymentRecord::query()
            ->where('status', 'paid')
            ->whereNotNull('paid_at')
            ->where('paid_at', '>=', $startDate)
            ->get(['provider', 'amount_kobo', 'paid_at']);

        $labels = $months->map(fn (Carbon $m): string => $m->format('M Y'))->all();

        $paystackTotals = [];
        $manualTotals = [];

        foreach ($months as $month) {
            $monthKey = $month->format('Y-m');

            $monthRecords = $records->filter(
                fn (PaymentRecord $r): bool => $r->paid_at?->format('Y-m') === $monthKey
            );

            $paystackKobo = $monthRecords
                ->where('provider', 'paystack')
                ->sum('amount_kobo');

            $manualKobo = $monthRecords
                ->where('provider', 'manual')
                ->sum('amount_kobo');

            $paystackTotals[] = round($paystackKobo / 100, 2);
            $manualTotals[] = round($manualKobo / 100, 2);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Paystack (₦)',
                    'data' => $paystackTotals,
                    'backgroundColor' => 'rgba(13, 148, 136, 0.8)',
                ],
                [
                    'label' => 'Manual (₦)',
                    'data' => $manualTotals,
                    'backgroundColor' => 'rgba(202, 138, 4, 0.8)',
                ],
            ],
            'labels' => $labels,
        ];
    }
}
