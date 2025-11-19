# CannaRewards API Documentation

This document provides comprehensive documentation for the CannaRewards API, designed to help frontend developers integrate with the backend services efficiently.

## Base URLs

- Development: `https://dev.cannarewards.com/api`
- Production: `https://cannarewards.com/api`

All endpoints are versioned. The current version is `v1`, and most endpoints are under the `/api/v1/` prefix.

## Authentication

The API uses Laravel Sanctum for authentication. After a successful login, you'll receive a token that should be included in the `Authorization` header for protected endpoints.

```
Authorization: Bearer <sanctum-token>
```

## Common Response Format

All API responses follow a consistent format:

```json
{
  "success": true,
  "data": { ... },
  "message": "Optional message for context"
}
```

For errors:

```json
{
  "success": false,
  "message": "Error message",
  "errors": {
    "field_name": ["Validation error message"]
  }
}
```

## Available Endpoints

### Authentication

#### POST `/api/v1/auth/login`
Authenticate a user and receive JWT token

**Request Body:**
```json
{
  "email": "user@example.com",
  "password": "securePassword123"
}
```

**Success Response:**
```json
{
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...",
  "user_email": "user@example.com",
  "user_nicename": "JohnDoe",
  "user_display_name": "John Doe"
}
```

#### POST `/api/v1/auth/register`
Register a new user

**Request Body:**
```json
{
  "email": "user@example.com",
  "password": "securePassword123",
  "password_confirmation": "securePassword123",
  "name": "John Doe"
}
```

#### POST `/api/v1/auth/register-with-token`
Register a user after scanning a product claim

**Request Body:**
```json
{
  "email": "user@example.com",
  "password": "securePassword123",
  "firstName": "John",
  "lastName": "Doe",
  "agreedToTerms": true,
  "registration_token": "abc123xyz"
}
```

#### POST `/api/v1/auth/request-password-reset`
Request a password reset link

**Request Body:**
```json
{
  "email": "user@example.com"
}
```

#### POST `/api/v1/auth/perform-password-reset`
Reset the user's password

**Request Body:**
```json
{
  "token": "resetToken123",
  "email": "user@example.com",
  "password": "newPassword123",
  "password_confirmation": "newPassword123"
}
```

### Session & Profile

#### GET `/api/v1/users/me/session`
Get lightweight session data

**Headers:**
```
Authorization: Bearer <jwt-token>
```

**Success Response:**
```json
{
  "success": true,
  "data": {
    "id": 123,
    "firstName": "Jane",
    "lastName": "Doe",
    "email": "jane.doe@example.com",
    "points_balance": 1250,
    "rank": {
      "key": "silver",
      "name": "Silver"
    },
    "shipping": {
      "first_name": "Jane",
      "last_name": "Doe",
      "address_1": "123 Main St",
      "city": "Anytown",
      "state": "CA",
      "postcode": "90210"
    },
    "referral_code": "JANE1A2B",
    "onboarding_quest_step": 2,
    "feature_flags": {
      "dashboard_version": "B"
    }
  }
}
```


#### POST `/api/v1/auth/logout`
Log out user (revokes token)

**Headers:**
```
Authorization: Bearer <jwt-token>
```

#### GET `/api/v1/users/me/profile`
Get complete user profile

**Headers:**
```
Authorization: Bearer <jwt-token>
```


#### PUT `/api/v1/users/me/profile`
Update user profile

**Headers:**
```
Authorization: Bearer <jwt-token>
```

**Request Body:**
```json
{
  "name": "Jane Smith",
  "shipping": {
    "first_name": "Jane",
    "last_name": "Smith",
    "address_1": "456 New St",
    "city": "Anytown",
    "state": "CA",
    "postcode": "90210"
  },
  "settings": {
    "notifications": {
      "email": true,
      "push": true,
      "sms": false
    },
    "privacy": {
      "profile_public": false,
      "achievements_visible": true
    }
  }
}
```

### Orders & Redemption

#### POST `/api/v1/actions/redeem`
Redeem points for a reward

