<?php

function splitCityProvince(string $kotaAsal): array {
    $parts = explode(',', $kotaAsal, 2);
    return [
        'city'     => trim($parts[0] ?? ''),
        'province' => trim($parts[1] ?? ''),
    ];
}
