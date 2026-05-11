# 🌸 FloraPick — Flower Shop Management System

A full PHP + MySQL CRUD system for a flower shop business.
Built for academic defense. White / Pink / Red palette.

---

## 📋 Features

### Customer Portal
- Browse flowers & bouquets (with category filter + search)
- Order flowers with cart system
- Customize bouquet (wrapper, ribbon, add-ons, message)
- Schedule delivery date
- Track orders with visual status tracker
- 📅 **Smart Reminder Calendar** — add birthdays, anniversaries, Valentine's Day, Mother's Day, etc.

### Admin / Owner Panel
- Dashboard with key stats (orders, revenue, stock alerts)
- Full product CRUD (add/edit/delete with image upload)
- Category management
- Inventory management with stock adjustment log
- Order management — view & update order status
- Sales reports with Chart.js bar graph
- Admin calendar — see all customer reminders + delivery dates

---

## 🚀 Setup Instructions

### Requirements
- XAMPP / WAMP / LAMP (PHP 8+ and MySQL 5.7+)

### Steps

1. **Copy the project folder**
   ```
   Copy the `florapick/` folder to:
   - XAMPP: C:/xampp/htdocs/florapick
   - WAMP:  C:/wamp64/www/florapick
   ```

2. **Import the database**
   - Open http://localhost/phpmyadmin
   - Click "New" → create database named `florapick`
   - Click "Import" → select `florapick.sql` → click "Go"

3. **Configure DB credentials (if needed)**
   - Open `includes/db.php`
   - Change `DB_USER` and `DB_PASS` if your MySQL has a password

4. **Start Apache + MySQL** in XAMPP/WAMP

5. **Open in browser**
   ```
   http://localhost/florapick/
   ```

---

## 🔐 Demo Login Credentials

| Role     | Email                  | Password  |
|----------|------------------------|-----------|
| Admin    | admin@florapick.com    | password  |
| Customer | maria@email.com        | password  |
| Customer | john@email.com         | password  |

---

## 📁 Folder Structure

```
florapick/
├── admin/
│   ├── dashboard.php       # Admin dashboard with stats
│   ├── products.php        # CRUD: Add/edit/delete flowers
│   ├── categories.php      # CRUD: Manage categories
│   ├── inventory.php       # Stock management + log
│   ├── orders.php          # View & process orders
│   ├── reports.php         # Sales reports with chart
│   ├── calendar.php        # Admin calendar view
│   ├── navbar.php          # Admin navigation bar
│   └── sidebar.php         # Admin sidebar menu
├── customer/
│   ├── home.php            # Customer landing page
│   ├── shop.php            # Browse products
│   ├── customize.php       # Build custom bouquet
│   ├── cart.php            # Shopping cart
│   ├── checkout.php        # Place order + schedule delivery
│   ├── my-orders.php       # View + track orders
│   ├── my-calendar.php     # Add & manage reminders (UNIQUE FEATURE)
│   └── navbar.php          # Customer navigation bar
├── auth/
│   ├── login.php           # Login for both admin + customer
│   ├── register.php        # Customer registration
│   └── logout.php          # Session destroy + redirect
├── includes/
│   ├── db.php              # MySQL connection (PDO-ready mysqli)
│   ├── functions.php       # Helpers: formatPrice, statusBadge, upload, etc.
│   └── session.php         # Auth helpers: requireAdmin, requireCustomer, flash
├── assets/
│   ├── css/style.css       # Full stylesheet (white/pink/red palette)
│   ├── js/main.js          # Cart logic, toast notifications, search
│   └── img/placeholder.png # Fallback product image
├── uploads/                # Product image uploads (auto-created)
├── florapick.sql           # Database schema + seed data
├── index.php               # Root redirect based on role
└── README.md               # This file
```

---

## 🛠 Tech Stack

| Layer      | Technology                          |
|------------|-------------------------------------|
| Backend    | PHP 8+ (procedural with sessions)   |
| Database   | MySQL 5.7+ (mysqli)                 |
| Frontend   | HTML5, CSS3, Vanilla JavaScript     |
| Charts     | Chart.js 4 (CDN)                    |
| Calendar   | FullCalendar.js 6 (CDN)             |
| Fonts      | Google Fonts (Playfair Display, Inter) |
| Server     | XAMPP / WAMP (Apache)               |

---

## 🎓 Defense Talking Points

1. **Role-based authentication** — one login page routes admin vs customer via `$_SESSION['role']`
2. **CRUD completeness** — Create, Read, Update, Delete implemented for Products, Categories, Orders, Reminders
3. **Unique Feature** — FullCalendar.js with real-time day-count reminders for occasions; color-coded urgency (red = ≤7 days)
4. **Inventory log** — every stock change is recorded with reason and timestamp
5. **Responsive design** — mobile-friendly with CSS Grid and media queries
6. **Security basics** — `password_hash()`, `real_escape_string()`, session-based auth guards on every page

---

*FloraPick — Flower Shop Management System | Built with 🌸 PHP + MySQL*
