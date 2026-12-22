# Gradin Courier API

REST API **Master Data Kurir / Courier** built with **Laravel 12** for the **Backend Developer Technical Test — Gradin Digital Agency**.

No frontend/UI is included by design; all endpoints return structured JSON responses (including validation and `404` errors on `/api/*`).

## Tech Stack

- **PHP** 8.2+
- **Laravel** 12
- **Database** SQLite (default for easy local setup & fast in-memory testing; compatible with MySQL/PostgreSQL)
- **Testing** PHPUnit (`php artisan test`)
- **Code Style** Laravel Pint (`./vendor/bin/pint`)

## Database Schema (`couriers`)

| Column | Type | Constraints | Rationale |
| --- | --- | --- | --- |
| `id` | `bigint unsigned` | PK, Auto Increment | Primary identifier |
| `code` | `varchar(30)` | Unique | Business identifier (e.g. `CUR-0001`), auto-generated if omitted |
| `name` | `varchar(150)` | Indexed | Courier full name (default sort & multi-word search target) |
| `phone` | `varchar(20)` | Unique | Primary contact number |
| `email` | `varchar(150)` | Nullable, Unique | Optional contact email |
| `level` | `tinyint unsigned` | Default `1`, Indexed | Courier tier/level (`1`–`5`) |
| `vehicle_type` | `varchar(30)` | Default `motorcycle` | Enum: `motorcycle`, `car`, `van`, `truck` |
| `vehicle_plate` | `varchar(20)` | Nullable | Vehicle license plate number |
| `address` | `text` | Nullable | Courier operational/home address |
| `is_active` | `boolean` | Default `true`, Indexed | Active/inactive operational status |
| `registered_at` | `timestamp` | Default `CURRENT_TIMESTAMP`, Indexed | Registration date used to override default sorting |
| `created_at` / `updated_at` | `timestamp` | Nullable | Laravel timestamps |

> **Note:** Hard delete is used on `DELETE /api/couriers/{courier}` (no `SoftDeletes`) so deleted records are permanently removed from the `couriers` table.

## Setup & Installation

```bash
# 1. Install dependencies
composer install

# 2. Copy environment file and generate app key
cp .env.example .env
php artisan key:generate

# 3. Create SQLite database file (Windows PowerShell: New-Item database/database.sqlite)
touch database/database.sqlite

# 4. Run migrations and seed sample data (includes "Budiono Hadi Agung")
php artisan migrate --seed

# 5. Start local development server
php artisan serve
```

> To use MySQL instead of SQLite, update `DB_CONNECTION=mysql` and the corresponding `DB_*` variables in `.env`, then run `php artisan migrate --seed`.

## API Endpoints

Base URL: `http://127.0.0.1:8000/api`

| Method | Endpoint | Action | Description |
| --- | --- | --- | --- |
| `GET` | `/couriers` | `index` | Paginated list with search, level filter, and sorting |
| `POST` | `/couriers` | `store` | Create a new courier with full validation |
| `GET` | `/couriers/{courier}` | `show` | Retrieve all attributes of a courier |
| `PUT` / `PATCH` | `/couriers/{courier}` | `update` | Update courier (`PUT` full, `PATCH` partial) |
| `DELETE` | `/couriers/{courier}` | `destroy` | Permanently delete a courier |

### 1. List Couriers (`GET /api/couriers`)

Query parameters:

| Parameter | Type | Default | Description |
| --- | --- | --- | --- |
| `page` | integer | `1` | Page number |
| `per_page` | integer (`1`–`100`) | `15` | Items per page |
| `sort_by` | `name` \| `registered_at` \| `created_at` | `name` | Column to sort by |
| `sort_dir` | `asc` \| `desc` | `asc` for `name`, `desc` for dates | Sort direction |
| `search` | string | `null` | Multi-word case-insensitive partial match against `name` |
| `level` | comma-separated (`2,3`) or array (`level[]=2&level[]=3`) | `null` | Filter by courier level (`1`–`5`) |

Example requests:

```bash
# Default pagination & sort by name ascending
curl "http://127.0.0.1:8000/api/couriers"

# Sort by registration date (newest first)
curl "http://127.0.0.1:8000/api/couriers?sort_by=registered_at"

# Sort by registration date (oldest first)
curl "http://127.0.0.1:8000/api/couriers?sort_by=registered_at&sort_dir=asc"

# Multi-word search ("budi+agung" matches "Budiono Hadi Agung")
curl "http://127.0.0.1:8000/api/couriers?search=budi+agung"

# Filter by level 2 or 3
curl "http://127.0.0.1:8000/api/couriers?level=2,3"

# Combined query
curl "http://127.0.0.1:8000/api/couriers?search=budi+agung&level=2,3&sort_by=registered_at&per_page=10"
```

