export interface EventLocation {
    city: string;
    region: string;
    country: string;
    label: string;
    timezone: string;
}

export interface EventResource {
    id: string;
    title: string;
    description: string;
    type: string;
    status: string;
    images: string[];
    latitude: number | null;
    longitude: number | null;
    location: EventLocation | null;
    venue: string | null;
    price: number | string | null;
    currency: string;
    starts_at_utc: string | null;
    ends_at_utc: string | null;
    timezone: string;
    starts_at_local: string | null;
    starts_at_local_short: string | null;
    timezone_abbr: string | null;
}

export interface CityOption {
    slug: string;
    label: string;
    country: string;
}

export interface EventFilters {
    status: string | null;
    type: string | null;
    city: string | null;
    from: string | null;
    to: string | null;
}

export interface EventDataResponse {
    data: EventResource[];
    current_page: number;
    last_page: number;
    total: number;
    stats: { ms: number; bytes: number };
}
