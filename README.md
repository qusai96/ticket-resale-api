# Ticket Resale API

Laravel API for ticket resale with subscription-based price constraints.

## Stack

- Laravel 12
- Laravel Sanctum (token auth)
- MySQL 8 (Docker)
- Nginx + PHP-FPM (Docker Compose)
- Queue worker (Docker Compose)
- PHPUnit feature tests

## Docker Setup

1. Build and start containers:
   - `sudo docker compose up -d --build`
2. Install dependencies (if needed):
   - `sudo docker compose exec app composer install`
3. Copy env file (if needed):
   - `cp .env.example .env`
4. Generate key:
   - `sudo docker compose exec app php artisan key:generate`
5. Run migrations and seeders:
   - `sudo docker compose exec app php artisan migrate:fresh --seed`

API base URL:
- `http://localhost:8000`

Queue worker:
- `ticket_resale_queue` runs `php artisan queue:work` automatically in Docker Compose.

## Environment

Default DB settings in `.env.example` are already configured for Docker:

- `DB_CONNECTION=mysql`
- `DB_HOST=db`
- `DB_PORT=3306`
- `DB_DATABASE=ticket_resale`
- `DB_USERNAME=ticket_user`
- `DB_PASSWORD=ticket_pass`

## Authentication

Sanctum token-based authentication.

### Register
- `POST /api/register`
- Payload:
```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "subscription_type": "regular"
}
```

### Login
- `POST /api/login`
- Payload:
```json
{
  "email": "john@example.com",
  "password": "password123"
}
```

Use returned token as:
- `Authorization: Bearer <token>`

## Endpoints

### 1) Create Resale Listing
- `POST /api/tickets/resell` (auth required)
- Payload:
```json
{
  "ticket_id": 1,
  "pricing_mode": "flexible",
  "seller_price": 150
}
```

Pricing mode behavior:
- `flexible`: `seller_price` is final price.
- `multiplier`: `seller_price` is multiplier, final price = `original_price * seller_price`.

Subscription price multiplier limits:
- `regular`: `0.8x` to `1.2x`
- `premium`: `0.7x` to `1.4x`
- `black`: `0.5x` to `2.0x`

### 2) Fetch Listings
- `GET /api/resale-listings`
- Filters:
  - `event_name`
  - `min_price`
  - `max_price`
- Cached for faster repeated reads. Cache is invalidated after listing creation and purchase.

### 3) Buy Listing
- `POST /api/resale-listings/{id}/buy` (auth required)
- Rules:
  - Buyer cannot be the seller.
  - Ownership transfers to buyer.
  - Listing status changes to `sold`.
- Dispatches `ResaleListingPurchased` event and processes listener through queue worker.

## Core Flow Diagram

```mermaid
flowchart TD
registerLogin["Register / Login"] --> sellerAuth["Seller Authenticated"]
sellerAuth --> createListing["Create Resale Listing"]
createListing --> pricingCheck["Validate Subscription Pricing"]
pricingCheck --> listingActive["Listing Active"]
listingActive --> buyerAuth["Buyer Authenticated"]
buyerAuth --> buyListing["Buy Listing"]
buyListing --> dbTransaction["DB Transaction"]
dbTransaction --> transferOwner["Transfer Ticket Ownership"]
transferOwner --> listingSold["Listing Marked Sold"]
listingSold --> purchaseEvent["Dispatch Purchase Event"]
purchaseEvent --> queueWorker["Queue Worker Processing"]
```

If your README viewer cannot render Mermaid, use this flow:
Register/Login -> Seller creates listing -> Listing active -> Buyer buys listing -> Ownership transfers -> Listing sold -> Event processed by queue worker.

## API Rate Limits

- Auth endpoints (`/api/register`, `/api/login`): 20 requests/minute per IP.
- Buy endpoint (`/api/resale-listings/{id}/buy`): 10 requests/minute per user/IP.

## Database

### users
- `id`, `name`, `email`, `password`, `subscription_type`, timestamps

### tickets
- `id`, `event_name`, `original_price`, `owner_id`, timestamps

### resale_listings
- `id`
- `ticket_id`
- `seller_id`
- `buyer_id` (nullable)
- `pricing_mode_used`
- `seller_entered_price`
- `final_price`
- `status`
- timestamps

## Seed Data

Run:
- `sudo docker compose exec app php artisan db:seed`

Seeder creates:
- sample regular seller
- sample premium buyer
- sample tickets owned by the regular seller

## Run Tests

- `sudo docker compose exec app php artisan test`

Current required feature tests included:
- user registration
- login
- create resale listing
- validation of price limits
- buying a listing

Bonus behavior covered:
- purchase event dispatch assertion
