# Celestial Courts — Progress & Roadmap

_Last reviewed: 2026-12-10_

This file compares the current build against the requirements in the
[README](../README.md) and splits the remaining work into phases.

## 1. Current progress

### Summary

| Area | Status |
| --- | --- |
| Docker environment (API, Nginx, MySQL, Redis, queue, mobile) | ✅ Done |
| Database schema (migrations + models for all planned entities) | ✅ Done (no `audit_logs` table yet) |
| Auth (register / login / me / profile / password / logout, Sanctum) | ✅ Done |
| Sports API | ✅ CRUD, admin-only writes |
| Facilities API | ✅ CRUD with ownership checks (search is Phase 3) |
| Facility images API | ✅ CRUD + reorder, scoped to the facility |
| Facility operating hours API | 🟡 List + save whole week (per-day CRUD is Phase 2) |
| Courts API | ✅ CRUD, nested under facilities |
| Court schedule rules API | 🟡 List + save by day (per-rule CRUD is Phase 2) |
| Swagger / OpenAPI | ✅ Every endpoint documented |
| Authorization (roles / permissions) | 🟡 Roles + ownership enforced; staff permissions are Phase 2 |
| Amenities, court blocks, pricing, cancellation policies | 🔴 Not started |
| Availability, bookings, check-ins | 🔴 Not started |
| Payments (GCash, QR Ph) | 🔴 Not started |
| Wallets, withdrawals, revenue summaries | 🔴 Not started |
| Reviews, notifications, push device tokens | 🔴 Not started |
| Staff management, admin endpoints | 🔴 Not started |
| Automated tests | 🟡 72 feature tests for everything built so far |
| Mobile app (React Native / Expo) | 🟡 Scaffolded, no screens yet |

### Requirements check (from README "Planned Features")

**Customer**
- Register, log in, manage profile: log in and register work. Updating the profile is not built.
- Search facilities by sport, location, availability: not built. `GET /facilities` returns every facility with no filters.
- View facility details, amenities, courts, pricing: partly built. There are no amenity or pricing endpoints, and responses don't include related data.
- Book and schedule courts: not built.
- Pay with GCash / QR Ph: not built.
- Booking history and status: not built.
- Reviews and ratings: not built.

**Facility owner**
- Manage facility info and images: built, but any logged-in user can edit any facility.
- Configure sports, courts, amenities, operating hours: partly built. Amenities are missing and operating-hours CRUD is incomplete.
- Court schedules, pricing rules, cancellation policies: schedule rules are partly built. Pricing and cancellation policies are not built.
- Manage bookings and staff: not built.
- Revenue summaries, withdrawals, payment info: not built.

**Facility staff:** not built (needs authorization first).
**Administrator:** not built.

### Known issues in existing code (all fixed in Phase 1)

1. **No authorization anywhere.** Any authenticated user can create or
   delete sports, and edit or delete any facility, image or court. Roles
   and permissions are seeded but never checked.
2. **Two role seeders disagree.** `DatabaseSeeder` uses `facility-owner`
   and `facility-staff`. `RoleSeeder` uses `facility_owner`, `staff` and
   `platform_admin`, and is never called.
3. **Errors are always returned as 500 and leak internals.** Controllers
   catch `\Exception` and return `$e->getMessage()`. Not-found and
   validation errors therefore come back as 500 with raw DB or exception
   text.
4. **API Resources are never used.** Models are returned raw, so the
   user, facility and court classes in `app/Http/Resources` are unused.
   Auth responses also skip `ApiResponse`.
5. **Courts:**
   - `CourtRepository::getCourtByOwnerId` does `SELECT *` with a join to
     facilities, so the facility's `id`, `name` and `description` overwrite
     the court's in the result.
   - `show` uses `find()` and returns `null` instead of a 404.
   - `update` returns `true` instead of the court.
6. **Facility images:**
   - `index` returns images from all facilities and ignores `{facility}`.
   - `store` takes the facility id from the request body instead of the
     route.
   - `update` and `destroy` don't check that the image belongs to the
     facility.
   - Deleting an image leaves the file in storage.
7. **Routes point to methods that don't exist** and return a 500:
   - `operating-hours/{id}` show, update and destroy.
   - `courts/schedule` index, update and destroy.

   `courts/schedule` also sits awkwardly next to `courts/{court}`. Use
   nested `courts/{court}/schedule-rules` instead.
8. **Small items:**
   - Operating-hours store returns "Facility created successfully".
   - `FacilityOperatingHourServiceService` has a doubled name.
   - `CourtScheduleRuleController` and `CourtScheduleRuleService` use
     undeclared dynamic properties (deprecated in PHP 8.2+).
   - `FacilityService::create` builds slugs differently from `update` and
     doesn't handle duplicates.
   - `/auth/facility-owner/login` is the same as `/auth/login`, with no
     role check.

---

## 2. Phases

The MVP is **Phases 1–4**: customers can find a facility, see live
availability, book a court and pay at the venue, all from the iOS and
Android app. Online payments and money movement follow afterwards.

