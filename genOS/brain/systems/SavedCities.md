# SavedCities

## Purpose
The cities a signed-in user tracks, and their recent searches.

## Status
`active`

## Responsibilities
- Adding, renaming and removing tracked cities
- Recording, listing and clearing recent searches

## Dependencies
- [[Accounts]]
- [[CloudPersistence]]

## Runtime References
- `clim8bit-backend/app/Http/Controllers/FavoriteController.php`
- `clim8bit-backend/app/Http/Controllers/RecentSearchController.php`
- `clim8bit-backend/tests/Feature/SavedCitiesTest.php`

## Invariants
- A user tracks at most 3 cities (inferred from code; confirm)
- At most 10 recent searches are kept, one per city (inferred from code; confirm)
- Users can only change their own saved cities (inferred from code; confirm)

## Notes
- Open question: why is the limit 3 tracked cities?

## Future Changes
- None known.
