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
| 9 | 2026-12-11 | Primary keys: `BIGINT UNSIGNED` | Proposed | — | Laravel default, one convention (Blueprint §6.1) | Database |

## Template

```
| N | YYYY-MM-DD | <decision> | Confirmed / Proposed / Replaced | <owner> | <why> | <modules> |
```
