# Celestial Courts — Progress & Roadmap

_Last reviewed: 2026-12-10_

This file compares the current build against the requirements in the
[README](../README.md) and splits the remaining work into phases.

## 1. Current progress

### Summary

| Area | Status |
| --- | --- |
| Docker environment (API, Nginx, MySQL, Redis, queue, scheduler, mobile) | ✅ Done |
| Database schema (migrations + models for all planned entities) | ✅ Done (staff actions go to `activity_logs`; the unused `audit_logs` table is still there) |
| Auth (register / login / me / profile / password / logout, Sanctum) | ✅ Done |
| Sports API | ✅ CRUD, admin-only writes |
| Facilities API | ✅ CRUD with ownership checks; search by name, city, sport, distance, date and time range |
| Photos API | ✅ Facility gallery (CRUD, reorder, cover) and one photo per court |
| Facility operating hours API | ✅ Save whole week + per-day CRUD |
| Courts API | ✅ CRUD, nested under facilities |
| Court schedule rules API | ✅ Save by day + per-rule CRUD |
| Swagger / OpenAPI | ✅ Every endpoint documented |
| Authorization (roles / permissions) | ✅ Roles, ownership, per-facility staff permissions |
| Amenities, court blocks, pricing, cancellation policies | ✅ Done |
| Availability, bookings, check-ins | ✅ Slots, holds, confirm, cancel with refunds, check-in, manual bookings |
| Payments (GCash, QR Ph) | 🔴 Not started |
| Owner reports, activity log, customer list | ✅ Done (API and app) |
| Court blocks for events, weekly | ✅ Once or every week, several courts at once; conflicts listed or skipped |
| Weekly bookings (customers) | ✅ 2–8 weeks, preview first, each week paid at the venue |
| Wallets, withdrawals | 🔴 Not started |
| Reviews, notifications, push device tokens | 🔴 Not started |
| Staff management | ✅ Create username accounts (no email) or add by email, permissions, edit, reset password, remove; mobile Staff screens |
| Admin panel | ✅ Filament at /admin: dashboard, users, facilities, bookings (read-only), sports, amenities; 🔴 approvals and withdrawals not started |
| Automated tests | 🟡 216 API tests for everything built so far (SQLite and MySQL); no app UI tests yet |
| Mobile app (React Native / Expo) | ✅ Customer, owner and staff screens; 🟡 store builds not run yet |

### Requirements check (from README "Planned Features")

Status after Phase 4 and the changes made since (time search, photos). Everything marked built is
in the API; the app covers it unless noted.

**Customer**
- Register, log in, manage profile: ✅ built (profile and password too).
- Search facilities by sport, location, availability: ✅ built (name, city, sport, distance, date, and a
  time range that lists the courts free for all of it). "Near me" is API-only for now.
- View facility details, amenities, courts, pricing: ✅ built (detail with photos, court photos, price
  range and cancellation policy; per-slot prices in availability). Photos open full screen.
- Book and schedule courts: ✅ built (hold, then confirm; pay at the venue). Weekly bookings too:
  the same court and time for 2–8 weeks, each week paid at the venue (see "Owner and staff tools" below).
- Pay with GCash / QR Ph: ✅ built (PayMongo hosted checkout; a fake test checkout runs until keys are added).
- Booking history and status: ✅ built (upcoming, past, cancelled).
- Reviews and ratings: 🔴 Phase 6.

**Facility owner**
- Manage facility info and images: ✅ built. The gallery is owner-only; court photos need
  `manage-courts`. In the app: add photos, pick the cover, delete, set court photos.
- Configure sports, courts, amenities, operating hours: ✅ built (sports are an admin catalogue).
- Court schedules, pricing rules, cancellation policies: ✅ built.
- Manage bookings and staff: ✅ built (booking list, manual bookings, confirm, cancel, check-in, no-shows,
  court blocks, customer list; staff accounts by username or email).
- Revenue summaries: ✅ built (Reports). Activity log of owner and staff actions: ✅ built.
- Withdrawals, payment info: 🔴 Phase 6.

**Facility staff:** ✅ built. Per-facility permissions: `manage-courts`, `manage-schedules`,
`manage-pricing`, `manage-bookings`, `check-in`.
**Administrator:** 🟡 web admin panel (Filament, `/admin`): platform dashboard, users,
facilities, bookings, sports and amenities; passes every ownership check in the API.
Facility approvals and withdrawals are still Phase 7.

### Known issues in the original code (all fixed in Phase 1)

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
- [x] Single root `compose.yml` running API, Nginx, MySQL, Redis, queue, mobile (scheduler added in Phase 3)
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
  Paginated lists (added in Phase 3) also have `meta: { current_page, per_page, total, last_page }`.
- Status codes: 401 not signed in, 403 wrong role or not the owner, 404 not found, 422 validation.
  A non-owner always gets 403, even if the payload is also invalid.
