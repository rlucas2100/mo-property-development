<?php

namespace App\Support;

/**
 * Every list of choices in one place, in plain English. The admin receives
 * these through Inertia (see HandleInertiaRequests), so labels never drift
 * between the server and the screens.
 */
final class Catalog
{
    public const PROPERTY_TYPES = [
        'flat' => 'Flat',
        'maisonette' => 'Maisonette',
        'house' => 'House',
        'cottage' => 'Cottage',
        'studio' => 'Studio',
    ];

    public const LET_TYPES = [
        'rooms' => 'Rooms to rent',
        'whole' => 'Whole home',
        'short_stay' => 'Short stays',
    ];

    /** A whole home that also takes short stays (let_type "whole" with the flexible flag). */
    public const FLEXIBLE = 'Monthly or short stays';

    /** How a home is let, as the admin chooses it: the three kinds, with a whole home split in two. */
    public const LET_CHOICES = [
        'rooms' => 'Rooms to rent, room by room',
        'whole' => 'Whole home, by the month',
        'flexible' => 'Whole home, by the month or for short stays',
        'short_stay' => 'Short stays only',
    ];

    public const FURNISHED = [
        'furnished' => 'Furnished',
        'part' => 'Part furnished',
        'unfurnished' => 'Unfurnished',
    ];

    public const AVAILABILITY = [
        'available' => 'Available',
        'reserved' => 'Reserved',
        'coming_soon' => 'Coming soon',
        'let' => 'Let',
        'unavailable' => 'Not available',
    ];

    public const ROOM_TYPES = [
        'single' => 'Single room',
        'double' => 'Double room',
        'ensuite' => 'Double room with en suite',
        'studio' => 'Studio',
    ];

    public const PLACEHOLDER_ART = [
        'block' => 'Flats in a block',
        'mansion' => 'Mansion block',
        'riverside' => 'Flats by the river',
        'semi' => 'Semi-detached house',
        'cottage' => 'Country cottage',
        'terrace' => 'Terraced house',
    ];

    public const PLACE_CATEGORIES = [
        'transport' => 'Transport',
        'park' => 'Parks and green spaces',
        'shopping' => 'Shops and markets',
        'food' => 'Cafés, pubs and restaurants',
        'landmark' => 'Landmarks',
        'culture' => 'Arts and culture',
        'health' => 'Health',
        'sport' => 'Sport and fitness',
        'education' => 'Schools and colleges',
    ];

    public const ISSUE_KINDS = [
        'repair' => 'Repair',
        'complaint' => 'Complaint',
    ];

    public const REPAIR_CATEGORIES = [
        'plumbing' => 'Leaks, taps and toilets',
        'heating' => 'Heating and hot water',
        'electrics' => 'Electrics and lights',
        'damp' => 'Damp and mould',
        'appliances' => 'Cooker, fridge or washing machine',
        'doors_windows' => 'Doors, windows and locks',
        'structure' => 'Roof, walls and ceilings',
        'pests' => 'Mice, insects or other pests',
        'outside' => 'Garden, bins and outside',
        'furniture' => 'Furniture',
        'internet' => 'Internet and TV',
        'other' => 'Something else',
    ];

    public const COMPLAINT_CATEGORIES = [
        'noise' => 'Noise and neighbours',
        'sharers' => 'Housemates',
        'cleanliness' => 'Cleaning and shared areas',
        'money' => 'Rent, deposit and money',
        'service' => 'How something was handled',
        'safety' => 'Safety and security',
        'other' => 'Something else',
    ];

    /** Hours to respond: the defaults; Admin > Settings can change them. */
    public const PRIORITIES = [
        'emergency' => ['label' => 'Emergency', 'hint' => 'Danger or no heating, water or power: make safe within 24 hours'],
        'urgent' => ['label' => 'Urgent', 'hint' => 'Affects daily life: within 3 days'],
        'routine' => ['label' => 'Routine', 'hint' => 'Within 2 weeks'],
        'low' => ['label' => 'Low', 'hint' => 'When convenient: within 4 weeks'],
    ];

    public const ISSUE_STATUSES = [
        'new' => 'New',
        'acknowledged' => 'Seen, tenant told',
        'scheduled' => 'Booked in',
        'in_progress' => 'Being fixed',
        'waiting' => 'Waiting for parts or access',
        'resolved' => 'Fixed',
        'closed' => 'Closed',
    ];

    public const OPEN_ISSUE_STATUSES = ['new', 'acknowledged', 'scheduled', 'in_progress', 'waiting'];

