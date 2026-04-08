# MRFOODIE Backend Setup Guide

This guide will help you set up the PHP backend with MySQL/phpMyAdmin to store all frontend actions.

## 📋 Prerequisites

1. **XAMPP/WAMP/LAMP** (or any PHP + MySQL server)
2. **phpMyAdmin** (usually included with XAMPP/WAMP)
3. **Web Browser**

## 🚀 Setup Steps

### Step 1: Database Setup

1. Open **phpMyAdmin** (usually at `http://localhost/phpmyadmin`)
2. Click on **SQL** tab
3. Copy and paste the entire contents of `database.sql` file
4. Click **Go** to execute
5. This will create:
   - Database: `mrfoodie`
   - All necessary tables

### Step 2: Configure Database Connection

1. Open `config.php` file
2. Update these values according to your MySQL setup:
   ```php
   define('DB_HOST', '127.0.0.0');
   define('DB_USER', 'root');        // Your MySQL username
   define('DB_PASS', '');            // Your MySQL password
   define('DB_NAME', 'mrfoodie');
   ```

### Step 3: File Structure

Make sure your project structure looks like this:
```
SIVA PROJECT/
├── index.html
├── config.php
├── database.sql
├── api/
│   ├── login.php
│   ├── logout.php
│   ├── verify_token.php
│   ├── cart.php
│   ├── order.php
│   └── activities.php
└── README_BACKEND_SETUP.md
```

### Step 4: Start Server

1. Start **Apache** and **MySQL** from XAMPP/WAMP control panel
2. Place your project folder in:
   - **XAMPP**: `C:\xampp\htdocs\SIVA PROJECT\`
   - **WAMP**: `C:\wamp64\www\SIVA PROJECT\`
3. Access your site at: `http://127.0.0.0/SIVA PROJECT/index.html`

## 📊 Database Tables

The following tables are created:

1. **users** - Stores user accounts (email, password)
2. **user_sessions** - Stores login sessions
3. **cart_items** - Stores items in user's cart
4. **orders** - Stores order information
5. **order_items** - Stores individual items in each order
6. **user_activities** - Logs all user actions
7. **menu_items** - Optional table for menu items

## 🔌 API Endpoints

All API endpoints are in the `api/` folder:

### Authentication
- `POST /api/login.php` - User login/registration
- `POST /api/logout.php` - User logout
- `GET /api/verify_token.php` - Verify session token

### Cart Operations
- `GET /api/cart.php` - Get user's cart items
- `POST /api/cart.php` - Add item to cart
- `PUT /api/cart.php` - Update cart item quantity
- `DELETE /api/cart.php` - Remove item from cart

### Orders
- `POST /api/order.php` - Place new order
- `GET /api/order.php` - Get user's orders

### Activities
- `GET /api/activities.php` - Get user activity logs

## 📝 What Gets Stored

All these frontend actions are automatically stored in the database:

1. **User Registration/Login** - Stored in `users` and `user_sessions` tables
2. **Cart Actions** - All add/update/remove cart operations stored in `cart_items`
3. **Orders** - Complete order details stored in `orders` and `order_items`
4. **User Activities** - All actions logged in `user_activities` table:
   - User login/logout
   - Cart item added/updated/removed
   - Orders placed
   - Filter selections (if you add this feature)

## 🔍 Viewing Data in phpMyAdmin

1. Open phpMyAdmin
2. Select `mrfoodie` database
3. Click on any table to view data
4. Use **Browse** to see records
5. Use **SQL** tab to run custom queries

### Example Queries

**View all user activities:**
```sql
SELECT * FROM user_activities ORDER BY created_at DESC;
```

**View all orders:**
```sql
SELECT o.*, u.email 
FROM orders o 
JOIN users u ON o.user_id = u.id 
ORDER BY o.created_at DESC;
```

**View cart items for a user:**
```sql
SELECT ci.*, u.email 
FROM cart_items ci 
JOIN users u ON ci.user_id = u.id;
```

## 🛠️ Troubleshooting

### Issue: "Connection failed"
- Check if MySQL is running in XAMPP/WAMP
- Verify database credentials in `config.php`
- Make sure database `mrfoodie` exists

### Issue: "Unauthorized" errors
- Check if user is logged in
- Verify token is being sent in request headers
- Check if session expired (default: 7 days)

### Issue: CORS errors
- Make sure `config.php` has CORS headers (already included)
- If using different ports, update CORS in `config.php`

### Issue: API not found (404)
- Check file paths are correct
- Make sure `api/` folder exists
- Verify Apache is running

## 🔐 Security Notes

- Passwords are hashed using PHP's `password_hash()`
- Sessions expire after 7 days
- All API endpoints require authentication (except login)
- SQL injection protection using prepared statements

## 📈 Next Steps

You can extend this by:
- Adding user profile management
- Adding order status tracking
- Adding payment integration
- Adding email notifications
- Adding admin dashboard to view all data

## ✅ Testing

1. Open `index.html` in browser
2. Login with any email/password (auto-registers if new)
3. Add items to cart - check `cart_items` table in phpMyAdmin
4. Place order - check `orders` and `order_items` tables
5. View activities - check `user_activities` table

All actions are now being stored in your MySQL database! 🎉

