<?php

namespace Tests\Feature;

use App\Livewire\Home\HomeDashboard;
use App\Models\Category;
use App\Models\Resource;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ResourcePublishedAtTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_draft_resource_does_not_get_published_at_stamped(): void
    {
        $user = $this->createMember();
        $category = $this->createCategory();

        $resource = Resource::create([
            'title' => 'Draft Resource',
            'description' => 'Draft description',
            'category_id' => $category->id,
            'type' => 'article',
            'status' => 'draft',
            'created_by' => $user->id,
        ]);

        $this->assertNull($resource->fresh()->published_at);
    }

    public function test_published_at_is_stamped_when_transitioning_from_draft_to_published(): void
    {
        $user = $this->createMember();
        $category = $this->createCategory();

        $resource = Resource::create([
            'title' => 'Old Draft Resource',
            'description' => 'Created weeks ago',
            'category_id' => $category->id,
            'type' => 'article',
            'status' => 'draft',
            'created_by' => $user->id,
        ]);

        $resource->timestamps = false;
        $resource->created_at = now()->subWeeks(2);
        $resource->updated_at = now()->subWeeks(2);
        $resource->save();

        $this->assertNull($resource->fresh()->published_at);

        $resource->timestamps = true;
        $resource->update(['status' => 'published']);

        $fresh = $resource->fresh();
        $this->assertNotNull($fresh->published_at);
        $this->assertTrue($fresh->published_at->greaterThanOrEqualTo(now()->subMinute()));
    }

    public function test_home_dashboard_shows_resource_published_within_48_hours_even_if_created_earlier(): void
    {
        $user = $this->createMember();
        $category = $this->createCategory();

        $resource = Resource::create([
            'title' => 'Newly Published Old Draft',
            'description' => 'Should appear on Home',
            'category_id' => $category->id,
            'type' => 'article',
            'status' => 'published',
            'published_at' => now()->subHours(2),
            'created_by' => $user->id,
        ]);

        $resource->timestamps = false;
        $resource->created_at = now()->subWeeks(3);
        $resource->save();

        Livewire::actingAs($user)
            ->test(HomeDashboard::class)
            ->assertViewHas('newResource', fn (?Resource $r) => $r !== null && $r->id === $resource->id);
    }

    public function test_home_dashboard_hides_resource_published_more_than_48_hours_ago(): void
    {
        $user = $this->createMember();
        $category = $this->createCategory();

        Resource::create([
            'title' => 'Old Published Resource',
            'description' => 'Should not appear on Home',
            'category_id' => $category->id,
            'type' => 'article',
            'status' => 'published',
            'published_at' => now()->subHours(49),
            'created_by' => $user->id,
        ]);

        Livewire::actingAs($user)
            ->test(HomeDashboard::class)
            ->assertViewHas('newResource', null);
    }

    private function createCategory(): Category
    {
        return Category::firstOrCreate(
            ['slug' => 'guides'],
            ['name' => 'Guides'],
        );
    }

    private function createMember(): User
    {
        $user = User::factory()->create([
            'status' => 'active',
            'referral_code' => 'PUB'.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT),
        ]);
        $user->assignRole('member');
        $user->memberProfile()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'display_name' => $user->name,
                'onboarding_status' => 'member',
                'onboarding_completed_at' => now(),
                'current_period_ends_at' => now()->addDays(30),
            ],
        );

        return $user;
    }
}
