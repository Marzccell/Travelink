<?php
declare(strict_types=1);

function destinationIslands(): array
{
    static $islands;
    return $islands ??= json_decode(file_get_contents(__DIR__ . '/destinations.json'), true, 512, JSON_THROW_ON_ERROR);
}

function cityDestinations(): array
{
    static $cities = [];
    if (!$cities) {
        foreach (destinationIslands() as $island) {
            foreach ($island['provinces'] as $province) {
                foreach ($province['cities'] as $city) {
                    $cities[$city] = ['pulau' => $island['id'], 'provinsi' => $province['name']];
                }
            }
        }
    }
    return $cities;
}