**Headers:**
```
Authorization: Bearer <jwt-token>
```

**Request Body:**
```json
{
  "productId": 82,
  "shippingDetails": {
    "first_name": "Jane",
    "last_name": "Doe",
    "address_1": "123 Main St",
    "city": "Anytown",
    "state": "CA",
    "postcode": "90210"
  }
}
```

#### GET `/api/v1/orders/{id}`
Get details for a specific order

#### GET `/api/v1/orders/{id}/tracking`
Get tracking information for an order

#### GET `/api/v1/orders`
Get user's redeemed orders

### Catalog

#### GET `/api/v1/catalog/products`
Get all available reward products

#### GET `/api/v1/catalog/products/{id}`
Get details for a specific product

#### GET `/api/v1/catalog/products/v2`
Get all available reward products with eligibility information

#### GET `/api/v1/catalog/products/{id}/v2`
Get details for a specific product with eligibility information

#### GET `/api/v1/catalog/categories`
Get all product categories

#### GET `/api/v1/catalog/featured`
Get featured reward products

#### GET `/api/v1/catalog/new`
Get new reward products

### Referrals

#### GET `/api/v1/users/me/referrals`
Get the list of referrals made by the authenticated user

#### POST `/api/v1/users/me/referrals/nudge`
Get options for nudging referrals

#### POST `/api/v1/users/me/referrals/process`
Process a referral action

**Request Body:**
```json
{
  "referralId": 123,
  "action": "send_reminder"
}
```

### Achievements

#### GET `/api/v1/users/me/achievements`
Get all achievements for the authenticated user

#### GET `/api/v1/users/me/achievements/locked`
Get achievements that the user has not yet achieved

#### GET `/api/v1/users/me/achievements/progress`
Get progress information for user's achievements

#### GET `/api/v1/achievements`
Get all available achievements

### Rank Progression

#### GET `/api/v1/users/me/rank`
Get the current rank for the authenticated user

#### GET `/api/v1/users/{id}/rank`
Get the rank for a specific user

#### GET `/api/v1/ranks`
Get all available ranks in the system

### User History

#### GET `/api/v1/users/me/history`
Get the history of activities for the authenticated user

### Dashboard

#### GET `/api/v1/users/me/dashboard`
Get data for the user's dashboard

### Actions

#### POST `/api/v1/actions/claim`
Process a product scan for an authenticated user

**Headers:**
```
Authorization: Bearer <jwt-token>
```

**Request Body:**
```json
{
  "code": "ABC123XYZ"
}
```

#### POST `/api/v1/unauthenticated/claim`
Process a product scan for an unauthenticated user

**Request Body:**
```json
{
  "code": "ABC123XYZ"
}
```

### Configuration

#### GET `/api/v1/config`
Get configuration parameters for the app

### Static Pages

#### GET `/api/v1/pages/{slug}`
Get content for a static page by slug

## Error Handling

The API returns appropriate HTTP status codes:

- `200`: Success
- `201`: Created
- `400`: Bad Request
- `401`: Unauthorized
- `402`: Payment Required (Insufficient points)
- `403`: Forbidden
- `404`: Not Found
- `422`: Validation Error
- `500`: Server Error

## Testing Endpoints

You can test the API endpoints using the OpenAPI specification available at `/openapi.yaml` in the repository. You can also use tools like Postman or Swagger UI to interact with the API.

## Frontend Implementation Tips

1. **Token Management**: Store the JWT token securely (preferably in memory rather than localStorage for security) and include it in the Authorization header for protected endpoints.

2. **Error Handling**: Implement proper error handling for different status codes and display user-friendly messages.

3. **Loading States**: Implement loading states for API calls to provide better UX.

4. **Caching**: Consider caching responses for endpoints that don't change frequently (e.g., product catalog).

5. **Retry Logic**: Implement retry logic for failed requests, especially for non-critical operations.

6. **Rate Limiting**: Be mindful of rate limits - implement appropriate delays between requests if needed.

## Contact

For API-related questions or issues, please contact the backend team or create an issue in the repository.