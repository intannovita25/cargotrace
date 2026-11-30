# CargoTrace — Global Shipment Visibility & Tracking Platform

CargoTrace is an end-to-end **global logistics visibility, shipment lifecycle, deterministic delay detection, and exception management platform** built with **Laravel, MySQL/SQLite, Tailwind CSS, Leaflet.js (OpenStreetMap), and Chart.js**.

Designed to model real-world international freight operations across all continents (**Asia, Europe, North America, South America, Africa, Middle East, and Oceania**), CargoTrace separates HTTP routing/controllers from a dedicated **Service Layer** and enforces server-side **Role-Based Access Control (RBAC)** across both Web and REST API endpoints.

---

## 1. Problem Statement & Solution

### Industry Problems Addressed
- Shipment updates are fragmented across ocean, air, and multimodal carriers.
- Customers lack unified visibility into live route progress, chronological milestones, and ETA revisions.
- Delays and operational exceptions (customs holds, port congestion, weather disruptions) are not flagged deterministically or tracked centrally.
- Logistics operators need a live control tower to prioritize delayed shipments and resolve open exceptions.

### CargoTrace Solution
- **Worldwide Hub Network**: Tracks shipments across major ports and airports on every inhabited continent (`IDJKT`, `SGSIN`, `CNSHA`, `JPTYO`, `NLRTM`, `DEHAM`, `GBLHR`, `USLAX`, `USNYC`, `CAVAN`, `BRSSZ`, `PECLL`, `ZADUR`, `MAPTM`, `AEJEA`, `SAJED`, `AUSYD`, `NZAKL`).
- **Strict Shipment State Machine**: Backend-validated lifecycle transitions (`CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> CUSTOMS -> OUT_FOR_DELIVERY -> DELIVERED` / `CANCELLED`), preventing invalid jumps or unapproved terminal rollbacks.
- **Append-Only Historical Timeline**: Every milestone and exception appends a permanent chronological `tracking_events` record with timestamp, coordinates, and actor.
- **Deterministic ETA & Delay Engine**: Compares `estimated_arrival_at` (or `actual_arrival_at`) against `expected_arrival_at` using configurable threshold hours and classifies severity (`NONE`, `LOW`, `MEDIUM`, `HIGH`).
- **Interactive Global Maps & External APIs**: Leaflet.js + OpenStreetMap route visualization, Open-Meteo current hub weather context, and Nominatim geocoding with resilient timeout/error fallbacks.

---

## 2. Architecture Overview

```text
Browser / API Client
        |
        v
Routes (web.php / api.php) + Middleware (auth, auth:sanctum, role:admin|operator)
        |
        v
Form Requests (Validation) + Controllers (Thin HTTP layer) + Policies (RBAC Ownership)
        |
        v
Business Service Layer
  ├── ShipmentService             (Transactional CRUD, shipment numbering, manifest items)
  ├── TrackingService             (State machine validation, chronological append-only history)
  ├── EtaService                  (Deterministic delay evaluation & configurable threshold)
  ├── ExceptionService            (Exception workflow: OPEN -> INVESTIGATING -> RESOLVED)
  ├── ExternalIntegrationService  (Laravel HTTP Client -> Open-Meteo Weather & OSM Nominatim)
  ├── AuditService                (Immutable audit trail with old/new JSON snapshots)
  └── NotificationService         (In-app customer & operations alerting)
        |
        v
Eloquent ORM Models -> MySQL 8+ (Production/Docker) / SQLite (Local/CI)
```

---

## 3. Entity Relationship Diagram (ERD) & Data Dictionary

```mermaid
erDiagram
    users ||--o{ shipments : "owns (customer_id)"
    users ||--o{ shipments : "creates (created_by)"
    carriers ||--o{ shipments : "operates"
    locations ||--o{ shipments : "origin / destination / current"
    shipments ||--o{ shipment_items : "contains"
    shipments ||--o{ tracking_events : "records"
    locations ||--o{ tracking_events : "occurs at"
    shipments ||--o{ shipment_exceptions : "experiences"
    users ||--o{ notifications : "receives"
    users ||--o{ audit_logs : "performs"
```

