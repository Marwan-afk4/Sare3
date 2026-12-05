<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeolinkService
{
    /**
     * Road distance for one origin and one destination.
     *
     * @return array{km: float, minutes: float}|null
     */
    public function pairDistance(float $fromLat, float $fromLng, float $toLat, float $toLng): ?array
    {
        $route = $this->drivingRoute($fromLat, $fromLng, $toLat, $toLng);
        if ($route === null) {
            return null;
        }

        return [
            'km' => round($route['distance_meters'] / 1000, 2),
            'minutes' => round($route['duration_seconds'] / 60, 2),
        ];
    }

    /**
     * Driving time from each origin to one destination, in the same order.
     *
     * @param  array<int, array{0: float|int|string, 1: float|int|string}>  $origins
     * @return array<int, array{ok: bool, duration_seconds: int, distance_meters: int, distance_text: string}>|null
     */
    public function matrixToDestination(array $origins, float $destLat, float $destLng): ?array
    {
        if ($origins === []) {
            return [];
        }

        $originParam = collect($origins)
            ->map(fn ($point) => $point[0] . ',' . $point[1])
            ->implode(';');

        $body = $this->get('/api/v1/distance_matrix', [
            'origins' => $originParam,
            'destinations' => $destLat . ',' . $destLng,
        ]);
        $matrix = $body['data']['distance_matrix'] ?? null;
        if (!is_array($matrix)) {
            return null;
        }

        $cells = [];
        foreach ($origins as $index => $_) {
            $cell = $matrix[$index][0] ?? null;
            $seconds = (int) ($cell['duration_seconds'] ?? 0);
            $meters = (int) ($cell['distance_meters'] ?? 0);
            $cells[] = [
                'ok' => is_array($cell) && $seconds > 0,
                'duration_seconds' => $seconds,
                'distance_meters' => $meters,
                'distance_text' => (string) ($cell['distance_text'] ?? ''),
            ];
        }

        return $cells;
    }

    /**
     * @return array{distance_meters: int, duration_seconds: int, distance_text: string, duration_text: string, waypoints: array<int, array{lat: float, lng: float}>}|null
     */
    public function drivingRoute(float $fromLat, float $fromLng, float $toLat, float $toLng): ?array
    {
        $body = $this->get('/api/v2/directions', [
            'origin_latitude' => $fromLat,
            'origin_longitude' => $fromLng,
            'destination_latitude' => $toLat,
            'destination_longitude' => $toLng,
        ]);
        $route = $body['data'][0] ?? null;
        if (!is_array($route)) {
            return null;
        }

        $waypoints = [];
        foreach ($route['waypoints'] ?? [] as $point) {
            if (!is_array($point) || count($point) < 2) {
                continue;
            }
            $waypoints[] = [
                'lat' => (float) $point[0],
                'lng' => (float) $point[1],
            ];
        }

        return [
            'distance_meters' => (int) ($route['distance']['meters'] ?? 0),
            'duration_seconds' => (int) ($route['duration']['seconds'] ?? 0),
            'distance_text' => (string) ($route['distance']['text'] ?? ''),
            'duration_text' => (string) ($route['duration']['text'] ?? ''),
            'waypoints' => $waypoints,
        ];
    }

    /**
     * @return array<int, array{short_address: string, address: string, lat: float, lng: float}>
     */
    public function searchPlaces(string $query, ?float $latitude = null, ?float $longitude = null): array
    {
        $params = [
            'query' => $query,
            'max_results' => 8,
        ];
        if ($latitude !== null && $longitude !== null) {
            $params['latitude'] = $latitude;
            $params['longitude'] = $longitude;
        }

        $body = $this->get('/api/v2/text_search', $params);
        $places = $body['data'] ?? [];
        if (!is_array($places)) {
            return [];
        }

        $results = [];
        foreach ($places as $place) {
            if (!is_array($place)) {
                continue;
            }
            $lat = $place['location']['lat'] ?? null;
            $lng = $place['location']['lng'] ?? null;
            if (!is_numeric($lat) || !is_numeric($lng)) {
                continue;
            }
            $results[] = [
                'short_address' => (string) ($place['short_address'] ?? ''),
                'address' => (string) ($place['address'] ?? ''),
                'lat' => (float) $lat,
                'lng' => (float) $lng,
            ];
        }

        return $results;
    }

    private function get(string $path, array $query): ?array
    {
        $key = config('services.geolink.key');
        $base = rtrim((string) config('services.geolink.base_url'), '/');
        if (!$key || $base === '') {
            Log::error('GeoLink API key is not configured');
            return null;
        }

        try {
            $response = Http::timeout(20)->acceptJson()->get($base . $path, array_merge($query, [
                'key' => $key,
                'language' => 'en',
                'country' => 'eg',
            ]));
        } catch (\Throwable $e) {
            Log::error('GeoLink request failed: ' . $e->getMessage(), ['path' => $path]);
            return null;
        }

        if (!$response->successful()) {
            Log::warning('GeoLink HTTP error', [
                'path' => $path,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return null;
        }

        $body = $response->json();
        if (!is_array($body) || ($body['success'] ?? false) !== true) {
            Log::warning('GeoLink returned an unsuccessful body', [
                'path' => $path,
                'body' => $body,
            ]);
            return null;
        }

        return $body;
    }
}
