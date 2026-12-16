# ContainerRuntime

## Purpose
Runs the app and its own MySQL database with Docker Compose, for IT 120 and for local use without installing PHP or Node.

## Status
`active`

## Responsibilities
- Building the frontend, PHP packages and final web server image in separate stages
- Starting the app and database in the right order, with health checks
- Creating tables and, when none is given, an APP_KEY at startup
- Keeping data in named volumes

## Dependencies
- [[CloudPersistence]]

## Runtime References
- `compose.yaml`
- `.env.example`
- `clim8bit-backend/Dockerfile`
- `clim8bit-backend/.dockerignore`
- `clim8bit-backend/docker/`

## Invariants
- Firestore is off in containers; MySQL holds all data (inferred from code; confirm)
- Secrets come from the git-ignored `.env` and are never copied into the image (inferred from code; confirm)
- The database port is not published to the computer (inferred from code; confirm)

## Notes
- The generated APP_KEY lives in the storage volume, so deleting volumes signs everyone out.
- Changing DB_PASSWORD after the first start has no effect on an existing database volume.

## Future Changes
- None known.
