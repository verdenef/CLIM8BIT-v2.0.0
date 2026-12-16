# Roadmap

Authoritative long-term development roadmap and **sole source of truth for milestone definitions**.
AI-owned. See `AGENTS.md` → Ownership.

**This file owns:** milestone IDs, objectives, deliverables, completion criteria, dependencies, and lifecycle status.  
**This file does not own:** live session execution state (that is `20_PROGRESS.yaml` only).

Do not copy milestone criteria into Progress or Backlog. Progress stores only `current_milestone` (ID) plus execution RAM.

**Status values:** `planned` | `active` | `done` | `cancelled`

**ID conventions:**
- Program milestones: `M1`, `M2`, … (or named phases: `EVAL`, `RC`, etc.)
- Child milestones: `M1.1`, `M1.2`, … under a parent

---

## Index

| ID | Parent | Status | Title |
|----|--------|--------|-------|
| M0 | — | done | Existing baseline |
| M1 | — | active | Account safety and test foundation |
| M2 | — | done | Security hardening |
| M3 | — | planned | Performance |
| M4 | — | active | IT 120 Dockerized application |

---

## Suggested sequence

M1 to M3 (optimization), then M4, due December 20, 2026. See [[30_DECISIONS.md]] DEC-001.

---

## M0 — Existing baseline

- **Status:** done
- **Objective:** Record what the app could do before this roadmap.
- **Deliverables:**
  - Live weather and forecasts ([[WeatherProxy]])
  - Accounts and preferences ([[Accounts]])
  - Tracked cities and recent searches ([[SavedCities]])
  - Firestore storage ([[CloudPersistence]])
  - Retro interface and demo mode ([[WeatherInterface]])
  - Weather animations and cursor physics ([[WeatherEffects]])
  - Vercel deployment ([[ServerlessRuntime]])
- **Completion criteria:**
  - Systems documented
- **Dependencies:** none
- **Systems:** all

---

## M1 — Account safety and test foundation

- **Status:** active
- **Objective:** Accounts can no longer overwrite each other, and the main features have automated tests.
- **Deliverables:**
  - Repository layer with unique ids
  - No secret key in the code
  - Working database on a new server instance
  - Tests for accounts, saved cities, cloud sync and weather
- **Completion criteria:**
  - [x] All tests pass
  - [x] Sign-up, sign-in, tracked cities and deletion work in a browser from an empty database
  - [ ] APP_KEY confirmed in Vercel, different from the key formerly in the code
  - [ ] Deployed, and sign-up verified on the live site with Firestore
- **Dependencies:** M0
- **Systems:** Accounts, SavedCities, CloudPersistence, ServerlessRuntime

---

## M2 — Security hardening

- **Status:** done
- **Objective:** Resist abuse and leave no data behind.
- **Deliverables:**
  - Rate limiting and complete account deletion
- **Completion criteria:**
  - [x] Sign-in, sign-up and weather requests are rate limited
  - [x] Deleting an account removes all of its data
- **Dependencies:** M1
- **Systems:** Accounts, WeatherProxy

---

## M3 — Performance

- **Status:** planned
- **Objective:** A smaller download and cheaper animations.
- **Deliverables:**
  - Caching that works on Vercel, unused code removed, smaller first download, fewer re-renders
- **Completion criteria:**
  - [x] Unused interface components and packages removed
  - [x] First JavaScript download measured and reduced
  - [x] Clock and flood water no longer re-render the whole page
  - [ ] Caching verified on Vercel
  - [ ] Animation frame rate measured on a typical device
- **Dependencies:** M1
- **Systems:** WeatherInterface, WeatherEffects, WeatherProxy

---

## M4 — IT 120 Dockerized application

- **Status:** active
- **Objective:** Package CLIM8BIT with Docker and submit it for IT 120 by December 20, 2026.
- **Deliverables:**
  - Dockerfile, and Compose with the app and a MySQL database
  - README steps, PDF documentation, screenshots and a demonstration video
- **Completion criteria:**
  - [x] Image builds, and both services run with port mapping, environment variables and a persistent volume
  - [x] No passwords or secret keys in the repository
  - [ ] PDF has the Software Design Pattern Implementation section, with a diagram and code
  - [ ] README steps tested from a clean copy
  - [ ] Video uploaded to YouTube (Public or Unlisted) and everything submitted
- **Dependencies:** M1
- **Systems:** CloudPersistence, ServerlessRuntime
