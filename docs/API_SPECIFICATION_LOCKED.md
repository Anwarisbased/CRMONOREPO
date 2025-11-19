## DEPRECATED - LEGACY API SPECIFICATION

**This file is deprecated and frozen (LOCKED).**

Do not use this file as the source of truth for the current API. Use `API_DOCUMENTATION.md` and the repository root `openapi.yaml` for the current v1 API surface.

This file was retained for historical reference and has been archived in place on 2025-11-10.

Highlights of changes since this document was locked:

- API paths were consolidated under `/api/v1/*` for external clients (Laravel routes use `prefix('v1')` and the server base includes `/api`).
- Public auth endpoints moved to `/api/v1/auth/*`.
- Product scan endpoints moved to `/api/v1/actions/claim` (authenticated) and `/api/v1/unauthenticated/claim` (unauthenticated registration token generation).
- Orders are available at `/api/v1/orders` and order tracking at `/api/v1/orders/{id}/tracking`.

For current API documentation, see:

- `API_DOCUMENTATION.md` (developer-friendly reference)
- `openapi.yaml` (source OpenAPI spec at repository root)

If you need the original locked content, it was archived and is available on the repository history.

**Request:**
```json
{
  "email": "user@example.com",
  "password": "password123"
}
```

**Response (200):**
```json
{
  "success": true,
  "data": {
    "user": {
      "id": 123,
      "email": "user@example.com",
      "first_name": "John",
      "last_name": "Doe",
      "phone_number": "+15551234567",
      "points_balance": 1850,
      "lifetime_points": 6100,
      "current_rank_key": "gold",
      "referral_code": "JOHNDOE123",
      "created_at": "2024-01-15T10:30:00.000000Z"
    },
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...",
    "ai_profile": {
      "churn_probability": 0.78,
      "predicted_lifetime_value": 500.25,
      "engagement_score": 0.65,
      "product_affinity_scores": {
        "concentrates": 0.85,
        "vapes": 0.62
      },
      "purchase_probability": 0.82,
      "recommended_segment": "high_value",
      "next_best_action": "send_retention_offer",
      "calculated_at": "2024-05-22T18:35:12Z"
    }
  }
}
```

**Response (401):**
```json
{
  "success": false,
  "message": "Invalid credentials"
}
```

### POST /v1/auth/register
Register new user via QR code (on-pack registration)

**Request:**
```json
{
  "qr_code": "abc123xyz",
  "first_name": "John",
  "last_name": "Doe",
  "email": "user@example.com",
  "password": "password123",
  "address": "123 Main St",
  "address2": "",
  "city": "Anytown",
  "state": "CA",
  "zip": "12345",
  "age_verification": true
}
```

**Response (200):**
```json
{
  "success": true,
  "data": {
    "user": {
      "id": 123,
      "email": "user@example.com",
      "first_name": "John",
      "last_name": "Doe"
    },
    "referral_code": "JOHNDOE123",
    "message": "Welcome! Your account has been created and your first reward is ready."
  }
}
```

## Protected User Endpoints

### GET /users/me
Get current user profile

**Response (200):**
```json
{
  "success": true,
  "data": {
    "id": 123,
    "email": "user@example.com",
    "first_name": "John",
    "last_name": "Doe",
    "phone_number": "+15551234567",
    "points_balance": 1850,
    "lifetime_points": 6100,
    "current_rank_key": "gold",
    "referral_code": "JOHNDOE123",
    "created_at": "2024-01-15T10:30:00.000000Z"
  }
}
```

### GET /users/me/dashboard
Get personalized user dashboard data

**Response (200):**
```json
{
  "success": true,
  "data": {
    "user": {
      "id": 123,
      "email": "user@example.com",
      "first_name": "John",
      "last_name": "Doe",
      "points_balance": 1850,
      "current_rank_key": "gold"
    },
    "achievements": [
      {
        "id": "ach_001",
        "name": "First Scan",
        "description": "Complete your first product scan",
        "completed": true,
        "progress": 1,
        "target": 1,
        "points_reward": 100,
        "rarity": "common",
        "badge": "first-scan-badge"
      }
    ],
    "ai_profile": {
      "churn_probability": 0.78,
      "engagement_score": 0.65,
      "next_best_action": "send_retention_offer"
    },
    "next_best_actions": [
      {
        "action_type": "scan",
        "title": "Try Our New Concentrates",
        "description": "Scan any concentrate product for bonus points",
        "predicted_value": 0.8,
        "priority": 95
      }
    ],
    "pwa_cards": [
      {
        "id": "card_001",
        "type": "achievement",
        "title": "Concentrate Explorer",
        "description": "Scan 5 concentrate products to unlock special rewards",
        "action": {
          "text": "View Achievement",
          "url": "/achievements/001",
          "type": "primary"
        },
        "priority": 85
      }
    ]
  }
}
```

