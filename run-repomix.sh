1#!/bin/bash

# Script to run repomix with optimized configuration for the CannaRewards monorepo
echo "Running repomix with optimized configuration for CannaRewards monorepo..."

# Run repomix with the configuration
npx repomix --include "apps/backend/app/**/*.php,apps/backend/*.php,apps/backend/laravel-vertical-slices/*.md,apps/backend/config/*.php,apps/backend/database/migrations/*.php,apps/backend/composer.json,apps/backend/composer.lock,apps/backend/routes/**/*.php,apps/backend/docs/*.md,apps/frontend/**/*.ts,apps/frontend/**/*.tsx,apps/frontend/**/*.js,apps/frontend/**/*.jsx,apps/frontend/**/*.json,apps/frontend/**/*.css,apps/frontend/**/*.env,apps/frontend/**/*.mjs,apps/frontend/**/*.d.ts" --ignore "apps/backend/public/**/*,apps/backend/vendor/**/*,apps/backend/storage/**/*,apps/backend/tests/**/*,apps/backend/docs/**/*,apps/backend/app/Filament/**/*,apps/frontend/node_modules/**/*,apps/frontend/.next/**/*,apps/frontend/public/**/*,apps/frontend/dist/**/*,**/node_modules/**/*,**/.git/**/*,**/.next/**/*,**/dist/**/*,**/build/**/*,apps/backend/config/session.php,apps/backend/config/cache.php,apps/backend/config/filesystems.php,apps/backend/config/logging.php,apps/backend/config/mail.php,apps/backend/config/queue.php,apps/backend/config/services.php" -o repomix-output.xml

echo "Repomix output generated successfully!"
echo "Check repomix-output.xml for the results."