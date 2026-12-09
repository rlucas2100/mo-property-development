/*
 * The statistics page's data, as App\Services\Analytics\Dashboard builds it.
 * Money is in pence, times are in seconds unless the name says otherwise.
 */

export type CardFormat =
    | 'number'
    | 'decimal'
    | 'money'
    | 'percent'
    | 'hours'
    | 'days'
    | 'duration';

export type AnalyticsCard = {
    key: string;
    label: string;
    value: number | null;
    previous: number | null;
    change: number | null;
    format: CardFormat;
    hint: string | null;
    /** Whether the change is good news. Null when there's no change or it doesn't matter. */
    good: boolean | null;
};

/** One row of a "share of visits" list: sources, devices, countries. */
export type ShareRow = {
    key: string;
    label: string;
    visits: number;
    views: number;
    share: number;
    group?: string;
};

export type VisitorData = {
    cards: AnalyticsCard[];
    series: {
        labels: string[];
        long: string[];
        views: number[];
        visits: number[];
        previousVisits: number[];
        unit: string;
    };
    pages: {
        path: string;
        label: string;
        views: number;
        visitors: number;
        avgSeconds: number | null;
    }[];
    leastPages: { path: string; label: string; kind: string; views: number }[];
    landing: ShareRow[];
    channels: ShareRow[];
    referrers: ShareRow[];
    devices: ShareRow[];
    systems: ShareRow[];
    browsers: ShareRow[];
    countries: ShareRow[];
    regions: ShareRow[];
    cities: {
        key: string;
        label: string;
        visits: number;
        lat: number | null;
        lng: number | null;
    }[];
    heatmap: {
        days: string[];
        hours: string[];
        values: number[][];
        max: number;
    };
    weekdays: { day: number; label: string; average: number; visits: number }[];
    peak: { hour: number | null; hourLabel: string | null; day: string | null };
    engagement: { perVisit: number | null; perPage: number | null };
    consent: { answers: number; yes: number; rate: number | null };
    geoip: boolean;
    scopeNote: string | null;
};

export type HomeMarketing = {
    id: number;
    name: string;
    area: string | null;
    region: string | null;
    letType: string;
    /* A whole home that also takes short stays. */
    flexible: boolean;
    letTypeLabel: string;
    price: string | null;
    published: boolean;
    onMarket: boolean;
    roomsOnMarket: number;
    views: number;
    visitors: number;
    change: number | null;
    gallery: number;
    map: number;
    tours: number;
    enquiryStarts: number;
    avgSeconds: number | null;
    enquiries: number;
    viewings: number;
    viewingsDone: number;
    tenancies: number;
    bookings: number;
    conversion: number | null;
    url: string;
};

export type RoomMarketing = {
    id: number;
    propertyId: number;
    name: string;
    home: string;
    rent: number | null;
    rentLabel: string | null;
    availability: string | null;
    onMarket: boolean;
    views: number;
    visitors: number;
    change: number | null;
    gallery: number;
    enquiries: number;
    viewings: number;
    tenancies: number;
    conversion: number | null;
};

export type FunnelStep = {
    stage: string;
    label: string;
    count: number;
    rate: number | null;
};

export type MarketingData = {
    homes: HomeMarketing[];
    rooms: RoomMarketing[];
    engagement: {
        views: number;
        gallery: number;
        map: number;
        tours: number;
        enquiryStarts: number;
        galleryRate: number | null;
        mapRate: number | null;
    };
    locations: {
        areas: {
            label: string;
            region: string | null;
            homes: number;
            views: number;
            enquiries: number;
        }[];
        regions: {
            label: string;
            homes: number;
            views: number;
            enquiries: number;
        }[];
    };
    prices: {
        label: string;
        listings: number;
        views: number;
        enquiries: number;
    }[];
    funnel: {
        longTerm: FunnelStep[];
        shortStay: FunnelStep[];
        enquiryToViewing: number | null;
        viewingToTenancy: number | null;
    };
    sources: { key: string; label: string; count: number; share: number }[];
    types: { key: string; label: string; count: number }[];
    trend: {
        labels: string[];
        long: string[];
        enquiries: number[];
        viewings: number[];
        tenancies: number[];
        bookings: number[];
    };
    underperforming: {
        name: string;
        kind: string;
        views: number;
        enquiries: number;
        reason: string;
        tip: string;
        url: string | null;
    }[];
};

