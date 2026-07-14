# Guised Up — Real Connections Feed

Full-stack assessment submission for the Guised Up Full-Stack Developer position.

## Project Overview

A personalized social media feed that ranks content by **authenticity, relationship depth, semantic similarity, and time decay** — not by engagement metrics. Users see genuine content from people they actually connect with, and can search using natural language.

## Project Structure

```
├── backend/              # Laravel PHP API
│   ├── app/
│   │   ├── Http/Controllers/   # API controllers
│   │   ├── Models/             # Eloquent models
│   │   └── Services/           # Business logic (ranking, embeddings)
│   ├── database/
│   │   ├── migrations/         # DB schema
│   │   └── seeders/            # Test data
│   ├── python/                 # Python embedding service
│   ├── routes/api.php          # API routes
│   └── tests/                  # PHPUnit tests
├── mobile/               # React Native app (Expo)
│   └── src/
│       ├── components/         # UI components
│       ├── screens/            # Feed screen
│       ├── services/           # API layer
│       ├── hooks/              # Custom hooks
│       └── utils/              # Utilities
├── docs/
│   └── TSD.md            # Technical Solution Document
├── sql/
│   └── queries.sql       # SQL challenge queries
└── README.md             # You are here
```

## Quick Start

### Prerequisites

- PHP 8.2+ with Composer
- MySQL 8.0+
- Node.js 18+ with npm
- Python 3.9+ (optional, for real embeddings)

### Backend Setup

```bash
cd backend

# Install dependencies
composer install

# Copy env and configure your database
cp .env.example .env
php artisan key:generate

# Edit .env with your MySQL credentials:
# DB_DATABASE=guisedup
# DB_USERNAME=root
# DB_PASSWORD=yourpassword

# Create the database
mysql -u root -p -e "CREATE DATABASE guisedup;"

# Run migrations and seed data
php artisan migrate
php artisan db:seed

# Start the server
php artisan serve
```

The API will be running at `http://localhost:8000`.

### Test Users (Seeded)

| Email | Password |
|-------|----------|
| john@guisedup.com | password |
| jane@guisedup.com | password |

### Get an Auth Token

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email": "john@guisedup.com", "password": "password"}'
```

### Mobile App Setup

```bash
cd mobile

# Install dependencies
npm install

# Start Expo dev server
npx expo start
```

### Running Tests

```bash
cd backend
php artisan test
```

## API Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/login` | Authenticate and get token |
| POST | `/api/posts` | Create a new post |
| GET | `/api/feed?page=1` | Get personalized feed (20/page) |
| GET | `/api/search?q=query` | Natural language search (top 10) |
| POST | `/api/interactions` | Log an interaction |

## Technical Decisions

See [docs/TSD.md](docs/TSD.md) for the full Technical Solution Document covering:
- System architecture
- Database schema and indexes
- Vector embedding approach and vector DB choice
- Feed ranking algorithm with pseudocode
- API design with request/response examples
- Trade-offs and assumptions

## What I'd Do With More Time

- Set up real sentence-transformer embeddings via the Python sidecar
- Add WebSocket support for real-time feed updates
- Implement image authenticity detection (filter detection via CV model)
- Add Redis caching for pre-computed feed rankings
- Write more comprehensive E2E tests
- Add rate limiting and request throttling
