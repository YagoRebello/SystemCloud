<?php

return [
    'osrm_base_url' => env('OSRM_BASE_URL', 'https://router.project-osrm.org'),
    'osrm_timeout' => (int) env('OSRM_TIMEOUT', 12),
    'default_radius_km' => (float) env('DEFAULT_RADIUS_KM', 5),
    'name_match_threshold' => 82,
    'geocode_user_agent' => env('GEOCODE_USER_AGENT', 'SystemCloud/1.0 (local dev)'),
    'geocode_delay_microseconds' => (int) env('GEOCODE_DELAY_MICROSECONDS', 1_050_000),
    'kml_enabled' => (bool) env('KML_ENABLED', false),
];
