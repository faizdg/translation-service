# Translation Management Service

A scalable, performant API-driven service for managing translations across multiple locales and platforms.

## Technical Details

- **Framework**: Laravel 11
- **Authentication**: Laravel Sanctum (Token-based)
- **Architecture**: Repository Pattern + Service Layer (SOLID)
- **Database**: SQLite (Configurable to MySQL/Postgres)
- **Performance**: 
  - API endpoints < 200ms
  - JSON Export (100k records) < 500ms (cached)
  - Efficient chunked seeding for scalability testing

## Requirements

- PHP 8.2+
- Composer 2.0+
- SQLite (or another DB supported by Laravel)

## Setup Instructions

1. **Clone and Install Dependencies**:
   ```bash
   composer install
   ```

2. **Environment Configuration**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Database Setup**:
   ```bash
   # Create SQLite database
   touch database/database.sqlite
   php artisan migrate
   ```

4. **Seed Scalability Data (100,000+ records)**:
   ```bash
   php artisan translations:seed 100000
   ```

5. **Run Tests**:
   ```bash
   php artisan test
   ```

## Design Choices

### SOLID Principles
- **Single Responsibility**: `TranslationRepository` handles data access, `TranslationService` handles logic/caching, and `TranslationController` handles HTTP.
- **Dependency Inversion**: Controllers depend on `TranslationService`, which depends on `TranslationRepositoryInterface`.

### Performance Optimization
- **Database Indexing**: Optimized composite indexes on `(locale, key)` and filtered columns.
- **Efficient Export**: The JSON export uses a high-performance DB query and is cached until any translation is updated.
- **Seeding**: Custom console command uses `DB::table()->insert()` in chunks for maximum speed.

## API Documentation

### Authentication
First, generate a token via the login helper:
`POST /api/login` (Returns token)

All other endpoints require `Authorization: Bearer <token>`.

### Endpoints
- `GET /api/translations`: List/Search (filters: `locale`, `key`, `content`, `tag`)
- `POST /api/translations`: Create new translation (supports tags)
- `GET /api/translations/{id}`: View specific translation
- `PUT /api/translations/{id}`: Update translation
- `DELETE /api/translations/{id}`: Delete translation
- `GET /api/export`: High-performance JSON export for frontend (Vue.js)
