<?php

/*
 * Map screens (decision GIS-A: Leaflet, not Google Maps). The tile server
 * is swapped here without code changes: tile.openstreetmap.org is for
 * development and demos only (its usage policy forbids heavy or commercial
 * traffic), production uses a commercial provider or its own tile server.
 */
return [
    'tiles' => [
        'url' => env('MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'attribution' => env('MAP_TILE_ATTRIBUTION', '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'),
        'max_zoom' => (int) env('MAP_TILE_MAX_ZOOM', 19),
    ],

    // Shown when the tenant has no asset yet: the middle of Indonesia.
    'default_center' => [-2.5, 118.0],
    'default_zoom' => 5,
];
