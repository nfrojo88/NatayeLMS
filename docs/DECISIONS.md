# Nataye LMS — Decision Log

Record each approved product or technical decision here. Use one row per decision. When a **[Proposed]** default in [`BUILD_PLAN.md`](./BUILD_PLAN.md) is approved or replaced, add it below.

| # | Date | Decision | Status | Owner | Rationale | Affected modules |
|---|------|----------|--------|-------|-----------|------------------|
| 1 | 2026-12-11 | Institution type is **School**, covering **Primary and Secondary** education | Confirmed | Product owner | Established in prior requirements (Blueprint §5.1) | All |
| 2 | 2026-12-11 | Platform serves **multiple institutions** (multi-tenant) | Confirmed | Product owner | Blueprint §5.1 | Tenancy, all |
| 3 | 2026-12-11 | Supports **online and physical classroom** learning | Confirmed | Product owner | Blueprint §5.1 | Learning content, Attendance |
| 4 | 2026-12-11 | User groups: **students, instructors, administrators, parents** | Confirmed | Product owner | Blueprint §5.1 | Access, Parent portal |
| 5 | 2026-12-11 | Technology: **PHP / Laravel** | Confirmed | Product owner | Blueprint §1.1 | All |
| 6 | 2026-12-11 | Database baseline: **MySQL 8+** | Confirmed (baseline) | Product owner | Blueprint §6.1 | All |
| 7 | 2026-12-11 | Single database, `school_id` tenancy with global scopes | Proposed | — | Simplest safe option for v1 (Build Plan §3.1) | Tenancy |
| 8 | 2026-12-11 | Frontend: Blade + Livewire + Tailwind | Proposed | — | Server-rendered, easy hosting (Build Plan §2) | UI |
| 9 | 2026-12-11 | Primary keys: `BIGINT UNSIGNED` | Proposed (in use) | — | Laravel default, one convention (Blueprint §6.1) | Database |
| 10 | 2026-12-11 | Laravel **13** (latest stable at project start) | Proposed (in use) | — | Build Plan §2 said "latest stable" | All |
| 11 | 2026-12-11 | Tests use **PHPUnit** instead of Pest | Replaced | — | Pest packages could not be downloaded in the build environment; PHPUnit ships with Laravel. Can switch later | Testing |
| 12 | 2026-12-11 | **Larastan** static analysis deferred | Proposed | — | Same download issue; add in CI when convenient | Code quality |
| 13 | 2026-12-11 | Platform Super Admin is a `users.is_platform_admin` flag, not a school role | Proposed (in use) | — | Platform admins act across schools and have no school membership | Access |
| 14 | 2026-12-11 | Roles with null `school_id` are **system roles** shared by all schools | Proposed (in use) | — | Blueprint §6.2 allows null school_id roles; avoids copying roles per school | Access |
| 15 | 2026-12-11 | **Invite-only accounts**; no public self-registration | Proposed (in use) | — | Schools control who gets access; protects minors' data | Identity |
| 16 | 2026-12-11 | Sign-in by **email** for now; phone sign-in later | Proposed (in use) | — | Schema already has a unique `phone`; SMS is out of v1 | Identity |
| 17 | 2026-12-11 | **System fonts** only; no third-party font downloads | Proposed (in use) | — | Faster on slow networks, no external requests | UI |
| 18 | 2026-12-11 | Schools in `pending` status can sign in to finish setup; `suspended`/`archived` cannot | Proposed (in use) | — | Lets the School Admin set up before activation | Tenancy |
| 19 | 2026-12-11 | "Only one" rules (current year, active enrollment per year, offering per term) are enforced with MySQL **generated columns + unique indexes** | Proposed (in use) | — | The database guarantees the rule even under concurrent requests | Academics |
| 20 | 2026-12-11 | The **Primary (1–8) + Secondary (9–12)** grade template is applied when a school is onboarded | Proposed (in use) | — | Gives schools a working structure on day one; grade range still to be confirmed per curriculum | Academics, Tenancy |
| 21 | 2026-12-11 | A guardian is **reused by email or phone** within a school, so siblings share one guardian record | Proposed (in use) | — | Avoids duplicate parents and gives one portal login per parent | People |
| 22 | 2026-12-11 | Verifying a guardian link with an email **invites the parent** with the `parent` role | Proposed (in use) | — | Portal access only after a staff member verifies the relationship | People, Access |
| 23 | 2026-12-11 | Promotion is **manual** (staff pick students and the target section); no automatic year-end promotion | Proposed (in use) | — | Pass/fail rules depend on Phase 4 results and school policy | Academics |
| 24 | 2026-12-11 | CSV imports are queued and capped at **2,000 rows** per file, with each row in its own transaction | Proposed (in use) | — | Keeps a bad row from blocking the rest; bounded run time | Imports |
| 25 | 2026-12-11 | Added `student_status_changes` table and `class_timetables.class_offering_id` (beyond the Blueprint schema) | Proposed (in use) | — | Status history needs its own rows; timetable periods must point to the subject-teacher offering | People, Timetable |

## Template

```
| N | YYYY-MM-DD | <decision> | Confirmed / Proposed / Replaced | <owner> | <why> | <modules> |
```