### Phase 0 — Monorepo & foundation ✅ (done 2026-12-10)
- [x] Restructure into `api/` (Laravel) + `mobile/` (Expo) under one repo
- [x] Single root `compose.yml` running API, Nginx, MySQL, Redis, queue, mobile
- [x] MySQL healthcheck so `app` and `queue` wait for the DB
- [x] Fix Redis port mapping (`6380:6379`)
- [x] Rename local folder to `celestial-courts`
- [x] Rename GitHub repo to `celestial-courts`
- [x] Update `api/.env.example` to match Docker (MySQL, Redis host `redis`)

### Phase 1 — Harden the existing API ✅ (done 2026-12-10)
- [x] Global exception handling: correct 404/422/403 responses, no leaked messages in production
- [x] Role middleware + policies (`admin`, `facility-owner`, `facility-staff`, `customer`); merge the two role seeders
- [x] Ownership checks on facilities, images, courts, hours, schedule rules
- [x] Return data through API Resources everywhere (auth included)
- [x] Fix every bug listed in "Known issues" above
- [x] Nest routes: `facilities/{facility}/courts`, `courts/{court}/schedule-rules`
- [x] Profile update + change password endpoints
- [x] Swagger docs for all existing endpoints
- [x] Feature tests for auth, sports, facilities, courts (plus images, hours, schedule rules, errors)

**API conventions set in Phase 1** (the mobile app should follow these):
- Success: `{ "message": "...", "data": ... }`. Error: `{ "message": "...", "errors"?: { "field": ["..."] } }`.
- Status codes: 401 not signed in, 403 wrong role or not the owner, 404 not found, 422 validation.
  A non-owner always gets 403, even if the payload is also invalid.
- Login and register return `data.user` and `data.token`. `data.user.roles` holds role slugs.
- Times are `HH:MM`, dates are `YYYY-MM-DD`, `day_of_week` runs 1 (Monday) to 7 (Sunday).
- Role checks are `role:` route middleware (admins always pass). Ownership checks are policies in
  `app/Policies`, and admins pass those too.

### Phase 2 — Complete owner facility setup
- [ ] Amenities: admin CRUD + attach/detach to facility
- [ ] Operating hours: complete CRUD
- [ ] Court schedule rules: complete CRUD
- [ ] Court blocks (maintenance / private closures)
- [ ] Court pricing rules (by day, time range, sport; peak/off-peak)
- [ ] Cancellation policies + rules (refund % by hours before start)
- [ ] Facility staff: invite, assign permissions, remove

### Phase 3 — Discovery, availability & booking (core)
- [ ] Facility search: sport, city/location (lat/lng radius), date availability, pagination
- [ ] Facility detail endpoint with courts, amenities, images, hours, price range
- [ ] Availability engine: hours ∩ schedule rules − blocks − existing bookings → bookable slots
- [ ] Price calculation from pricing rules
- [ ] Create booking with DB locking / unique constraint so a slot can't be double-booked; temporary hold with expiry (queue job)
- [ ] Booking lifecycle: pending → confirmed → checked-in → completed / cancelled / no-show
- [ ] Customer: booking history, cancel per policy
- [ ] Owner/staff: booking list per facility and day, manual booking, check-in
- [ ] Feature tests for availability and double-booking

### Phase 4 — Mobile app MVP (iOS & Android, runs alongside Phase 3)
- [ ] Expo Router navigation, theming, shared API client (`EXPO_PUBLIC_API_URL`)
- [ ] Auth screens; store token with `expo-secure-store`
- [ ] Customer: home/search, facility detail, slot picker, booking confirm, my bookings, profile
- [ ] Owner: facility and court management, schedule/pricing setup, today's bookings, check-in
- [ ] Error/loading states, form validation matching API rules
- [ ] Internal test builds with EAS (TestFlight + Play internal testing)

### Phase 5 — Online payments
- [ ] Pick a PH gateway that supports GCash + QR Ph (e.g. PayMongo or Xendit)
- [ ] Payment intents for bookings, gateway webhooks, `payments` / `payment_transactions`
- [ ] Unpaid hold expiry, refunds following cancellation policy
- [ ] Mobile checkout flow (in-app browser / deep-link return)

### Phase 6 — Money, engagement & notifications
- [ ] Owner wallets: credit on completed paid bookings, platform fee
- [ ] Withdrawals: request, admin approval, payout info
- [ ] Revenue and booking summaries for owners
- [ ] Reviews and ratings (only after a completed booking)
- [ ] Notifications: in-app list + Expo push (`device_tokens`), queued
- [ ] Audit log (add the missing `audit_logs` migration)

### Phase 7 — Admin & launch
- [ ] Admin endpoints: users, facilities approval, bookings, withdrawals
- [ ] Rate limiting, CORS, security review
- [ ] Production Docker config (no bind mounts, opcache, Supervisor/queue, HTTPS), CI pipeline
- [ ] App Store / Play Store submission via EAS