### Core Tables & Cardinality
| Table | Purpose | Key Relationships & Constraints |
| :--- | :--- | :--- |
| `users` | Authentication & RBAC (`admin`, `operator`, `customer`) | `email` unique; `1:N` with `shipments`, `notifications`, `audit_logs` |
| `carriers` | Ocean, air, land, and multimodal carriers | `code` unique; `1:N` with `shipments` |
| `locations` | Worldwide ports/airports with coordinates & continent | `code` unique; `1:N` with `shipments` & `tracking_events` |
| `shipments` | Core freight orders, SLA timestamps, delay metrics | `shipment_number` unique; `softDeletes`; FKs to `users`, `carriers`, `locations` |
| `shipment_items` | Cargo manifest line items (SKU, HS code, weight, value) | `N:1` cascade delete on `shipments` |
| `tracking_events` | Append-only chronological journey & exception markers | `N:1` on `shipments`; indexed on `(shipment_id, occurred_at)` |
| `shipment_exceptions` | Disruption records (`CUSTOMS_HOLD`, `WEATHER_DELAY`, etc.) | `N:1` on `shipments`; tracks `detected_at` & `resolved_at` |
| `notifications` | In-app status, delay, and exception alerts | `N:1` on `users` & optional `shipments` |
| `audit_logs` | Security & operational change log (`old_values`/`new_values` JSON) | `N:1` nullable FK on `users` |
| `system_settings` | Runtime-configurable rules (`delay_threshold_hours`) | `key` unique |

---

## 4. Roles & Demo Accounts

Seeded accounts (password for all: `password123`):

