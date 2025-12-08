# API Contract: Sprint 3.5 Hardening

This document outlines the JSON responses for the hardened endpoints.

## 1. Brand Config (`GET /api/v1/config`)

The `config` endpoint returns the global design system and brand settings.

### Response
```json
{
  "settings": {
    "brand_personality": {
      "points_name": "Coins",
      "rank_name": "Status",
      "welcome_header": "Welcome to the Family",
      "scan_cta": "Scan Product"
    },
    "theme": {
      "primary_color": "#C5A059",
      "secondary_color": "#000000",
      "font_family_url": "https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap",
      "border_radius": "0.5rem",
      "mode": "dark"
    }
  },
  "assets": {
    "logo_url": "https://example.com/logo.png",
    "hero_banner_url": "https://example.com/banner.jpg"
  },
  "all_ranks": { ... },
  "all_achievements": [ ... ]
}
```

## 2. User Session (`GET /api/v1/user`)

The `user` endpoint now includes `rank_progress` for the Bento Grid dashboard.

### Response
```json
{
  "user": {
    "id": 123,
    "first_name": "Anwar",
    "points_balance": 500,
    "rank_progress": {
      "current_rank": "Silver",
      "next_rank": "Gold",
      "points_required_for_next": 1500,
      "points_earned_lifetime": 500,
      "progress_percentage": 33.3,
      "is_max_rank": false
    }
  }
}
```

## 3. Catalog (`GET /api/v1/catalog`)

Supports filtering by `type` to distinguish between Inputs (Goods) and Outputs (Rewards).

### Request Parameters
- `type`: `reward` (default) or `good`
- `category_id`: int
- `sort_by`: `points_cost`, `msrp_cents`, `name`, etc.

### Response (`type=reward`)
Returns `RewardItem` objects.
```json
{
  "data": [
    {
      "id": 1,
      "name": "Premium Hoodie",
      "points_cost": 2500,
      "fair_market_value_display": "$50.00 Value",
      "image_urls": ["..."],
      "is_in_stock": true
    }
  ]
}
```

### Response (`type=good`)
Returns `CommercialGood` objects.
```json
{
  "data": [
    {
      "id": 55,
      "name": "Blueberry Kush Vape",
      "msrp_display": "$45.00",
      "points_award": 450,
      "image_urls": [],
      "attributes": {
         "thc": "22%"
      }
    }
  ]
}
```
