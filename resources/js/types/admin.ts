/* Shapes the admin pages share. They mirror the arrays the Laravel controllers send. */
import type { Option } from './app';

export type HomeOption = {
    id: number;
    name: string;
    letType: string;
    rooms: { id: number; name: string }[];
};

export type TenantOption = {
    id: number;
    name: string;
    place: string | null;
    propertyId: number | null;
    current: boolean;
};

export type TenancyOption = {
    id: number;
    label: string;
    tenantName: string | null;
    tenantId: number;
    propertyId: number;
    roomId: number | null;
    status: string;
};

export type ContactOption = {
    id: number;
    name: string;
    trade: string | null;
    phone: string | null;
};

export type UserOption = { id: number; name: string };

export type HintedOption = {
    value: string;
    label: string;
    hint?: string | null;
};

export type MessageRow = {
    id: number;
    from: string;
    tenant: string | null;
    property: string | null;
    channel: string;
    channelLabel: string;
    receivedAt: string;
    topic: string | null;
    topicLabel: string | null;
    urgency: 'high' | 'normal' | 'low';
    status: 'new' | 'done' | 'archived';
    short: string;
    points: string[];
    hazards: string[];
    words: number;
    source: 'local' | 'claude';
    issue: { reference: string; url: string } | null;
    url: string;
};

/** What the short-version maker found in a message or report. */
export type Signals = {
    money?: { pence: number; label: string }[];
    dates?: string[];
    hazards?: string[];
    topics?: string[];
    category?: string | null;
    complaint_category?: string | null;
    tone?: 'calm' | 'worried' | 'upset' | 'happy';
    sender?: string | null;
    priority?: string;
    hints?: { key: string; text: string }[];
    replies?: { label: string; text: string }[];
};

export type Summary = {
    points: string[];
    ask: string | null;
    source: 'local' | 'claude';
    words: number;
    short_words: number;
    already_short: boolean;
    made_at?: string;
    signals?: Signals;
};

/** The hazard words the server can spot, in plain English. */
export const HAZARD_LABELS: Record<string, string> = {
    gas: 'Gas or carbon monoxide',
    fire: 'Fire or smoke',
    electric: 'Electrics or power',
    water: 'Water leak or flood',
    heating: 'Heating or hot water',
    security: 'Locks or break-in',
    damp: 'Damp or mould',
    structure: 'Ceiling, walls or roof',
    alarm: 'Smoke or CO alarm',
    pests: 'Pests',
    vulnerable: 'Child, pregnancy, illness or disability mentioned',
};

export type IssueRow = {
    id: number;
    reference: string;
    kind: 'repair' | 'complaint';
    title: string;
    categoryLabel: string;
    priority: 'emergency' | 'urgent' | 'routine' | 'low';
    priorityLabel: string;
    status: string;
    statusLabel: string;
    open: boolean;
    overdue: boolean;
    hazard: boolean;
    property: string | null;
    room: string | null;
    contactName: string | null;
    reportedAt: string;
    respondBy: string | null;
    scheduledFor: string | null;
    short: string | null;
    url: string;
};

/* A certificate or safety check for one home, as the certificates board sends it. */
export type ComplianceRow = {
    id: number | null;
    type: string;
    label: string;
    short: string;
    required: boolean;
    state: 'ok' | 'due_soon' | 'overdue' | 'missing' | 'not_needed';
    done_on: string | null;
    expires_on: string | null;
    reference: string | null;
    notes: string | null;
    not_needed: boolean;
    property_id: number;
    documents?: { id: number; title: string; url: string }[];
};

export const COMPLIANCE_STATES: Record<
    ComplianceRow['state'],
    { label: string; tone: 'good' | 'warn' | 'bad' | 'neutral' }
> = {
    ok: { label: 'Up to date', tone: 'good' },
    due_soon: { label: 'Due soon', tone: 'warn' },
    overdue: { label: 'Out of date', tone: 'bad' },
    missing: { label: 'Not recorded', tone: 'bad' },
    not_needed: { label: 'Not needed', tone: 'neutral' },
};

/* A home, as its edit page receives it. Money is in pounds, as typed. */
export type HomeDetail = {
    id: number;
    slug: string;
    area_id: number | null;
    name: string;
    headline: string | null;
    summary: string | null;
    description: string | null;
    property_type: string;
    building: string | null;
    let_type: 'rooms' | 'whole' | 'short_stay';
    /* A whole home that also takes short stays. */
    flexible: boolean;
    bedrooms: number;
    bathrooms: number;
    receptions: number;
    floor_area_sqm: number | null;
    floor_level: string | null;
    has_lift: boolean;
    outdoor_space: string | null;
    furnished: string;
    bills_included: boolean;
    bills_note: string | null;
    council: string | null;
    council_tax_band: string | null;
    epc_rating: string | null;
    has_gas: boolean;
    min_nights: number | null;
    max_guests: number | null;
    availability: string;
    address_line_1: string | null;
    address_line_2: string | null;
    town: string | null;
    postcode: string | null;
    lat: number | null;
    lng: number | null;
    location_label: string | null;
    public_lat: number | null;
    public_lng: number | null;
    virtual_tour_url: string | null;
    video_url: string | null;
    features: string[] | null;
    house_rules: string[] | null;
    ical_url: string | null;
    listing_url: string | null;
    placeholder_art: string;
    status: 'draft' | 'published' | 'archived';
    is_featured: boolean;
    sort_order: number;
    private_notes: string | null;
    rent_pcm: string | null;
    nightly_from: string | null;
    available_from: string | null;
    ical_synced_at: string | null;
    publicUrl: string;
    availabilityFeedUrl: string;
    shortLets: {
        applies: boolean;
        nights: number;
        limit: number;
        left: number;
        level: 'none' | 'fine' | 'close' | 'over';
    } | null;
    /* Rooms kept from when it was let room by room, hidden while it's let as a whole. */
    hiddenRooms: number;
    isSample: boolean;
};

export type HomeOptions = {
    propertyTypes: Option[];
    letTypes: Option[];
    furnished: Option[];
    availability: Option[];
    roomTypes: Option[];
    placeholderArt: Option[];
    compliance: {
        value: string;
        label: string;
        short: string;
        months: number | null;
        who?: string | null;
    }[];
};

export type AreaOption = { id: number; name: string; region: string };
