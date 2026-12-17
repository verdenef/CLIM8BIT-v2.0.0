# ServerlessRuntime

## Purpose
Runs Laravel on Vercel's read-only, short-lived server instances, and holds shared configuration and routing.

## Status
`active`

## Responsibilities
- Preparing writable folders and the local database on a new instance
- Routes, middleware and configuration
- Deployment settings

## Dependencies
- None

## Runtime References
- `api/`
- `clim8bit-backend/api/`
- `clim8bit-backend/bootstrap/`
- `clim8bit-backend/config/`
- `clim8bit-backend/routes/`
- `vercel.json`

## Invariants
- There is no fallback APP_KEY; deployment must provide one (inferred from code; confirm)
- State that must survive has to go to Firestore, because instances are temporary (inferred from code; confirm)

## Notes
- The vendor folder is committed for deployment; development tools live in a separate ignored folder (see the repository README).
- The root `api/index.php` overrides `SCRIPT_NAME` and `PHP_SELF` to `/index.php` on Vercel, because the entry point lives under `/api` and Laravel would otherwise treat `/api` as the base path and drop it from URLs such as `/api/favorites`.
- Open question: is the second entry point in the backend folder still used?

## Future Changes
- None known.
