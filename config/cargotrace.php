<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Global Delay Threshold & Severity Configuration
    |--------------------------------------------------------------------------
    | Delay rules are deterministic and configurable via environment variables
    | or database settings managed by an Administrator.
    */
    'delay_threshold_hours' => (float) env('CARGOTRACE_DELAY_THRESHOLD_HOURS', 0),

    'severity_bands' => [
        'low_max_hours' => (float) env('CARGOTRACE_DELAY_LOW_MAX_HOURS', 6),
        'medium_max_hours' => (float) env('CARGOTRACE_DELAY_MEDIUM_MAX_HOURS', 24),
    ],

    /*
    |--------------------------------------------------------------------------
    | Shipment Lifecycle State Machine
    |--------------------------------------------------------------------------
    | Terminal statuses (DELIVERED, CANCELLED) cannot transition back to earlier
    | states through standard tracking events.
    */
    'statuses' => [
        'CREATED',
        'BOOKED',
        'PICKED_UP',
        'IN_TRANSIT',
        'CUSTOMS',
        'OUT_FOR_DELIVERY',
        'DELIVERED',
        'CANCELLED',
    ],

    'terminal_statuses' => [
        'DELIVERED',
        'CANCELLED',
    ],

    'transitions' => [
        'CREATED' => ['BOOKED', 'CANCELLED'],
        'BOOKED' => ['PICKED_UP', 'IN_TRANSIT', 'CANCELLED'],
        'PICKED_UP' => ['IN_TRANSIT', 'CUSTOMS', 'CANCELLED'],
        'IN_TRANSIT' => ['CUSTOMS', 'OUT_FOR_DELIVERY', 'DELIVERED'],
        'CUSTOMS' => ['IN_TRANSIT', 'OUT_FOR_DELIVERY', 'DELIVERED'],
        'OUT_FOR_DELIVERY' => ['DELIVERED'],
        'DELIVERED' => [],
        'CANCELLED' => [],
    ],

    'exception_types' => [
        'CUSTOMS_HOLD',
        'WEATHER_DELAY',
        'PORT_CONGESTION',
        'DAMAGED',
        'MISROUTED',
        'DOCUMENTATION_ISSUE',
    ],

    'exception_severities' => [
        'LOW',
        'MEDIUM',
        'HIGH',
        'CRITICAL',
    ],

    'exception_statuses' => [
        'OPEN',
        'INVESTIGATING',
        'RESOLVED',
    ],

    'continents' => [
        'Asia',
        'Europe',
        'North America',
        'South America',
        'Africa',
        'Middle East',
        'Oceania',
    ],

    'external' => [
        'weather_url' => env('CARGOTRACE_WEATHER_URL', 'https://api.open-meteo.com/v1/forecast'),
        'geocode_url' => env('CARGOTRACE_GEOCODE_URL', 'https://nominatim.openstreetmap.org/search'),
        'openweather_api_key' => env('OPENWEATHER_API_KEY'),
        'http_timeout' => (int) env('CARGOTRACE_HTTP_TIMEOUT', 6),
        'user_agent' => env('CARGOTRACE_HTTP_USER_AGENT', 'CargoTrace-Global-Platform/1.0'),
    ],
];
