<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WeatherTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // key_1 is missing on purpose: gaps must not matter.
        config(['services.openweather' => ['key_1' => null, 'key_2' => 'good-a', 'key_3' => 'good-b']]);
    }

    public function test_weather_is_cached_regardless_of_spelling(): void
    {
        Http::fake(['*' => Http::response(['name' => 'Butuan'])]);

        $this->getJson('/weather-proxy?city=Butuan')->assertOk()->assertJsonPath('name', 'Butuan');
        $this->getJson('/weather-proxy?city=%20butuan%20')->assertOk();

        Http::assertSentCount(1);
    }

    public function test_nearby_coordinates_share_a_cache_entry(): void
    {
        Http::fake(['*' => Http::response(['name' => 'Butuan'])]);

        $this->getJson('/weather-proxy?lat=8.94751&lon=125.54061')->assertOk();
        $this->getJson('/weather-proxy?lat=8.94759&lon=125.54069')->assertOk();

        Http::assertSentCount(1);
    }

    public function test_an_unknown_city_is_a_404(): void
    {
        Http::fake(['*' => Http::response(['message' => 'city not found'], 404)]);

        $this->getJson('/weather-proxy?city=Nowhereville')->assertNotFound()->assertJsonPath('error', 'City not found');
        $this->getJson('/forecast-proxy?city=Nowhereville')->assertNotFound();
        Http::assertSentCount(2);
    }

    public function test_a_rate_limited_key_falls_back_to_another_key(): void
    {
        Http::fake(fn ($request) => str_contains($request->url(), 'good-b')
            ? Http::response(['name' => 'Butuan'])
            : Http::response([], 429));

        foreach (range(1, 8) as $number) {
            $this->getJson("/weather-proxy?city=City{$number}")->assertOk();
        }
    }

    public function test_failures_hide_internal_details(): void
    {
        Http::fake(['*' => Http::failedConnection('could not reach ?appid=good-a')]);

        $response = $this->getJson('/forecast-proxy?city=Butuan')->assertServiceUnavailable();
        $this->assertStringNotContainsString('good-a', $response->getContent());

        config(['services.openweather' => []]);
        $this->getJson('/weather-proxy?city=Butuan')->assertServiceUnavailable();
    }

    public function test_input_is_validated_and_rate_limited(): void
    {
        Http::fake(['*' => Http::response(['name' => 'Butuan'])]);

        $this->getJson('/weather-proxy')->assertBadRequest();
        $this->getJson('/weather-proxy?lat=200&lon=0')->assertBadRequest();

        foreach (range(1, 58) as $ignored) {
            $this->getJson('/weather-proxy?city=Butuan')->assertOk();
        }
        $this->getJson('/weather-proxy?city=Butuan')->assertTooManyRequests();
    }
}
