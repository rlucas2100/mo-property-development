<?php

use App\Models\Area;
use App\Models\Booking;
use App\Models\Enquiry;
use App\Models\Issue;
use App\Models\Message;
use App\Models\Property;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RolesSeeder;
use Database\Seeders\SampleDataSeeder;

/*
| Every page opens, as the owner and as a visitor, with the sample data loaded.
| Catches broken queries and missing relations on screens nobody has opened yet.
*/

beforeEach(function () {
    $this->withoutVite();
    $this->seed([RolesSeeder::class, ContentSeeder::class, SampleDataSeeder::class]);
    $this->owner = User::factory()->create(['name' => 'Test Owner']);
    $this->owner->assignRole('owner');
});

it('opens every admin page', function () {
    $this->actingAs($this->owner);

    $tenancy = Tenancy::query()->where('status', 'active')->firstOrFail();
    $home = Property::query()->where('slug', 'junction-flat')->firstOrFail();
    $booking = Booking::query()->firstOrFail();

    $pages = [
        route('admin.dashboard') => 'admin/Dashboard',
        route('admin.search', ['q' => 'Priya']) => 'admin/Search',
        route('admin.guide') => 'admin/Guide/Index',
        route('admin.guide.show', 'renters-rights-act') => 'admin/Guide/Show',
        route('admin.guide.show', 'lodgers') => 'admin/Guide/Show',
        route('admin.agent-guide') => 'admin/Guide/Index',
        route('admin.agent-guide.show', 'before-you-start') => 'admin/Guide/Show',
        route('admin.agent-guide.show', 'client-money') => 'admin/Guide/Show',
        route('admin.messages.index') => 'admin/Messages/Index',
        route('admin.messages.create') => 'admin/Messages/Create',
        route('admin.messages.show', Message::query()->firstOrFail()) => 'admin/Messages/Show',
        route('admin.enquiries.index') => 'admin/Enquiries/Index',
        route('admin.enquiries.show', Enquiry::query()->firstOrFail()) => 'admin/Enquiries/Show',
        route('admin.viewings.index') => 'admin/Viewings/Index',
        route('admin.issues.index') => 'admin/Issues/Index',
        route('admin.issues.create') => 'admin/Issues/Create',
        route('admin.issues.show', Issue::query()->firstOrFail()) => 'admin/Issues/Show',
        route('admin.properties.index') => 'admin/Properties/Index',
        route('admin.properties.create') => 'admin/Properties/Edit',
        route('admin.properties.edit', $home) => 'admin/Properties/Edit',
        route('admin.compliance.index') => 'admin/Compliance/Index',
        route('admin.tenants.index') => 'admin/Tenants/Index',
        route('admin.tenants.create') => 'admin/Tenants/Create',
        route('admin.tenants.show', $tenancy->tenant) => 'admin/Tenants/Show',
        route('admin.tenants.edit', $tenancy->tenant) => 'admin/Tenants/Edit',
        route('admin.tenancies.create') => 'admin/Tenancies/Create',
        route('admin.tenancies.show', $tenancy) => 'admin/Tenancies/Show',
        route('admin.tenancies.edit', $tenancy) => 'admin/Tenancies/Edit',
        route('admin.money.index') => 'admin/Money/Index',
        route('admin.analytics.index') => 'admin/Analytics/Index',
        route('admin.expenses.index') => 'admin/Expenses/Index',
        route('admin.calendar') => 'admin/Calendar/Index',
        route('admin.bookings.index') => 'admin/Bookings/Index',
        route('admin.bookings.create') => 'admin/Bookings/Edit',
        route('admin.bookings.edit', $booking) => 'admin/Bookings/Edit',
        route('admin.contacts.index') => 'admin/Contacts/Index',
        route('admin.documents.index') => 'admin/Documents/Index',
        route('admin.tasks.index') => 'admin/Tasks/Index',
        route('admin.settings.edit') => 'admin/Settings/Edit',
        route('admin.users.index') => 'admin/Users/Index',
        route('profile.edit') => 'settings/Profile',
        route('appearance.edit') => 'settings/Appearance',
    ];

    foreach ($pages as $url => $component) {
        $this->get($url)
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component($component, false));
    }
});