## Product & Scanning Endpoints

### POST /scans
Process product scan using QR code

**Request:**
```json
{
  "qr_code": "qr123xyz"
}
```

**Response (200):**
```json
{
  "success": true,
  "data": {
    "points_earned": 400,
    "new_balance": 2250,
    "achievement_unlocked": {
      "id": "ach_002",
      "name": "Scan Master",
      "description": "Complete 5 product scans",
      "completed": true,
      "progress": 5,
      "target": 5,
      "points_reward": 500,
      "rarity": "uncommon",
      "badge": "scan-master-badge"
    },
    "product": {
      "id": 45,
      "name": "Blue Dream 1g Vape",
      "msrp": 45.00,
      "points_award": 400
    }
  }
}
```

## Referral System Endpoints

### GET /referrals/me
Get user's referral information

**Response (200):**
```json
{
  "success": true,
  "data": {
    "referral_code": "JOHNDOE123",
    "total_referrals_completed": 3,
    "points_awarded": 1500
  }
}
```

## Wishlist System Endpoints

### GET /wishlist
Get user's wishlist

**Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "product": {
        "id": 789,
        "name": "Premium T-Shirt",
        "msrp": 25.00,
        "points_cost": 5000
      },
      "points_needed": 3150,
      "referrals_needed": 2,
      "added_at": "2024-05-21T10:00:00Z"
    }
  ]
}
```

### POST /wishlist
Add item to wishlist

**Request:**
```json
{
  "product_id": 789
}
```

**Response (200):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "product": {
      "id": 789,
      "name": "Premium T-Shirt",
      "msrp": 25.00,
      "points_cost": 5000
    },
    "points_needed": 5000,
    "added_at": "2024-05-22T18:35:12Z"
  }
}
```

## PWA & Personalization Endpoints

### GET /pwa-cards
Get personalized PWA cards based on AI insights

**Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": "card_001",
      "type": "achievement",
      "title": "Concentrate Explorer",
      "description": "Scan 5 concentrate products to unlock special rewards",
      "action": {
        "text": "View Achievement",
        "url": "/achievements/001",
        "type": "primary"
      },
      "priority": 85,
      "relevance": {
        "predicted_user_interest": 0.87
      }
    }
  ]
}
```

### GET /next-best-actions
Get next best actions based on AI insights

**Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "action_type": "scan",
      "title": "Try Our New Concentrates",
      "description": "Scan any concentrate product for bonus points",
      "predicted_value": 0.8,
      "priority": 95
    }
  ]
}
```

## Event Tracking Endpoint

### POST /events/track
Track user event for Customer.io

**Request:**
```json
{
  "name": "product_scanned",
  "data": {
    "product_id": 45,
    "points_earned": 400
  }
}
```

**Response (200):**
```json
{
  "success": true
}
```

## Webhook Endpoint

### POST /webhooks/customer-io
Receive Customer.io webhook

**Request:**
```json
{
  "user_id": 123,
  "predictions": {
    "churn_probability": 0.78,
    "engagement_score": 0.65,
    "recommended_segment": "high_risk",
    "predicted_ltv": 500.25,
    "next_best_action": "send_retention_offer"
  }
}
```

**Response (200):**
```json
{
  "success": true
}
```

## Theme Configuration Endpoint

### GET /theme/config
Get brand theme configuration

**Response (200):**
```json
{
  "primary": {
    "DEFAULT": "#8e44ad",
    "50": "#f5f0f7",
    "100": "#ead7ee",
    "200": "#d5b3db",
    "300": "#c08ec7",
    "400": "#ab69b4",
    "500": "#9645a1",
    "600": "#7d3885",
    "700": "#642b69",
    "800": "#4b1f4d",
    "900": "#321332"
  },
  "secondary": {
    "DEFAULT": "#1abc9c",
    "50": "#f0f9f8",
    "100": "#d1ede8",
    "200": "#a3dbd0",
    "300": "#75c9b8",
    "400": "#47b7a0",
    "500": "#1aa588",
    "600": "#14846d",
    "700": "#0f6352",
    "800": "#0a4236",
    "900": "#05211b"
  },
  "background": "#ffffff",
  "card": "#ffffff",
  "border": "#e2e8f0",
  "borderRadius": {
    "sm": "0.25rem",
    "md": "0.375rem",
    "lg": "0.5rem",
    "xl": "0.75rem"
  },
  "typography": {
    "fontFamily": "Inter, system-ui, sans-serif",
    "fontSize": {
      "sm": "0.875rem",
      "base": "1rem",
      "lg": "1.125rem",
      "xl": "1.25rem"
    },
    "fontWeight": {
      "normal": "400",
      "medium": "500",
      "semibold": "600",
      "bold": "700"
    }
  }
}
```

## Catalog Endpoints

