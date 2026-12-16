<?php

namespace App\Http\Controllers;

use App\Services\WeatherService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** WeatherService failures are turned into JSON responses by WeatherException. */
class WeatherController extends Controller
{
    public function __construct(private readonly WeatherService $weather) {}

    public function getWeather(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'city' => 'required_without_all:lat,lon|string|max:255',
            'lat' => 'required_without:city|numeric|between:-90,90',
            'lon' => 'required_without:city|numeric|between:-180,180',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Invalid input parameters',
                'details' => $validator->errors(),
            ], 400);
        }

        return response()->json($request->filled('city')
            ? $this->weather->getWeatherByCity($request->city)
            : $this->weather->getWeatherByCoords((float) $request->lat, (float) $request->lon));
    }

    public function getForecast(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'city' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'City parameter is required',
                'details' => $validator->errors(),
            ], 400);
        }

        return response()->json($this->weather->getForecast($request->city));
    }
}