export type FinanceData = {
    cards: AnalyticsCard[];
    months: {
        key: string;
        label: string;
        long: string;
        rent: number;
        stays: number;
        costs: number;
        upkeep: number;
        net: number;
        rentDue: number;
        collected: number | null;
    }[];
    years: {
        label: string;
        rent: number;
        stays: number;
        costs: number;
        net: number;
    }[];
    arrears: {
        total: number;
        count: number;
        list: {
            name: string;
            place: string;
            balance: number;
            balanceLabel: string;
            daysOverdue: number | null;
            url: string;
        }[];
    };
    collection: { due: number; paid: number; rate: number | null };
    categories: { key: string; label: string; amount: number; share: number }[];
    byHome: {
        id: number;
        name: string;
        income: number;
        costs: number;
        net: number;
        occupancy: number | null;
    }[];
    occupancy: {
        rate: number | null;
        vacancy: number | null;
        lostRent: number;
        units: {
            name: string;
            homeId: number;
            occupiedDays: number;
            emptyDays: number;
            rate: number | null;
            lostRent: number;
        }[];
        homes: { id: number; rate: number | null }[];
        nights: {
            booked: number;
            available: number;
            rate: number | null;
            nightly: number | null;
        };
    };
    forecast: {
        months: {
            label: string;
            long: string;
            rent: number;
            stays: number;
            possible: number;
        }[];
        expected: number;
        possible: number;
    };
    lets: {
        long: {
            label: string;
            income: number;
            units: number;
            occupancy: number | null;
            perUnitMonth: number | null;
        };
        short: {
            label: string;
            income: number;
            units: number;
            occupancy: number | null;
            perUnitMonth: number | null;
            nightly: number | null;
        };
    };
};

export type MaintenanceData = {
    cards: AnalyticsCard[];
    kinds: {
        key: string;
        label: string;
        reported: number;
        fixed: number;
        open: number;
    }[];
    priorities: {
        key: string;
        label: string;
        /** Hours. */
        target: number;
        reported: number;
        /** Average hours to reply. */
        response: number | null;
        /** Average days to fix. */
        fix: number | null;
        onTime: number | null;
    }[];
    categories: {
        key: string;
        kind: string;
        label: string;
        count: number;
        cost: number | null;
    }[];
    trend: {
        labels: string[];
        long: string[];
        reported: number[];
        fixed: number[];
    };
    contractors: {
        id: number;
        name: string;
        trade: string | null;
        jobs: number;
        finished: number;
        fixDays: number | null;
        onTime: number | null;
        spend: number | null;
        url: string | null;
    }[];
    /** Null for people who can't see money. */
    costs: {
        labels: string[];
        long: string[];
        years: string[];
        homes: {
            id: number;
            name: string;
            months: number[];
            years: Record<string, number>;
            total: number;
        }[];
        byCategory: { label: string; amount: number }[];
    } | null;
    oldest: {
        title: string;
        home: string | null;
        priority: string;
        days: number;
        late: boolean;
        url: string;
    }[];
};

export type Insight = {
    tone: 'good' | 'attention' | 'neutral';
    /** Which part it's about: visitors, marketing, finance or maintenance. */
    section: string;
    text: string;
};

export type AnalyticsData = {
    visitors: VisitorData;
    marketing: MarketingData;
    finance: FinanceData | null;
    maintenance: MaintenanceData;
    insights: Insight[];
    generatedAt: string;
};

export type AnalyticsFilters = {
    range: string;
    from: string;
    to: string;
    label: string;
    long: string;
    days: number;
    unit: string;
    comparedWith: string;
    property: number | null;
    sample: boolean;
};
