<?php

namespace Tests\Feature;

use App\Filament\Widgets\MembershipAnalyticsWidget;
use App\Models\PaymentRecord;
use App\Models\SouqListing;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAnalyticsWidgetsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_membership_analytics_data_calculates_revenue_churn_and_souq_mrr(): void
    {
        $activeUser = User::factory()->create(['status' => 'active']);
        $activeUser->assignRole('member');
        $activeProfile = $activeUser->memberProfile()->create([
            'display_name' => $activeUser->name,
            'onboarding_status' => 'member',
        ]);

        $suspendedUser = User::factory()->create(['status' => 'suspended']);
        $suspendedUser->assignRole('member');
        $suspendedUser->memberProfile()->create([
            'display_name' => $suspendedUser->name,
            'onboarding_status' => 'suspended',
        ]);

        PaymentRecord::create([
            'user_id' => $activeUser->id,
            'member_profile_id' => $activeProfile->id,
            'external_reference' => 'REF-PAYSTACK-1',
            'provider' => 'paystack',
            'billing_cycle' => 'monthly',
            'amount_kobo' => 500000,
            'currency' => 'NGN',
            'status' => 'paid',
            'paid_at' => now()->subDays(5),
        ]);

        PaymentRecord::create([
            'user_id' => $activeUser->id,
            'member_profile_id' => $activeProfile->id,
            'external_reference' => 'REF-MANUAL-1',
            'provider' => 'manual',
            'billing_cycle' => 'monthly',
            'amount_kobo' => 300000,
            'currency' => 'NGN',
            'status' => 'paid',
            'paid_at' => now()->subDays(2),
        ]);

        SouqListing::create([
            'user_id' => $activeUser->id,
            'business_name' => 'Modest Wear Co',
            'category' => 'fashion',
            'description' => 'Quality modest fashion',
            'contact_email' => 'modest@example.com',
            'status' => 'active',
            'billing_status' => 'active',
            'monthly_fee' => 10000.00,
            'billing_end_date' => now()->addDays(15),
        ]);

        $data = MembershipAnalyticsWidget::analyticsData();

        $this->assertSame(1, $data['active_members']);
        $this->assertSame(1, $data['suspended_members']);
        $this->assertSame(50.0, $data['churn_rate']);
        $this->assertSame(2, $data['payments_last_30d']);
        $this->assertSame(8000.0, $data['revenue_last_30d']);
        $this->assertSame(10000.0, $data['souq_mrr']);
        $this->assertSame(1, $data['souq_expiring_soon']);
    }
}
