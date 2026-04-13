# API Documentation

## Authentication

### `POST /api/register`

Creates a normal user account and returns a Sanctum token.

```json
{
  "name": "Jane Doe",
  "email": "jane@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "device_name": "postman"
}
```

### `POST /api/login`

Authenticates a user and returns a Sanctum token.

```json
{
  "email": "admin@example.com",
  "password": "password123",
  "device_name": "postman"
}
```

### `POST /api/logout`

Revokes the current Sanctum token.

Header:

`Authorization: Bearer {token}`

## Products

### `GET /api/products`

Returns all active products.

### `POST /api/admin/products`

Admin-only product creation endpoint.

```json
{
  "name": "Camera Rig",
  "description": "Stable camera rig for interviews.",
  "price": 799.99,
  "stock": 4,
  "is_active": true
}
```

## Orders

### `POST /api/orders`

Places an order, validates stock, decrements stock, dispatches the queued job, and sends the created notification.

```json
{
  "product_id": 1,
  "quantity": 2
}
```

### `GET /api/orders`

Returns the authenticated user's orders. Admins can view all orders.

### `GET /api/orders/{id}`

Returns a single order. Users may only access their own orders.

## Response Shape

Successful responses follow this structure:

```json
{
  "success": true,
  "message": "Human readable message.",
  "data": {}
}
```

Validation failures use Laravel's default `422` JSON error format.

## Postman

A ready-to-import collection is available at [docs/postman_collection.json](/Users/euron/Desktop/Work/JobApplications/Propaganda-backend/docs/postman_collection.json).
