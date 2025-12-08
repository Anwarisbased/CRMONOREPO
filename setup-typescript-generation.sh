#!/bin/bash

# TypeScript Generation Setup Script
# Run this script in the backend directory to complete the TypeScript bridge setup

set -e

echo "🚀 Starting TypeScript Generation Setup..."

# Step 1: Install the package
echo ""
echo "📦 Step 1: Installing spatie/laravel-typescript-transformer..."
./vendor/bin/sail composer install

# Step 2: Publish config (optional - we already created it)
echo ""
echo "⚙️  Step 2: Configuration already created at config/typescript-transformer.php"

# Step 3: Create frontend types directory (already done)
echo ""
echo "📁 Step 3: Frontend types directory already created at ../frontend/types"

# Step 4: Generate TypeScript types
echo ""
echo "✨ Step 4: Generating TypeScript types..."
./vendor/bin/sail artisan typescript:transform

echo ""
echo "✅ Setup complete!"
echo ""
echo "📝 Generated file: apps/frontend/types/generated.d.ts"
echo ""
echo "💡 To regenerate types after backend changes, run:"
echo "   ./vendor/bin/sail artisan typescript:transform"
echo ""
echo "Or if Sail is not running:"
echo "   php artisan typescript:transform"
echo ""