Example response (`200 OK`):

```json
{
  "data": [
    {
      "id": 1,
      "code": "CUR-0001",
      "name": "Budiono Hadi Agung",
      "phone": "081234567801",
      "email": "budiono.agung@example.com",
      "level": 2,
      "vehicle_type": "motorcycle",
      "vehicle_plate": "L 1234 AB",
      "address": "Jl. Ahmad Yani No. 12, Wonokromo, Surabaya",
      "is_active": true,
      "registered_at": "2025-10-05T08:30:00.000000Z",
      "created_at": "2026-12-22T10:00:00.000000Z",
      "updated_at": "2026-12-22T10:00:00.000000Z"
    }
  ],
  "links": {
    "first": "http://127.0.0.1:8000/api/couriers?search=budi+agung&page=1",
    "last": "http://127.0.0.1:8000/api/couriers?search=budi+agung&page=1",
    "prev": null,
    "next": null
  },
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 15,
    "total": 1
  }
}
```

### 2. Show Courier (`GET /api/couriers/{id}`)

```bash
curl "http://127.0.0.1:8000/api/couriers/1"
```

Returns `200 OK` with all courier fields inside `data`, or `404 Not Found` JSON if missing.

### 3. Create Courier (`POST /api/couriers`)

```bash
curl -X POST "http://127.0.0.1:8000/api/couriers" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "Fajar Hidayat",
    "phone": "081298765432",
    "email": "fajar.hidayat@example.com",
    "level": 3,
    "vehicle_type": "van",
    "vehicle_plate": "L 8888 FJ",
    "address": "Jl. Diponegoro No. 55, Surabaya"
  }'
```

Validation rules:
- `code`: nullable, string, max `30`, unique
- `name`: required, string, min `2`, max `150`
- `phone`: required, string, matches `/^[0-9+\-\s()]{8,20}$/`, unique
- `email`: nullable, valid RFC email, max `150`, unique
- `level`: required, integer, between `1` and `5`
- `vehicle_type`: nullable, enum (`motorcycle`, `car`, `van`, `truck`)
- `vehicle_plate`: nullable, string, max `20`
- `address`: nullable, string, max `500`
- `is_active`: nullable, boolean
- `registered_at`: nullable, valid date

Returns `201 Created` with the saved courier resource (including auto-generated `code` and `registered_at` if omitted).

### 4. Update Courier (`PUT` / `PATCH /api/couriers/{id}`)

- `PUT` requires `name`, `phone`, and `level`.
- `PATCH` allows partial updates.
- Unique rules ignore the current courier's own record.

```bash
curl -X PATCH "http://127.0.0.1:8000/api/couriers/1" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"level": 4}'
```

### 5. Delete Courier (`DELETE /api/couriers/{id}`)

```bash
curl -X DELETE "http://127.0.0.1:8000/api/couriers/1" \
  -H "Accept: application/json"
```

Response (`200 OK`):

```json
{
  "message": "Courier deleted successfully."
}
```

### Validation Error Format (`422 Unprocessable Entity`)

```json
{
  "message": "The courier level must be between 1 and 5.",
  "errors": {
    "level": [
      "The courier level must be between 1 and 5."
    ]
  }
}
```

## Testing & Code Style

```bash
# Run Unit & Feature tests (SQLite in-memory)
php artisan test

# Check code formatting (Laravel Pint)
./vendor/bin/pint --test
```

## Postman Collection

Import [`docs/postman_collection.json`](docs/postman_collection.json) into Postman and adjust the `base_url` variable if needed (defaults to `http://127.0.0.1:8000`).

## Architecture Highlights

- **Form Requests** (`IndexCourierRequest`, `StoreCourierRequest`, `UpdateCourierRequest`) isolate query normalization and input validation.
- **Query Scopes** on `Courier` (`scopeSearch`, `scopeOfLevels`, `scopeSortByField`) keep controller methods thin, readable, and safe against SQL wildcard injection.
- **API Resource** (`CourierResource`) guarantees a consistent JSON contract across all endpoints.
- **Backed Enum** (`VehicleType`) enforces allowed vehicle types at both the model cast and validation layers.
