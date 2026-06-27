# Extendable Order and Payment Management API

A Laravel-based backend API prepared for incremental delivery of authentication, order management, and payment processing features.

## Tech Stack

- Laravel
- MySQL
- JWT Authentication
- PHPUnit

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate
php artisan serve
```

## Authentication

JWT authentication is now implemented.

Endpoints:

- `POST /api/v1/auth/register`
- `POST /api/v1/auth/login`
- `GET /api/v1/auth/me`
- `POST /api/v1/auth/logout`
- `POST /api/v1/auth/refresh`

Authorization header:

```text
Authorization: Bearer {token}
```

## Health Check

`GET /api/v1/health`

Expected response:

```json
{
  "status": "ok",
  "message": "Order Payment API is running"
}
```

## Tests

```bash
php artisan test
```

## Domain Foundation

Domain models are now in place for orders, order items, and payments.

Enums added:

- `OrderStatus`
- `PaymentStatus`
- `PaymentMethod`

Order and payment API endpoints are not implemented yet in this phase.

## Roadmap

Later phases will add order management, payment processing, strategy-based payment gateways, and Postman documentation.
