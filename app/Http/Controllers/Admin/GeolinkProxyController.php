<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\GeolinkService;
use Illuminate\Http\Request;

class GeolinkProxyController extends Controller
{
    public function route(Request $request, GeolinkService $geolink)
    {
        $data = $request->validate([
            'origin_lat' => 'required|numeric',
            'origin_lng' => 'required|numeric',
            'destination_lat' => 'required|numeric',
            'destination_lng' => 'required|numeric',
        ]);

        $route = $geolink->drivingRoute(
            (float) $data['origin_lat'],
            (float) $data['origin_lng'],
            (float) $data['destination_lat'],
            (float) $data['destination_lng'],
        );

        if ($route === null) {
            return response()->json(['success' => false], 422);
        }

        return response()->json(['success' => true] + $route);
    }

    public function search(Request $request, GeolinkService $geolink)
    {
        $data = $request->validate([
            'query' => 'required|string|min:2|max:200',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
        ]);

        return response()->json([
            'success' => true,
            'places' => $geolink->searchPlaces(
                $data['query'],
                isset($data['latitude']) ? (float) $data['latitude'] : null,
                isset($data['longitude']) ? (float) $data['longitude'] : null,
            ),
        ]);
    }
}
