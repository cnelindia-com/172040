<?php

namespace App\Services;

class GeocodingService
{
    /**
     * Fetch latitude, longitude, address components, and normalized city name.
     */
    public function fetchLatLng(string $city, ?string $state = null, ?string $country = null): ?array
    {
        $parts = array_filter([$city, $state, $country]);
        $address = implode(', ', $parts);

        $apiKey = env('GOOGLE_MAPS_API_KEY');
        $url = 'https://maps.googleapis.com/maps/api/geocode/json?' . http_build_query([
            'address' => $address,
            'key'     => $apiKey,
        ]);

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);

        $response = curl_exec($ch);
        curl_close($ch);

        $geo = json_decode($response, true);

        if (
            empty($geo['status']) ||
            $geo['status'] !== 'OK' ||
            empty($geo['results'][0]['geometry']['location'])
        ) {
            return null;
        }

        $result = $geo['results'][0];
        $location = $result['geometry']['location'];
        $components = $result['address_components'];

        // Extract the city name from address components
        $cityName = $this->extractCityName($components);

        return [
            'latitude'          => $location['lat'],
            'longitude'         => $location['lng'],
            'city'              => $cityName,
            'address_components'=> $components,
        ];
    }

    /**
     * Validate that the given city, state, and country exist together.
     * Returns coordinates and the canonical city name if valid, otherwise null.
     * Does NOT require exact match of input city name.
     */
    public function validateCityInState(string $city, ?string $state = null, ?string $country = null): ?array
    {
        $data = $this->fetchLatLng($city, $state, $country);
        if (!$data) {
            return null;
        }

        // Ensure we have a city component in the result
        if (!$data['city']) {
            return null; // No city-level location found
        }

        // Verify state matches (if provided)
        if ($state && !$this->componentExists($data['address_components'], 'administrative_area_level_1', $state)) {
            return null;
        }

        // Verify country matches (if provided)
        if ($country && !$this->componentExists($data['address_components'], 'country', $country)) {
            return null;
        }

        // Return coordinates and the canonical city name
        return [
            'latitude'  => $data['latitude'],
            'longitude' => $data['longitude'],
            'canonical_city' => $data['city'],
        ];
    }

    /**
     * Strict version (kept for reference) – requires exact city name match.
     */
    public function validateCityStrict(string $city, ?string $state = null, ?string $country = null): ?array
    {
        $data = $this->fetchLatLng($city, $state, $country);
        if (!$data) return null;

        if (!$data['city']) return null;

        if (strcasecmp(trim($city), $data['city']) !== 0) return null;

        if ($state && !$this->componentExists($data['address_components'], 'administrative_area_level_1', $state)) return null;

        if ($country && !$this->componentExists($data['address_components'], 'country', $country)) return null;

        return [
            'latitude'  => $data['latitude'],
            'longitude' => $data['longitude'],
        ];
    }

    /**
     * Extract city name from address components.
     */
    private function extractCityName(array $components): ?string
    {
        foreach ($components as $comp) {
            if (in_array('locality', $comp['types'])) {
                return $comp['long_name'];
            }
        }
        foreach ($components as $comp) {
            if (in_array('administrative_area_level_2', $comp['types'])) {
                return $comp['long_name'];
            }
        }
        return null;
    }

    /**
     * Check if a component of a given type matches the expected name (case‑insensitive).
     */
    private function componentExists(array $components, string $type, string $expected): bool
    {
        foreach ($components as $comp) {
            if (in_array($type, $comp['types'])) {
                if (strcasecmp($comp['long_name'], $expected) === 0) {
                    return true;
                }
            }
        }
        return false;
    }
}