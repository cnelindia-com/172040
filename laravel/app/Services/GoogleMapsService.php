<?php

namespace App\Services;

class GeocodingService
{
    public function fetchLatLng(string $country, string $state, string $city): ?array
    {
        $address = "{$city}, {$state}, {$country}";
        $apiKey = config('services.google.maps_key');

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
        curl_close($ch);

        $geo = json_decode($response, true);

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
}
