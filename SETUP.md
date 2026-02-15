# 🚀 Quick Setup Guide - Gestionnaire de Tâches

## Step 1️⃣: Create the Database

### Option A: Using phpMyAdmin
1. Open phpMyAdmin in your browser
2. Click "New" to create a new database
3. Click "Import" tab
4. Choose file: `database.sql`
5. Click "Go"

### Option B: Using MySQL Command Line
```bash
# Login to MySQL
mysql -u root -p

# In MySQL prompt:
SOURCE /Users/aymen/Desktop/todolist\ web/database.sql;

# Or from terminal directly:
mysql -u root -p < "/Users/aymen/Desktop/todolist web/database.sql"
```

## Step 2️⃣: Configure Database Connection (if needed)

Edit `config/database.php` if your MySQL settings are different:

```php
define('DB_HOST', 'localhost');    // Change if needed
define('DB_NAME', 'todo_list');    // Database name
define('DB_USER', 'root');         // Your MySQL username
define('DB_PASS', '');             // Your MySQL password
```

## Step 3️⃣: Start the Application

### Method 1: PHP Built-in Server (Easiest)
```bash
cd "/Users/aymen/Desktop/todolist web"
php -S localhost:8000
```
Then open: **http://localhost:8000**

### Method 2: XAMPP
1. Move folder to `C:/xampp/htdocs/` (Windows) or `/Applications/XAMPP/htdocs/` (Mac)
2. Rename folder to `todolist` (remove space)
3. Start XAMPP
4. Open: **http://localhost/todolist**

### Method 3: MAMP
1. Move folder to `/Applications/MAMP/htdocs/`
2. Start MAMP
3. Open: **http://localhost:8888/todolist%20web**

## Step 4️⃣: First Use

1. **Register**: Click "S'inscrire" and create your account
2. **Login**: Use your credentials to log in
3. **Start creating**:
   - Create a project (e.g., "Personnel" with blue color)
   - Create some tags (e.g., "Urgent", "Important")
   - Create your first task!

## 🎯 Test Checklist

- [ ] Registration works
- [ ] Login works
- [ ] Create a project
- [ ] Create a tag
- [ ] Create a task with project and tags
- [ ] View task details (history should show "Tâche créée")
- [ ] Edit task (history should log the change)
- [ ] Mark task as complete
- [ ] Filter tasks by project/priority/status
- [ ] Check dashboard counters
- [ ] Logout

## 🔧 Troubleshooting

### "Connection refused" or database error
- Check if MySQL is running
- Verify credentials in `config/database.php`
- Ensure database `todo_list` exists

### "headers already sent" error
- Make sure there's no whitespace before `<?php` tags
- Check file encoding is UTF-8 without BOM

### Navigation broken / CSS not loading
- Use PHP built-in server from project root
- Or configure proper document root in Apache/Nginx

## ✅ You're Ready!

The application is now fully operational with:
- Complete authentication system
- Projects, Tasks, and Tags CRUD
- Filters and search
- History tracking
- Beautiful Bootstrap UI

Enjoy your Todo List! 🎉
