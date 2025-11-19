# CannaRewards Monorepo Structure

## Overview
The CannaRewards project has been restructured as a monorepo containing both backend and frontend applications. This document describes the structure and development practices for the monorepo.

## Directory Structure
```
cannarewards-monorepo/
├── apps/
│   ├── backend/           # Laravel backend application
│   └── frontend/          # Next.js frontend application
├── packages/              # Shared libraries and utilities
├── node_modules/          # Root node modules (for monorepo tooling)
├── package.json           # Root package for monorepo management
├── pnpm-workspace.yaml    # Workspace configuration
├── turbo.json             # Build system configuration
├── repomix.config.json    # Repomix configuration for AI context
├── run-repomix.sh         # Script to run repomix with optimized settings
└── README.md
```

## Backend Application (`apps/backend/`)
- Built with Laravel PHP framework
- Contains the API, models, services, and business logic
- Located at `apps/backend/`
- **Wishlist Feature**: Complete backend implementation with:
  - Database migration for wishlists table
  - Eloquent model with relationships to User, Product, and ProductVariant
  - WishlistService with toggle, get, and check methods
  - WishlistItemData DTO using spatie/laravel-data
  - WishlistUpdated event and TrackWishlistActivity listener for CDP integration
  - WishlistController with index, toggle, and check endpoints
  - ToggleWishlistRequest form validation
  - Comprehensive feature tests
  - Integration with existing event system

## Frontend Application (`apps/frontend/`)
- Built with Next.js/React
- Located at `apps/frontend/`

## Package Management
- Uses pnpm for package management
- Monorepo workspace defined in `pnpm-workspace.yaml`
- Uses Turborepo for build orchestration (defined in `turbo.json`)

## Development Commands
All commands should be run from the root directory:

- Install dependencies: `pnpm install`
- Run backend: `pnpm --filter backend dev`
- Run frontend: `pnpm --filter frontend dev`
- Build all: `pnpm build`
- Run tests: `pnpm test`

## AI Context Configuration
The monorepo includes an optimized configuration for generating AI context files:

- `repomix.config.json` - Configuration for the repomix tool
- `run-repomix.sh` - Script to run repomix with the optimized settings
- `apps/backend/REPOMIX_OPTIMIZATION_README.md` - Documentation about the optimization strategy

This configuration balances including all relevant source code while excluding large assets and dependency directories to maintain reasonable token counts for AI consumption.

## Adding New Packages
To add a new package to the monorepo:
1. Create the package directory in `packages/`
2. Add it to `pnpm-workspace.yaml`
3. Update `turbo.json` if needed for build configuration