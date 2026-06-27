# Extendable Order and Payment Management API

A Laravel-based backend API prepared for incremental delivery of authentication, order management, and payment processing features.

## Tech Stack

- Laravel
- MySQL
- JWT Authentication (planned)
- PHPUnit

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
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

## Roadmap

Later phases will add JWT authentication, order management, payment processing, strategy-based payment gateways, automated tests, and Postman documentation.
