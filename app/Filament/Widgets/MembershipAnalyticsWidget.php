<?php

namespace App\Filament\Widgets;

use App\Models\MemberProfile;
use App\Models\PaymentRecord;
use App\Models\SouqListing;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Schema;

class MembershipAnalyticsWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    public static function analyticsData(): array
    {
        $activeMembers = Schema::hasTable('member_profiles')
            ? MemberProfile::query()->where('onboarding_status', 'member')->count()
            : 0;

        $suspendedMembers = Schema::hasTable('member_profiles')
            ? MemberProfile::query()->where('onboarding_status', 'suspended')->count()
            : 0;

        $totalTracked = $activeMembers + $suspendedMembers;
        $churnRate = $totalTracked > 0
            ? round(($suspendedMembers / $totalTracked) * 100, 1)
            : 0.0;

        $paymentsLast30d = 0;
        $revenueLast30d = 0.0;

        if (Schema::hasTable('payment_records')) {
            $recentQuery = PaymentRecord::query()
                ->where('status', 'paid')
                ->whereNotNull('paid_at')
                ->where('paid_at', '>=', now()->subDays(30));

            $paymentsLast30d = (clone $recentQuery)->count();
            $revenueLast30d = round(((int) (clone $recentQuery)->sum('amount_kobo')) / 100, 2);
        }

        $souqMrr = 0.0;
        $souqExpiringSoon = 0;

        if (Schema::hasTable('souq_listings')) {
            $souqMrr = round((float) SouqListing::query()
                ->where('billing_status', 'active')
                ->sum('monthly_fee'), 2);

            $souqExpiringSoon = SouqListing::query()
                ->where('billing_status', 'active')
                ->whereNotNull('billing_end_date')
                ->whereBetween('billing_end_date', [now(), now()->addDays(30)])
                ->count();
        }

        return [
            'active_members' => $activeMembers,
            'suspended_members' => $suspendedMembers,
            'churn_rate' => $churnRate,
            'payments_last_30d' => $paymentsLast30d,
            'revenue_last_30d' => $revenueLast30d,
            'souq_mrr' => $souqMrr,
            'souq_expiring_soon' => $souqExpiringSoon,
        ];
    }

    protected function getStats(): array
    {
        $data = static::analyticsData();

        return [
            Stat::make('Revenue (30d)', '₦'.number_format($data['revenue_last_30d'], 2))
                ->description($data['payments_last_30d'].' paid transactions')
                ->descriptionIcon('heroicon-o-banknotes')
                ->color('success'),
            Stat::make('Churn Rate', $data['churn_rate'].'%')
                ->description($data['suspended_members'].' suspended / '.$data['active_members'].' active')
                ->descriptionIcon('heroicon-o-arrow-trending-down')
                ->color($data['churn_rate'] > 10 ? 'danger' : 'warning'),
            Stat::make('Souq MRR Projection', '₦'.number_format($data['souq_mrr'], 2))
                ->description($data['souq_expiring_soon'].' billing cycle(s) ending in 30d')
                ->descriptionIcon('heroicon-o-building-storefront')
                ->color('info'),
        ];
    }
}
