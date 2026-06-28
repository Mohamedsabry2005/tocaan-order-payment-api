# Extendable Order and Payment Management API

## Project Overview

This project is a Laravel API for managing user-authenticated orders and payments.
It exposes JWT-secured endpoints under `/api/v1`, supports order CRUD with item-level data,
calculates totals on the server side, and processes simulated payments through an extendable
gateway architecture.

Payments are intentionally simulated for this technical task, but the design allows new gateways
to be added with minimal changes to the existing codebase.

## Features

- JWT authentication
- Versioned API under `/api/v1`
- Order CRUD
- Order item management
- Server-side total calculation
- Order filtering by status
- Pagination for list endpoints
- Payment processing for confirmed orders
- Simulated credit card and PayPal gateways
- Payment listing and filtering
- Strategy Pattern for payment gateways
- Clean API error responses
- Feature and unit tests
- Postman collection

## Tech Stack

- PHP
- Laravel 13
- MySQL
- JWT Auth using `tymon/jwt-auth`
- PHPUnit
- Postman

## Requirements

- PHP `^8.3`
- Composer
- MySQL
- Postman (optional, for API testing)

## Installation

```bash
git clone <repository-url>
cd <project-directory>
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate
php artisan serve
```

## Environment Variables

Important environment variables:

- `APP_NAME`
- `APP_ENV`
- `APP_KEY`
- `APP_DEBUG`
- `APP_URL`
- `DB_CONNECTION`
- `DB_HOST`
- `DB_PORT`
- `DB_DATABASE`
- `DB_USERNAME`
- `DB_PASSWORD`
- `JWT_SECRET`
- `CREDIT_CARD_GATEWAY_API_KEY`
- `CREDIT_CARD_GATEWAY_SECRET`
- `PAYPAL_GATEWAY_API_KEY`
- `PAYPAL_GATEWAY_SECRET`

Notes:

- Gateway credentials are placeholders because gateway behavior is simulated in this task.
- Do not commit real secrets in `.env`, `.env.example`, or any tracked file.

## API Base URL

`http://127.0.0.1:8000/api/v1`

## Authentication

Register and login endpoints return a JWT access token.
Protected endpoints require this header:

```http
Authorization: Bearer {token}
```

## API Endpoints Summary

### Health

- `GET /health`

### Authentication

- `POST /auth/register`
- `POST /auth/login`
- `GET /auth/me`
- `POST /auth/refresh`
- `POST /auth/logout`

### Orders

- `GET /orders`
- `GET /orders?status=confirmed&per_page=10`
- `POST /orders`
- `GET /orders/{order}`
- `PUT /orders/{order}`
- `DELETE /orders/{order}`

### Payments

- `POST /orders/{order}/payments`
- `GET /orders/{order}/payments`
- `GET /payments`
- `GET /payments?status=successful&payment_method=credit_card&per_page=10`
- `GET /payments/{payment}`

## Important Business Rules

- Order totals are calculated server-side.
- Client-sent `total` is ignored.
- Orders cannot be deleted if they have associated payments.
- Payments can only be processed for confirmed orders.
- Pending or cancelled orders cannot be paid.
- Users can only access their own orders and payments.
- Non-owned resources return `404`.
- Multiple payment attempts per order are allowed.

## Payment Gateway Extensibility

The payment flow is designed around an extendable gateway strategy structure.
The main pieces are:

- `PaymentGatewayInterface`
- `PaymentGatewayResult`
- `CreditCardGateway`
- `PaypalGateway`
- `PaymentGatewayFactory`
- `config/payment_gateways.php`

### Adding a New Payment Gateway

1. Add a new value to `PaymentMethod`.
2. Create a new gateway class implementing `PaymentGatewayInterface`.
3. Add configuration keys to `config/payment_gateways.php`.
4. Register the gateway in `PaymentGatewayFactory`.
5. Add tests.

No controller changes are required to add a new gateway.

## API Documentation

The Postman collection is available at:

`docs/postman/order-payment-api.postman_collection.json`

It includes:

- collection variables
- request bodies
- authentication flow support
- response examples

Note:
The Postman collection is a static export and should be updated manually if API contracts change.

## Running Tests

```bash
php artisan test
```

Tests cover:

- authentication
- orders
- payments
- gateway architecture
- API error responses

## Useful Commands

```bash
php artisan route:list --path=api/v1
php artisan migrate:fresh
php artisan test
```

## Assumptions

- Payments are simulated.
- No real external payment gateway calls are made.
- Multiple payment attempts per order are allowed.
- There are no admin roles in this task.
- Users can only manage their own orders and payments.
