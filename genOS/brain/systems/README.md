# Systems Architecture

Navigation index for `brain/systems/`. AI-maintained. See `AGENTS.md` → Ownership.

- Status and design knowledge live only in each `brain/systems/<Name>.md`; this index has no Status column.
- System names are PascalCase and globally unique across category folders, so `[[Name]]` links and `systems_in_scope: [Name]` resolve without paths.
- Create a system by duplicating `SYSTEM.md` and add its row below. When to create, split, merge, or categorize systems: `guides/guide.md` → Systems.

---

## Systems Index

| System | Category | File |
|--------|----------|------|
| [[WeatherProxy]] | — | `WeatherProxy.md` |
| [[Accounts]] | — | `Accounts.md` |
| [[SavedCities]] | — | `SavedCities.md` |
| [[CloudPersistence]] | — | `CloudPersistence.md` |
| [[WeatherInterface]] | — | `WeatherInterface.md` |
| [[WeatherEffects]] | — | `WeatherEffects.md` |
| [[ServerlessRuntime]] | — | `ServerlessRuntime.md` |
| [[ContainerRuntime]] | — | `ContainerRuntime.md` |

## Excluded Paths

- `clim8bit-backend/vendor/`: third-party PHP packages
- `clim8bit-backend/public/build/`: compiled frontend output
- `docs/`: IT 120 submission documents, not application code
