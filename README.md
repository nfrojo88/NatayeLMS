# Nataye LMS

**Nataye LMS** is a multi-school Learning Management System for **primary and secondary schools**. It supports both **online learning** and **physical classroom learning** in one platform, and serves students, teachers, school administrators, and parents.

It is part of the **Nataye Education** family (with the Nataye Smart Education System and Nataye EduTube).

> **Status:** Planning complete, development not started. See the [Build Plan](docs/BUILD_PLAN.md).

---

## Documentation

| Document | Purpose |
|----------|---------|
| [Master Blueprint](docs/NATAYE_MASTER_BLUEPRINT.md) | Full Nataye product vision, LMS business rules, and database design |
| [Build Plan](docs/BUILD_PLAN.md) | Phased, step-by-step plan for building Nataye LMS |
| [Decision Log](docs/DECISIONS.md) | Confirmed and proposed decisions, with dates and owners |

---

## Key Capabilities

- **Multiple schools on one platform**, with strict data isolation between schools
- **School setup:** academic years, terms, grades, sections, subjects, campuses
- **Student information:** admissions, enrollment, guardians, status history
- **Teaching & learning:** courses, modules, lessons, resources, progress tracking
- **Attendance:** per class session, with an audited correction workflow
- **Assignments:** submissions, grading, feedback, release controls
- **Exams & grading:** online quizzes and physical exams, configurable grading scales, report cards
- **Parent portal:** verified guardians see only their own children's permitted records
- **Communication:** school and class announcements, messages, in-app and email notifications
- **Reports:** enrollment, attendance, performance, and audit

## User Roles

| Role | Access |
|------|--------|
| Platform Super Admin | Manages the platform and school accounts |
| School Admin | Manages one school and its configuration |
| Registrar | Student records, admissions, enrollment |
| Academic Director | Academic structure, results approval |
| Teacher | Assigned classes: lessons, attendance, assignments, grading |
| Student | Own classes, content, submissions, and released results |
| Parent / Guardian | Verified linked children only |

All permissions are enforced on the server through policies, not only hidden in the UI.

---

## Tech Stack

| Layer | Technology |
|-------|------------|
| Backend | PHP 8.3+, Laravel |
| Database | MySQL 8+ (InnoDB, `utf8mb4`) |
| Frontend | Blade + Livewire + Tailwind CSS *(proposed)* |
| Queue / cache | Redis *(proposed)* |
| Testing | Pest *(proposed)* |

---

## Getting Started

> The application code does not exist yet; these steps apply once Phase 0 of the [Build Plan](docs/BUILD_PLAN.md) is done.

### Prerequisites
- PHP 8.3+ and Composer
- Node.js and npm
- MySQL 8+
- Redis (optional for local development)

### Installation

```bash
git clone https://github.com/nfrojo88/NatayeLMS.git
cd NatayeLMS

composer install
npm install && npm run build

cp .env.example .env
php artisan key:generate

# set DB_* values in .env, then:
php artisan migrate --seed

php artisan serve
```

Open `http://localhost:8000`.

### Running Tests

```bash
php artisan test
```

---

## Roadmap

| Phase | Focus |
|-------|-------|
| 0 | Project setup, CI |
| 1 | Tenancy, authentication, roles, school onboarding |
| 2 | Students, guardians, staff, academic structure, enrollment, timetables |
| 3 | Attendance, courses and lessons, announcements |
| 4 | Assignments, exams, grading, report cards |
| 5 | Parent portal, notifications, reports, pilot readiness |
| 6 | EduTube integration, multilingual support, mobile API, AI tutor |

Details and checklists: [docs/BUILD_PLAN.md](docs/BUILD_PLAN.md).

---

## Contributing

1. Create a branch: `feature/<phase>-<module>`
2. Follow the conventions in the Build Plan (tenant scoping, policies, actions, tests)
3. Open a pull request; CI must pass

## License

No license has been chosen yet. Until one is added, all rights are reserved by the project owner.
