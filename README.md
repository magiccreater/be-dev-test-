# Backend Developer Test

Small PHP customer directory API and web client for the Catch Design backend challenge.

## What is included

- CSV import from `data/customers.csv` into SQLite using PDO.
- `GET /api/customers` JSON API with pagination and input validation.
- Optional filters: `search`, `city`, `company`, and `gender`.
- Static web client that asynchronously loads the API into a responsive list view.
- Lightweight test script around pagination, filtering, and validation.

## Requirements

- PHP 8.1+
- PHP SQLite extension enabled: `pdo_sqlite`

No Composer dependencies are required.

## Setup

```bash
php import_customers.php
php -S 127.0.0.1:8000 router.php
```

Open `http://127.0.0.1:8000`.

## Docker

```bash
docker compose up --build
```

Open `http://127.0.0.1:8000`.

The container uses PHP 8.3 with Apache and PDO SQLite. On first startup it imports `data/customers.csv` into `data/customers.sqlite3`; the SQLite file is ignored by git and persisted through the mounted `data` directory.

Run the tests in Docker:

```bash
docker compose run --rm customer-directory php tests/CustomerRepositoryTest.php
```

Re-import the CSV in Docker:

```bash
docker compose run --rm customer-directory php import_customers.php
```

## API

```http
GET /api/customers?page=1&limit=20&search=manager&city=London
```

Query parameters:

- `page`: positive integer, defaults to `1`.
- `limit`: positive integer from `1` to `100`, defaults to `20`.
- `search`: partial match across name, email, company, city, and title.
- `city`, `company`, `gender`: exact-match filters.

Response shape:

```json
{
  "data": [],
  "meta": {
    "page": 1,
    "limit": 20,
    "total": 1000,
    "total_pages": 50,
    "has_next": true,
    "has_previous": false
  },
  "links": {
    "next": 2,
    "previous": null
  }
}
```

## Tests

```bash
php tests/CustomerRepositoryTest.php
```

## Notes

The implementation uses plain PHP with PDO SQLite and PHP's built-in web server to keep setup fast and predictable. For a production service I would move this behind a framework such as Laravel or Symfony, add structured migrations, authentication, request logging, and OpenAPI documentation.
