# 🔍 How to Check if Backend is Connected - MRFOODIE Project

## 📋 Project Overview

This is a **PHP + MySQL** food delivery application with:
- **Frontend**: `index.html` (Single Page Application)
- **Backend**: PHP API endpoints in `api/` folder
- **Database**: MySQL database `mrfoodie_db`
- **Server**: XAMPP (Apache + MySQL)

---

## ✅ Step-by-Step: How to Check Backend Connection

### **Step 1: Verify Database Connection**

#### Method 1: Test Database Connection Directly

1. **Create a test file** `test_db_connection.php` in your project root:

```php
<?php
require_once 'config.php';

echo "Testing database connection...\n\n";

try {
    $conn = getDBConnection();
    echo "✅ Database connection SUCCESSFUL!\n";
    echo "Database: " . DB_NAME . "\n";
    echo "Host: " . DB_HOST . "\n";
    echo "User: " . DB_USER . "\n\n";
    
    // Test query
    $result = $conn->query("SHOW TABLES");
    echo "Tables in database:\n";
    while ($row = $result->fetch_array()) {
        echo "  - " . $row[0] . "\n";
    }
    
    $conn->close();
} catch (Exception $e) {
    echo "❌ Database connection FAILED!\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "\nTroubleshooting:\n";
    echo "1. Check if MySQL is running in XAMPP\n";
    echo "2. Verify database credentials in config.php\n";
    echo "3. Make sure database 'mrfoodie_db' exists\n";
}
?>
```

2. **Access it in browser**: `http://localhost/siva_project/test_db_connection.php`

**Expected Result**: Should show "✅ Database connection SUCCESSFUL!" and list all tables.

#### Method 2: Check via phpMyAdmin

1. Open phpMyAdmin: `http://localhost/phpmyadmin`
2. Check if database `mrfoodie_db` exists
3. Check if these tables exist:
   - `users`
   - `user_sessions`
   - `cart_items`
   - `orders`
   - `order_items`
   - `user_activities`

---

### **Step 2: Test API Endpoints**

#### Method 1: Test Login API (No Authentication Required)

1. **Open browser console** (F12 → Console tab)
2. **Run this JavaScript code**:

```javascript
// Test login API
fetch('http://localhost/siva_project/api/login.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json'
    },
    body: JSON.stringify({
        email: 'test@example.com',
        password: 'test123'
    })
})
.then(response => response.json())
.then(data => {
    console.log('✅ Login API Response:', data);
    if (data.success) {
        console.log('✅ Backend is CONNECTED and WORKING!');
        console.log('Token:', data.data.token);
    } else {
        console.log('❌ API Error:', data.message);
    }
})
.catch(error => {
    console.error('❌ Network Error:', error);
    console.log('Backend is NOT accessible. Check:');
    console.log('1. Is Apache running?');
    console.log('2. Is the URL correct?');
    console.log('3. Check browser console for CORS errors');
});
```

**Expected Result**: Should return JSON with `success: true` and a token.

#### Method 2: Test API via Browser

1. **Open**: `http://localhost/siva_project/api/verify_token.php`
   - Should show: `{"success":false,"message":"Token required","data":null}`
   - This means the API is accessible!

2. **Test with Postman/Thunder Client** (VS Code extension):
   - **URL**: `http://localhost/siva_project/api/login.php`
   - **Method**: POST
   - **Headers**: `Content-Type: application/json`
   - **Body**:
   ```json
   {
       "email": "test@example.com",
       "password": "test123"
   }
   ```

---

### **Step 3: Check Frontend-Backend Communication**

#### Method 1: Browser Developer Tools

1. **Open** `index.html` in browser: `http://localhost/siva_project/index.html`
2. **Open Developer Tools** (F12)
3. **Go to Network tab**
4. **Try to login** with any email/password
5. **Check Network tab** for:
   - Request to `api/login.php` should appear
   - Status should be `200 OK` (green)
   - Response should show JSON with `success: true`

**If you see errors:**
- **404 Not Found**: API file path is wrong
- **500 Internal Server Error**: PHP error (check Apache error logs)
- **CORS Error**: CORS headers not set properly
- **Network Error**: Apache not running or wrong URL

#### Method 2: Check Browser Console

1. **Open** `index.html`
2. **Open Console** (F12 → Console)
3. **Try to login**
4. **Look for**:
   - ✅ `API Error:` messages (if any)
   - ✅ `Login successful` or error messages
   - ✅ Any red error messages

---

### **Step 4: Verify Database Operations**

#### Check if Data is Being Saved

1. **Login** through the website
2. **Add items to cart**
3. **Place an order**
4. **Open phpMyAdmin**: `http://localhost/phpmyadmin`
5. **Select database** `mrfoodie_db`
6. **Check tables**:
   - `users` - Should have your login email
   - `user_sessions` - Should have active session
   - `cart_items` - Should have cart items (if not checked out)
   - `orders` - Should have order record
   - `order_items` - Should have order items
   - `user_activities` - Should have activity logs

**If tables are empty:**
- Backend is not saving data
- Check API responses in Network tab
- Check PHP error logs

---

## 🔧 Quick Connection Test Script

Create `test_backend.php` in project root:

