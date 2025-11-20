# Citations

This document lists external libraries, articles, and resources used in this project.

## Libraries & Frameworks

### Laravel Framework
- **Source**: https://laravel.com
- **License**: MIT License
- **Usage**: Core PHP framework for building the application
- **Version**: Laravel 11.x

### Pest Testing Framework
- **Source**: https://pestphp.com
- **License**: MIT License
- **Usage**: Testing framework for PHPUnit tests
- **Version**: Pest 4.x
- **Plugin**: pestphp/pest-plugin-laravel for Laravel integration

### PHPUnit
- **Source**: https://phpunit.de
- **License**: BSD-3-Clause
- **Usage**: Unit testing framework (used by Pest)
- **Version**: PHPUnit 12.x

### Redis Extension
- **Source**: https://github.com/phpredis/phpredis
- **License**: PHP License 3.01
- **Usage**: Redis client for idempotency caching and queue management
- **Version**: Latest stable

### Monolog
- **Source**: https://github.com/Seldaek/monolog
- **License**: MIT License
- **Usage**: Logging library (included with Laravel)
- **Usage**: JSON formatter for structured logging

## Docker Images

### PHP FPM
- **Source**: https://hub.docker.com/_/php
- **License**: PHP License
- **Usage**: PHP runtime environment
- **Version**: php:8.3-fpm

### MySQL
- **Source**: https://hub.docker.com/_/mysql
- **License**: GPL v2
- **Usage**: Database server
- **Version**: mysql:8

### Redis
- **Source**: https://hub.docker.com/_/redis
- **License**: BSD-3-Clause
- **Usage**: Cache and queue backend
- **Version**: redis:alpine

### Nginx
- **Source**: https://hub.docker.com/_/nginx
- **License**: BSD-2-Clause
- **Usage**: Web server
- **Version**: nginx:alpine

## Concepts & Patterns

### Idempotency Pattern
- **Reference**: REST API design best practices
- **Implementation**: Based on standard HTTP idempotency patterns using unique keys
- **Storage**: Redis for fast lookups with TTL

### Dead Letter Queue (DLQ)
- **Reference**: Laravel Queue documentation
- **Implementation**: Laravel's built-in `failed_jobs` table
- **Source**: https://laravel.com/docs/queues#dealing-with-failed-jobs

### Structured Logging
- **Reference**: 12-Factor App methodology
- **Implementation**: JSON-formatted logs with correlation IDs
- **Source**: https://12factor.net/logs

### Rate Limiting
- **Reference**: Laravel Throttle middleware
- **Implementation**: Laravel's built-in rate limiting middleware
- **Source**: https://laravel.com/docs/routing#rate-limiting

## Development Tools

### Composer
- **Source**: https://getcomposer.org
- **License**: MIT License
- **Usage**: PHP dependency management

### Docker Compose
- **Source**: https://docs.docker.com/compose/
- **License**: Apache License 2.0
- **Usage**: Multi-container Docker application orchestration

## Notes

- All dependencies are managed through Composer and are listed in `composer.json`
- Docker images are pulled from official Docker Hub repositories
- No proprietary code from past employers was used
- All code written for this assignment is original, with standard Laravel patterns and practices