- Login and register return `data.user` and `data.token`. `data.user.roles` holds role slugs.
- Times are `HH:MM`, dates are `YYYY-MM-DD`, `day_of_week` runs 1 (Monday) to 7 (Sunday).
- Role checks are `role:` route middleware (admins always pass). Ownership checks are policies in
  `app/Policies`, and admins pass those too.

### Phase 2 — Complete owner facility setup ✅ (done 2026-12-10)
- [x] Amenities: admin CRUD + set a facility's amenities (`PUT /facilities/{facility}/amenities`)
- [x] Operating hours: complete CRUD
- [x] Court schedule rules: complete CRUD
- [x] Court blocks (maintenance / private closures)
- [x] Court pricing rules (by day, time range, season; peak/off-peak). Rules are per court, and a court has one sport.
- [x] Cancellation policies + rules (refund % by hours before start)
- [x] Facility staff: add by email, assign permissions, remove

**Decisions made in Phase 2**
- **Staff are added by the email of an existing account.** Real email invitations need mail and
  notifications (Phase 6). Staff permissions are per facility (new `facility_staff_permission` table):
  `manage-courts`, `manage-schedules` (schedule rules, blocks; hours were later made owner-only), `manage-pricing` (pricing,
  cancellation policies). Facility details, images, amenities and staff stay owner-only.
- **Booking date-times are facility-local wall-clock times** (`YYYY-MM-DD HH:MM`, Asia/Manila,
  `config('app.local_timezone')`), stored without conversion. Court blocks use this; bookings should too.
- **Pricing precedence:** a booking hour uses the most specific active rule that matches, in this order:
  day + time > day only > time only > base price (neither). Two rules of the same kind can't overlap,
  so the result is never ambiguous. The availability and price engine in Phase 3 implements this lookup.
- **Refunds:** the rule with the largest `hours_before_booking` that is still met applies. No matching
  rule means no refund. See `CancellationPolicy::refundPercentageFor()`.
- **Court blocks are private** to the owner, staff with `manage-schedules`, and admins. Customers will
  only see the slot as unavailable.

**Carry into Phase 3**
- Snapshot the cancellation rules (and price) onto the booking when it is made. Today a booking only
  points at a policy, so editing the policy later would change the terms of existing bookings.
- Creating a court block over existing bookings should warn the owner, or be refused. (Done for blocks made
  from the facility, `POST /facilities/{facility}/blocks`; the older per-court endpoint still allows it.)

### Phase 3 — Discovery, availability & booking (core) ✅ (done 2026-12-10)
- [x] Facility search: name, sport, city, lat/lng radius (nearest first, `distance_km`), date availability, pagination (`meta`)
- [x] Facility detail with courts, amenities, images, hours, sports, price range and default cancellation policy
- [x] Availability engine: hours ∩ schedule rule − blocks − occupying bookings → slots (`GET /courts/{court}/availability`, `GET /facilities/{facility}/availability`)
- [x] Price calculation from pricing rules (`PricingService`, the Phase 2 precedence)
- [x] Booking with a court row lock plus a unique `(court_id, start_at)` index on `booking_slots` (a race that slips through gets 409); 10-minute hold expired by a queued job and a scheduled sweep
- [x] Lifecycle: pending → confirmed → checked_in → completed, or cancelled / no_show / expired
- [x] Customer: booking history (`scope=upcoming|past|cancelled`), cancel with the copied refund rules
- [x] Owner/staff: booking list per facility (date, status, court), manual booking (account email or walk-in guest), check-in, no-show
- [x] Feature tests for availability, double-booking, holds, refunds, permissions and search

**Decisions made in Phase 3**
- **Payment (Phase 5):** `POST /bookings` holds the slots (pending, `hold_expires_at`);
  `POST /bookings/{id}/pay` opens the checkout and paying confirms. Staff `confirm` = paid at the desk.
  Limits (`config/booking.php`): 60-minute slots, 10-minute holds, 3 unconfirmed holds per customer,
  6 slots per booking, 60 days ahead.
- **Each booked hour is a `booking_slots` row** with a unique `(court_id, start_at)`. Bookings of one
  court are also serialised by locking the court row. Cancelling or expiring deletes the slot rows.
- **Bookings copy their terms:** the price per slot (`price_breakdown`) and the default policy's rules
  (`cancellation_rules`). Later edits to prices or the policy don't change existing bookings.
- **Refunds:** customers cancel before the start and get the copied rule's percentage. Cancelling an
  unconfirmed hold, or the facility cancelling, is 100%. No-shows keep their slot.
- **New staff permissions:** `manage-bookings` (list, manual booking, cancel, check-in) and `check-in`
  (list, check-in, no-show).
