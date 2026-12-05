<?php

namespace Tests\Feature;

use App\Services\GeolinkService;
use Tests\TestCase;

class GeolinkLiveTest extends TestCase
{
    public function test_geolink_directions_and_matrix_return_a_cairo_route(): void
    {
        if (!config('services.geolink.key')) {
            $this->markTestSkipped('GEOLINK_API_KEY is not set');
        }

        $geolink = app(GeolinkService::class);

        $pair = $geolink->pairDistance(30.0444, 31.2357, 30.0626, 31.2497);
        $this->assertNotNull($pair);
        $this->assertGreaterThan(0.5, $pair['km']);
        $this->assertGreaterThan(1, $pair['minutes']);

        $cells = $geolink->matrixToDestination(
            [[30.0444, 31.2357], [30.05, 31.24]],
            30.0626,
            31.2497
        );
        $this->assertNotNull($cells);
        $this->assertCount(2, $cells);
        $this->assertTrue($cells[0]['ok']);
        $this->assertGreaterThan(0, $cells[1]['duration_seconds']);

        $places = $geolink->searchPlaces('coffee', 30.0444, 31.2357);
        $this->assertNotEmpty($places);
        $this->assertArrayHasKey('lat', $places[0]);
        $this->assertArrayHasKey('lng', $places[0]);

        $route = $geolink->drivingRoute(30.0444, 31.2357, 30.0626, 31.2497);
        $this->assertNotNull($route);
        $this->assertGreaterThan(2, count($route['waypoints']));
    }
}
