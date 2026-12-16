# WeatherInterface

## Purpose
The retro 8-bit page: search, weather panels, watchlist, pop-ups and demo mode.

## Status
`active`

## Responsibilities
- Page layout and state
- Search, location and unit switching
- Account pop-ups and the watchlist
- Demo mode for trying out weather effects

## Dependencies
- [[WeatherProxy]]
- [[Accounts]]
- [[SavedCities]]
- [[WeatherEffects]]

## Runtime References
- `clim8bit-backend/resources/js/Pages/`
- `clim8bit-backend/resources/js/components/`
- `clim8bit-backend/resources/js/hooks/`
- `clim8bit-backend/resources/js/Utils/`
- `clim8bit-backend/resources/css/`
- `clim8bit-backend/resources/views/`

## Invariants
- Invented demo weather is only ever shown in demo mode (inferred from code; confirm)
- Tracked cities and recent searches each have one shared list for the whole page (inferred from code; confirm)

## Notes
- Pop-ups and the watchlist are downloaded only when first needed.
- The page starts with a default city when location is refused or takes too long.

## Future Changes
- None known.
