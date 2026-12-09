<?php

use App\Mail\AdminAlert;
use App\Models\Activity;
use App\Models\ConversionEvent;
use App\Models\Enquiry;
use App\Models\User;
use App\Services\Analytics\Period;
use App\Services\Analytics\Reports\MarketingReport;
use App\Support\AgentGuide;
use App\Support\Settings;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;

/*
| Letting and looking after other landlords' homes: the Landlords page, its
| enquiry form, the settings behind it, landlord enquiries in the admin, and
| the agent guide.
*/

beforeEach(function () {
    $this->withoutVite();
    $this->seed([RolesSeeder::class, ContentSeeder::class]);
    $this->owner = User::factory()->create();
    $this->owner->assignRole('owner');
});

/** A landlord's enquiry, as the Landlords page sends it. */
function landlordEnquiry(array $overrides = []): array
{
    return array_replace_recursive([
        'type' => 'landlord',
        'name' => 'Margaret Osei',
        'email' => 'margaret@example.com',
        'phone' => '07700 900404',
        'message' => 'Could you look after my flat while I work abroad?',
        'details' => [
            'service' => 'full_management',
            'area' => 'Battersea, SW11',
            'property_type' => 'flat',
            'bedrooms' => 2,
            'situation' => 'empty',
            'homes' => 1,
        ],
        'started' => Crypt::encryptString((string) now()->subMinutes(2)->timestamp),
    ], $overrides);
}

