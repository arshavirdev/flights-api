# Flights API

A robust Laravel 12 REST API for managing flight information, including flights, legs, and segments. Built with modern PHP best practices and comprehensive testing.

## 📋 Table of Contents

- [Features](#features)
- [Tech Stack](#tech-stack)
- [Prerequisites](#prerequisites)
- [Installation](#installation)
- [Configuration](#configuration)
- [Running the Application](#running-the-application)
- [Running Tests](#running-tests)
- [API Documentation](#api-documentation)
- [Project Structure](#project-structure)
- [Development](#development)
- [Queue Support](#queue-support)
- [Docker Setup](#docker-setup)
- [Contributing](#contributing)
- [License](#license)

## ✨ Features

- **Flight Management**: Create, update, and retrieve flights with comprehensive data
- **Hierarchical Structure**: Flights contain legs, which contain segments
- **Authentication**: Secured with Laravel Sanctum API tokens
- **Rate Limiting**: Built-in throttling (60 requests per minute)
- **Idempotency**: Idempotent API endpoints for safe retries
- **Job Queue**: Asynchronous job processing with Redis
- **Health Checks**: Endpoint monitoring capability
- **Testing**: Full test coverage with PHPUnit

## 🛠️ Tech Stack

- **Framework**: Laravel 12
- **PHP**: ^8.5
- **Database**: MySQL/MariaDB
- **Cache/Queue**: Redis
- **Authentication**: Laravel Sanctum
- **Testing**: PHPUnit 11
- **Frontend Build**: Vite
- **Process Manager**: Supervisor (Docker)
- **Queue Manager**: Laravel Horizon

## 📦 Prerequisites

### Local Development

- **PHP**: 8.5 or higher
- **Composer**: Latest version
- **Node.js**: 18+ (for Vite)
- **npm**: Latest version
- **MySQL/MariaDB**: 5.7 or higher
- **Redis**: 6.0 or higher

### Docker Setup

- **Docker**: 24.0 or higher
- **Docker Compose**: 2.20 or higher

## 🚀 Installation

### Option 1: Local Installation

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd flights-api
   ```

2. **Install PHP dependencies**
   ```bash
   composer install
   ```

3. **Install Node dependencies**
   ```bash
   npm install
   ```

4. **Setup environment file**
   ```bash
   cp .env.example .env
   ```

5. **Generate application key**
   ```bash
   php artisan key:generate
   ```

6. **Setup database** (create database first)
   ```bash
   php artisan migrate
   ```

7. **Build frontend assets**
   ```bash
   npm run build
   ```

### Option 2: Using Composer Setup Script

```bash
composer setup
```

This will handle all setup steps automatically, including:
- Installing PHP and Node dependencies
- Creating `.env` file from `.env.example`
- Generating application key
- Running migrations
- Building frontend assets

### Option 3: Docker Setup

```bash
docker-compose up -d
docker-compose exec laravel.test composer setup
```

## ⚙️ Configuration

### Environment Variables

Key environment variables in `.env`:

| Variable | Description | Example |
|----------|-------------|---------|
| `APP_NAME` | Application name | Flights API |
| `APP_ENV` | Environment | local, production |
| `APP_DEBUG` | Debug mode | true, false |
| `DB_CONNECTION` | Database driver | mysql |
| `DB_HOST` | Database host | 127.0.0.1 |
| `DB_DATABASE` | Database name | flights_api |
| `DB_USERNAME` | Database user | root |
| `DB_PASSWORD` | Database password | - |
| `REDIS_HOST` | Redis host | 127.0.0.1 |
| `QUEUE_CONNECTION` | Queue driver | redis |

### Database

The application uses migrations to set up the database. The current schema includes:

- **users**: Application users
- **flights**: Flight records
- **legs**: Flight legs (segments of a flight)
- **segments**: Individual segments within a leg
- **personal_access_tokens**: API authentication tokens

Run a fresh migration:
```bash
php artisan migrate:fresh
```

## 🏃 Running the Application

### Local Development

**Start the development server with all services:**
```bash
composer dev
```

This command starts:
- PHP development server (port 8000)
- Laravel Queue worker
- Application logs (Pail)
- Vite dev server for asset hot-reload

**Or start services individually:**

```bash
# Start PHP server
php artisan serve

# Start queue worker (in another terminal)
php artisan queue:listen --tries=1 --timeout=0

# Start Vite dev server (in another terminal)
npm run dev

# View logs in real-time (in another terminal)
php artisan pail --timeout=0
```

The application will be available at: `http://localhost:8000`

### Docker

```bash
# Start all services
docker-compose up -d

# View logs
docker-compose logs -f laravel.test

# Stop services
docker-compose down
```

## 🧪 Running Tests

### Run All Tests

```bash
composer test
```

Or using Artisan directly:
```bash
php artisan test
```

### Run Specific Test Suite

```bash
# Unit tests only
php artisan test --testsuite=Unit

# Feature tests only
php artisan test --testsuite=Feature
```

### Run Specific Test File

```bash
php artisan test tests/Feature/FlightTest.php
```

### Run with Coverage

```bash
php artisan test --coverage
```

### PHPUnit Configuration

Configuration is defined in `phpunit.xml`. Test suites are organized as:

- **Unit Tests**: `tests/Unit/` - Test individual components in isolation
- **Feature Tests**: `tests/Feature/` - Test complete features and API endpoints

### Test Database

Tests use an in-memory SQLite database by default for speed. Ensure your `.env.testing` is configured properly.

## 📚 API Documentation

### Health Check

**Endpoint**: `GET /api/health`

**Response**:
```json
{
  "status": "healthy",
  "timestamp": "2026-03-08T12:00:00Z"
}
```

### Create Flight

**Endpoint**: `POST /api/flights`

**Authentication**: Required (Bearer Token)

**Headers**:
```
Authorization: Bearer {token}
```

**Request Body**:
```json
{
  "legs": [
    {
      "order": 1,
      "segments": [
        {
          "departure": "JFK",
          "arrival": "LAX",
          "departure_time": "2026-03-15T08:00:00Z",
          "arrival_time": "2026-03-15T11:00:00Z"
        }
      ]
    }
  ]
}
```

### Retrieve Flight

**Endpoint**: `GET /api/flights/{flightId}`

**Authentication**: Required (Bearer Token)

**Response**:
```json
{
  "id": "550e8400-e29b-41d4-a716-446655440000",
  "created_at": "2026-03-08T12:00:00Z",
  "updated_at": "2026-03-08T12:00:00Z",
  "legs": [...]
}
```

### Update Flight

**Endpoint**: `POST|PUT /api/flights/{flightId}`

**Authentication**: Required (Bearer Token)

**QueryParameters**: Supports idempotency-key for safe retries

### Rate Limiting

API endpoints are rate-limited to **60 requests per minute** per API key.

### Authentication

All protected endpoints require:
- Valid API key header
- Bearer token in Authorization header
- Generated tokens use Laravel Sanctum

## 👨‍💻 Development

### Code Standards

```bash
# Check code style with Pint
./vendor/bin/pint

# Fix code style issues
./vendor/bin/pint --fix
```

### Database Seeding

Seed the database with test data:

```bash
php artisan db:seed
```

Or reset and seed:

```bash
php artisan migrate:fresh --seed
```

### Tinker Console

Interactive PHP console for debugging:

```bash
php artisan tinker
```

### Queue Monitoring

Monitor queued jobs with Laravel Horizon:

```bash
# Access Horizon at: http://localhost:8000/horizon
php artisan horizon
```

### Debugging

View real-time application logs:

```bash
php artisan pail
```

## � Docker Setup

### Services

The `compose.yaml` defines the following services:

- **laravel.test**: PHP 8.5 application container
- **queue**: Queue worker container (processes jobs automatically)
- **mysql**: MySQL database
- **redis**: Redis cache/queue store
- **mailhog**: Email testing tool (http://localhost:8025)

### Available PHP Versions

Multiple PHP versions are available via Docker:

```bash
# Default (Latest)
docker-compose up

# Specific version
docker-compose up --build laravel81
```

Available PHP versions: 8.0, 8.1, 8.2, 8.3, 8.4, 8.5

### Common Docker Commands

```bash
# Start services
docker-compose up -d

# Stop services
docker-compose down

# View logs
docker-compose logs -f

# Execute command in container
docker-compose exec laravel.test php artisan migrate

# Rebuild containers
docker-compose up --build

# Remove volumes (reset database)
docker-compose down -v
```

## 📋 Troubleshooting

### Database Connection Issues

- Ensure MySQL/MariaDB is running
- Check `DB_HOST` in `.env` (use `127.0.0.1` locally, `mysql` in Docker)
- Verify database credentials
- Run `php artisan migrate` to create tables

### Redis Connection Issues

- Ensure Redis server is running (`redis-server`)
- Check `REDIS_HOST` and `REDIS_PORT` in `.env`
- Redis required for queue jobs and caching

### Port Already in Use

- PHP: Change `APP_URL` or use `php artisan serve --port=8001`
- MySQL: Check `DB_PORT` and adjust if needed
- Redis: Check `REDIS_PORT`

### Permission Issues

```bash
# Fix storage permissions
chmod -R 775 storage bootstrap/cache
chown -R $USER:$USER storage bootstrap/cache
```

## 🤝 Contributing

1. Create a feature branch (`git checkout -b feature/amazing-feature`)
2. Commit changes (`git commit -m 'Add amazing feature'`)
3. Push to branch (`git push origin feature/amazing-feature`)
4. Open a Pull Request

Ensure all tests pass and code follows project standards before submitting PR.
