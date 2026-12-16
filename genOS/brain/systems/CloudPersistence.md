# CloudPersistence

## Purpose
Stores users and saved cities, using the Repository pattern to keep controllers independent of where data lives.

## Status
`active`

## Responsibilities
- Repository interfaces used by all controllers
- A local database implementation, and a cloud-synced implementation that wraps it
- Reading from and writing to Firestore

## Dependencies
- [[ServerlessRuntime]]

## Runtime References
- `clim8bit-backend/app/Repositories/`
- `clim8bit-backend/app/Services/FirebaseService.php`
- `clim8bit-backend/app/Models/`
- `clim8bit-backend/database/migrations/`
- `clim8bit-backend/app/Providers/AppServiceProvider.php`
- `clim8bit-backend/tests/Feature/CloudSyncTest.php`

## Invariants
- Record ids are random, never auto-incremented, because they double as Firestore document names (inferred from code; confirm)
- A change that Firestore rejects is rolled back and reported as failed (inferred from code; confirm)
- A Firestore outage is never treated as an empty result (inferred from code; confirm)

## Notes
- See [[30_DECISIONS.md]] DEC-002 and DEC-003.
- Firestore is the source of truth when configured; the local database is then only a copy.
- Existing Firestore records keep their old small ids.

## Future Changes
- None known.
