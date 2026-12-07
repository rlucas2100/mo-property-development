<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_sign_in()
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_the_owner_sees_the_dashboard_with_money()
    {
        $this->withoutVite();
        $this->seed(RolesSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('owner');

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('admin/Dashboard', false)->has('stats.money')->has('digest.sections'));
    }

    public function test_a_helper_sees_the_dashboard_without_money()
    {
        $this->withoutVite();
        $this->seed(RolesSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('helper');

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('admin/Dashboard', false)->missing('stats.money'));
    }
}