it('gives the calendar its events and the money page its spreadsheet', function () {
    $this->actingAs($this->owner);

    $this->getJson(route('admin.calendar.events', ['start' => today()->subMonth()->toDateString(), 'end' => today()->addMonth()->toDateString()]))
        ->assertOk()
        ->assertJsonStructure([['id', 'type', 'title', 'start', 'allDay']]);

    $csv = $this->get(route('admin.money.export'))->assertOk()->streamedContent();
    expect($csv)->toContain('Property income and costs')->toContain('periodAmount');

    $tenancy = Tenancy::query()->where('status', 'active')->firstOrFail();
    expect($this->get(route('admin.tenancies.statement', $tenancy))->assertOk()->streamedContent())->toContain('Rent statement');
});

it('opens every public page', function () {
    $home = Property::query()->where('slug', 'junction-flat')->firstOrFail();
    $shared = Property::query()->where('slug', 'park-flat')->firstOrFail();   // let room by room
    $room = $shared->rooms()->firstOrFail();
    $area = Area::query()->firstOrFail();
    $token = Tenancy::query()->where('status', 'active')->firstOrFail()->issuePortalToken();

    $pages = [
        route('home') => 'site/Home',
        route('properties.index') => 'site/Homes',
        route('short-stays') => 'site/Homes',
        route('properties.show', $home) => 'site/HomeDetail',
        route('rooms.show', [$shared, $room]) => 'site/RoomDetail',
        route('london') => 'site/Region',
        route('surrey') => 'site/Region',
        route('areas.show', $area) => 'site/Area',
        route('enquiries.create') => 'site/Enquire',
        route('tenants.help') => 'site/Tenants',
        route('about') => 'site/About',
        route('privacy') => 'site/Privacy',
        route('cookies') => 'site/Cookies',
        route('accessibility') => 'site/Accessibility',
        route('credits') => 'site/Credits',
        route('tenant.portal', $token) => 'site/TenantPortal',
    ];

    foreach ($pages as $url => $component) {
        $this->get($url)
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component($component, false));
    }

    $this->get(route('sitemap'))->assertOk()->assertSee($home->slug);
    $this->get(route('pwa.manifest'))->assertOk()->assertJsonPath('name', setting('brand_name'));
    $this->get(route('pwa.sw'))->assertOk();
    $this->get(route('pwa.offline'))->assertOk();
    $this->get(route('setup'))->assertRedirect(route('login'));
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
});

it('opens the page of every home, room and area', function () {
    $homes = Property::query()->published()->with('rooms')->get();
    expect($homes->pluck('slug')->all())->toContain('lavender-house', 'commons-house', 'riverside-flat', 'brook-green-flat', 'ravenscourt-flat');

    foreach ($homes as $home) {
        $this->get(route('properties.show', $home))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('site/HomeDetail', false)->where('home.slug', $home->slug));

        foreach ($home->rooms as $room) {
            $this->get(route('rooms.show', [$home, $room]))
                ->assertOk()
                ->assertInertia(fn ($page) => $page->component('site/RoomDetail', false));
        }
    }

    foreach (Area::query()->get() as $area) {
        $this->get(route('areas.show', $area))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('site/Area', false));
    }
});

it('keeps people without permission out', function () {
    $viewer = User::factory()->create();
    $viewer->assignRole('viewer');
    $this->actingAs($viewer);

    $this->get(route('admin.money.index'))->assertOk();
    $this->get(route('admin.messages.index'))->assertForbidden();
    $this->get(route('admin.tenants.index'))->assertForbidden();
    $this->get(route('admin.settings.edit'))->assertForbidden();
    $this->post(route('admin.tasks.store'), ['title' => 'Nope'])->assertForbidden();
    $this->post(route('admin.payments.store'), [])->assertForbidden();
});

it('hides private details from the public pages', function () {
    $home = Property::query()->where('slug', 'junction-flat')->firstOrFail();
    $home->update(['address_line_1' => '12 Secret Street', 'private_notes' => 'Key is under the mat']);
    $tenant = Tenant::query()->firstOrFail();

    $this->get(route('properties.show', $home))
        ->assertOk()
        ->assertDontSee('12 Secret Street')
        ->assertDontSee('Key is under the mat')
        ->assertDontSee($tenant->last_name ?? 'nobody-at-all');
});
