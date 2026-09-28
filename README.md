# Celestial Courts

A court-booking platform that helps customers discover and reserve
sports facilities, while giving facility owners tools to manage courts,
schedules, pricing, and bookings.

> **Project status:** Backend API in active development.

## Table of Contents

- [Overview](#overview)
- [Planned Features](#planned-features)
- [Technology Stack](#technology-stack)
- [Architecture](#architecture)
- [Project Structure](#project-structure)
- [Getting Started](#getting-started)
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

The project is being developed with a Laravel API backend, MySQL
database, and a planned React Native mobile application.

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
Planned mobile app React Native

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

Representative backend structure:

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
git clone <repository-url>
cd <repository-directory>
```

Replace the placeholders with your repository URL and directory name.

### 2. Configure environment variables

Create your local environment file from the example:

```bash
cp .env.example .env
```

Configure the database and other required environment variables to match
your Docker Compose configuration. Do not commit secrets or production
credentials.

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

The actual URLs depend on your local Docker and Nginx configuration.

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

- [x] Initial Laravel API setup and database migrations
- [x] Authentication endpoints
- [x] Sanctum authentication
- [x] Swagger / OpenAPI documentation setup
- [ ] Complete repository and service layers
- [ ] Finalize Sport API
- [ ] Complete Facility and Facility Image APIs
- [ ] Implement court, schedule, and pricing APIs
- [ ] Implement booking and availability workflows
- [ ] Integrate payment workflows
- [ ] Complete reviews, notifications, wallets, and withdrawals
- [ ] Build the React Native mobile application
- [ ] Add automated tests and production deployment configuration

Update this checklist as development progresses.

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
