/* Shapes the Laravel side sends to every page, and the common pieces of the site. */

export type SiteInfo = {
    brand: string;
    tagline: string | null;
    contactName: string | null;
    phone: string | null;
    whatsapp: string | null;
    email: string | null;
    hours: string | null;
    emergency: string | null;
    home: string;
    noindex: boolean;
    agency: boolean;
    year: number;
};

export type SharedAnalytics = {
    enabled: boolean;
    banner: boolean;
    consent: { analytics: boolean } | null;
    track: boolean;
    collectUrl: string | null;
    consentUrl: string | null;
    cookiesUrl: string | null;
};

export type ReadingSettings = {
    font: 'lexend' | 'atkinson' | 'system';
    size: 'normal' | 'large' | 'larger' | 'largest';
    spacing: 'normal' | 'wide';
    tint: boolean;
    motion: 'auto' | 'reduce';
    voice: string | null;
    rate: number;
    summaries_first: boolean;
};

export type SharedUser = {
    id: number;
    name: string;
    firstName: string;
    email: string;
    phone: string | null;
    roles: string[];
    can: string[];
    two_factor_enabled: boolean;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
};

export type Badges = {
    messages: number;
    issues: number;
    enquiries: number;
    tasks: number;
};

export type Option<T extends string | number = string> = {
    value: T;
    label: string;
};

export type Image = {
    id: number;
    src: string;
    srcset: string;
    sizes: string;
    width: number | null;
    height: number | null;
    colour: string | null;
    alt: string;
    caption: string | null;
};

export type ArtKind =
    | 'block'
    | 'mansion'
    | 'riverside'
    | 'semi'
    | 'cottage'
    | 'terrace'
    | 'shopfront';

export type Availability = {
    state: 'available' | 'soon' | 'let' | 'stay';
    label: string;
};

export type PropertyCard = {
    id: number;
    slug: string;
    name: string;
    headline: string | null;
    summary: string | null;
    url: string;
    region: 'london' | 'surrey' | null;
    area: { name: string; url: string } | null;
    letType: 'rooms' | 'whole' | 'short_stay';
    letTypeLabel: string;
    /* A whole home that can also be booked for short stays. */
    flexible: boolean;
    /* Short stays can be booked now (not while it's let by the month). */
    shortStays: boolean;
    /* The nightly price of a flexible home, like "£220". */
    nightly: { amount: number; label: string } | null;
    propertyType: string;
    bedrooms: number | null;
    bathrooms: number | null;
    maxGuests: number | null;
    price: { amount: number; label: string; per: string } | null;
    availability: Availability;
    billsIncluded: boolean;
    locationLabel: string | null;
    features: string[];
    image: Image | null;
    art: ArtKind | null;
    lat: number | null;
    lng: number | null;
};

export type RoomCard = {
    id: number;
    slug: string;
    name: string;
    url: string;
    type: string;
    size: number | null;
    floor: string | null;
    description: string | null;
    features: string[];
    rent: number;
    rentLabel: string;
    billsIncluded: boolean;
    availability: Availability;
    availableFrom: string | null;
    deposit: number | null;
    holdingDeposit: number | null;
    image: Image | null;
    photos: Image[];
};

export type MapLinks = {
    google: string;
    directions: string;
    apple: string;
    osm: string;
    coords: string;
    dms: string;
};

export type Place = {
    id: number;
    name: string;
    category: string;
    categoryLabel: string;
    detail: string | null;
    lat: number;
    lng: number;
    url: string | null;
    highlight: boolean;
    metres: number | null;
    distance: string | null;
    walk: number | null;
    links: MapLinks;
};

export type AreaSummary = {
    id: number;
    slug: string;
    name: string;
    region: 'london' | 'surrey';
    tagline: string | null;
    intro: string | null;
    url: string;
    hero: string | null;
    lat: number | null;
    lng: number | null;
    zoom: number | null;
};

export type MapInfo = {
    lat: number;
    lng: number;
    label: string;
    links: MapLinks;
};

export type Paginated<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    per_page: number;
};
