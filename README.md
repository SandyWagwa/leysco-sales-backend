# L-SalesPro Backend API

A comprehensive RESTful API backend for L-SalesPro, a sales automation portal that manages inventory, sales transactions, and customer relationships.

## Table of Contents

- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Database Setup](#database-setup)
- [API Documentation](#api-documentation)
- [Authentication](#authentication)
- [API Endpoints](#api-endpoints)
- [Testing](#testing)
- [Deployment](#deployment)

## Features

- **Authentication & Authorization**: Token-based authentication using Laravel Sanctum with role-based access control
- **Dashboard Analytics**: Real-time sales metrics with caching
- **Inventory Management**: Multi-warehouse inventory tracking with stock reservations
- **Sales Order Management**: Complete order lifecycle with credit validation and stock reservation
- **Customer Management**: Customer CRUD with credit limit management
- **Warehouse Management**: Multi-warehouse support with stock transfers
- **Notifications**: Real-time notifications with email queue support
- **Activity Logging**: Comprehensive API activity audit trail

## Requirements

- PHP >= 8.1
- Composer
- MySQL 


## Installation

### 1. Clone the Repository

```bash
git clone <repository-url>
cd l-salesprobackend
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Environment Configuration

Copy the `.env.example` file to `.env`:

```bash
cp .env.example .env
```

Generate application key:

```bash
php artisan key:generate
```

### 4. Configure Environment Variables

Edit the `.env` file with your database credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=l_salespro
DB_USERNAME=root
DB_PASSWORD=sandr1708

CACHE_STORE=file
QUEUE_CONNECTION=database
```

## Database Setup

### 1. Create Database

```sql
CREATE DATABASE l_salespro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2. Run Migrations

```bash
php artisan migrate
```

### 3. Seed Database

```bash
php artisan db:seed
```

This will create:
- 2 users (Sales Manager and Sales Representative)
- Product categories
- 2 warehouses
- Sample products with inventory
- Sample customers

## Configuration

### Queue Configuration

The application uses database queues. Run the queue worker:

```bash
php artisan queue:work
```

For production, use a process manager like Supervisor.

## API Documentation

### Base URL

```
http://localhost:8000/api/v1
```

### Authentication

The API uses Laravel Sanctum for token-based authentication. Include the token in the Authorization header:

```
Authorization: Bearer {your-token}
```

### Response Format

All API responses follow this structure:

**Success Response:**
```json
{
    "success": true,
    "message": "Operation successful",
    "data": { ... },
    "meta": { ... } // For paginated responses
}
```

**Error Response:**
```json
{
    "success": false,
    "message": "Error message",
    "errors": {
        "field": ["Error message"]
    }
}
```

## Authentication

### Login

```http
POST /api/v1/auth/login
Content-Type: application/json

{
    "email": "david.kariuki@leysco.co.ke",
    "password": "SecurePass123!"
}
```

**Response:**
```json
{
    "success": true,
    "message": "Login successful",
    "data": {
        "user": { ... },
        "token": "1|..."
    }
}
```

### Default Users

**Sales Manager:**
- Email: `david.kariuki@leysco.co.ke`
- Password: `SecurePass123!`

**Sales Representative:**
- Email: `jane.njoki@leysco.co.ke`
- Password: `SecurePass456!`

## API Endpoints

### Authentication Endpoints

- `POST /api/v1/auth/login` - User login
- `POST /api/v1/auth/logout` - User logout
- `POST /api/v1/auth/refresh` - Refresh token
- `GET /api/v1/auth/user` - Get current user
- `POST /api/v1/auth/password/forgot` - Request password reset
- `POST /api/v1/auth/password/reset` - Reset password

### Dashboard Endpoints

- `GET /api/v1/dashboard/summary` - Overall sales metrics
- `GET /api/v1/dashboard/sales-performance` - Sales performance data
- `GET /api/v1/dashboard/inventory-status` - Category-wise inventory summary
- `GET /api/v1/dashboard/top-products` - Top selling products

### Product Endpoints

- `GET /api/v1/products` - List products (with filters)
- `GET /api/v1/products/{id}` - Get product details
- `POST /api/v1/products` - Create product (Admin only)
- `PUT /api/v1/products/{id}` - Update product (Admin only)
- `DELETE /api/v1/products/{id}` - Delete product
- `GET /api/v1/products/{id}/stock` - Get product stock across warehouses
- `POST /api/v1/products/{id}/reserve` - Reserve stock
- `POST /api/v1/products/{id}/release` - Release reserved stock
- `GET /api/v1/products/low-stock` - Get low stock products

### Order Endpoints

- `GET /api/v1/orders` - List orders (with filters)
- `GET /api/v1/orders/{id}` - Get order details
- `POST /api/v1/orders` - Create new order
- `PUT /api/v1/orders/{id}/status` - Update order status
- `GET /api/v1/orders/{id}/invoice` - Get invoice data
- `POST /api/v1/orders/calculate-total` - Preview order calculations

### Customer Endpoints

- `GET /api/v1/customers` - List customers
- `GET /api/v1/customers/{id}` - Get customer details
- `POST /api/v1/customers` - Create customer
- `PUT /api/v1/customers/{id}` - Update customer
- `DELETE /api/v1/customers/{id}` - Delete customer
- `GET /api/v1/customers/{id}/orders` - Get customer order history
- `GET /api/v1/customers/{id}/credit-status` - Get credit status
- `GET /api/v1/customers/map-data` - Get customer locations

### Warehouse Endpoints

- `GET /api/v1/warehouses` - List warehouses
- `GET /api/v1/warehouses/{id}/inventory` - Get warehouse inventory
- `POST /api/v1/warehouses/stock-transfers` - Transfer stock between warehouses
- `GET /api/v1/warehouses/stock-transfers` - Get transfer history

### Notification Endpoints

- `GET /api/v1/notifications` - List notifications
- `GET /api/v1/notifications/unread-count` - Get unread count
- `PUT /api/v1/notifications/{id}/read` - Mark notification as read
- `PUT /api/v1/notifications/read-all` - Mark all as read
- `DELETE /api/v1/notifications/{id}` - Delete notification

## Testing

Run the test suite:

```bash
php artisan test
```

## Database Schema

The application includes the following core tables:

- `users` - User accounts with roles and permissions
- `categories` - Product categories (hierarchical)
- `products` - Product catalog
- `customers` - Customer information
- `warehouses` - Warehouse locations
- `inventory` - Product-warehouse inventory tracking
- `orders` - Sales orders
- `order_items` - Order line items
- `stock_reservations` - Stock reservations for orders
- `stock_transfers` - Stock transfer records
- `notifications` - User notifications
- `activity_logs` - API activity audit trail

See `database/migrations/` for complete schema definitions.

## Custom Helpers

The application includes custom helper functions:

- `formatCurrency($amount)` - Format amount as "KES 10,000.00 /="
- `generateOrderNumber()` - Generate order number "ORD-YYYY-MM-XXX"
- `calculateTax($amount, $rate)` - Calculate tax amount

## Middleware

- `CheckCreditLimit` - Validates customer credit limit before order creation
- `LogApiActivity` - Logs all API requests for audit trail

## Queue Jobs

- `SendNotificationEmail` - Sends email notifications asynchronously

## Deployment

### Production Checklist

1. Set `APP_ENV=production` and `APP_DEBUG=false` in `.env`
2. Run `php artisan config:cache`
3. Run `php artisan route:cache`
4. Run `php artisan view:cache`
5. Set up queue worker with Supervisor
6. Configure cache driver (file cache is used by default)
7. Set up proper database backups
8. Configure CORS for your frontend domain

### Supervisor Configuration

Create `/etc/supervisor/conf.d/l-salespro-worker.conf`:

```ini
[program:l-salespro-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/artisan queue:work --sleep=3 --tries=3
autostart=true
autorestart=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/path/to/storage/logs/worker.log
```
