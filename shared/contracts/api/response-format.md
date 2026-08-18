# API Response Format

Standard response envelope used by all microservices and the API Gateway.

## Success Response

```json
{
  "success": true,
  "message": "Products fetched successfully",
  "data": [],
  "meta": {
    "page": 1,
    "limit": 20,
    "total": 100
  }
}
```

### Fields

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `success` | boolean | Yes | Always `true` for success |
| `message` | string | Yes | Human-readable success message |
| `data` | mixed | Yes | Response payload (object, array, or null) |
| `meta` | object | No | Pagination metadata (list endpoints) |

### Meta Object

| Field | Type | Description |
|-------|------|-------------|
| `page` | integer | Current page number |
| `limit` | integer | Items per page |
| `total` | integer | Total item count |
| `total_pages` | integer | Total page count (optional) |

## Error Response

```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "email": ["The email field is required."],
    "password": ["The password must be at least 8 characters."]
  }
}
```

### Fields

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `success` | boolean | Yes | Always `false` for errors |
| `message` | string | Yes | Human-readable error message |
| `errors` | object | No | Field-level validation errors |

## HTTP Status Codes

| Code | Usage |
|------|-------|
| 200 | Successful GET, PUT, PATCH |
| 201 | Successful POST (resource created) |
| 204 | Successful DELETE (no content) |
| 400 | Bad request / validation error |
| 401 | Unauthenticated |
| 403 | Unauthorized / forbidden |
| 404 | Resource not found |
| 409 | Conflict (duplicate, idempotency) |
| 422 | Unprocessable entity |
| 429 | Rate limit exceeded |
| 500 | Internal server error |
| 503 | Service unavailable |

## Headers

| Header | Description |
|--------|-------------|
| `X-Request-ID` | Unique request identifier |
| `X-Correlation-ID` | Cross-service correlation ID |
| `Idempotency-Key` | Idempotent operation key (POST) |
| `Authorization` | Bearer JWT token |

## Pagination Query Parameters

| Parameter | Default | Description |
|-----------|---------|-------------|
| `page` | 1 | Page number |
| `limit` | 20 | Items per page (max 100) |
| `sort` | varies | Sort field |
| `order` | `asc` | Sort direction (`asc` or `desc`) |

## Laravel Implementation (Phase 4+)

Each service will implement a base API response trait/helper:

```php
// Success
return ApiResponse::success($data, 'Products fetched successfully', $meta);

// Error
return ApiResponse::error('Validation failed', $errors, 422);
```
