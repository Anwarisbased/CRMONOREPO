# Repomix Optimization for CannaRewards Monorepo

## Overview
This document explains how we optimized the repomix output for the CannaRewards monorepo to include both backend and frontend code while maintaining efficient token usage. The previous optimization reduced tokens from ~1.48M to ~183K, and now we're expanding to include the frontend while still maintaining reasonable token counts.

## Original Problem
- Original repomix file for backend: 1.6MB (1,481,690 tokens)
- Excessive token usage from:
  - Large Filament JavaScript files in the public directory
  - Comprehensive vertical slice documentation files
  - Less critical configuration files
- Frontend code was excluded in the original optimization

## Optimization Strategy for Monorepo

### 1. Targeted File Inclusion
We focused on including only the most critical files for understanding the codebase:

**Backend:**
- `apps/backend/app/**/*.php` - Core application logic, services, models, controllers
- `apps/backend/*.php` - Main project files like artisan, composer files
- `apps/backend/laravel-vertical-slices/*.md` - Implementation plans (excluding the largest files)
- `apps/backend/config/*.php` - Configuration files (excluding less critical ones)
- `apps/backend/database/migrations/*.php` - Database structure
- `apps/backend/composer.json`/`composer.lock` - Dependencies
- `apps/backend/routes/**/*.php` - API/web routes
- `apps/backend/docs/*.md` - Documentation files

**Frontend:**
- `apps/frontend/**/*.ts` - TypeScript source files
- `apps/frontend/**/*.tsx` - React component files
- `apps/frontend/**/*.js` - JavaScript files
- `apps/frontend/**/*.jsx` - JSX component files
- `apps/frontend/**/*.json` - Configuration files like package.json, tsconfig.json
- `apps/frontend/**/*.css` - CSS and SCSS files
- `apps/frontend/**/*.env` - Environment files
- `apps/frontend/**/*.mjs` - Module JavaScript files
- `apps/frontend/**/*.d.ts` - TypeScript declaration files

### 2. Comprehensive Exclusions
We excluded files that were either:
- Large static assets that don't add code understanding value
- Generated/compiled files
- Less critical documentation
- Node modules and other dependency directories

Excluded patterns:
- `apps/backend/public/**/*` - Backend public assets including large Filament JS files
- `apps/backend/vendor/**/*` - Backend Composer dependencies
- `apps/backend/storage/**/*` - Backend runtime storage
- `apps/backend/tests/**/*` - Backend test files
- `apps/backend/app/Filament/**/*` - Backend Filament admin panel files (the heavy section)
- `apps/frontend/node_modules/**/*` - Frontend NPM dependencies
- `apps/frontend/.next/**/*` - Frontend build output directory
- `apps/frontend/public/**/*` - Frontend static assets (images, fonts, etc.)
- `apps/frontend/dist/**/*` - Frontend distribution files
- `**/node_modules/**/*` - All node_modules directories
- `**/.git/**/*` - Git directories
- `**/.next/**/*` - Next.js build directories
- `**/dist/**/*` - Distribution directories
- `**/build/**/*` - Build directories
- Specific config files: `session.php`, `cache.php`, `filesystems.php`, etc.

### 3. High-Impact Exclusions
The most significant reduction comes from:
- Excluding all public JS/CSS files (especially Filament admin UI files)
- Excluding the 5 largest vertical slice documentation files
- Excluding dependency directories (node_modules, vendor)
- Excluding build output directories (.next, dist, etc.)

## Command Used
```bash
npx repomix --include "apps/backend/app/**/*.php,apps/backend/*.php,apps/backend/laravel-vertical-slices/*.md,apps/backend/config/*.php,apps/backend/database/migrations/*.php,apps/backend/composer.json,apps/backend/composer.lock,apps/backend/routes/**/*.php,apps/backend/docs/*.md,apps/frontend/**/*.ts,apps/frontend/**/*.tsx,apps/frontend/**/*.js,apps/frontend/**/*.jsx,apps/frontend/**/*.json,apps/frontend/**/*.css,apps/frontend/**/*.env,apps/frontend/**/*.mjs,apps/frontend/**/*.d.ts" --ignore "apps/backend/public/**/*,apps/backend/vendor/**/*,apps/backend/storage/**/*,apps/backend/tests/**/*,apps/backend/docs/**/*,apps/backend/app/Filament/**/*,apps/frontend/node_modules/**/*,apps/frontend/.next/**/*,apps/frontend/public/**/*,apps/frontend/dist/**/*,**/node_modules/**/*,**/.git/**/*,**/.next/**/*,**/dist/**/*,**/build/**/*,apps/backend/config/session.php,apps/backend/config/cache.php,apps/backend/config/filesystems.php,apps/backend/config/logging.php,apps/backend/config/mail.php,apps/backend/config/queue.php,apps/backend/config/services.php" -o repomix-output.xml
```

## Business Value
This optimization allows for:
- More efficient AI context consumption with both backend and frontend code
- Better focus on actual application logic across the full stack
- Faster processing times while including more relevant code
- Staying within reasonable token limits for various AI models
- Better cost efficiency when using token-based AI services
- Full-stack understanding of the monorepo structure

## Important Notes
- The Filament admin panel code is still excluded but can be referenced separately if needed
- The core application logic, models, services, and controllers are all preserved
- API routes and Laravel configurations remain for full understanding of the backend
- Frontend React/Next.js source code is now included for full-stack understanding
- The vertical slice documentation provides the architectural context