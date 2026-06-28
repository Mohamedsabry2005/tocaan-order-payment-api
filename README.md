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

## Order API

Order management is implemented under `/api/v1/orders`.

## Payment API

Payment API is now implemented.

Endpoints:

- `POST /api/v1/orders/{order}/payments`
- `GET /api/v1/payments`
- `GET /api/v1/payments/{payment}`
- `GET /api/v1/orders/{order}/payments`

Supported simulated payment methods:

- `credit_card`
- `paypal`

Business rule:

- Payments can only be processed for confirmed orders.

## Payment Gateway Architecture

Payment gateway architecture is now implemented for simulated gateway processing.

Supported simulated gateways:

- `credit_card`
- `paypal`

### Adding a New Payment Gateway

1. Add a new enum value in `PaymentMethod`.
2. Create a new class implementing `PaymentGatewayInterface`.
3. Add config values in `config/payment_gateways.php`.
4. Register the gateway in `PaymentGatewayFactory`.
5. Add tests.

No controller changes are required to add a new gateway.

## Roadmap

Later phases will add richer payment features, strategy-based gateway expansion, and Postman documentation.