### GET /catalog/products
Get all reward products

**Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 789,
      "name": "Premium T-Shirt",
      "description": "High-quality cotton t-shirt with brand logo",
      "sku": "TSHIRT-001",
      "msrp": 25.00,
      "points_award": 250,
      "points_cost": 5000,
      "required_rank_key": "member",
      "is_active": true,
      "is_featured": false,
      "is_new": true,
      "brand": "CannaBrand",
      "strain_type": "Hybrid",
      "thc_content": 18.5,
      "cbd_content": 0.2,
      "product_form": "Apparel",
      "marketing_snippet": "Limited edition design",
      "images": [
        {
          "url": "https://example.com/images/tshirt.jpg",
          "thumbnail": "https://example.com/images/thumbnails/tshirt.jpg",
          "alt": "Premium T-Shirt"
        }
      ],
      "tags": ["limited", "apparel", "new"],
      "available_from": "2024-01-01T00:00:00Z",
      "available_until": null,
      "created_at": "2024-01-01T10:00:00Z",
      "updated_at": "2024-01-01T10:00:00Z",
      "category": {
        "id": 1,
        "name": "Apparel",
        "slug": "apparel"
      },
      "eligibility": {
        "is_eligible": true,
        "reasons": [],
        "eligible_for_free_claim": false
      }
    }
  ]
}
```

### GET /catalog/products/{id}
Get specific reward product

**Response (200):**
```json
{
  "success": true,
  "data": {
    "id": 789,
    "name": "Premium T-Shirt",
    "description": "High-quality cotton t-shirt with brand logo",
    "points_cost": 5000,
    "required_rank_key": "member",
    "images": [
      {
        "url": "https://example.com/images/tshirt.jpg",
        "thumbnail": "https://example.com/images/thumbnails/tshirt.jpg",
        "alt": "Premium T-Shirt"
      }
    ],
    "category": {
      "id": 1,
      "name": "Apparel",
      "slug": "apparel"
    },
    "eligibility": {
      "is_eligible": true,
      "reasons": [],
      "eligible_for_free_claim": false
    }
  }
}
```

## Data Structures

### User Object
```json
{
  "id": 123,
  "email": "user@example.com",
  "first_name": "John",
  "last_name": "Doe",
  "phone_number": "+15551234567",
  "points_balance": 1850,
  "lifetime_points": 6100,
  "current_rank_key": "gold",
  "referral_code": "JOHNDOE123",
  "created_at": "2024-01-15T10:30:00.000000Z"
}
```

### Product Object
```json
{
  "id": 789,
  "name": "Premium T-Shirt",
  "sku": "TSHIRT-001",
  "description": "High-quality cotton t-shirt with brand logo",
  "points_award": 250,
  "points_cost": 5000,
  "required_rank_key": "member",
  "is_active": true,
  "is_featured": false,
  "is_new": true,
  "brand": "CannaBrand",
  "strain_type": "Hybrid",
  "thc_content": 18.5,
  "cbd_content": 0.2,
  "product_form": "Apparel",
  "images": [],
  "tags": ["limited", "apparel", "new"],
  "category": {
    "id": 1,
    "name": "Apparel",
    "slug": "apparel"
  },
  "eligibility": {
    "is_eligible": true,
    "reasons": [],
    "eligible_for_free_claim": false
  }
}
```

### Achievement Object
```json
{
  "id": "ach_001",
  "name": "First Scan",
  "description": "Complete your first product scan",
  "completed": true,
  "progress": 1,
  "target": 1,
  "points_reward": 100,
  "rarity": "common",
  "badge": "first-scan-badge"
}
```

### AI Profile Object
```json
{
  "churn_probability": 0.78,
  "predicted_lifetime_value": 500.25,
  "engagement_score": 0.65,
  "product_affinity_scores": {
    "concentrates": 0.85,
    "vapes": 0.62
  },
  "purchase_probability": 0.82,
  "recommended_segment": "high_value",
  "next_best_action": "send_retention_offer",
  "calculated_at": "2024-05-22T18:35:12Z"
}
```

### PWA Card Object
```json
{
  "id": "card_001",
  "type": "achievement",
  "title": "Concentrate Explorer",
  "description": "Scan 5 concentrate products to unlock special rewards",
  "action": {
    "text": "View Achievement",
    "url": "/achievements/001",
    "type": "primary"
  },
  "priority": 85,
  "relevance": {
    "predicted_user_interest": 0.87
  }
}
```

### Next Best Action Object
```json
{
  "action_type": "scan",
  "title": "Try Our New Concentrates",
  "description": "Scan any concentrate product for bonus points",
  "predicted_value": 0.8,
  "priority": 95
}
```

### Error Response Format
```json
{
  "success": false,
  "message": "Error message",
  "errors": {
    "field_name": ["Validation error message"]
  }
}
```