    public const ISSUE_SOURCES = [
        'website' => 'Website form',
        'tenant_link' => "Tenant's private link",
        'text' => 'Text or WhatsApp',
        'email' => 'Email',
        'phone' => 'Phone call',
        'visit' => 'In person',
        'admin' => 'Added in the admin',
    ];

    public const MESSAGE_CHANNELS = [
        'sms' => 'Text message',
        'whatsapp' => 'WhatsApp',
        'email' => 'Email',
        'phone' => 'Phone call (notes)',
        'letter' => 'Letter',
        'website' => 'Website',
        'tenant_link' => "Tenant's private link",
    ];

    public const MESSAGE_TOPICS = [
        'repair' => 'Repair',
        'money' => 'Money',
        'complaint' => 'Complaint',
        'notice' => 'Moving out or notice',
        'question' => 'Question',
        'other' => 'Other',
    ];

    public const ENQUIRY_TYPES = [
        'rent' => 'Room or home to rent',
        'viewing' => 'Viewing request',
        'short_stay' => 'Short stay',
        'general' => 'General question',
        'landlord' => 'Landlord services',     // from the Landlords page, not the Enquire page
    ];

    /** What a landlord can ask us to do for their home, on the Landlords page. */
    public const AGENCY_SERVICES = [
        'tenant_find' => 'Find a tenant',
        'rent_collection' => 'Find a tenant and collect the rent',
        'full_management' => 'Full management',
        'short_stays' => 'Short stays',
        'not_sure' => 'Not sure yet',
    ];

    /** Whether a landlord's home is let at the moment. */
    public const AGENCY_SITUATIONS = [
        'empty' => 'Empty, or will be soon',
        'let' => 'Let to tenants now',
        'owner' => 'The owner lives there',
    ];

    public const ENQUIRY_STATUSES = [
        'new' => 'New',
        'replied' => 'Replied',
        'viewing' => 'Viewing booked',
        'offered' => 'Offered',
        'closed' => 'Closed',
        'spam' => 'Spam',
    ];

    public const VIEWING_STATUSES = [
        'booked' => 'Booked',
        'done' => 'Done',
        'no_show' => "Didn't come",
        'cancelled' => 'Cancelled',
    ];

    public const BOOKING_PLATFORMS = [
        'airbnb' => 'Airbnb',
        'booking' => 'Booking.com',
        'direct' => 'Direct',
        'other' => 'Other',
    ];

    public const BOOKING_STATUSES = [
        'enquiry' => 'Enquiry',
        'confirmed' => 'Confirmed',
        'cancelled' => 'Cancelled',
        'blocked' => 'Blocked off',
    ];

    public const TENANCY_STATUSES = [
        'upcoming' => 'Starting soon',
        'active' => 'Living there',
        'ending' => 'Notice given',
        'ended' => 'Moved out',
    ];

    public const DEPOSIT_SCHEMES = [
        'dps' => 'Deposit Protection Service (DPS)',
        'tds' => 'Tenancy Deposit Scheme (TDS)',
        'mydeposits' => 'mydeposits',
    ];

    public const PAYMENT_METHODS = [
        'standing_order' => 'Standing order',
        'bank' => 'Bank transfer',
        'cash' => 'Cash',
        'card' => 'Card',
        'stripe' => 'Card (online)',
        'platform' => 'Paid by Airbnb or another site',
        'other' => 'Other',
    ];

    public const CHARGE_KINDS = [
        'rent' => 'Rent',
        'utilities' => 'Bills',
        'damage' => 'Damage',
        'fee' => 'Fee',
        'other' => 'Other',
    ];

    /**
     * Money going out, grouped the way HMRC's property income pages and the
     * Making Tax Digital quarterly updates group them (`mtd`).
     */
    public const EXPENSE_CATEGORIES = [
        'repairs' => ['label' => 'Repairs and maintenance', 'mtd' => 'repairsAndMaintenance'],
        'cleaning' => ['label' => 'Cleaning and gardening', 'mtd' => 'costOfServices'],
        'utilities' => ['label' => 'Gas, electricity, water and broadband', 'mtd' => 'premisesRunningCosts'],
        'council_tax' => ['label' => 'Council tax', 'mtd' => 'premisesRunningCosts'],
        'service_charges' => ['label' => 'Service charges and ground rent', 'mtd' => 'premisesRunningCosts'],
        'insurance' => ['label' => 'Insurance', 'mtd' => 'premisesRunningCosts'],
        'certificates' => ['label' => 'Licences, certificates and safety checks', 'mtd' => 'professionalFees'],
        'professional' => ['label' => 'Accountant, solicitor and agent fees', 'mtd' => 'professionalFees'],
        'platform_fees' => ['label' => 'Airbnb and booking site fees', 'mtd' => 'professionalFees'],
        'replacements' => ['label' => 'Replacing furniture and appliances', 'mtd' => 'other'],
        'advertising' => ['label' => 'Advertising for tenants', 'mtd' => 'other'],
        'travel' => ['label' => 'Travel for the business', 'mtd' => 'travelCosts'],
        'finance' => ['label' => 'Mortgage interest and loan costs', 'mtd' => 'residentialFinancialCost'],
        'other' => ['label' => 'Something else', 'mtd' => 'other'],
    ];

