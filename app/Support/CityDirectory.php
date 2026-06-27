<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * The seeded dataset only carries latitude/longitude, and every event is
 * jittered (±0.5°) around one of a fixed set of well-known city anchors.
 *
 * Rather than hammer an external geocoding API 1.25M times, we resolve a
 * coordinate to the nearest known anchor offline. This is fast, deterministic,
 * requires no network access, and gives us a clean, human-readable location.
 *
 * The same anchors power location filtering: selecting a city filters events
 * whose coordinates fall inside that anchor's jitter box.
 */
class CityDirectory
{
    /** Jitter applied by the seeder around each anchor, in degrees. */
    public const JITTER = 0.5;

    /**
     * [latitude, longitude, city, region, country].
     *
     * @var list<array{0: float, 1: float, 2: string, 3: string, 4: string}>
     */
    private const ANCHORS = [
        // United States
        [40.7128, -74.0060, 'New York', 'NY', 'United States'],
        [34.0522, -118.2437, 'Los Angeles', 'CA', 'United States'],
        [41.8781, -87.6298, 'Chicago', 'IL', 'United States'],
        [29.7604, -95.3698, 'Houston', 'TX', 'United States'],
        [33.4484, -112.0740, 'Phoenix', 'AZ', 'United States'],
        [39.9526, -75.1652, 'Philadelphia', 'PA', 'United States'],
        [29.4241, -98.4936, 'San Antonio', 'TX', 'United States'],
        [32.7157, -117.1611, 'San Diego', 'CA', 'United States'],
        [32.7767, -96.7970, 'Dallas', 'TX', 'United States'],
        [37.3382, -121.8863, 'San Jose', 'CA', 'United States'],
        [30.2672, -97.7431, 'Austin', 'TX', 'United States'],
        [37.7749, -122.4194, 'San Francisco', 'CA', 'United States'],
        [47.6062, -122.3321, 'Seattle', 'WA', 'United States'],
        [39.7392, -104.9903, 'Denver', 'CO', 'United States'],
        [42.3601, -71.0589, 'Boston', 'MA', 'United States'],
        [36.1699, -115.1398, 'Las Vegas', 'NV', 'United States'],
        [25.7617, -80.1918, 'Miami', 'FL', 'United States'],
        [33.7490, -84.3880, 'Atlanta', 'GA', 'United States'],
        [38.9072, -77.0369, 'Washington', 'DC', 'United States'],
        [36.1627, -86.7816, 'Nashville', 'TN', 'United States'],
        [45.5152, -122.6784, 'Portland', 'OR', 'United States'],
        [29.9511, -90.0715, 'New Orleans', 'LA', 'United States'],
        // Canada
        [43.6532, -79.3832, 'Toronto', 'ON', 'Canada'],
        [45.5019, -73.5674, 'Montreal', 'QC', 'Canada'],
        [49.2827, -123.1207, 'Vancouver', 'BC', 'Canada'],
        [51.0447, -114.0719, 'Calgary', 'AB', 'Canada'],
        [45.4215, -75.6972, 'Ottawa', 'ON', 'Canada'],
        [53.5461, -113.4938, 'Edmonton', 'AB', 'Canada'],
        [46.8139, -71.2080, 'Quebec City', 'QC', 'Canada'],
        [49.8951, -97.1384, 'Winnipeg', 'MB', 'Canada'],
        // Mexico
        [19.4326, -99.1332, 'Mexico City', '', 'Mexico'],
        [20.6597, -103.3496, 'Guadalajara', '', 'Mexico'],
        [25.6866, -100.3161, 'Monterrey', '', 'Mexico'],
        [19.0414, -98.2063, 'Puebla', '', 'Mexico'],
        [32.5149, -117.0382, 'Tijuana', '', 'Mexico'],
        [21.1619, -86.8515, 'Cancún', '', 'Mexico'],
        [20.9674, -89.5926, 'Mérida', '', 'Mexico'],
        // Europe
        [51.5074, -0.1278, 'London', '', 'United Kingdom'],
        [48.8566, 2.3522, 'Paris', '', 'France'],
        [52.5200, 13.4050, 'Berlin', '', 'Germany'],
        [40.4168, -3.7038, 'Madrid', '', 'Spain'],
        [41.9028, 12.4964, 'Rome', '', 'Italy'],
        [52.3676, 4.9041, 'Amsterdam', '', 'Netherlands'],
        [41.3851, 2.1734, 'Barcelona', '', 'Spain'],
        [48.1351, 11.5820, 'Munich', '', 'Germany'],
        [45.4642, 9.1900, 'Milan', '', 'Italy'],
        [48.2082, 16.3738, 'Vienna', '', 'Austria'],
        [50.0755, 14.4378, 'Prague', '', 'Czechia'],
        [38.7223, -9.1393, 'Lisbon', '', 'Portugal'],
        [53.3498, -6.2603, 'Dublin', '', 'Ireland'],
        [55.6761, 12.5683, 'Copenhagen', '', 'Denmark'],
        [59.3293, 18.0686, 'Stockholm', '', 'Sweden'],
        [59.9139, 10.7522, 'Oslo', '', 'Norway'],
        [60.1699, 24.9384, 'Helsinki', '', 'Finland'],
        [50.8503, 4.3517, 'Brussels', '', 'Belgium'],
        [47.3769, 8.5417, 'Zurich', '', 'Switzerland'],
        [52.2297, 21.0122, 'Warsaw', '', 'Poland'],
        [47.4979, 19.0402, 'Budapest', '', 'Hungary'],
        [37.9838, 23.7275, 'Athens', '', 'Greece'],
        [45.7640, 4.8357, 'Lyon', '', 'France'],
        [53.5511, 9.9937, 'Hamburg', '', 'Germany'],
        [53.4808, -2.2426, 'Manchester', '', 'United Kingdom'],
        [55.9533, -3.1883, 'Edinburgh', '', 'United Kingdom'],
        [50.1109, 8.6821, 'Frankfurt', '', 'Germany'],
        [50.0647, 19.9450, 'Krakow', '', 'Poland'],
        [41.1579, -8.6291, 'Porto', '', 'Portugal'],
        [40.8518, 14.2681, 'Naples', '', 'Italy'],
        // Global hubs
        [35.6762, 139.6503, 'Tokyo', '', 'Japan'],
        [37.5665, 126.9780, 'Seoul', '', 'South Korea'],
        [1.3521, 103.8198, 'Singapore', '', 'Singapore'],
        [-33.8688, 151.2093, 'Sydney', '', 'Australia'],
        [-37.8136, 144.9631, 'Melbourne', '', 'Australia'],
        [25.2048, 55.2708, 'Dubai', '', 'United Arab Emirates'],
        [-23.5505, -46.6333, 'São Paulo', '', 'Brazil'],
        [-34.6037, -58.3816, 'Buenos Aires', '', 'Argentina'],
    ];

