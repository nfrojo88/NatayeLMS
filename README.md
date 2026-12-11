# Nataye LMS

**Nataye LMS** is a Learning Management System for creating, delivering, and tracking online courses. It gives instructors the tools to build course content and assessments, gives learners a clear place to study and track their progress, and gives administrators control over users, enrollments, and reporting.

> **Status:** Early development. Features listed below describe the planned scope; items are checked off as they ship.

---

## Table of Contents

- [Features](#features)
- [User Roles](#user-roles)
- [Tech Stack](#tech-stack)
- [Getting Started](#getting-started)
- [Configuration](#configuration)
- [Project Structure](#project-structure)
- [Running Tests](#running-tests)
- [Roadmap](#roadmap)
- [Contributing](#contributing)
- [License](#license)

---

## Features

### Courses & Content
- [ ] Create courses organized into modules and lessons
- [ ] Lesson types: text, video, PDF/documents, and external links
- [ ] Draft / published states and course scheduling
- [ ] Course categories, tags, and search

### Learning Experience
- [ ] Learner dashboard with enrolled courses and progress
- [ ] Lesson completion tracking and resume-where-you-left-off
- [ ] Certificates of completion
- [ ] Mobile-friendly interface

### Assessments
- [ ] Quizzes (multiple choice, true/false, short answer)
- [ ] Assignments with file submission and instructor grading
- [ ] Gradebook per course and per learner

### Administration
- [ ] User management and role-based access control
- [ ] Manual and self-enrollment, enrollment keys
- [ ] Reports: enrollments, completions, quiz results
- [ ] Notifications by email and in-app

### Communication
- [ ] Course announcements
- [ ] Discussion forums per course
- [ ] Learner ↔ instructor messaging

---

## User Roles

| Role | What they can do |
|------|------------------|
| **Administrator** | Manage the whole platform: users, roles, courses, categories, settings, and reports. |
| **Instructor** | Create and manage their own courses, lessons, quizzes, and assignments; grade learners; post announcements. |
| **Learner** | Enroll in courses, study lessons, take quizzes, submit assignments, and track progress. |

---

## Tech Stack

> _Update this section once the stack is finalized._

| Layer | Technology |
|-------|------------|
| Backend | _TBD_ |
| Frontend | _TBD_ |
| Database | _TBD_ |
| Authentication | _TBD_ |
| File storage | _TBD_ |

---

## Getting Started

### Prerequisites

- Git
- The runtime and package manager for the chosen stack (see [Tech Stack](#tech-stack))
- A database server

### Installation

```bash
# 1. Clone the repository
git clone https://github.com/nfrojo88/NatayeLMS.git
cd NatayeLMS

# 2. Install dependencies
#    (command depends on the stack, e.g. `composer install`, `npm install`, `pip install -r requirements.txt`)

# 3. Create your environment file
cp .env.example .env

# 4. Set up the database (run migrations and optional seed data)

# 5. Start the development server
```

Then open the app in your browser (for example `http://localhost:8000`).

---

## Configuration

Settings are read from a `.env` file in the project root. Typical values:

| Variable | Description |
|----------|-------------|
| `APP_NAME` | Display name, e.g. `Nataye LMS` |
| `APP_URL` | Base URL of the application |
| `APP_ENV` | `local`, `staging`, or `production` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Database connection |
| `MAIL_*` | Outgoing email settings for notifications |
| `STORAGE_*` | Where uploaded course files are stored |

Never commit your real `.env` file — only `.env.example`.

---

## Project Structure

> _To be filled in as the codebase takes shape._

```
NatayeLMS/
├── README.md
└── ...
```

---

## Running Tests

```bash
# Command depends on the stack, e.g.:
# php artisan test   |   npm test   |   pytest
```

---

## Roadmap

1. **Foundation** — authentication, roles, user management
2. **Courses** — course, module, and lesson management; enrollment
3. **Learning** — learner dashboard and progress tracking
4. **Assessments** — quizzes, assignments, gradebook
5. **Engagement** — announcements, forums, notifications
6. **Reporting & certificates**
7. **Localization** — multi-language support

---

## Contributing

1. Fork the repository and create a feature branch: `git checkout -b feature/my-feature`
2. Commit your changes with clear messages.
3. Push the branch and open a pull request describing what changed and why.

Please keep pull requests focused, and include tests where possible.

---

## License

_No license has been chosen yet._ Until one is added, all rights are reserved by the project owner.
