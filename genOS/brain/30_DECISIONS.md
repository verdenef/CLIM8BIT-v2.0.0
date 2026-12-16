# Decisions

Authoritative decision log. AI records entries; humans approve intent-affecting decisions.
See `AGENTS.md` → Ownership.

Record a decision when intent, architecture, or constraints change in a way future agents cannot infer from runtime environment or source code.

**ID format:** `DEC-001`, `DEC-002`, …  
**Status:** `proposed` | `accepted` | `superseded` | `rejected`

Do not duplicate implementation details. Link to systems or runtime paths when useful.
Keep the Index in sync with entries below. Do not leave blank placeholder rows.

---

## Index

| ID | Status | Date | Title |
|----|--------|------|-------|
| DEC-003 | accepted | 2026-12-16 | Random record ids instead of auto-increment |
| DEC-002 | accepted | 2026-12-16 | Repository pattern for data access |
| DEC-001 | accepted | 2026-12-16 | Optimize CLIM8BIT before the IT 120 Docker work |

---

## Template

```markdown
### DEC-XXX: Title
- **Status:** proposed
- **Date:** YYYY-MM-DD
- **Reason:**
- **Impact:**
- **Supersedes:** none
```

---

## Decisions

<!-- Entries go below. Newest first preferred. -->

### DEC-003: Random record ids instead of auto-increment
- **Status:** accepted
- **Date:** 2026-12-16
- **Reason:** Each Vercel instance has its own SQLite file, so auto-increment gave different people the same id. Ids are also Firestore document names and are stored in the session, so accounts could overwrite each other.
- **Impact:** New records get large random ids. Existing Firestore records keep theirs. Must not be reverted while the app runs on more than one database file.
- **Supersedes:** none

### DEC-002: Repository pattern for data access
- **Status:** accepted
- **Date:** 2026-12-16
- **Reason:** Controllers each repeated their own local-plus-Firestore logic, with different mistakes. The pattern also meets the IT 120 design pattern requirement.
- **Impact:** Controllers use interfaces only. Docker can run on its own database by leaving Firestore off. See [[CloudPersistence]].
- **Supersedes:** none

### DEC-001: Optimize CLIM8BIT before the IT 120 Docker work
- **Status:** accepted
- **Date:** 2026-12-16
- **Reason:** Human decision: AI-assisted development is fast enough to do both before the December 20 deadline.
- **Impact:** M1 to M3 come before M4.
- **Supersedes:** none
