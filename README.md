# Celestial Courts

A court-booking platform that helps customers discover and reserve
sports facilities, while giving facility owners tools to manage courts,
schedules, pricing, and bookings.

> **Project status:** Phases 1–4 built: the API (search, availability,
> booking with online payment) and the iOS/Android app for customers, owners
> and staff. Online payments run on a test checkout until PayMongo keys are
> added; store builds are next.
> See [docs/ROADMAP.md](docs/ROADMAP.md) for progress and phases.

## Table of Contents

- [Overview](#overview)
- [Planned Features](#planned-features)
- [What Works Today](#what-works-today)
- [Technology Stack](#technology-stack)
- [Architecture](#architecture)
- [Project Structure](#project-structure)
- [Getting Started](#getting-started)
- [Mobile App](#mobile-app)
- [API Documentation](#api-documentation)
- [Authentication](#authentication)
- [Development Workflow](#development-workflow)
- [Testing](#testing)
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

> Features above describe the planned product scope. See
> [What Works Today](#what-works-today) for the current build.

## What Works Today

All of this is in the API (see Swagger). The mobile app covers everything below except where noted.

| Who | Built | Not yet |
| --- | --- | --- |
| Customer | Register, log in, profile and password; search facilities by name or area (street, barangay, city), a city, **near me** or **near a place** they type, like "IT Park" (within 10 km, nearest first; places come from OpenStreetMap), sport and date, or by a time range (e.g. 5–8 PM) to list the courts free for all of it; facility detail with photos, courts and their photos, amenities, hours, price range and cancellation policy (photos open full screen); court availability; book and **pay online** (GCash, Maya, QR Ph, card through PayMongo; the time is held for 15 minutes while they pay, and paying confirms it); **weekly bookings** (same court and time for 2–8 weeks, previewed first, all weeks paid upfront in one payment, cancel one week or all those left); booking history; cancel with an automatic refund per the policy | Reviews |
| Facility owner | Facilities (map position filled in from the address) and their photo galleries; courts, each with a photo; amenities; operating hours; schedule rules; pricing rules; cancellation policies; staff (create, edit, enable/disable, reset password, remove) with per-facility permissions; booking list with how each booking was paid, manual bookings (paid at the desk), "paid at the desk" for customers who pay in cash instead of online, check-in, no-shows; **block courts** once or every week for events (no payment), with booked times listed and skippable; **reports** (revenue, bookings, court use, busiest times, top customers); **activity log** of what the owner and staff did; **customer list** with each customer's bookings. All of this is in the app too, except amenities, schedule rules and cancellation policies | Withdrawals, payout info |
| Facility staff | Only the facilities they work at, and whatever the owner grants there: `manage-courts`, `manage-schedules` (schedule rules and blocks; opening hours are the owner's only), `manage-pricing`, `manage-bookings` (book for customer accounts, confirm and cancel), `check-in` (see bookings, blocks and customers, book walk-ins, check in). Same tabs as owners: Bookings (customers' bookings), Manage, Profile | |
| Administrator | Manage sports and the amenity catalogue; passes every ownership check | Admin endpoints for users, approvals and withdrawals |

## Technology Stack

| Area | Technology |
| --- | --- |
| Backend API | Laravel 13 / PHP 8.4 |
| Database | MySQL 8.4 |
| Authentication | Laravel Sanctum |
| API documentation | L5-Swagger / OpenAPI |
| Web server | Nginx |
| Background work | Laravel queue worker and scheduler |
| Cache / queue support | Redis |
| Local environment | Docker Compose |
| Mobile app | React Native (Expo, TypeScript), iOS and Android |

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

Authorization sits beside this: `role:` route middleware checks roles, and
policies in `app/Policies` check ownership and staff permissions (admins
pass both).

### Layer Responsibilities

- **Controllers:** Handle HTTP requests and return API responses.
- **Form Requests:** Validate incoming request data.
- **Services:** Coordinate business rules and workflows.
- **Repository Contracts:** Define repository interfaces.
- **Repositories:** Handle database queries and persistence.
- **Models:** Represent database entities and relationships.
- **API Resources:** Format model data for API responses.
- **Policies:** Decide who may act on a facility, court or booking.
- **Jobs and commands:** Expire unconfirmed booking holds and complete
  finished bookings (queue worker and scheduler).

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
│   └── Commands/      # bookings:expire-holds, bookings:complete-finished
├── Contracts/
│   └── Repositories/
├── Enums/             # UserRole, StaffPermission, BookingStatus
├── Exceptions/
├── Helpers/           # ApiResponse
├── Http/
│   ├── Controllers/
│   ├── Middleware/
│   ├── Requests/
│   └── Resources/
├── Jobs/
├── Models/
├── OpenApi/           # Swagger attributes (Components/, Paths/)
├── Policies/
├── Providers/
├── Repositories/
├── Services/
└── Support/

config/booking.php     # slot length, hold time, booking limits
config/services.php    # geocoding (OpenStreetMap; GEOCODING_* env to change it)
routes/
database/
├── factories/
├── migrations/
└── seeders/
    └── images/        # placeholder photos for CebuTestDataSeeder
tests/
├── Feature/
└── Unit/
```

## Getting Started

### Prerequisites

- Docker Desktop
- Docker Compose
- Git

### 1. Clone the repository

```bash
git clone https://github.com/cinio/celestial-courts.git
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

Link the public disk so uploaded photos are served at `/storage`:

```bash
docker compose exec app php artisan storage:link
```

Photos can be up to 5 MB. `compose.yml` mounts `api/docker/php/uploads.ini`
(PHP accepts uploads up to 6 MB) and the Nginx config allows 8 MB request
bodies.

**Updating an existing setup?** After pulling, run the new migrations,
link storage if you haven't, and restart the API containers so the upload
limits apply:

```bash
docker compose exec app php artisan migrate
docker compose exec app php artisan storage:link
docker compose up -d --force-recreate app nginx
```

Seed roles, permissions and demo data:

```bash
docker compose exec app php artisan db:seed
```

The seeder fills the database with test data for every feature (it takes
about a minute). Start over with `php artisan migrate:fresh --seed`. Every
account's password is `password`, and development builds of the app have
buttons on the sign-in screen that fill each one in.

- **11 facilities across 3 owners**: the two demo facilities in Makati
  and Taguig, plus nine real badminton and pickleball venues in Cebu City
  (real names and addresses; courts, prices, hours and bookings are
  invented). Each venue and court has a placeholder photo: drawings from
  `api/database/seeders/images`, not pictures of the real venues.
- **Five weeks of past bookings** at every facility (completed,
  no-shows, cancellations, walk-ins, phone bookings by staff), so Reports,
  Customers and Activity have data.
- **The coming week**: bookings, a hold at each facility for staff to
  confirm, and court blocks: weekly league nights, a weekend tournament,
  maintenance blocked by staff.
- **Weekly bookings**: the test customer has two; others have one each,
  one is cancelled, and one has a week cancelled by the venue.
- **Staff** for every owner, with different permissions; Liza's
  `liza.weekend` is disabled.

| Who | Sign in with | Facilities / what they can do |
| --- | --- | --- |
| Admin | `admin@celestialcourts.test` | Everything; admin website at `/admin` |
| Customer | `customer@celestialcourts.test` | Bookings and weekly bookings |
| Owner | `owner@celestialcourts.test` | Celestial Sports Center, Celestial Pickleball Arena, Pickle Pop Cebu |
| Owner | `ramon.owner@celestialcourts.test` | MetroSports Center, City Sports Club Cebu, The Courts of Cebu, The Paddle House |
| Owner | `liza.owner@celestialcourts.test` | CentCom Badminton Court, Homecourt Cebu, 88th Pickleclub, Superior Pickleball Court |
| Staff | `staff@celestialcourts.test` | Celestial Sports Center: schedules, check-in |
| Staff | `frontdesk` | Celestial Sports Center: bookings, check-in |
| Staff | `demo.coach` | Pickle Pop Cebu: bookings, check-in, schedules |
| Staff | `ramon.desk` | MetroSports Center: bookings, check-in |
| Staff | `ramon.ops` | All of Ramon's venues: schedules, courts, prices, check-in |
| Staff | `liza.desk` | CentCom Badminton Court: check-in (and walk-ins) |
| Staff | `liza.manager` | All of Liza's venues: bookings, check-in, schedules, courts, prices |

Staff accounts other than `staff@celestialcourts.test` sign in with a
username (no email). Owners and staff only see the facilities they own or
work at. Staff at one facility open the app straight on its day view;
the facility list only shows for staff the owner has at several. In the app they have no Explore tab: their tabs are **Bookings**
(what customers booked there, filterable by facility and searchable, with a
Walk-in booking button), **Manage** and **Profile**.

### Admin panel

Admins manage the platform on the web at `http://localhost:8081/admin`
(Laravel + Filament): a dashboard with platform totals and bookings per
day, users (search, roles, activate/deactivate, reset passwords),
facilities with their courts and staff, all bookings (read-only), and the
sports and amenities catalogue. Only active admin accounts can sign in.
The PHP image needs the `intl` extension for it; after pulling this
change, rebuild with `docker compose build app queue scheduler`.

### Staff accounts

A facility owner adds staff in the app (Manage → facility → Staff), in
one of two ways: create an account with a **username** and password (no
email needed; the person signs in with the username), or add someone who
already has an account by their email. The owner can edit and reset the
password of accounts they created; removing such an account from the
last facility it works at deactivates it. People who registered
themselves keep control of their own details and password.


### 7. Clear cached configuration

```bash
docker compose exec app php artisan optimize:clear
```

### 8. Verify the application

Check container status and use the host port configured in
`compose.yml`.

Example, if Nginx is mapped to port `8081`:

- Application base URL: `http://localhost:8081`
- Swagger UI: `http://localhost:8081/api/documentation`
- Expo dev server (Metro): `http://localhost:8082`

The actual URLs depend on your local Docker and Nginx configuration.

## Mobile App

The app in `mobile/` is built with Expo SDK 58 (React Native + TypeScript)
and targets iOS and Android. One app serves everyone: customers see
Explore, Bookings and Profile; owners and staff also get a Manage tab.

| Area | What it does |
| --- | --- |
| Explore | Pick a day and a time range (e.g. 5–8 PM) to see the courts free for all of it, with the total price and a one-tap hold; or search by name and sport. Results show each venue's cover photo and the free courts' photos. Facility detail with a photo gallery, courts with photos, hours, amenities, prices and the cancellation policy. Tap any photo to view it full screen: swipe between photos, pinch to zoom (iOS) |
| Booking | Pick a day and contiguous hourly slots, book and pay online on the checkout page (15 minutes to pay, with a countdown); see how it was paid and what was refunded |
| Bookings | Upcoming, past and cancelled; cancel with the refund the booking's own rules give |
| Manage | The day's bookings with check-in, no-show and cancel; manual bookings for walk-ins or accounts; courts and court photos; facility photos (add, set the cover, delete); opening hours; prices; facility details. Buttons follow the user's staff permissions |
| Profile | Edit profile, change password, sign out |

Code layout (`mobile/src`): `app/` holds the Expo Router screens (every
file is a route), `components/` shared UI, and `lib/` the API client,
auth (token in `expo-secure-store`), types and helpers.

**On a physical phone (Expo Go):**

1. Install Expo Go from the App Store or Play Store.
2. In the root `.env`, set `HOST_LAN_IP` to your machine's LAN IP
   (macOS: `ipconfig getifaddr en0`) and
   `EXPO_PUBLIC_API_URL=http://<LAN-IP>:8081/api`.
3. Run `docker compose up -d mobile`, then `docker compose logs -f mobile`
   and scan the QR code. The phone must be on the same Wi-Fi.
4. Sign in with a demo account. Development builds show buttons that fill
   them in.

**On a simulator or emulator:** you can also run Expo outside Docker
with `cd mobile && npm install && npx expo start`, then press `i` for
the iOS Simulator or `a` for the Android Emulator. The Android emulator
reaches your computer at `10.0.2.2`, so set
`EXPO_PUBLIC_API_URL=http://10.0.2.2:8081/api` in `mobile/.env`.

**Checks** (run before a pull request):

```bash
cd mobile
npm run typecheck
npm run lint
npx expo-doctor
```

Add Expo packages with `npx expo install <package>` so the versions
match the SDK. The `mobile` container runs `npm install` on start, so a
restart (`docker compose restart mobile`) picks up new packages.

**Store builds (EAS):** `mobile/eas.json` has a `preview` profile
(internal installs) and a `production` profile (TestFlight and Google
Play internal testing). You need an Expo account, an Apple Developer
account and a Google Play developer account. Set the real API URLs in
`eas.json` first, then:

```bash
cd mobile
npx eas-cli@latest build --platform all --profile production
npx eas-cli@latest submit --platform ios --profile production
npx eas-cli@latest submit --platform android --profile production
```

## API Documentation

API documentation is provided through OpenAPI and L5-Swagger.

Every endpoint is documented. Open:

```text
http://localhost:8081/api/documentation
```

Log in with `POST /auth/login`, then press **Authorize** and paste the
token. Everything except register and login needs it.

After changing the `#[OA\...]` attributes in `app/OpenApi`, regenerate
the docs:

```bash
docker compose exec app php artisan l5-swagger:generate
```

## Authentication

Authentication is implemented using Laravel Sanctum.

| Method | Endpoint | Purpose |
| --- | --- | --- |
| POST | `/api/auth/register` | Register a customer account |
| POST | `/api/auth/login` | Log in |
| POST | `/api/auth/facility-owner/login` | Log in, facility owners and staff only |
| GET | `/api/auth/me` | Get the signed-in user |
| PUT | `/api/auth/profile` | Update name, email and phone |
| PUT | `/api/auth/password` | Change password (signs out other devices) |
| POST | `/api/auth/logout` | Log out |

Login and register return `data.user` (with role slugs in `roles`) and
`data.token`. Send the token as `Authorization: Bearer <token>`.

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

# Follow the queue worker and scheduler
docker compose logs -f queue scheduler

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

Paginated lists (facility search, bookings) add `meta`:

```json
{
    "message": "Facilities retrieved successfully.",
    "data": [],
    "meta": { "current_page": 1, "per_page": 20, "total": 42, "last_page": 3 }
}
```

Errors have a `message`, plus `errors` for validation:

```json
{
    "message": "The given data was invalid.",
    "errors": { "start_at": ["Some of that time is no longer available."] }
}
```

Status codes: 401 not signed in, 403 not allowed, 404 not found, 409 slot
just taken, 422 validation. Server errors only say `"Server error."`
unless `APP_DEBUG` is on. Build responses with the `ApiResponse` helper.

Booking times (`start_at`, `end_at`) are facility-local
`YYYY-MM-DD HH:MM` (Asia/Manila). Other timestamps are ISO 8601 UTC.

## Testing

The tests run inside the `app` container against an in-memory SQLite
database, so they never touch your MySQL data:

```bash
docker compose exec app php artisan test
```

A pre-commit hook runs PHP CS Fixer on staged PHP files.

## Roadmap

The full progress check and phase breakdown live in
[docs/ROADMAP.md](docs/ROADMAP.md).

- [x] Phase 0 — Monorepo & Docker foundation
- [x] Phase 1 — Harden the existing API (authorization, errors, resources, bug fixes, tests)
- [x] Phase 2 — Complete owner facility setup (amenities, blocks, pricing, cancellation, staff)
- [x] Phase 3 — Discovery, availability & booking
- [x] Phase 4 — Mobile app MVP (iOS & Android); store builds still to run
- [x] Phase 5 — Online payments (GCash, Maya, QR Ph, cards via PayMongo; test checkout until keys are added)
- [ ] Phase 6 — Wallets, withdrawals, reviews, notifications
- [ ] Phase 7 — Admin & production launch

## Contributing

1.  Create a feature branch.
2.  Keep controllers focused on HTTP handling.
3.  Put business workflows in services and database access in
    repositories.
4.  Validate input using Form Requests.
5.  Update API documentation when endpoints or schemas change.
6.  Add or update tests, and run `php artisan test` before opening a
    pull request.

## License

Add the project's license and copyright information here before public
distribution.