| Role | Email | Capabilities |
| :--- | :--- | :--- |
| **Administrator** | `admin@cargotrace.local` | Manage users, carriers, global hubs (with geocoding), delay threshold rules, all shipments, and audit logs |
| **Logistics Operator** | `operator@cargotrace.local` | Create/update/archive shipments, append tracking events, log & resolve exceptions |
| **Customer (Indonesia)** | `customer@cargotrace.local` | View owned shipments, live maps, weather, ETA rules, exceptions, and notifications |
| **Customer (Partner)** | `customer2@cargotrace.local` | Separate customer account used to verify strict ownership isolation (`403 Forbidden` on other customers' shipments) |

---

## 5. Local Setup Instructions

### Prerequisites
- PHP `8.3+` (with `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `curl`, `zip`)
- Composer `2.x`
- Node.js `20+` & npm
- MySQL `8.0+` (optional for local; SQLite works out of the box)

### Step-by-Step Setup
```bash
# 1. Clone the repository
git clone https://github.com/<your-username>/cargotrace.git
cd cargotrace

# 2. Install PHP & Frontend dependencies
composer install
npm install
npm run build

# 3. Configure environment
cp .env.example .env
php artisan key:generate

# 4. Run database migrations and global world seed data
php artisan migrate --seed

# 5. Start the local development server
php artisan serve
```
Visit `http://localhost:8000`.

### Switching to MySQL 8+
Update `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cargotrace
DB_USERNAME=root
DB_PASSWORD=your_password
```
Then run `php artisan migrate:fresh --seed`.

---

## 6. Running Automated Tests

The test suite uses an isolated in-memory SQLite database (`phpunit.xml`) and mocks external HTTP calls (`Http::fake`).

```bash
php artisan test
```

Covered scenarios include:
- API Registration, Login, Logout, Invalid Credentials (`401`), Unauthenticated Guard (`401`)
- Shipment CRUD, Validation (`422`), and RBAC/Ownership Isolation (`403`)
- Tracking State Machine Enforcement & Terminal Status Lock (`DELIVERED` cannot revert)
- Deterministic ETA & Delay Severity Calculation (`NONE`, `LOW`, `MEDIUM`, `HIGH`)
- External Weather API Outage/Error Graceful Fallback

---

## 7. REST API Endpoints

All protected routes require `Authorization: Bearer <sanctum-token>` and `Accept: application/json`. Import [`docs/CargoTrace.postman_collection.json`](docs/CargoTrace.postman_collection.json) into Postman to test all endpoints.

| Method | Endpoint | Description | Access |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/register` | Register a new customer & issue token | Public |
| `POST` | `/api/login` | Authenticate & issue Sanctum token | Public |
| `POST` | `/api/logout` | Revoke current API token | Authenticated |
| `GET` | `/api/user` | Get authenticated user profile | Authenticated |
| `GET` | `/api/dashboard/metrics` | Live DB KPIs & charts breakdown | Authenticated (scoped) |
| `GET` | `/api/shipments` | Paginated, filtered shipment list | Authenticated (scoped) |
| `POST` | `/api/shipments` | Create shipment + manifest items | Admin / Operator |
| `GET` | `/api/shipments/{id}` | Shipment detail + ETA breakdown | Owner / Ops |
| `PUT/PATCH` | `/api/shipments/{id}` | Update shipment metadata & recalculate ETA | Admin / Operator |
| `DELETE` | `/api/shipments/{id}` | Soft-delete shipment | Admin / Operator |
| `GET` | `/api/shipments/{id}/weather` | Live hub weather via Open-Meteo | Owner / Ops |
| `GET` | `/api/shipments/{id}/tracking` | Chronological tracking events | Owner / Ops |
| `POST` | `/api/shipments/{id}/tracking` | Append tracking event (state-validated) | Admin / Operator |
| `GET` | `/api/shipments/{id}/exceptions` | List shipment exceptions | Owner / Ops |
| `POST` | `/api/shipments/{id}/exceptions` | Report exception & notify customer | Admin / Operator |
| `PATCH` | `/api/exceptions/{id}` | Update status (`INVESTIGATING` / `RESOLVED`) | Admin / Operator |
| `GET/POST` | `/api/carriers` | List or register carriers | Auth / Admin |
| `GET/POST` | `/api/locations` | List or register global hubs | Auth / Admin |
| `GET` | `/api/locations/geocode?q=...` | OpenStreetMap Nominatim coordinate lookup | Authenticated |

---

## 8. Global Deployment (Docker & Cloud via GitHub)

CargoTrace includes `Dockerfile`, `docker/start.sh`, `docker-compose.yml`, and `render.yaml` for worldwide cloud hosting:

- **Option A — Render.com (Free Tier via GitHub)**: Push this repository to GitHub, select **New Blueprint** (or **New Web Service -> Docker**) in Render, connect the repo, and deploy. `render.yaml` auto-configures `APP_KEY`, builds Tailwind/Vite assets, migrates, seeds global demo data, and exposes a global HTTPS URL.
- **Option B — Docker Compose (Local or VPS with MySQL 8)**:
  ```bash
  docker compose up -d --build
  ```

---

## 9. Known Limitations & Future Work
- External geocoding relies on OpenStreetMap Nominatim public rate limits (production high-volume usage should introduce caching or a commercial geocoding key).
- Email notifications are currently logged/in-app (`MAIL_MAILER=log`); configuring SMTP credentials in `.env` enables outbound email alerts.
- Live vessel AIS/GPS telemetry is simulated via operator tracking events rather than physical satellite transponders.

---
Dashboard
<img width="1896" height="2484" alt="127 0 0 1_8000_dashboard (1)" src="https://github.com/user-attachments/assets/f694a570-d00e-4c60-948b-b0744dbb220a" />


## 10. Attribution
- **Laravel Framework & Sanctum**: MIT License (`laravel/laravel`, `laravel/sanctum`)
- **Tailwind CSS**: MIT License
- **Leaflet.js**: BSD-2-Clause License — Map tiles & geocoding &copy; OpenStreetMap contributors (ODbL)
- **Chart.js**: MIT License
- **Weather Context Data**: Open-Meteo Free Weather API (CC BY 4.0)
