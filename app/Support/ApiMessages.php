<?php

namespace App\Support;

class ApiMessages
{
    public const UNAUTHENTICATED = 'Unauthenticated.';
    public const RESOURCE_NOT_FOUND = 'Resource not found.';
    public const VALIDATION_FAILED = 'The given data was invalid.';
    public const SERVER_ERROR = 'Server error.';
    public const AUTH_REGISTERED = 'User registered successfully.';
    public const AUTH_LOGGED_IN = 'Login successful.';
    public const AUTH_INVALID_CREDENTIALS = 'Invalid credentials.';
    public const AUTH_LOGGED_OUT = 'Successfully logged out.';
    public const AUTH_TOKEN_REFRESHED = 'Token refreshed successfully.';
    public const AUTH_USER_PROFILE = 'Authenticated user retrieved successfully.';
    public const ORDERS_RETRIEVED = 'Orders retrieved successfully.';
    public const ORDER_RETRIEVED = 'Order retrieved successfully.';
    public const ORDER_CREATED = 'Order created successfully.';
    public const ORDER_UPDATED = 'Order updated successfully.';
    public const ORDER_DELETED = 'Order deleted successfully.';
    public const ORDER_CANNOT_BE_DELETED = 'Order cannot be deleted because it has associated payments.';
    public const PAYMENTS_RETRIEVED = 'Payments retrieved successfully.';
    public const PAYMENT_RETRIEVED = 'Payment retrieved successfully.';
    public const PAYMENT_PROCESSED = 'Payment processed successfully.';
    public const PAYMENT_ORDER_RETRIEVED = 'Order payments retrieved successfully.';
    public const PAYMENT_ORDER_NOT_CONFIRMED = 'Payment can only be processed for confirmed orders.';
}
