<?php

use App\Models\Tenancy;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RolesSeeder;
use Database\Seeders\SampleDataSeeder;

/*
| What "Add to Home Screen" gives: the admin for the team, a tenant's own page
| for them, and nothing for visitors to the public pages.
*/

beforeEach(function () {
    $this->seed([RolesSeeder::class, ContentSeeder::class, SampleDataSeeder::class]);
});

it('offers the admin app to the team and nothing to visitors', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('rel="manifest"', false)
        ->assertInertia(fn ($page) => $page->where('manifest', null));

    $owner = User::factory()->create();
    $owner->assignRole('owner');

    $this->actingAs($owner)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('<link rel="manifest" href="'.route('pwa.manifest').'">', false)
        ->assertInertia(fn ($page) => $page->where('manifest', route('pwa.manifest')));

    $this->get(route('pwa.manifest'))
        ->assertOk()
        ->assertJsonPath('name', 'MoLiving')
        ->assertJsonPath('start_url', route('admin.dashboard').'?app=1');
});

it("installs a tenant's private page as their own app", function () {
    $tenancy = Tenancy::query()->where('status', 'active')->firstOrFail();
    $token = $tenancy->issuePortalToken();
    $page = route('tenant.portal', ['token' => $token]);
    $manifest = route('tenant.portal.manifest', ['token' => $token]);

    $this->get($page)
        ->assertOk()
        ->assertSee('<link rel="manifest" href="'.$manifest.'">', false);

    $response = $this->get($manifest)
        ->assertOk()
        ->assertJsonPath('id', $page)
        ->assertJsonPath('start_url', $page)
        ->assertJsonPath('scope', $page)
        ->assertJsonPath('name', 'Your home at MoLiving');
    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->getCookies())->toBe([]);

    // A new link replaces the old one, and an app saved from the old one stops too.
    $tenancy->issuePortalToken();
    $this->get($manifest)->assertNotFound();
    $this->get(route('tenant.portal.manifest', ['token' => str_repeat('a', 40)]))->assertNotFound();
});
