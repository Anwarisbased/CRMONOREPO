# Infrastructure & Operations Deployment Guide

This document outlines the infrastructure and operations setup for the CannaRewards API.

## 1. Deployment Automation (CI/CD)

### GitHub Actions Workflow
- The deployment process is triggered by pushes to the `main` branch
- It first runs all tests (Unit, Feature, Integration)
- If tests pass, it triggers Envoyer for deployment
- The workflow configuration is located at `.github/workflows/deploy.yml`

### Laravel Envoyer Configuration
- Install composer dependencies: `composer install --no-dev --optimize-autoloader`
- Run database migrations: `php artisan migrate --force`
- Cache configuration: `php artisan config:cache`
- Cache routes: `php artisan route:cache`
- Cache views: `php artisan view:cache`
- Cache Filament components: `php artisan filament:cache-components`

## 2. Monitoring & Alerting

### Laravel Horizon
- Web dashboard available at `/horizon` (admin access only)
- Monitors queue workers, jobs, and failures
- Configured in `config/horizon.php`
- Supervisor settings for different queue types (notifications, default, high, low)

### Laravel Telescope (Development/Staging)
- Disabled in production for performance reasons
- Enabled in local and staging environments
- Provides detailed debugging information

### Sentry Error Tracking
- All uncaught exceptions are automatically sent to Sentry
- Configured with sample rate settings in environment
- Alerts for new errors and error frequency spikes

## 3. Logging

### Centralized Logging
- Logs are sent to both local files and Papertrail (or similar service)
- Production uses a stack channel that sends to both local and external service
- Contextual logging added to key services with user_id and relevant data
- Log level set to `INFO` in production to capture important events

## 4. Backups & Maintenance

### Automated Backups
- Database backups scheduled daily at 2:00 AM
- Backups stored to S3 (configurable in `config/backup.php`)
- Cleanup of old backups scheduled daily at 3:00 AM
- Backup monitoring with alerts for failures

### Scheduled Tasks
- Backup:run daily at 2:00 AM
- Backup:clean daily at 3:00 AM
- Schedule:run every minute to handle all scheduled tasks

## 5. Production Environment Configuration

### Key Environment Variables
- `APP_ENV=production` - Set application environment
- `APP_DEBUG=false` - Disable debug mode
- `LOG_CHANNEL=stack` - Use stack for logging
- `QUEUE_CONNECTION=redis` - Use Redis for queues
- `CACHE_STORE=redis` - Use Redis for caching
- `SESSION_DRIVER=database` - Store sessions in database

### Performance Optimizations
- Configuration cached: `php artisan config:cache`
- Routes cached: `php artisan route:cache`
- Views cached: `php artisan view:cache`
- Optimized autoloader: `composer install --optimize-autoloader`

## 6. Recommended Server Setup

### Server Requirements
- PHP 8.4+ with required extensions
- Nginx web server
- MySQL 8.0+
- Redis for caching and queues
- Supervisor for managing queue workers

### Queue Workers
- Supervisor manages queue workers as daemons
- Separate workers for different priority queues (high, default, notifications, low)
- Monitor worker health through Horizon dashboard

### Scheduler Setup
- Single Cron job to run `php artisan schedule:run` every minute
- This executes all scheduled tasks as defined in `app/Console/Kernel.php`

## 7. Security Considerations

### Horizon Authorization
- Only admin users can access the Horizon dashboard
- Authorization gate configured in AppServiceProvider

### Environment Security
- Set proper permissions on environment files
- Use strong, unique application keys: `php artisan key:generate`
- Secure Redis and database connections

## 8. Health Check Endpoints

- Application health: `/up` (built-in Laravel health check)
- Horizon dashboard: `/horizon` (for queue health)
- Custom health checks can be implemented as needed

## 9. Troubleshooting

### Common Issues
- Queue workers not processing jobs: Check Horizon dashboard for failures
- Slow application: Verify caching is enabled with `php artisan config:cache`
- Deployment failures: Check error logs and ensure tests pass locally

### Monitoring Critical Metrics
- Error rates (via Sentry)
- Queue job failures (via Horizon)
- Application response times
- Server resource utilization
- Database connection pool usage