- **Lapsed holds stop counting at once** (availability ignores them). The job, the
  `bookings:expire-holds` sweep (every minute) and `bookings:complete-finished` (every 5 minutes) only
  tidy up. The new `scheduler` compose service runs `schedule:work`.
- **`GET /facilities` is now paginated** (`meta`). `?mine=1` stays an unpaginated list.

**Carry into Phase 4/5**
- Date filtering in search checks availability in PHP for each candidate. That's fine at launch
  volumes; cache it or precompute if it gets slow.
- Court blocks over existing bookings (from Phase 2) are still allowed silently.

### Phase 4 — Mobile app MVP (iOS & Android) ✅ (done 2026-12-10, store builds pending)
- [x] Expo Router navigation, theming, shared API client (`EXPO_PUBLIC_API_URL`)
- [x] Auth screens; store token with `expo-secure-store`
- [x] Customer: home/search, facility detail, slot picker, booking confirm, my bookings, profile
- [x] Owner: facility and court management, opening hours and pricing setup, the day's bookings, check-in, no-show, manual booking
- [x] Error/loading states, form validation matching API rules (API field errors shown under each input)
- [ ] Internal test builds with EAS (TestFlight + Play internal testing): `eas.json` is ready; needs an
  Expo account, Apple and Google developer accounts, and real API URLs

**Decisions made in Phase 4**
- **One app for every role.** Customers get Explore, Bookings and Profile. Owners, staff and admins
  also get Manage. `GET /facilities?mine=1` now returns each facility's `membership`
  (`role`, `permissions`) so the app only shows what the user may do; the API still enforces it.
- **Expo Router with `Stack.Protected`** for signed-in/out screens; JS tabs from `expo-router`
  (they work in Expo Go). TanStack Query handles fetching, caching and refresh.
- **Times stay facility-local.** The app compares booking times to "now" in UTC+8 (Manila), whatever
  the phone's time zone, and shows the hold countdown from `hold_expires_at`.
- **Icons:** `@expo/vector-icons` (Ionicons). Expo plans to deprecate it; switching needs a
  development build, so it waits until Expo Go is no longer the main way to test.
- **API fix:** a request without `Accept: application/json` and no token got a 500 (redirect to a
  missing login route). It now gets a JSON 401.

**Changed after Phase 4: search by time.** Customers pick a day and a time range (for example
5–8 PM). `GET /facilities` takes `start_time` and `end_time` with `date`, returns only facilities with
a court free for the whole range (up to 6 hours), and lists those courts in `available_courts` with the
total price. In the app, each court has a Hold button that books exactly that time.

**Changed after Phase 4: photos.** Courts have one photo each (`POST`/`DELETE /courts/{court}/image`,
`image_url` on courts and `available_courts`); facilities keep their gallery. Search results and
`?mine=1` include each facility's `cover_image`. In the app, results show the cover and court photos,
the facility page shows the gallery and court photos, and owners add photos, pick the cover and set
court photos from their phone (`expo-image-picker`). Tapping any photo opens a full-screen viewer:
swipe between photos, pinch to zoom on iOS. Uploads go up to 5 MB, so nginx and PHP now accept
bodies up to 8 MB (`api/docker/php/uploads.ini`, mounted by `compose.yml`).

**Test data.** `CebuTestDataSeeder` (now run by `db:seed`) adds nine real badminton and pickleball venues in Cebu City (real
names and addresses; courts, prices, hours and bookings invented), each with placeholder photos:
drawings made by `api/database/seeders/images/make_court_images.py`, not pictures of the real venues.

**Carry into later phases**
- Pinch-to-zoom works on iOS only. Android shows photos full screen without zoom; adding it needs
  `react-native-gesture-handler` and `react-native-reanimated`.
- In the app, owners can't yet reorder photos, add captions or manage amenities, schedule rules or cancellation
  policies. The API supports all of them. (Court blocks and staff are in the app now.)
- "Near me" search needs `expo-location` and the user's permission.
- Booking times are UTC+8 only. A facility outside the Philippines would need a per-facility time zone.
- No automated UI tests yet. Typecheck, lint and expo-doctor run clean, and the app bundles for iOS
  and Android. Photo uploads from a phone and the viewer have not yet been tried on a device.

### Owner and staff tools, weekly bookings ✅ (done 2026-12-12)
- [x] Owners: add, edit, enable/disable, reset password and remove staff (username accounts need no email)
- [x] Block courts for events or maintenance, no payment: several courts at once, once or every week
      for up to 52 weeks (`POST /facilities/{facility}/blocks`). Booked or already blocked times are a
      422 listing them, unless `skip_conflicts`. Remove one block, this and later ones, or the whole series.
- [x] Day view shows the day's blocks next to the bookings
- [x] Staff with `manage-bookings` can confirm a customer's hold
- [x] Reports (owner): revenue, bookings, hours, court use, cancellations, no-shows, walk-ins, by day,
      court, hour and weekday, top customers (`GET /facilities/{facility}/reports`)
