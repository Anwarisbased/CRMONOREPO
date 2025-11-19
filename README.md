# CannaRewards Monorepo

This is the monorepo for the CannaRewards project, using Turborepo for build system and task orchestration.

## Project Structure

```
cannarewards-monorepo/
├── apps/
│   ├── backend/          # Laravel backend application
│   └── frontend/         # Next.js frontend application
├── packages/             # Shared libraries and packages
├── turbo.json           # Turborepo configuration
├── package.json         # Root package configuration
└── pnpm-workspace.yaml  # Workspace configuration
```

## Getting Started

### Prerequisites

- Node.js (v18 or higher)
- pnpm (v9 or higher)
- PHP (v8.1 or higher) with Composer
- Docker and Docker Compose

### Installation

1. Clone the repository:
```bash
git clone <your-repo-url>
cd cannarewards-monorepo
```

2. Install dependencies:
```bash
pnpm install
```

3. Set up environment files for each application:
```bash
# In apps/backend/
cp .env.example .env
# Configure your environment variables

# In apps/frontend/
cp .env.example .env.local
# Configure your environment variables
```

4. Generate Laravel application key:
```bash
cd apps/backend
php artisan key:generate
```

### Development

Run all development servers in parallel:

```bash
pnpm dev
```

This command uses `concurrently` to run:
- Laravel backend server
- Laravel Vite/HMR server
- Next.js frontend server

Or run individual development commands:

```bash
# Run only backend
pnpm --filter backend dev

# Run only frontend
pnpm --filter frontend dev
```

### Building

To build all applications:

```bash
pnpm build
```

### Linting

To lint all packages:

```bash
pnpm lint
```

## Features

### Backend (Laravel)
- API-first architecture
- Sanctum authentication
- Event-driven architecture
- Customer Data Platform (CDP) integration
- Comprehensive test suite
- **Wishlist Feature**: Complete backend implementation with:
  - Database migration for wishlists table
  - Eloquent model with relationships
  - Service class for business logic
  - API endpoints with proper validation
  - DTO for API responses
  - Events and listeners for CDP integration
  - Feature tests

### Frontend (Next.js)
- Modern React application
- TypeScript support
- API integration
- Responsive design
- State management

## Commands

All commands are run from the root directory using pnpm:

- `pnpm dev`: Start all development servers
- `pnpm build`: Build all applications
- `pnpm lint`: Lint all packages
- `pnpm format`: Format code using Prettier

## Tech Stack

### Backend
- PHP 8.1+
- Laravel 10+
- MySQL/PostgreSQL
- Redis (for caching and queues)

### Frontend
- Next.js 14+
- React 18+
- TypeScript
- Tailwind CSS

### Infrastructure
- Turborepo (build system)
- pnpm (package manager)
- Docker (containerization)
- Laravel Sail (Docker development environment)

## Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Make your changes
4. Add tests for new functionality
5. Ensure all tests pass (`pnpm test`)
6. Commit your changes (`git commit -m 'feat: add amazing feature'`)
7. Push to the branch (`git push origin feature/amazing-feature`)
8. Open a pull request

## License

This project is licensed under the MIT License - see the LICENSE file for details.