it('asks landlords to register their interest until the fees and redress scheme are filled in', function () {
    $this->get(route('landlords'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('site/Landlords', false)
            ->where('open', false)
            ->where('fees', [])
            ->where('redress', null)
            ->where('options.services.0.value', 'tenant_find')
            ->has('started'));

    // It's in the menu, the footer and the sitemap.
    $this->get(route('home'))->assertInertia(fn ($page) => $page->where('site.agency', true));
    $this->get(route('sitemap'))->assertSee(route('landlords'), false);
});

it('shows the fees and schemes once they are filled in, and takes enquiries', function () {
    Settings::put([
        'agency_fees' => "Finding a tenant: one month's rent, including VAT\n\nFull management: 15% of the rent, including VAT\nInventory at the start",
        'agency_redress' => 'The Property Ombudsman, member number D0000',
        'agency_cmp' => 'Propertymark, member number C0000',
        'agency_cmp_url' => 'https://example.com/certificate.pdf',
    ]);

    $this->get(route('landlords'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('site/Landlords', false)
            ->where('open', true)
            ->has('fees', 3)
            ->where('fees.0', ['what' => 'Finding a tenant', 'cost' => "One month's rent, including VAT"])
            ->where('fees.1.cost', '15% of the rent, including VAT')
            ->where('fees.2', ['what' => 'Inventory at the start', 'cost' => null])
            ->where('redress', 'The Property Ombudsman, member number D0000')
            ->where('cmp', 'Propertymark, member number C0000')
            ->where('cmpUrl', 'https://example.com/certificate.pdf'));
});

it('hides the page everywhere when it is switched off', function () {
    Settings::put(['agency_enabled' => false]);

    $this->get(route('landlords'))->assertNotFound();
    $this->get(route('home'))->assertInertia(fn ($page) => $page->where('site.agency', false));
    $this->get(route('sitemap'))->assertDontSee(route('landlords'), false);
    $this->get(route('enquiries.create'))->assertInertia(fn ($page) => $page->where('landlordsUrl', null));

    $this->post(route('enquiries.store'), landlordEnquiry())->assertSessionHasErrors('type');
    expect(Enquiry::query()->count())->toBe(0);
});

it('takes a landlord enquiry with a few words about the home, and tells the owner', function () {
    Mail::fake();

    $this->post(route('enquiries.store'), landlordEnquiry())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('enquiries.thanks'));

    $enquiry = Enquiry::query()->sole();
    expect($enquiry->type)->toBe('landlord')
        ->and($enquiry->property_id)->toBeNull()
        ->and($enquiry->status)->toBe('new')
        ->and($enquiry->details)->toBe(['service' => 'full_management', 'area' => 'Battersea, SW11', 'property_type' => 'flat', 'bedrooms' => 2, 'situation' => 'empty', 'homes' => 1])
        ->and($enquiry->landlordHome())->toBe('a 2-bedroom flat in Battersea, SW11')
        ->and($enquiry->landlordHome(false))->toBe('a 2-bedroom flat');

    expect(Activity::query()->where('action', 'enquiry_received')->latest('id')->value('description'))
        ->toBe('New landlord enquiry from Margaret Osei about a 2-bedroom flat in Battersea, SW11');

    Mail::assertQueued(AdminAlert::class, fn (AdminAlert $mail) => $mail->heading === 'Landlord services: Margaret Osei'
        && in_array('Help wanted: Full management.', $mail->lines, true)
        && in_array('At the moment: Empty, or will be soon.', $mail->lines, true));

    $this->get(route('enquiries.thanks'))->assertInertia(fn ($page) => $page->where('type', 'landlord'));
});

it('needs the help wanted and where the home is, and never takes one of our homes', function () {
    $this->post(route('enquiries.store'), landlordEnquiry(['details' => ['service' => null, 'area' => '']]))
        ->assertSessionHasErrors([
            'details.service' => 'Please choose what you would like help with.',
            'details.area' => 'Please tell us where the home is.',
        ]);

    $this->post(route('enquiries.store'), landlordEnquiry(['details' => ['service' => 'sell_it']]))
        ->assertSessionHasErrors('details.service');

    // Landlord answers sent with an ordinary enquiry are ignored.
    $this->post(route('enquiries.store'), [
        'type' => 'general', 'name' => 'Ben Clarke', 'email' => 'ben@example.com', 'message' => 'Do you allow pets?',
        'details' => ['service' => 'full_management', 'area' => 'Clapham'],
        'started' => Crypt::encryptString((string) now()->subMinutes(2)->timestamp),
    ])->assertSessionHasNoErrors();
    expect(Enquiry::query()->sole()->details)->toBeNull();
});

it('keeps landlords off the Enquire page, which links to the Landlords page instead', function () {
    $this->get(route('enquiries.create', ['type' => 'landlord']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('initial.type', 'general')
            ->where('landlordsUrl', route('landlords'))
            ->where('types', fn ($types) => ! collect($types)->contains('value', 'landlord')));
});

it('shows a landlord enquiry in the admin with its answers and ready-made replies', function () {
    $this->post(route('enquiries.store'), landlordEnquiry());
    $enquiry = Enquiry::query()->sole();

    $this->actingAs($this->owner)
        ->get(route('admin.enquiries.show', $enquiry))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/Enquiries/Show', false)
            ->where('enquiry.type', 'landlord')
            ->where('enquiry.answers', [
                ['label' => 'Help wanted', 'value' => 'Full management'],
                ['label' => 'The home', 'value' => 'A 2-bedroom flat in Battersea, SW11'],
                ['label' => 'At the moment', 'value' => 'Empty, or will be soon'],
            ])
            ->where('agentGuideUrl', route('admin.agent-guide.show', 'before-you-start'))
            ->where('replies.0.label', 'Arrange a visit')
            ->where('replies', fn ($replies) => ! collect($replies)->contains('label', 'Offer a viewing')));

    $this->actingAs($this->owner)
        ->get(route('admin.enquiries.index', ['type' => 'landlord']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('enquiries.data.0.short', 'A 2-bedroom flat in Battersea, SW11: full management'));
});

it('leaves landlord enquiries out of the renting funnel', function () {
    $this->post(route('enquiries.store'), landlordEnquiry());
    $this->post(route('enquiries.store'), [
        'type' => 'general', 'name' => 'Ben Clarke', 'email' => 'ben@example.com', 'message' => 'Do you allow pets?',
        'started' => Crypt::encryptString((string) now()->subMinutes(2)->timestamp),
    ]);
    expect(ConversionEvent::query()->where('stage', 'enquiry')->count())->toBe(2);

    $report = (new MarketingReport(Period::preset('month')))->build();
    $funnel = collect($report['funnel']['longTerm'])->keyBy('stage');
    expect($funnel['enquiry']['count'])->toBe(1)
        ->and(collect($report['types'])->firstWhere('key', 'landlord')['label'])->toBe('Landlord services');
});

it('saves the landlord settings, and checks the certificate link', function () {
    $this->actingAs($this->owner)
        ->put(route('admin.settings.update'), ['agency_cmp_url' => 'not a link'])
        ->assertSessionHasErrors(['agency_cmp_url' => 'Paste the full link to the certificate, starting with https://']);

    $this->actingAs($this->owner)
        ->put(route('admin.settings.update'), [
            'agency_enabled' => true,
            'agency_fees' => 'Finding a tenant: £1,200 including VAT',
            'agency_redress' => 'Property Redress Scheme, member number P0000',
        ])->assertSessionHasNoErrors();

    expect(setting('agency_fees'))->toBe('Finding a tenant: £1,200 including VAT')
        ->and(setting('agency_redress'))->toBe('Property Redress Scheme, member number P0000');
    $this->get(route('landlords'))->assertInertia(fn ($page) => $page->where('open', true));
});

it('opens the agent guide and each of its topics', function () {
    $this->actingAs($this->owner)
        ->get(route('admin.agent-guide'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/Guide/Index', false)
            ->where('book.title', 'Agent guide')
            ->where('topics.0.key', 'before-you-start')
            ->where('topics.0.url', route('admin.agent-guide.show', 'before-you-start')));

    foreach (array_keys(AgentGuide::TOPICS) as $key) {
        $this->actingAs($this->owner)
            ->get(route('admin.agent-guide.show', $key))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('admin/Guide/Show', false)
                ->where('topic.key', $key)
                ->where('book.url', route('admin.agent-guide'))
                ->where('checked', AgentGuide::CHECKED));
    }

    $this->actingAs($this->owner)->get(route('admin.agent-guide.show', 'no-such-topic'))->assertNotFound();

    // The landlord guide still links within itself.
    $this->actingAs($this->owner)
        ->get(route('admin.guide.show', 'lodgers'))
        ->assertInertia(fn ($page) => $page->where('book.title', 'Landlord guide')
            ->where('related.0.url', route('admin.guide.show', 'renters-rights-act')));
});
