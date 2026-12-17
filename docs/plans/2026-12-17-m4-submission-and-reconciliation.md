# M4 IT 120 Pre-Submission & Interrupted-Session Reconciliation Plan

**Date:** 2026-12-17
**Active Milestones:** M4 (IT 120 Dockerized application, due 2026-12-20) and M1 (live Vercel verification only)
**Systems in Scope:** `ContainerRuntime`, `CloudPersistence`, `ServerlessRuntime`
**Governing Skills:** `ponytail`, `verification-before-completion`, `testing-reality-checker`, `engineering-backend-architect`

## Context (Recovered from Git & Runtime)
- Previous session ended before SHUTDOWN after merging `optimize-app` into `master` and pushing both to `origin` at `132063a` (including `1134284` Vercel `/api` routing fix in `api/index.php` and `132063a` mobile Login button fix in `SearchBar.tsx`).
- Docker Compose containers (`clim8bit-app` on `localhost:8000` and `clim8bit-db` on MySQL 8.4) are running and healthy.
- `docs/it120/CLIM8BIT-Documentation.pdf` already covers all 7 required subsections of **Software Design Pattern Implementation**, Docker architecture, lifecycle, and testing results, but `docs/it120/screenshots/` currently contains only 3 browser screenshots (`01-intro.png`, `02-signed-in.png`, `03-search-and-watchlist.png`) while `IT 120 Final Project (2).pdf` (Section V #5 & Section X) asks for screenshots of Docker implementation, testing, and design pattern implementation.

## Ponytail Restraint Check
- No new application features, refactors, or PDF prose rewrites.
- Only close concrete IT 120 rubric gaps and reconcile `genOS/brain/` with actual Git state.

## Tasks

- [x] **Task 1 — Reconcile `genOS/brain/` with Git reality (`132063a`)**
  - Update `genOS/brain/20_PROGRESS.yaml`: set `session_summary` to reflect that `optimize-app` was merged into `master` and pushed to `origin` (`132063a`, including `1134284` and `132063a`). Keep `blocked` on M1 Vercel `APP_KEY`/live Firestore confirmation unless the human confirms it during execution.
  - Update `genOS/brain/systems/ServerlessRuntime.md`: add a concise note recording the `SCRIPT_NAME`/`PHP_SELF` root override in `api/index.php` (needed on Vercel because the entry point lives under `/api`).
  - Verify with `python genOS/guides/scripts/doctor.py genOS/brain` (must exit `0`).

- [x] **Task 2 — Reality Checker rubric audit against `IT 120 Final Project (2).pdf`**
  - Cross-check every deliverable and all 5 rubric criteria (100 pts) with fresh commands:
    - Confirm running container health, port mapping, and volumes (`docker compose ps`, `docker images clim8bit-app`, `docker volume ls`).
    - Confirm no secrets or `.env` are tracked in Git (`git ls-files .env clim8bit-backend/.env`).
    - Run backend automated tests if `vendor-dev` is present (`php clim8bit-backend/vendor-dev/bin/phpunit`) and check `http://localhost:8000/up`.
    - Check `README.md` project structure tree and add `app/Repositories/` if missing so the Repository pattern directory is clearly visible to the grader.
  - Produce an honest `PASS` / `NEEDS WORK` table against `IT 120 Final Project (2).pdf`.

- [x] **Task 3 — Close screenshot evidence gap (`docs/it120/screenshots/` & PDF)**
  - Capture fresh real outputs for Docker image build/list, running containers & port mapping, volumes, and MySQL persistence check.
  - Coordinate with the human for any genuine desktop/terminal/IDE screenshots needed (e.g., Windows Terminal or Docker Desktop + `app/Repositories/` code view) so `docs/it120/screenshots/` covers all Section V #5 & Section X screenshot items without fabricated visuals.
  - If new screenshots are added to `docs/it120/screenshots/`, wire them into `docs/it120/build_pdf.py`, rebuild `docs/it120/CLIM8BIT-Documentation.pdf`, and verify exit `0`.

- [x] **Task 4 — Provide concise 17-point YouTube Demo Video Runbook (in chat)**
  - Present a tight recording checklist mapped 1-to-1 to Section VI (items 1–7 System & Design Pattern, items 8–17 Docker Implementation) and Section X YouTube rules (Public or Unlisted, link only). Do not create extra unsolicited markdown files in the repo unless the human asks.

- [x] **Task 5 — Verify M1 live Vercel checks (human confirmation) & sync commit**
  - Prompt the human to confirm in Vercel (`https://clim8bit.vercel.app`) that `APP_KEY` is rotated and live sign-up + Firestore persistence work after `1134284` / `132063a`.
  - If confirmed, check off the remaining two M1 criteria and set M1 to `done` in `genOS/brain/50_ROADMAP.md`, and clear `blocked` in `genOS/brain/20_PROGRESS.yaml`.
  - Run `python genOS/guides/scripts/doctor.py genOS/brain` (exit `0`), commit any approved changes, and push to `origin/master`.
