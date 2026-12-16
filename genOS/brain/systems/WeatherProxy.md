# WeatherProxy

## Purpose
Fetches current weather and forecasts from OpenWeather on behalf of the browser, so API keys stay on the server.

## Status
`active`

## Responsibilities
- Weather lookup by city or coordinates, and forecast by city
- Spreading requests over the configured API keys and falling back when one is rejected
- Caching successful answers
- Turning failures into safe, readable error responses

## Dependencies
- [[ServerlessRuntime]]

## Runtime References
- `clim8bit-backend/app/Services/WeatherService.php`
- `clim8bit-backend/app/Http/Controllers/WeatherController.php`
- `clim8bit-backend/app/Exceptions/WeatherException.php`
- `clim8bit-backend/tests/Feature/WeatherTest.php`

## Invariants
- API keys never appear in responses or logs (inferred from code; confirm)
- An unknown city is reported as not found, never as an outage (inferred from code; confirm)

## Notes
- The cache is per server instance on Vercel, so it helps less there than on a single server.

## Future Changes
- None known.