```php
<?php
require_once 'config.php';

header('Content-Type: application/json');

$results = [
    'database_connection' => false,
    'database_exists' => false,
    'tables_exist' => false,
    'api_files_exist' => false,
    'config_loaded' => false
];

// Test 1: Config loaded
$results['config_loaded'] = defined('DB_NAME');

// Test 2: Database connection
try {
    $conn = getDBConnection();
    $results['database_connection'] = true;
    
    // Test 3: Database exists
    $result = $conn->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '" . DB_NAME . "'");
    $results['database_exists'] = $result->num_rows > 0;
    
    // Test 4: Tables exist
    if ($results['database_exists']) {
        $tables = ['users', 'user_sessions', 'cart_items', 'orders', 'order_items', 'user_activities'];
        $existingTables = [];
        $result = $conn->query("SHOW TABLES");
        while ($row = $result->fetch_array()) {
            $existingTables[] = $row[0];
        }
        $results['tables_exist'] = count(array_intersect($tables, $existingTables)) === count($tables);
        $results['existing_tables'] = $existingTables;
    }
    
    $conn->close();
} catch (Exception $e) {
    $results['database_error'] = $e->getMessage();
}

// Test 5: API files exist
$apiFiles = ['login.php', 'logout.php', 'verify_token.php', 'cart.php', 'order.php', 'activities.php'];
$existingApiFiles = [];
foreach ($apiFiles as $file) {
    if (file_exists(__DIR__ . '/api/' . $file)) {
        $existingApiFiles[] = $file;
    }
}
$results['api_files_exist'] = count($existingApiFiles) === count($apiFiles);
$results['existing_api_files'] = $existingApiFiles;

// Overall status
$results['all_checks_passed'] = 
    $results['config_loaded'] && 
    $results['database_connection'] && 
    $results['database_exists'] && 
    $results['tables_exist'] && 
    $results['api_files_exist'];

echo json_encode($results, JSON_PRETTY_PRINT);
?>
```

**Access**: `http://localhost/siva_project/test_backend.php`

**Expected Output**:
```json
{
    "database_connection": true,
    "database_exists": true,
    "tables_exist": true,
    "api_files_exist": true,
    "config_loaded": true,
    "all_checks_passed": true
}
```

---

## 🚨 Common Issues & Solutions

### Issue 1: "Connection failed" Error

**Causes:**
- MySQL not running
- Wrong database credentials
- Database doesn't exist

**Solutions:**
1. Start MySQL in XAMPP Control Panel
2. Check `config.php` credentials
3. Run `database.sql` in phpMyAdmin

### Issue 2: "404 Not Found" for API

**Causes:**
- Wrong URL path
- Apache not running
- Files in wrong location

**Solutions:**
1. Start Apache in XAMPP
2. Check URL: `http://localhost/siva_project/api/login.php`
3. Verify file structure

### Issue 3: "CORS Error" in Browser

**Causes:**
- CORS headers not set
- Different origin/port

**Solutions:**
1. Check `config.php` has CORS headers (already included)
2. Make sure frontend and backend are on same origin

### Issue 4: "500 Internal Server Error"

**Causes:**
- PHP syntax error
- Database connection error
- Missing files

**Solutions:**
1. Check Apache error logs: `C:\xampp\apache\logs\error.log`
2. Enable error display in PHP
3. Check all required files exist

### Issue 5: Data Not Saving

**Causes:**
- API not being called
- Database connection failed
- SQL errors

**Solutions:**
1. Check Network tab for API calls
2. Check API responses
3. Check phpMyAdmin for data
4. Check PHP error logs

---

## ✅ Checklist: Is Backend Connected?

- [ ] MySQL service is running (XAMPP Control Panel)
- [ ] Apache service is running (XAMPP Control Panel)
- [ ] Database `mrfoodie_db` exists (phpMyAdmin)
- [ ] All tables exist (phpMyAdmin)
- [ ] `config.php` has correct credentials
- [ ] Can access `http://localhost/siva_project/index.html`
- [ ] Can access `http://localhost/siva_project/api/login.php` (shows JSON error, not 404)
- [ ] Login works and returns token
- [ ] Cart operations work
- [ ] Data appears in phpMyAdmin tables
- [ ] No errors in browser console
- [ ] No errors in Network tab

---

## 📊 Testing Summary

| Test | How to Check | Expected Result |
|------|-------------|-----------------|
| **Database Connection** | Run `test_db_connection.php` | ✅ Connection successful |
| **API Accessibility** | Open `api/login.php` in browser | ✅ JSON response (even if error) |
| **Login API** | Try login on website | ✅ Returns token |
| **Cart API** | Add item to cart | ✅ Item saved in database |
| **Order API** | Place order | ✅ Order saved in database |
| **Data Persistence** | Check phpMyAdmin | ✅ Data in tables |

---

## 🎯 Quick Test Commands

### Test Database Connection (Terminal)
```bash
# Navigate to project
cd C:\xampp\htdocs\siva_project

# Test PHP file (if PHP CLI installed)
php -r "require 'config.php'; \$conn = getDBConnection(); echo 'Connected!';"
```

### Test API (Browser Console)
```javascript
// Quick API test
fetch('/api/login.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({email: 'test@test.com', password: 'test123'})
}).then(r => r.json()).then(console.log);
```

---

## 📝 Notes

- **Project Location**: `C:\xampp\htdocs\siva_project`
- **Database Name**: `mrfoodie_db`
- **API Base URL**: `http://localhost/siva_project/api/`
- **Frontend URL**: `http://localhost/siva_project/index.html`

If all checks pass, your backend is **fully connected and working**! 🎉