    public const CONTACT_KINDS = [
        'contractor' => 'Tradesperson',
        'council' => 'Council',
        'freeholder' => 'Freeholder or managing agent',
        'insurer' => 'Insurance',
        'utility' => 'Utility company',
        'agent' => 'Letting agent',
        'professional' => 'Accountant or solicitor',
        'other' => 'Other',
    ];

    public const TRADES = [
        'gas' => 'Gas engineer (Gas Safe)',
        'plumber' => 'Plumber',
        'electrician' => 'Electrician',
        'handyman' => 'Handyman',
        'locksmith' => 'Locksmith',
        'cleaner' => 'Cleaner',
        'pest' => 'Pest control',
        'roofer' => 'Roofer',
        'decorator' => 'Decorator',
        'gardener' => 'Gardener',
        'appliances' => 'Appliance repairs',
        'damp' => 'Damp and mould specialist',
    ];

    public const DOCUMENT_CATEGORIES = [
        'agreement' => 'Tenancy agreement',
        'certificate' => 'Certificate',
        'inventory' => 'Inventory or check-in report',
        'id' => 'ID and right to rent',
        'invoice' => 'Invoice or receipt',
        'letter' => 'Letter or notice',
        'photo' => 'Photo',
        'other' => 'Other',
    ];

    /**
     * Certificates and checks. `months` is how long one lasts (null = once, or each tenancy).
     * `why` is the plain-English reason shown next to it; `who` says who can do it.
     */
    public const COMPLIANCE = [
        'gas_safety' => [
            'label' => 'Gas safety certificate',
            'short' => 'Gas safety',
            'months' => 12,
            'who' => 'A Gas Safe registered engineer',
            'why' => 'Every gas appliance, pipe and flue must be checked every 12 months. Give tenants a copy within 28 days, and new tenants before they move in.',
            'needs_gas' => true,
        ],
        'eicr' => [
            'label' => 'Electrical safety report (EICR)',
            'short' => 'Electrics (EICR)',
            'months' => 60,
            'who' => 'A qualified electrician',
            'why' => 'The wiring must be inspected at least every 5 years. Give tenants a copy within 28 days, and fix anything marked C1, C2 or FI within 28 days.',
        ],
        'epc' => [
            'label' => 'Energy certificate (EPC)',
            'short' => 'EPC',
            'months' => 120,
            'who' => 'An accredited energy assessor',
            'why' => 'Lasts 10 years. A home let as a whole must be rated E or better now, and C or better by 1 October 2030. Show the rating in adverts.',
        ],
        'alarms' => [
            'label' => 'Smoke and carbon monoxide alarms checked',
            'short' => 'Smoke and CO alarms',
            'months' => 12,
            'who' => 'You, on the first day of every new tenancy',
            'why' => 'A smoke alarm on every floor, and a CO alarm in any room with a boiler, fire or stove. Test them on move-in day and write the date down.',
        ],
        'hmo_licence' => [
            'label' => 'HMO licence',
            'short' => 'HMO licence',
            'months' => 60,
            'who' => 'Wandsworth Council (through the Regulatory Services Partnership)',
            'why' => 'Needed when 3 or more people from 2 or more households share a kitchen or bathroom. Wandsworth has required this across the borough since 1 July 2025.',
        ],
        'selective_licence' => [
            'label' => 'Selective licence',
            'short' => 'Selective licence',
            'months' => 60,
            'who' => 'Wandsworth Council (through the Regulatory Services Partnership)',
            'why' => 'Some Wandsworth wards need a licence for any rented home, even one household. Check the address on the council\'s licence checker.',
        ],
        'fire_risk' => [
            'label' => 'Fire risk assessment',
            'short' => 'Fire risk',
            'months' => 12,
            'who' => 'You or a fire risk assessor',
            'why' => 'Shared houses (HMOs) and short-stay lets need a written fire risk assessment, kept up to date. Review it every year and when anything changes.',
        ],
        'legionella' => [
            'label' => 'Legionella risk assessment',
            'short' => 'Legionella',
            'months' => 24,
            'who' => 'You or a water hygiene company',
            'why' => 'Check the water system for legionella risk (stored water, unused showers). Write it down and review it every couple of years.',
        ],
        'insurance' => [
            'label' => 'Landlord insurance',
            'short' => 'Insurance',
            'months' => 12,
            'who' => 'Your insurer',
            'why' => 'Not a legal must, but vital. Make sure the policy knows the rooms are let separately, or that the home is used for short stays.',
        ],
        'boiler_service' => [
            'label' => 'Boiler service',
            'short' => 'Boiler service',
            'months' => 12,
            'who' => 'A Gas Safe registered engineer',
            'why' => 'Recommended every year (often done with the gas safety check). Keeps the warranty valid and stops winter breakdowns.',
            'needs_gas' => true,
        ],
        'pat' => [
            'label' => 'Portable appliance test (PAT)',
            'short' => 'PAT test',
            'months' => 24,
            'who' => 'A qualified electrician',
            'why' => 'Recommended for appliances you provide (kettles, toasters, lamps). Some HMO licences ask for it.',
        ],
        'lease_consent' => [
            'label' => 'Freeholder or lease permission',
            'short' => 'Lease permission',
            'months' => null,
            'who' => 'The freeholder (for ex-council flats, usually the council)',
            'why' => 'Leases of former council flats often forbid sharing, HMOs or short stays without written permission. Keep a copy of the permission.',
        ],
    ];

