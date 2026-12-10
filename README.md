# Celestial Courts

A court-booking platform that helps customers discover and reserve
sports facilities, while giving facility owners tools to manage courts,
schedules, pricing, and bookings.

> **Project status:** Backend API in active development; mobile app scaffolded.
> See [docs/ROADMAP.md](docs/ROADMAP.md) for progress and phases.

## Table of Contents

- [Overview](#overview)
- [Planned Features](#planned-features)
- [Technology Stack](#technology-stack)
- [Architecture](#architecture)
- [Project Structure](#project-structure)
- [Getting Started](#getting-started)
- [Mobile App](#mobile-app)
- [API Documentation](#api-documentation)
- [Authentication](#authentication)
- [Development Workflow](#development-workflow)
- [Roadmap](#roadmap)

## Overview

Celestial Courts is designed to centralize sports court reservations for
activities such as badminton and pickleball. Customers can search for
facilities and book available courts. Facility owners and staff can
manage facility information and operations. Administrators can oversee
platform activity.

The project is a monorepo: a Laravel API backend (`api/`), a MySQL
database, and a React Native (Expo) mobile app for iOS and Android
(`mobile/`). Everything runs from one Docker Compose file.

## Planned Features

### Customer

- Register, log in, and manage a profile.
- Search facilities by sport, location, and availability.
- View facility details, amenities, courts, and pricing.
- Book and schedule courts.
- Pay using supported payment methods, including GCash and QR Ph.
- View booking history and booking status.
- Submit reviews and ratings.

### Facility Owner

- Create and manage facility information and images.
- Configure sports, courts, amenities, and operating hours.
- Set court schedules, pricing rules, and cancellation policies.
- Manage bookings and facility staff.
- View booking and revenue summaries.
- Manage eligible withdrawals and payment information.

### Facility Staff

- Access facility operations according to permissions assigned by the
  owner.
- Assist with booking management and check-ins.

### Administrator

- View platform users and bookings.
- Manage platform-level data and operations.

> Features above describe the planned product scope. Availability in the
> current build may vary.

## Technology Stack

Area Technology

---

Backend API Laravel / PHP
Database MySQL 8.4
Authentication Laravel Sanctum
API documentation L5-Swagger / OpenAPI
Web server Nginx
Queue Laravel queue worker
Cache / queue support Redis
Local environment Docker Compose
Mobile app React Native (Expo, TypeScript) — iOS & Android

## Architecture

The backend follows a layered structure using controllers, request
validation, services, repository contracts, and repository
implementations.

```text
Client (Mobile App / API Client)
            |
            v
        Controller
            |
            v
       Form Request
            |
            v
         Service
            |
            v
   Repository Contract
            |
            v
       Repository
            |
            v
          Model
            |
            v
         MySQL
```

### Layer Responsibilities

- **Controllers:** Handle HTTP requests and return API responses.
- **Form Requests:** Validate incoming request data.
- **Services:** Coordinate business rules and workflows.
- **Repository Contracts:** Define repository interfaces.
- **Repositories:** Handle database queries and persistence.
- **Models:** Represent database entities and relationships.
- **API Resources:** Format model data for API responses.

## Project Structure

```text
celestial-courts/
├── compose.yml        # runs every service
├── .env.example       # compose variables (LAN IP, mobile API URL)
├── docs/
│   └── ROADMAP.md     # progress and phases
├── api/               # Laravel API
└── mobile/            # React Native (Expo) app
```

Representative backend structure (inside `api/`):

```text
app/
├── Console/
│   └── Commands/
├── Contracts/
│   └── Repositories/
├── Http/
│   ├── Controllers/
│   ├── Requests/
│   └── Resources/
├── Models/
├── OpenApi/
├── Providers/
├── Repositories/
└── Services/

bootstrap/
routes/
database/
├── factories/
├── migrations/
└── seeders/
```

## Getting Started

### Prerequisites

- Docker Desktop
- Docker Compose
- Git

### 1. Clone the repository

```bash
git clone <repository-url> celestial-courts
cd celestial-courts
```

### 2. Configure environment variables

There are two env files:

```bash
cp .env.example .env            # compose variables (LAN IP, mobile API URL)
cp api/.env.example api/.env    # Laravel settings
```

In `api/.env` use the Docker service names: `DB_HOST=mysql`,
`DB_DATABASE=celestial_courts`, `DB_USERNAME=celestial`,
`DB_PASSWORD=secret`, `REDIS_HOST=redis`, `REDIS_PORT=6379`. Do not
commit secrets or production credentials.

### 3. Start the containers

```bash
docker compose up -d --build
```

Check the container status:

```bash
docker compose ps
```

### 4. Install dependencies

If dependencies are not already installed in the application container:

```bash
docker compose exec app composer install
```

### 5. Generate the application key

```bash
docker compose exec app php artisan key:generate
```

### 6. Run database migrations

```bash
docker compose exec app php artisan migrate
```

If your project uses seeders in your local environment, run them with:

```bash
docker compose exec app php artisan db:seed
```

### 7. Clear cached configuration

```bash
docker compose exec app php artisan optimize:clear
```

### 8. Verify the application

Check container status and use the host port configured in your
`docker-compose.yml`.

Example, if Nginx is mapped to port `8081`:

- Application base URL: `http://localhost:8081`
- Swagger UI: `http://localhost:8081/api/documentation`
- Expo dev server (Metro): `http://localhost:8082`

The actual URLs depend on your local Docker and Nginx configuration.

## Mobile App

The app in `mobile/` is built with Expo (React Native + TypeScript) and
targets iOS and Android. The `mobile` container runs the Expo dev server
on port `8082`.

**On a physical phone (Expo Go):**

1. Install Expo Go from the App Store or Play Store.
2. In the root `.env`, set `HOST_LAN_IP` to your machine's LAN IP
   (macOS: `ipconfig getifaddr en0`) and
   `EXPO_PUBLIC_API_URL=http://<LAN-IP>:8081/api`.
3. Run `docker compose up -d mobile`, then `docker compose logs -f mobile`
   and scan the QR code. The phone must be on the same Wi-Fi.

**On a simulator or emulator:** you can also run Expo outside Docker
with `cd mobile && npm install && npx expo start`, then press `i` for
the iOS Simulator or `a` for the Android Emulator.

Add Expo packages with `npx expo install <package>` so the versions
match the SDK. If you add dependencies, rebuild the container with
`docker compose up -d --build mobile`.

## API Documentation

API documentation is provided through OpenAPI and L5-Swagger.

When the documentation route is configured, open:

```text
http://localhost:8081/api/documentation
```

Use the URL and port configured for your environment. Protected
endpoints may require a Sanctum bearer token.

## Authentication

Authentication is implemented using Laravel Sanctum.

Current authentication endpoints include:

Method Endpoint Purpose

---

POST `/api/auth/register` Register an account
POST `/api/auth/login` Log in
GET `/api/auth/me` Get the authenticated user
POST `/api/auth/logout` Log out

The `me` and `logout` endpoints require authentication. Confirm the
current route definitions in `routes/api.php` before using this table as
an API contract.

## Development Workflow

Useful Docker and Artisan commands:

```bash
# Start services
docker compose up -d

# Stop services
docker compose down

# View running containers
docker compose ps

# Follow application logs
docker compose logs -f app

# Follow Expo / Metro logs (QR code)
docker compose logs -f mobile

# Run Artisan commands
docker compose exec app php artisan <command>

# Clear Laravel caches
docker compose exec app php artisan optimize:clear

# List API routes
docker compose exec app php artisan route:list --path=api
```

### API Response Convention

The API uses a consistent response structure.

Success example:

```json
{
    "message": "Sport updated successfully.",
    "data": {}
}
```

Error example:

```json
{
    "message": "The request could not be completed.",
    "error": null
}
```

Use the project's `ApiResponse` helper where applicable and keep error
details safe for production.

## Roadmap

The full progress check and phase breakdown live in
[docs/ROADMAP.md](docs/ROADMAP.md).

- [x] Phase 0 — Monorepo & Docker foundation
- [ ] Phase 1 — Harden the existing API (authorization, errors, resources, bug fixes, tests)
- [ ] Phase 2 — Complete owner facility setup (amenities, blocks, pricing, cancellation, staff)
- [ ] Phase 3 — Discovery, availability & booking
- [ ] Phase 4 — Mobile app MVP (iOS & Android)
- [ ] Phase 5 — Online payments (GCash, QR Ph)
- [ ] Phase 6 — Wallets, withdrawals, reviews, notifications
- [ ] Phase 7 — Admin & production launch

## Contributing

1.  Create a feature branch.
2.  Keep controllers focused on HTTP handling.
3.  Put business workflows in services and database access in
    repositories.
4.  Validate input using Form Requests.
5.  Update API documentation when endpoints or schemas change.
6.  Test changes before opening a pull request.

## License

Add the project's license and copyright information here before public
distribution.
