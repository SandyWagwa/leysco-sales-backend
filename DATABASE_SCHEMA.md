# Database Schema Documentation

## Overview

This document describes the database schema for L-SalesPro Backend API. The schema is designed to support multi-warehouse inventory management, sales order processing, customer relationship management, and comprehensive audit trails.

## Entity Relationship Diagram

```
users
  ├── orders (user_id)
  ├── notifications (user_id)
  ├── activity_logs (user_id)
  └── stock_transfers (transferred_by)

categories
  ├── products (category_id)
  └── products (subcategory_id) [self-referencing]

products
  ├── inventory (product_id)
  ├── order_items (product_id)
  └── stock_reservations (product_id)

customers
  └── orders (customer_id)

warehouses
  ├── inventory (warehouse_id)
  ├── stock_transfers (from_warehouse_id)
  └── stock_transfers (to_warehouse_id)

orders
  ├── order_items (order_id)
  └── stock_reservations (order_id)
```

## Tables

### users

Stores user accounts with role-based access control.

| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| username | string(255) | Unique username |
| email | string(255) | Unique email address |
| email_verified_at | timestamp | Email verification timestamp |
| password | string(255) | Hashed password |
| first_name | string(255) | User's first name |
| last_name | string(255) | User's last name |
| role | enum | 'Sales Manager' or 'Sales Representative' |
| permissions | json | Array of permission strings |
| status | enum | 'active' or 'inactive' |
| remember_token | string(100) | Remember me token |
| created_at | timestamp | Creation timestamp |
| updated_at | timestamp | Update timestamp |
| deleted_at | timestamp | Soft delete timestamp |

**Indexes:**
- Primary key on `id`
- Unique index on `username`
- Unique index on `email`
- Index on `email`, `status`
- Index on `role`

### categories

Hierarchical product categories.

| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| name | string(255) | Category name |
| slug | string(255) | URL-friendly slug (unique) |
| parent_id | bigint | Foreign key to categories.id (nullable) |
| description | text | Category description |
| created_at | timestamp | Creation timestamp |
| updated_at | timestamp | Update timestamp |
| deleted_at | timestamp | Soft delete timestamp |

**Indexes:**
- Primary key on `id`
- Unique index on `slug`
- Foreign key on `parent_id` → `categories.id`

### warehouses

Warehouse locations and information.

| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| code | string(255) | Unique warehouse code |
| name | string(255) | Warehouse name |
| type | enum | 'Main', 'Regional', or 'Distribution' |
| address | text | Physical address |
| manager_email | string(255) | Warehouse manager email |
| phone | string(255) | Contact phone |
| capacity | integer | Storage capacity |
| latitude | decimal(10,8) | GPS latitude |
| longitude | decimal(11,8) | GPS longitude |
| created_at | timestamp | Creation timestamp |
| updated_at | timestamp | Update timestamp |
| deleted_at | timestamp | Soft delete timestamp |

**Indexes:**
- Primary key on `id`
- Unique index on `code`

### products

Product catalog.

| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| sku | string(255) | Unique SKU |
| name | string(255) | Product name |
| category_id | bigint | Foreign key to categories.id |
| subcategory_id | bigint | Foreign key to categories.id (nullable) |
| description | text | Product description |
| price | decimal(10,2) | Unit price |
| tax_rate | decimal(5,2) | Tax rate percentage |
| unit | string(50) | Unit of measurement |
| packaging | string(255) | Packaging description |
| min_order_quantity | integer | Minimum order quantity |
| reorder_level | integer | Reorder threshold |
| created_at | timestamp | Creation timestamp |
| updated_at | timestamp | Update timestamp |
| deleted_at | timestamp | Soft delete timestamp |

**Indexes:**
- Primary key on `id`
- Unique index on `sku`
- Index on `category_id`
- Foreign key on `category_id` → `categories.id`
- Foreign key on `subcategory_id` → `categories.id`
- Full-text index on `name`, `description`

### customers

Customer information and credit management.

| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| name | string(255) | Customer name |
| type | enum | 'Garage', 'Dealership', 'Retailer', or 'Other' |
| category | enum | 'A+', 'A', 'B', or 'C' |
| contact_person | string(255) | Contact person name |
| phone | string(20) | Contact phone |
| email | string(255) | Email address |
| tax_id | string(50) | Tax identification number |
| payment_terms | integer | Payment terms in days |
| credit_limit | decimal(12,2) | Credit limit amount |
| current_balance | decimal(12,2) | Current outstanding balance |
| latitude | decimal(10,8) | GPS latitude |
| longitude | decimal(11,8) | GPS longitude |
| address | text | Physical address |
| created_at | timestamp | Creation timestamp |
| updated_at | timestamp | Update timestamp |
| deleted_at | timestamp | Soft delete timestamp |

**Indexes:**
- Primary key on `id`
- Index on `email`
- Index on `category`
- Index on `latitude`, `longitude`

### inventory

Product-warehouse inventory tracking.

| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| product_id | bigint | Foreign key to products.id |
| warehouse_id | bigint | Foreign key to warehouses.id |
| quantity | integer | Available quantity |
| reserved_quantity | integer | Reserved quantity |
| created_at | timestamp | Creation timestamp |
| updated_at | timestamp | Update timestamp |

**Indexes:**
- Primary key on `id`
- Unique index on `product_id`, `warehouse_id`
- Foreign key on `product_id` → `products.id`
- Foreign key on `warehouse_id` → `warehouses.id`
- Index on `product_id`, `warehouse_id`

### orders

Sales orders.

| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| order_number | string(255) | Unique order number |
| customer_id | bigint | Foreign key to customers.id |
| user_id | bigint | Foreign key to users.id |
| status | enum | Order status |
| subtotal | decimal(12,2) | Subtotal before discounts |
| discount_amount | decimal(12,2) | Discount amount |
| discount_type | enum | 'percentage' or 'fixed' |
| tax_amount | decimal(12,2) | Total tax amount |
| total_amount | decimal(12,2) | Final total amount |
| notes | text | Order notes |
| order_date | timestamp | Order date |
| created_at | timestamp | Creation timestamp |
| updated_at | timestamp | Update timestamp |
| deleted_at | timestamp | Soft delete timestamp |

**Indexes:**
- Primary key on `id`
- Unique index on `order_number`
- Foreign key on `customer_id` → `customers.id`
- Foreign key on `user_id` → `users.id`
- Index on `customer_id`, `status`
- Index on `order_date`

**Order Statuses:**
- Pending
- Confirmed
- Processing
- Shipped
- Delivered
- Cancelled

### order_items

Order line items.

| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| order_id | bigint | Foreign key to orders.id |
| product_id | bigint | Foreign key to products.id |
| warehouse_id | bigint | Foreign key to warehouses.id |
| quantity | integer | Quantity ordered |
| unit_price | decimal(10,2) | Unit price at time of order |
| discount_amount | decimal(10,2) | Line item discount |
| discount_type | enum | 'percentage' or 'fixed' |
| tax_rate | decimal(5,2) | Tax rate applied |
| tax_amount | decimal(10,2) | Tax amount |
| line_total | decimal(12,2) | Line total after tax |
| created_at | timestamp | Creation timestamp |
| updated_at | timestamp | Update timestamp |

**Indexes:**
- Primary key on `id`
- Index on `order_id`
- Foreign key on `order_id` → `orders.id`
- Foreign key on `product_id` → `products.id`
- Foreign key on `warehouse_id` → `warehouses.id`

### stock_reservations

Stock reservations for pending orders.

| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| order_id | bigint | Foreign key to orders.id (nullable) |
| product_id | bigint | Foreign key to products.id |
| warehouse_id | bigint | Foreign key to warehouses.id |
| quantity | integer | Reserved quantity |
| expires_at | timestamp | Reservation expiration |
| created_at | timestamp | Creation timestamp |
| updated_at | timestamp | Update timestamp |

**Indexes:**
- Primary key on `id`
- Foreign key on `order_id` → `orders.id`
- Foreign key on `product_id` → `products.id`
- Foreign key on `warehouse_id` → `warehouses.id`
- Index on `product_id`, `warehouse_id`
- Index on `expires_at`

### stock_transfers

Stock transfer records between warehouses.

| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| product_id | bigint | Foreign key to products.id |
| from_warehouse_id | bigint | Foreign key to warehouses.id |
| to_warehouse_id | bigint | Foreign key to warehouses.id |
| quantity | integer | Transfer quantity |
| status | enum | Transfer status |
| notes | text | Transfer notes |
| transferred_by | bigint | Foreign key to users.id |
| created_at | timestamp | Creation timestamp |
| updated_at | timestamp | Update timestamp |

**Indexes:**
- Primary key on `id`
- Foreign key on `product_id` → `products.id`
- Foreign key on `from_warehouse_id` → `warehouses.id`
- Foreign key on `to_warehouse_id` → `warehouses.id`
- Foreign key on `transferred_by` → `users.id`
- Index on `from_warehouse_id`, `status`

**Transfer Statuses:**
- Pending
- In Transit
- Completed
- Cancelled

### notifications

User notifications.

| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| user_id | bigint | Foreign key to users.id |
| type | enum | Notification type |
| title | string(255) | Notification title |
| message | text | Notification message |
| data | json | Additional data |
| read_at | timestamp | Read timestamp (nullable) |
| created_at | timestamp | Creation timestamp |
| updated_at | timestamp | Update timestamp |

**Indexes:**
- Primary key on `id`
- Foreign key on `user_id` → `users.id`
- Index on `user_id`, `read_at`
- Index on `type`

**Notification Types:**
- order_confirmation
- low_stock
- system_announcement
- credit_limit_warning

### activity_logs

API activity audit trail.

| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| user_id | bigint | Foreign key to users.id (nullable) |
| action | string(255) | Action performed |
| model_type | string(255) | Model class name |
| model_id | bigint | Model ID |
| description | text | Action description |
| ip_address | string(45) | Request IP address |
| user_agent | text | User agent string |
| request_data | json | Request data (sanitized) |
| created_at | timestamp | Creation timestamp |
| updated_at | timestamp | Update timestamp |

**Indexes:**
- Primary key on `id`
- Foreign key on `user_id` → `users.id` (nullable)
- Index on `user_id`, `created_at`
- Index on `model_type`, `model_id`

## Relationships Summary

- **Users** have many Orders, Notifications, Activity Logs
- **Categories** can have parent Categories (self-referencing)
- **Products** belong to Category and Subcategory, have many Inventory records, Order Items, Stock Reservations
- **Customers** have many Orders
- **Warehouses** have many Inventory records, Stock Transfers (as source and destination)
- **Orders** belong to Customer and User, have many Order Items and Stock Reservations
- **Order Items** belong to Order, Product, and Warehouse
- **Inventory** belongs to Product and Warehouse
- **Stock Reservations** belong to Order (nullable), Product, and Warehouse
- **Stock Transfers** belong to Product, From Warehouse, To Warehouse, and User
- **Notifications** belong to User
- **Activity Logs** belong to User (nullable)

## Constraints

- All foreign keys use appropriate CASCADE or RESTRICT actions
- Unique constraints on critical fields (username, email, SKU, order_number, etc.)
- Soft deletes on users, categories, products, customers, warehouses, orders
- Indexes on frequently queried columns for performance

