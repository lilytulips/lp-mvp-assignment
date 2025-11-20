# Payment-Enabled Order System

A thin slice of a payments-enabled order system built with Laravel, MySQL, and Redis. This system handles order creation, payment authorization, capture, void, refunds, and daily settlement reporting.

## Table of Contents

- [Setup & Run](#setup--run)
- [API Documentation](#api-documentation)
- [Architecture Decisions](#architecture-decisions)
- [Idempotency Implementation](#idempotency-implementation)
- [Scaling Notes](#scaling-notes)
- [DLQ Strategy](#dlq-strategy)
- [Time Spent](#time-spent)

## Setup & Run

### Prerequisites

- Docker & Docker Compose
- PHP 8.3+ (for local development)
- Composer (for local development)

### Docker Setup (Recommended)

1. Clone the repository:
```bash
git clone <repository-url>
cd lp-mvp-assignment
```

2. Copy environment file:
```bash
cp .env.example .env
```

3. Update `.env` with database credentials (already configured for Docker):
```env
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=order_system
DB_USERNAME=root
DB_PASSWORD=root

REDIS_HOST=redis
REDIS_PORT=6379
```

4. Start Docker containers:
```bash
docker compose up -d
```

5. Install dependencies and run migrations:
```bash
docker exec -it laravel-app composer install
docker exec -it laravel-app php artisan key:generate
docker exec -it laravel-app php artisan migrate
docker exec -it laravel-app php artisan db:seed
```

6. Start queue worker (in a separate terminal):
```bash
docker exec -it laravel-app php artisan queue:work
```

7. Access the application:
- API: `http://localhost:8000/api`
- Health check: `http://localhost:8000/up`

### Local Setup

1. Install dependencies:
```bash
composer install
```

2. Configure environment:
```bash
cp .env.example .env
php artisan key:generate
```

3. Update `.env` with your local database credentials

4. Run migrations and seeders:
```bash
php artisan migrate
php artisan db:seed
```

5. Start development server:
```bash
php artisan serve
```

6. Start queue worker:
```bash
php artisan queue:work
```

## API Documentation

### Base URL
```
http://localhost:8000/api
```

### Authentication
Currently, no authentication is required. In production, implement API authentication (e.g., Laravel Sanctum).

### Headers
- `Idempotency-Key`: Required for `POST /payments` (see [Idempotency](#idempotency-implementation))
- `X-Request-ID`: Optional correlation ID (auto-generated if not provided)
- `Content-Type: application/json`

### Endpoints

#### Create Order
```bash
POST /orders
```

**Request:**
```bash
curl -X POST http://localhost:8000/api/orders \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 1,
    "items": [
      {
        "product_id": 1,
        "quantity": 2
      }
    ]
  }'
```

**Response:** `201 Created`
```json
{
  "id": 1,
  "user_id": 1,
  "total_amount": 19800,
  "currency": "MYR",
  "status": "PENDING",
  "items": [
    {
      "id": 1,
      "product_id": 1,
      "quantity": 2,
      "unit_price": 9900,
      "subtotal": 19800
    }
  ]
}
```

#### Get Order
```bash
GET /orders/{id}
```

**Request:**
```bash
curl http://localhost:8000/api/orders/1
```

**Response:** `200 OK`
```json
{
  "id": 1,
  "user_id": 1,
  "total_amount": 19800,
  "currency": "MYR",
  "status": "PENDING",
  "items": [...]
}
```

#### List Orders
```bash
GET /orders?userId={userId}
```

**Request:**
```bash
curl "http://localhost:8000/api/orders?userId=1"
```

**Response:** `200 OK`
```json
[
  {
    "id": 1,
    "user_id": 1,
    ...
  }
]
```

#### Authorize Payment
```bash
POST /payments
```

**Request:**
```bash
curl -X POST http://localhost:8000/api/payments \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: unique-key-123" \
  -d '{
    "order_id": 1
  }'
```

**Response:** `201 Created`
```json
{
  "id": 1,
  "order_id": 1,
  "amount": 19800,
  "currency": "MYR",
  "status": "AUTHORIZED",
  "idempotency_key": "unique-key-123"
}
```

**Note:** This endpoint is rate-limited to 60 requests per minute per IP.

#### Capture Payment
```bash
POST /payments/{id}/capture
```

**Request:**
```bash
curl -X POST http://localhost:8000/api/payments/1/capture
```

**Response:** `200 OK`
```json
{
  "id": 1,
  "order_id": 1,
  "amount": 19800,
  "currency": "MYR",
  "status": "AUTHORIZED"
}
```

**Note:** Payment status is updated asynchronously via queue job.

#### Void Payment
```bash
POST /payments/{id}/void
```

**Request:**
```bash
curl -X POST http://localhost:8000/api/payments/1/void
```

**Response:** `200 OK`
```json
{
  "id": 1,
  "order_id": 1,
  "amount": 19800,
  "currency": "MYR",
  "status": "VOIDED"
}
```

#### Create Refund
```bash
POST /refunds
```

**Request:**
```bash
curl -X POST http://localhost:8000/api/refunds \
  -H "Content-Type: application/json" \
  -d '{
    "payment_id": 1,
    "amount": 19800,
    "reason": "Customer requested refund"
  }'
```

**Response:** `201 Created`
```json
{
  "id": 1,
  "payment_id": 1,
  "amount": 19800,
  "reason": "Customer requested refund",
  "status": "REFUNDED"
}
```

#### Daily Settlement Report
```bash
GET /reports/daily-settlement?date=YYYY-MM-DD
```

**Request:**
```bash
curl "http://localhost:8000/api/reports/daily-settlement?date=2025-11-19"
```

**Response:** `200 OK`
```json
[
  {
    "status": "AUTHORIZED",
    "total": 50000
  },
  {
    "status": "CAPTURED",
    "total": 100000
  }
]
```

## Architecture Decisions

### Layering
- **Controllers**: Handle HTTP requests/responses, validation
- **Services**: Business logic (OrderService, PaymentService, RefundService)
- **Models**: Eloquent ORM models with relationships
- **Jobs**: Asynchronous processing (CapturePaymentJob, RefundPaymentJob)

**Trade-off**: Chose service layer over repository pattern for simplicity. Repositories would add abstraction but increase complexity for this MVP scope.

### Database Design
- **Prices stored in minor units** (cents): `9900` = MYR 99.00
- **Currency**: Fixed to MYR for MVP
- **Indexes**: Added on foreign keys (`user_id`, `order_id`, `payment_id`) and frequently queried fields (`status`)
- **Foreign keys**: Cascade delete for data integrity

**Trade-off**: Using integer for amounts instead of decimal to avoid floating-point precision issues. Currency is hardcoded to MYR; multi-currency would require a more complex design.

### Background Jobs
- **CapturePaymentJob**: Updates payment status from AUTHORIZED to CAPTURED asynchronously
- **RefundPaymentJob**: Updates payment status to REFUNDED for full refunds
- **Queue driver**: Database (can be switched to Redis for better performance)

**Trade-off**: Using database queue for simplicity. Redis queue would be faster but requires additional infrastructure.

### Error Handling
- Validation errors return `422 Unprocessable Entity`
- Business logic errors return `400 Bad Request` with error message
- Failed jobs are stored in `failed_jobs` table (see [DLQ Strategy](#dlq-strategy))

## Idempotency Implementation

Idempotency is implemented for `POST /payments` endpoint using Redis caching.

### How It Works

1. **Client sends request** with `Idempotency-Key` header:
```bash
POST /payments
Idempotency-Key: abc-123-xyz
```

2. **IdempotencyMiddleware** checks Redis for cached response:
   - If found: Returns cached response (same status code and data)
   - If not found: Processes request normally

3. **Response is cached** in Redis with key `idempotency:{key}` for 24 hours (86400 seconds)

4. **Subsequent requests** with the same key return the cached response without processing

### Implementation Details

- **Storage**: Redis (key: `idempotency:{idempotency-key}`)
- **TTL**: 24 hours (86400 seconds)
- **Scope**: Only applies to POST requests
- **Cached data**: Includes both response data and HTTP status code

### Example

```bash
# First request
curl -X POST http://localhost:8000/api/payments \
  -H "Idempotency-Key: test-123" \
  -d '{"order_id": 1}'
# Returns: Payment with id=1, status=201

# Second request (same key)
curl -X POST http://localhost:8000/api/payments \
  -H "Idempotency-Key: test-123" \
  -d '{"order_id": 1}'
# Returns: Same payment (id=1), status=201 (from cache)
```

## Scaling Notes

### Horizontal Scaling

#### Application Servers
- **Stateless design**: Application is stateless, allowing horizontal scaling
- **Load balancer**: Use nginx/HAProxy to distribute traffic
- **Session storage**: Use Redis for shared session storage (if needed)

#### Queue Workers
- **Multiple workers**: Run `php artisan queue:work` on multiple servers
- **Queue per worker**: Use `--queue=payments,refunds` to dedicate workers to specific queues
- **Auto-scaling**: Use Kubernetes/Docker Swarm to auto-scale workers based on queue length

#### Database
- **Read replicas**: Use MySQL read replicas for `GET /orders` queries
- **Connection pooling**: Use PgBouncer or ProxySQL for connection pooling
- **Partitioning candidates**:
  - `payments` table: Partition by `created_at` (monthly/quarterly)
  - `orders` table: Partition by `user_id` (hash partitioning) or `created_at`
  - `refunds` table: Partition by `created_at`

#### Redis
- **Redis Cluster**: For high availability and sharding
- **Sentinel**: For automatic failover
- **Separate instances**: Use separate Redis instances for cache vs. queues

### Performance Optimizations

1. **Database indexes**: Already implemented on foreign keys and status fields
2. **Eager loading**: Use `with('items')` to prevent N+1 queries
3. **Query caching**: Cache frequently accessed data (e.g., products)
4. **API rate limiting**: Implemented on payment endpoints (60 req/min)

### Monitoring

- **Queue monitoring**: Monitor `jobs` table length
- **Failed jobs**: Alert on `failed_jobs` table growth
- **Redis memory**: Monitor Redis memory usage for idempotency cache
- **Database connections**: Monitor connection pool usage

## DLQ Strategy

### Dead Letter Queue (DLQ) Implementation

Failed jobs are automatically stored in the `failed_jobs` table by Laravel's queue system.

### Configuration

- **Driver**: `database-uuids` (configured in `config/queue.php`)
- **Table**: `failed_jobs`
- **Retention**: Jobs remain in table until manually retried or deleted

### Handling Failed Jobs

1. **List failed jobs**:
```bash
php artisan queue:failed
```

2. **Retry a specific job**:
```bash
php artisan queue:retry {job-id}
```

3. **Retry all failed jobs**:
```bash
php artisan queue:retry all
```

4. **Delete a failed job**:
```bash
php artisan queue:forget {job-id}
```

5. **Flush all failed jobs**:
```bash
php artisan queue:flush
```

### Monitoring & Alerting

- **Monitor `failed_jobs` table**: Set up alerts when count exceeds threshold
- **Log analysis**: Failed jobs include full exception stack trace
- **Retry strategy**: Implement exponential backoff for retries (Laravel supports `$tries` and `$backoff` properties)

### Production Recommendations

1. **Automated retries**: Configure job `$tries` property (default: 1)
2. **Exponential backoff**: Use `$backoff` property for retry delays
3. **Dead letter processing**: Implement a scheduled job to process failed jobs after manual review
4. **Notification**: Send alerts (email/Slack) when critical jobs fail
5. **Retention policy**: Archive or delete old failed jobs (>30 days)

## Time Spent

Approximately **7-8 hours** total, distributed across:

- **Setup & Architecture**: 1 hour
- **Database Design & Migrations**: 1 hour
- **API Implementation**: 2 hours
- **Idempotency & Middleware**: 1 hour
- **Background Jobs**: 1 hour
- **Testing**: 1.5 hours
- **Documentation**: 0.5 hours

## Testing

Run tests:
```bash
# Using Pest
./vendor/bin/pest

# With coverage (requires Xdebug)
./vendor/bin/pest --coverage
```

Test coverage includes:
- Unit tests: OrderService, PaymentService
- Feature tests: Order creation, Payment capture, Idempotency, Refunds

## License

MIT License
