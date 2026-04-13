# Customer Order & Notification System API

Laravel REST API for managing products, placing customer orders, processing them asynchronously, and notifying users when order status changes.

This project was built as a production-style backend exercise with an emphasis on clean Laravel structure, readable code, and practical local setup.

## Overview

The API supports:

- user registration, login, and logout with Laravel Sanctum
- admin-only product creation
- product listing for users
- transactional order placement with stock validation
- asynchronous order processing through Laravel queues
- email and database notifications for order lifecycle events
- scheduled cleanup of stale processing orders

The application uses Laravel features directly instead of custom reinventions:

- Sanctum for API authentication
- Form Requests for validation
- API Resources for response formatting
- Policies and middleware for authorization
- Jobs for async processing
- Notifications for mail and database delivery
- Artisan command plus scheduler for stale-order handling
- Feature tests for the main business flows

## Main Features

### Authentication

- `POST /api/register`
- `POST /api/login`
- `POST /api/logout`

Registration creates a normal user. Login returns a Sanctum token. Logout revokes the current token.

### Product Management

- public product listing through `GET /api/products`
- admin-only product creation through `POST /api/admin/products`

Only active products are listed to users. Product creation is protected by role-based authorization.

### Order Management

- `POST /api/orders`
- `GET /api/orders`
- `GET /api/orders/{id}`

When an order is placed:

1. the product is locked inside a database transaction
2. stock is validated
3. stock is decremented safely
4. the order is created with `pending` status
5. an order-created notification is sent immediately
6. a queued job is dispatched to process the order asynchronously

### Queue Processing

Orders are processed by `ProcessOrderJob`.

The queued job:

1. sets the order status to `processing`
2. sets `processing_started_at`
3. waits about 12 seconds
4. marks the order as `completed`
5. sets `completed_at`
6. sends the order-completed notification

### Notifications

Implemented notifications:

- `OrderCreatedNotification`
- `OrderCompletedNotification`
- `OrderFailedNotification`

Delivery channels:

- `mail`
- `database`

Local development uses the `log` mail driver by default, so email output is written to Laravel logs instead of being sent externally.

### Scheduler

An hourly scheduled command checks for stale orders:

- command: `php artisan orders:fail-stale`
- schedule: every hour

It finds orders stuck in `processing` for more than one hour, marks them as `failed`, sets `failed_at`, stores a failure reason, and notifies the user.

## Tech Stack

- PHP 8.4
- Laravel 13
- Laravel Sanctum
- SQLite by default for local development
- Database queue driver
- Nginx + PHP-FPM Docker setup

## Project Structure

Key folders in the project:

- `app/Http/Controllers/Api` for API controllers
- `app/Http/Requests` for request validation
- `app/Http/Resources` for API response formatting
- `app/Jobs` for async order processing
- `app/Notifications` for mail/database notifications
- `app/Console/Commands` for scheduled maintenance commands
- `app/Policies` for order access authorization
- `app/Services` for business logic orchestration
- `database/migrations` for schema
- `database/seeders` for starter data
- `tests/Feature` for feature-level test coverage

## Domain Model

### User

The user model includes a simple role field:

- `admin`
- `user`

### Product

Product fields:

- `id`
- `name`
- `description`
- `price`
- `stock`
- `is_active`
- timestamps

### Order

Order fields:

- `id`
- `user_id`
- `product_id`
- `quantity`
- `unit_price`
- `total_price`
- `status`
- `processing_started_at`
- `completed_at`
- `failed_at`
- `failure_reason`
- timestamps

Supported statuses:

- `pending`
- `processing`
- `completed`
- `failed`

## Local Setup

### Requirements

Make sure you have:

- PHP 8.3+ installed
- Composer installed
- SQLite available

### Installation Steps

1. Install dependencies:

```bash
composer install
```

2. Create the environment file:

```bash
cp .env.example .env
```

3. Generate the application key:

```bash
php artisan key:generate
```

4. Create the SQLite database file:

```bash
touch database/database.sqlite
```

5. Run migrations and seeders:

```bash
php artisan migrate --seed
```

6. Start the local server:

```bash
php artisan serve
```

The API will then be available at:

```text
http://127.0.0.1:8000
```

## Environment Defaults

Important defaults in `.env.example`:

- `DB_CONNECTION=sqlite`
- `QUEUE_CONNECTION=database`
- `MAIL_MAILER=log`
- `ORDER_PROCESSING_DELAY_SECONDS=12`

