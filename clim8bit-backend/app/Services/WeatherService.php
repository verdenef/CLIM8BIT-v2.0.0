<?php

namespace App\Services;

use App\Exceptions\WeatherException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WeatherService
{
    private const BASE_URL = 'https://api.openweathermap.org/data/2.5';

    public function getWeatherByCity(string $city): array
    {
        return $this->fetch('weather', ['q' => $this->normalize($city)]);
    }

    public function getWeatherByCoords(float $lat, float $lon): array
    {
        // Two decimals is about 1 km: plenty for weather, and nearby visitors share a cache entry.
        return $this->fetch('weather', ['lat' => round($lat, 2), 'lon' => round($lon, 2)]);
    }

    public function getForecast(string $city): array
    {
        return $this->fetch('forecast', ['q' => $this->normalize($city)]);
    }

    private function normalize(string $city): string
    {
        return Str::lower(Str::squish($city));
    }

    private function fetch(string $endpoint, array $query): array
    {
        return Cache::remember(
            "openweather:{$endpoint}:".md5(json_encode($query)),
            (int) config('cache.weather_ttl', 600),
            fn () => $this->request($endpoint, $query),
        );
    }

    /**
     * Tries the configured keys in random order, so load is spread across them
     * and a rate-limited or invalid key does not fail the request.
     */
    private function request(string $endpoint, array $query): array
    {
        $keys = array_filter(config('services.openweather', []));
        shuffle($keys);

        if (! $keys) {
            Log::error('No OpenWeather API keys configured.');
        }

        foreach ($keys as $key) {
            try {
                $response = Http::timeout(8)->get(self::BASE_URL."/{$endpoint}", $query + [
                    'appid' => $key,
                    'units' => 'metric',
                ]);
            } catch (ConnectionException) {
                // The exception message contains the URL, and with it the API key, so it is not logged.
                Log::warning('Could not connect to OpenWeather.');
                break;
            }

            if ($response->successful() && is_array($response->json())) {
                return $response->json();
            }

            if ($response->status() === 404) {
                throw new WeatherException('City not found', 404);
            }

            Log::warning("OpenWeather answered with status {$response->status()}.");

            if (! in_array($response->status(), [401, 429], true)) {
                break;
            }
        }

        throw new WeatherException('Weather service unavailable. Please try again later.', 503);
    }
}