- [x] Activity log (owner): bookings made, confirmed, cancelled, checked in and no-shows; blocks; courts,
      prices, hours, details and staff changes. Customer actions are not logged. Filter by person and area.
- [x] Customer list with search; open one to see their bookings (accounts and walk-in guests)
- [x] Weekly bookings for customers (`/booking-series`): preview every week with its price, book the
      free ones, cancel the rest at once. Up to 8 weeks, 3 running per customer (`config/booking.php`).

**Decisions**
- **Weekly bookings are paid week by week at the venue.** Each week is an ordinary confirmed booking
  with `series_id`, so check-in, no-shows and the cancellation rules work as for any booking. Upfront
  or deposit payment can be added with Phase 5 without changing this model.
- **Activity is logged from now on**: there is no history from before this change.
- Reports count confirmed, checked-in, completed and no-show bookings; revenue counts confirmed,
  checked-in and completed (no-shows are not paid while payment is at the venue).

**Test data** (`php artisan migrate:fresh --seed`): three owners (11 facilities), seven staff
accounts, five weeks of past bookings, the coming week's bookings, holds and blocks, weekly bookings
and activity history (`DemoActivitySeeder`, after `CebuTestDataSeeder`).

**Owners see only their own facilities** (2026-12-12): search, facility pages, availability and
booking. Customers, staff and admins see every facility; an owner who is also a customer does too.
In the app owners have no Explore tab; their Bookings tab lists customers' bookings at all their
facilities (`GET /managed-bookings`), with a facility filter and search.

**Staff like owners** (2026-12-12): staff see only the facilities they work at (active membership),
with the same tabs (Bookings, Manage, Profile); their Bookings tab covers facilities where they have
`manage-bookings` or `check-in`. **Opening hours are owner-only** (no longer part of
`manage-schedules`). **Walk-ins:** any staff with `check-in` can book a walk-in guest; booking for a
customer account still needs `manage-bookings`.

**Carry forward**
- Customers aren't told when the venue cancels their weekly booking (needs notifications, Phase 6).

### Phase 5 — Online payments ✅ (done 2026-12-13, live keys pending)
- [x] Gateway: **PayMongo** hosted checkout (GCash, Maya, QR Ph, cards), behind a `PaymentGateway`
  interface; `PAYMENT_GATEWAY=fake` serves a test checkout page for local development and tests
- [x] Always online: a customer's booking is held for `BOOKING_HOLD_MINUTES` (15) while they pay;
  paying confirms it. Weekly bookings: every week paid upfront in one payment
- [x] `payments` / `payment_transactions`; `POST /bookings/{id}/pay`, `POST /booking-series/{id}/pay`,
  `POST /payments/{id}/refresh` (asks the gateway on return), signed return page, PayMongo webhook
  (`checkout_session.payment.paid`, `payment.refund.updated`, signature checked)
- [x] Unpaid hold expiry closes the checkout; money that arrives too late is refunded in full
- [x] Refunds follow the cancellation policy (per week for weekly bookings; QR Ph via its refunds host)
- [x] Staff "paid at the desk" records a cash payment and closes the online checkout
- [x] Mobile checkout: in-app browser (`expo-web-browser`) with deep-link return; on the web the page
  goes to the checkout and back to `/payment-return`

**To go live:** add `PAYMONGO_SECRET_KEY`, set `PAYMENT_GATEWAY=paymongo`, register the webhook with
`php artisan payments:paymongo-webhook https://<public-host>/api/webhooks/paymongo` and put the printed
secret in `PAYMONGO_WEBHOOK_SECRET`. Check the PayMongo dashboard's enabled methods against
`PAYMONGO_PAYMENT_METHODS`, and confirm the webhook signature with a real test event (PayMongo's docs
disagree on its format; the code follows the `t=…,te=…,li=…` one).

**Carry forward**
- Seeded bookings from before Phase 5 have no payment record.
- Admin panel (Filament) doesn't show payments yet (Phase 7 admin work).

### Phase 6 — Money, engagement & notifications
- [ ] Owner wallets: credit on completed paid bookings, platform fee
- [ ] Withdrawals: request, admin approval, payout info
- [x] Revenue and booking summaries for owners (done early: Reports)
- [ ] Reviews and ratings (only after a completed booking)
- [ ] Notifications: in-app list + Expo push (`device_tokens`), queued
- [x] Activity log of owner and staff actions (`activity_logs`; done early)

### Phase 7 — Admin & launch
- [ ] Admin endpoints: users, facilities approval, bookings, withdrawals
- [ ] Rate limiting, CORS, security review
- [ ] Production Docker config (no bind mounts, opcache, Supervisor/queue, HTTPS), CI pipeline
- [ ] App Store / Play Store submission via EAS