    /**
     * IANA timezone per city, so a global event can be shown in the venue's
     * local time. Anything not listed falls back to UTC.
     *
     * @var array<string, string>
     */
    private const TIMEZONES = [
        'New York' => 'America/New_York', 'Los Angeles' => 'America/Los_Angeles',
        'Chicago' => 'America/Chicago', 'Houston' => 'America/Chicago',
        'Phoenix' => 'America/Phoenix', 'Philadelphia' => 'America/New_York',
        'San Antonio' => 'America/Chicago', 'San Diego' => 'America/Los_Angeles',
        'Dallas' => 'America/Chicago', 'San Jose' => 'America/Los_Angeles',
        'Austin' => 'America/Chicago', 'San Francisco' => 'America/Los_Angeles',
        'Seattle' => 'America/Los_Angeles', 'Denver' => 'America/Denver',
        'Boston' => 'America/New_York', 'Las Vegas' => 'America/Los_Angeles',
        'Miami' => 'America/New_York', 'Atlanta' => 'America/New_York',
        'Washington' => 'America/New_York', 'Nashville' => 'America/Chicago',
        'Portland' => 'America/Los_Angeles', 'New Orleans' => 'America/Chicago',
        'Toronto' => 'America/Toronto', 'Montreal' => 'America/Toronto',
        'Vancouver' => 'America/Vancouver', 'Calgary' => 'America/Edmonton',
        'Ottawa' => 'America/Toronto', 'Edmonton' => 'America/Edmonton',
        'Quebec City' => 'America/Toronto', 'Winnipeg' => 'America/Winnipeg',
        'Mexico City' => 'America/Mexico_City', 'Guadalajara' => 'America/Mexico_City',
        'Monterrey' => 'America/Monterrey', 'Puebla' => 'America/Mexico_City',
        'Tijuana' => 'America/Tijuana', 'Cancún' => 'America/Cancun',
        'Mérida' => 'America/Merida', 'London' => 'Europe/London',
        'Paris' => 'Europe/Paris', 'Berlin' => 'Europe/Berlin',
        'Madrid' => 'Europe/Madrid', 'Rome' => 'Europe/Rome',
        'Amsterdam' => 'Europe/Amsterdam', 'Barcelona' => 'Europe/Madrid',
        'Munich' => 'Europe/Berlin', 'Milan' => 'Europe/Rome',
        'Vienna' => 'Europe/Vienna', 'Prague' => 'Europe/Prague',
        'Lisbon' => 'Europe/Lisbon', 'Dublin' => 'Europe/Dublin',
        'Copenhagen' => 'Europe/Copenhagen', 'Stockholm' => 'Europe/Stockholm',
        'Oslo' => 'Europe/Oslo', 'Helsinki' => 'Europe/Helsinki',
        'Brussels' => 'Europe/Brussels', 'Zurich' => 'Europe/Zurich',
        'Warsaw' => 'Europe/Warsaw', 'Budapest' => 'Europe/Budapest',
        'Athens' => 'Europe/Athens', 'Lyon' => 'Europe/Paris',
        'Hamburg' => 'Europe/Berlin', 'Manchester' => 'Europe/London',
        'Edinburgh' => 'Europe/London', 'Frankfurt' => 'Europe/Berlin',
        'Krakow' => 'Europe/Warsaw', 'Porto' => 'Europe/Lisbon',
        'Naples' => 'Europe/Rome', 'Tokyo' => 'Asia/Tokyo',
        'Seoul' => 'Asia/Seoul', 'Singapore' => 'Asia/Singapore',
        'Sydney' => 'Australia/Sydney', 'Melbourne' => 'Australia/Melbourne',
        'Dubai' => 'Asia/Dubai', 'São Paulo' => 'America/Sao_Paulo',
        'Buenos Aires' => 'America/Argentina/Buenos_Aires',
    ];