These defaults make the project easy to run locally without external services.

## Running the Queue Worker

Queued order processing requires a worker.

Run:

```bash
php artisan queue:work
```

Without the queue worker, newly placed orders will remain pending in the queue and will not move to `processing` or `completed`.

## Running the Scheduler

To run the scheduler locally:

```bash
php artisan schedule:work
```

To run the stale-order command manually:

```bash
php artisan orders:fail-stale
```

Production cron example:

```cron
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

## Mail Configuration

By default, mail notifications use:

```dotenv
MAIL_MAILER=log
```

That means email notifications are written to Laravel logs for easy local testing.

If you want to use Mailtrap, update `.env` like this:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_mailtrap_username
MAIL_PASSWORD=your_mailtrap_password
MAIL_FROM_ADDRESS="no-reply@example.com"
MAIL_FROM_NAME="${APP_NAME}"
```

## Docker Setup

Docker support is included with:

- [Dockerfile](/Users/euron/Desktop/Work/JobApplications/Propaganda-backend/Dockerfile)
- [docker-compose.yml](/Users/euron/Desktop/Work/JobApplications/Propaganda-backend/docker-compose.yml)
- [docker/nginx/default.conf](/Users/euron/Desktop/Work/JobApplications/Propaganda-backend/docker/nginx/default.conf)

### Docker Services

- `app` for PHP-FPM
- `nginx` for HTTP traffic
- `queue` for background job processing
- `scheduler` for scheduled commands

### Start Docker

```bash
docker compose up -d --build
```

### Prepare the App in Docker

```bash
docker compose exec app cp .env.example .env
docker compose exec app touch database/database.sqlite
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

Open the API at:

```text
http://127.0.0.1:8000
```

Useful Docker commands:

```bash
docker compose ps
docker compose logs -f app
docker compose logs -f queue
docker compose logs -f scheduler
docker compose down
```

## Seeded Credentials

The database seeder creates the following users:

- admin user: `admin@example.com` / `password123`
- normal user: `user@example.com` / `password123`

It also seeds a few active sample products.

## API Endpoints

### Authentication

- `POST /api/register`
- `POST /api/login`
- `POST /api/logout`

### Products

- `GET /api/products`
- `POST /api/admin/products`

### Orders

- `POST /api/orders`
- `GET /api/orders`
- `GET /api/orders/{id}`

Detailed API usage is documented in [docs/api.md](/Users/euron/Desktop/Work/JobApplications/Propaganda-backend/docs/api.md).

An importable Postman collection is available in [docs/postman_collection.json](/Users/euron/Desktop/Work/JobApplications/Propaganda-backend/docs/postman_collection.json).

## Example Order Lifecycle

The typical order lifecycle is:

1. user authenticates with Sanctum
2. user lists products
3. user places an order for an active product with enough stock
4. stock is decremented immediately
5. order is created with `pending`
6. user receives order-created notification
7. queued job moves order to `processing`
8. after the simulated delay, the job moves the order to `completed`
9. user receives order-completed notification

If an order remains in `processing` for more than one hour:

1. the scheduled command marks it as `failed`
2. the failure reason is stored
3. the user receives an order-failed notification

## Authorization Rules

- only authenticated users can place and view orders
- only admins can create products
- normal users can only view their own orders
- admins may view any order
- inactive products cannot be ordered
- requested quantity cannot exceed available stock

## Testing

Feature tests cover the main flows:

- register works
- login works
- authenticated logout works
- admin can create a product
- normal user cannot create a product
- products can be listed
- authenticated user can create an order
- user cannot order inactive products
- user cannot order more than available stock
- user sees only their own orders
- user can view their own order
- user cannot view another user's order
- queued job completes an order
- stale processing orders are marked failed by the command

Run tests with:

```bash
php artisan test
```

## Notes for Reviewers

- the project defaults to simple local-friendly infrastructure
- the queue driver is database-backed for easy setup
- mail is log-based by default for safe local testing
- the code favors Laravel conventions and interview-ready readability over unnecessary abstraction

## Submission Checklist

Included in the repository:

- complete Laravel source code
- Sanctum authentication
- migrations, models, seeders, factories
- API resources
- queue job
- notifications
- scheduler command
- policies and middleware
- feature tests
- Markdown API documentation
- Postman collection
- Docker setup
- README with setup, queue, scheduler, and Docker instructions