    /** How many days before an expiry it counts as "due soon". */
    public const DUE_SOON_DAYS = 60;

    /** Lists for the admin screens: [{value, label}] plus the richer catalogues. */
    public static function forAdmin(): array
    {
        $options = fn (array $list) => collect($list)->map(fn ($label, $value) => [
            'value' => $value,
            'label' => is_array($label) ? $label['label'] : $label,
        ])->values()->all();

        return [
            'propertyTypes' => $options(self::PROPERTY_TYPES),
            'letTypes' => $options(self::LET_CHOICES),
            'furnished' => $options(self::FURNISHED),
            'availability' => $options(self::AVAILABILITY),
            'roomTypes' => $options(self::ROOM_TYPES),
            'placeholderArt' => $options(self::PLACEHOLDER_ART),
            'placeCategories' => $options(self::PLACE_CATEGORIES),
            'repairCategories' => $options(self::REPAIR_CATEGORIES),
            'complaintCategories' => $options(self::COMPLAINT_CATEGORIES),
            'priorities' => collect(self::PRIORITIES)->map(fn ($p, $value) => ['value' => $value, 'label' => $p['label'], 'hint' => $p['hint']])->values()->all(),
            'issueStatuses' => $options(self::ISSUE_STATUSES),
            'issueSources' => $options(self::ISSUE_SOURCES),
            'messageChannels' => $options(self::MESSAGE_CHANNELS),
            'messageTopics' => $options(self::MESSAGE_TOPICS),
            'enquiryTypes' => $options(self::ENQUIRY_TYPES),
            'enquiryStatuses' => $options(self::ENQUIRY_STATUSES),
            'viewingStatuses' => $options(self::VIEWING_STATUSES),
            'bookingPlatforms' => $options(self::BOOKING_PLATFORMS),
            'bookingStatuses' => $options(self::BOOKING_STATUSES),
            'tenancyStatuses' => $options(self::TENANCY_STATUSES),
            'depositSchemes' => $options(self::DEPOSIT_SCHEMES),
            'paymentMethods' => $options(self::PAYMENT_METHODS),
            'chargeKinds' => $options(self::CHARGE_KINDS),
            'expenseCategories' => $options(self::EXPENSE_CATEGORIES),
            'contactKinds' => $options(self::CONTACT_KINDS),
            'trades' => $options(self::TRADES),
            'documentCategories' => $options(self::DOCUMENT_CATEGORIES),
            'compliance' => collect(self::COMPLIANCE)->map(fn ($c, $value) => ['value' => $value] + $c)->values()->all(),
        ];
    }

    public static function label(array $list, ?string $value): string
    {
        if ($value === null || ! isset($list[$value])) {
            return (string) $value;
        }

        return is_array($list[$value]) ? $list[$value]['label'] : $list[$value];
    }
}