    /**
     * Resolve a coordinate to its nearest known city anchor.
     *
     * @return array{city: string, region: string, country: string, label: string, timezone: string}|null
     */
    public static function resolve(?float $latitude, ?float $longitude): ?array
    {
        if ($latitude === null || $longitude === null) {
            return null;
        }

        $best = null;
        $bestDistance = INF;

        foreach (self::ANCHORS as $anchor) {
            // Squared euclidean distance is enough for nearest-anchor ranking.
            $distance = ($anchor[0] - $latitude) ** 2 + ($anchor[1] - $longitude) ** 2;
            if ($distance < $bestDistance) {
                $bestDistance = $distance;
                $best = $anchor;
            }
        }

        if ($best === null) {
            return null;
        }

        $city = (string) $best[2];

        return [
            'city' => $city,
            'region' => $best[3],
            'country' => $best[4],
            'label' => self::label($city, $best[3], $best[4]),
            'timezone' => self::timezoneFor($city),
        ];
    }

    /**
     * The bounding box for a city, used to filter events by location. Returns
     * null if the slug doesn't match a known city.
     *
     * @return array{0: float, 1: float, 2: float, 3: float}|null [minLat, maxLat, minLng, maxLng]
     */
    public static function boundingBox(string $citySlug): ?array
    {
        foreach (self::ANCHORS as $anchor) {
            if (Str::slug($anchor[2]) === $citySlug) {
                return [
                    $anchor[0] - self::JITTER,
                    $anchor[0] + self::JITTER,
                    $anchor[1] - self::JITTER,
                    $anchor[1] + self::JITTER,
                ];
            }
        }

        return null;
    }

    /**
     * The list of cities for the filter UI, grouped and sorted by country.
     *
     * @return list<array{slug: string, label: string, country: string}>
     */
    public static function options(): array
    {
        $options = array_map(fn ($anchor) => [
            'slug' => Str::slug($anchor[2]),
            'label' => $anchor[2],
            'country' => $anchor[4],
        ], self::ANCHORS);

        usort($options, fn ($a, $b) => [$a['country'], $a['label']] <=> [$b['country'], $b['label']]);

        return $options;
    }

    private static function label(string $city, string $region, string $country): string
    {
        return $region !== ''
            ? "{$city}, {$region}, {$country}"
            : "{$city}, {$country}";
    }

    /** Defaults to UTC for any city without an explicit timezone mapping. */
    private static function timezoneFor(string $city): string
    {
        return self::timezones()[$city] ?? 'UTC';
    }

    /** @return array<string, string> */
    private static function timezones(): array
    {
        return self::TIMEZONES;
    }
}
