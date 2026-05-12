<?php

namespace App\Http\Controllers\Api;
use App\Services\GeocodingService;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Country;
use App\Models\State;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CityController extends Controller
{

    public function __construct(GeocodingService $geoService)
{
    $this->geoService = $geoService;
}
    /**
     * ✅ List all cities (with state & country)
     */
    public function index()
    {
        try {
            $cities = City::with(['state', 'state.country'])
                ->orderBy('name')
                ->get()
                ->map(function ($city) {
                    return [
                        'id'        => $city->id,
                        'name'      => $city->name,
                        'state'     => $city->state->name ?? null,
                        'country'   => $city->state->country->name ?? null,
                        'latitude'  => $city->latitude,
                        'longitude' => $city->longitude,
                        'created_at'=> $city->created_at,
                    ];
                });

            return response()->json([
                'status' => true,
                'count'  => $cities->count(),
                'data'   => $cities
            ], 200);

        } catch (\Exception $e) {
            Log::error('City index error', ['error' => $e->getMessage()]);

            return response()->json([
                'status' => false,
                'message'=> 'Server error while fetching cities',
            ], 500);
        }
    }
    private function detectCurrentLocation(Request $request): ?array
{
    
    // Validate required frontend data
    if (
        !$request->filled('latitude') ||
        !$request->filled('longitude') 
        
    ) {
        return null;
    }

    // Sanitize & normalize data
    $lat = round((float) $request->latitude, 2);
    $lng = round((float) $request->longitude, 2);

     $cityName    = ucwords(strtolower(trim($request->city)));
     $stateName   = ucwords(strtolower(trim($request->state)));
     $countryName = ucwords(strtolower(trim($request->country)));


    // Extra safety: validate coordinate range
    if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
        return null;
    }

      $apiKey = env('GOOGLE_MAPS_API_KEY');
     
    if(!$cityName || $stateName || !$countryName)
    {
    $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lat},{$lng}&key={$apiKey}";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);

if (curl_errno($ch)) {
    //die('cURL Error: ' . curl_error($ch));
}

curl_close($ch);

$data = json_decode($response, true);

$city = '';
$state = '';
$country = '';

if (!empty($data['results'][0]['address_components'])) {
    foreach ($data['results'][0]['address_components'] as $component) {
        $types = $component['types'];

        if (in_array('locality', $types) && !$cityName) {
            $cityName = $component['long_name'];
        }

        if (in_array('administrative_area_level_1', $types) && !$stateName) {
            $stateName = $component['long_name'];
        }

        if (in_array('country', $types) && !$countryName) {
            $countryName = $component['long_name'];
        }
    }
}
}

    /*
    |--------------------------------------------------------------------------
    | COUNTRY (case-insensitive check)
    |--------------------------------------------------------------------------
    */
    $country = Country::whereRaw('LOWER(name) = ?', [strtolower($countryName)])
        ->first();

    if (!$country) {
        $country = Country::create([
            'name' => $countryName
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | STATE
    |--------------------------------------------------------------------------
    */
    $state = State::where('country_id', $country->id)
        ->whereRaw('LOWER(name) = ?', [strtolower($stateName)])
        ->first();

    if (!$state) {
        $state = State::create([
            'country_id' => $country->id,
            'name'       => $stateName
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | CITY
    |--------------------------------------------------------------------------
    */
    $city = City::where('state_id', $state->id)
        ->whereRaw('LOWER(name) = ?', [strtolower($cityName)])
        ->first();
    $lat = round($lat, 2);
    $lng = round($lng, 2);

    if (!$city) {
        $city = City::create([
            'state_id'  => $state->id,
            'name'      => $cityName,
            'latitude'  => $lat,
            'longitude' => $lng,
        ]);
    }

    return [
        'country_id' => $country->id,
        'state_id'   => $state->id,
        'city_id'    => $city->id,
        'country'    => $country->name,
        'state'      => $state->name,
        'city'       => $city->name,
        'latitude'   => $lat,
        'longitude'  => $lng,
        'success'=>true
    ];
}


    /**
 * ✅ Fetch latitude & longitude using Google Geocoding API
 */
private function fetchLatLngFromApi(string $country, string $state, string $city): ?array
{
    $address = "{$city}, {$state}, {$country}";

    $geo = $this->geocodeWithCurl($address);

    if (
        !isset($geo['status']) ||
        $geo['status'] !== 'OK' ||
        empty($geo['results'][0]['geometry']['location'])
    ) {
        return null;
    }

    return [
        'latitude'  => (string) $geo['results'][0]['geometry']['location']['lat'],
        'longitude' => (string) $geo['results'][0]['geometry']['location']['lng'],
    ];
}

    

    

    /**
     * 🔹 cURL function to call Google Geocoding API
     */
    private function geocodeWithCurl(string $address): array
    {
        $apiKey = env('GOOGLE_MAPS_API_KEY');

        $url = 'https://maps.googleapis.com/maps/api/geocode/json?' . http_build_query([
            'address' => $address,
            'key' => $apiKey,
        ]);

        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);

        $response = curl_exec($ch);

        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);

            return [
                'status' => 'CURL_ERROR',
                'error_message' => $error,
                'results' => []
            ];
        }

        curl_close($ch);

        return json_decode($response, true);
    }
    /**
     * ✅ Store city (reuse if exists)
     */
   /**
 * ✅ Store city (reuse if exists)
 */

 public function getCurrentLatLng(Request $request)
{
    $request->validate([
        'latitude'  => 'required|numeric',
        'longitude' => 'required|numeric',
    ]);

    $location = $this->detectCurrentLocation($request);

    if (! $location) {
        return response()->json([
            'status'  => false,
            'message' => 'Unable to detect location',
        ], 422);
    }

    return response()->json([
        'status' => true,
        'data'   => $location
    ]);
}

public function store(Request $request)
{
    try {
        $request->validate([
            'country_id' => 'required|exists:countries,id',
            'state_id'   => 'required|exists:states,id',
            'name'       => 'required|string|max:255',
        ]);

        $state   = State::findOrFail($request->state_id);
        $country = Country::findOrFail($request->country_id);

        // 🔹 Check if city already exists
        $existingCity = City::where('state_id', $state->id)
            ->whereRaw('LOWER(name) = ?', [strtolower($request->name)])
            ->first();

        if ($existingCity) {
            return response()->json([
                'status' => true,
                'source' => 'database',
                'data'   => $existingCity
            ]);
        }

            $coords['latitude'] = round( $coords['latitude'], 2);
$coords['longitude'] = round($coords['longitude'], 2);

        // 🔥 Fetch latitude & longitude from API
        $coords = $this->fetchLatLngFromApi(
            $country->name,
            $state->name,
            $request->name
        );

        // 🔹 Store city (lat/lng nullable if API fails)
        $city = City::create([
            'state_id'  => $state->id,
            'name'      => $request->name,
            'latitude'  => $coords['latitude']  ?? null,
            'longitude' => $coords['longitude'] ?? null,
        ]);

        return response()->json([
            'status' => true,
            'source' => $coords ? 'google_maps' : 'api_failed_saved_without_coords',
            'data'   => $city
        ], 201);

    } catch (\Exception $e) {
        Log::error('City store error', ['error' => $e->getMessage()]);

        return response()->json([
            'status' => false,
            'message'=> 'Server error'
        ], 500);
    }
}


/**
 * ✅ City suggestion using Google Geocoding
 * (Used for autocomplete while typing)
 */
public function suggest(Request $request)
{
    try {
        $request->validate([
            'q'       => 'required|string|min:2',
            'state'   => 'required|string',
            'country' => 'required|string',
        ]);

        $query   = trim($request->q);
        $stateName = trim($request->state);
        $countryName = trim($request->country);

        // Find the country by name (case‑insensitive)
        $country = Country::whereRaw('LOWER(name) = ?', [strtolower($countryName)])->first();
        if (!$country) {
            return response()->json(['status' => true, 'data' => []]);
        }

        // Find the state within that country (case‑insensitive)
        $state = State::where('country_id', $country->id)
            ->whereRaw('LOWER(name) = ?', [strtolower($stateName)])
            ->first();
        if (!$state) {
            return response()->json(['status' => true, 'data' => []]);
        }

        // Get cities belonging to that state whose names start with the query
        $cities = City::where('state_id', $state->id)
            ->whereRaw('LOWER(name) LIKE ?', [strtolower($query) . '%'])
            ->orderBy('name')
            ->limit(10)               // optional: prevent huge responses
            ->pluck('name')
            ->unique()
            ->values()
            ->toArray();

        return response()->json([
            'status' => true,
            'data'   => $cities
        ]);

    } catch (\Exception $e) {
        Log::error('City suggest error', ['error' => $e->getMessage()]);
        return response()->json([
            'status'  => false,
            'message' => 'Server error'
        ], 500);
    }
}



}