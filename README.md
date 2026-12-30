# Shifaa Pharmacy Management System

Group project for **Web Application Development - PHP & MySQL**, class CA23s, Faculty of Computer Science & IT, Jamhuriya University of Science & Technology.

## Project description

A website and control panel for a pharmacy with its own laboratory. Visitors read the public website and browse the medicines. Staff sign in to a dashboard to manage medicines, categories, suppliers, stock, sales, patients, laboratory tests, staff accounts and the pages of the website itself. All content is read from a MySQL database.

## Group 10 members

| Name | Student ID | Role |
|---|---|---|
| Falis Ibrahim Yusuf | C1231158 | Group leader |
| Farhia Abdi Hassan | C1230648 | Member |
| Fardowsa Hersi Abdi | C1230213 | Member |
| Zakariye Mohamed Elmi | C1231155 | Member |
| Fatima Nur Ibrahim | C1230783 | Member |

## Requirements covered

| Requirement | Where |
|---|---|
| Home page: header, horizontal navigation, left sidebar, content, footer | `index.php`, `includes/site.php` |
| External style sheet | `assets/css/app.css` |
| Database connection page | `includes/connection.php`, settings in `config/config.php` |
| User registration | `register.php` (visitors), `staff_form.php` (dashboard) |
| Dashboard (control panel) | `dashboard.php` and the pages in its menu; `pages.php` manages the public website |
| Login, remember me, sign up, forgot password | `login.php`, `forgot_password.php` |
| Logout that destroys the session and cookies | `logout.php`, `logout()` in `includes/auth.php` |
| Session expires after 5 minutes without activity | `idle_minutes` in `config/config.php`, `current_user()` in `includes/auth.php`, `session_check.php` |

New accounts from `register.php` stay **Not active** until an administrator activates them in Staff Management. Forgotten passwords are requested on `forgot_password.php` and reset by the administrator in the same place.

## Technology

PHP 8.1+, MySQL or MariaDB, Bootstrap 5 and Chart.js. All libraries are bundled, so it runs without internet.

## Start

1. On GitHub choose **Code > Download ZIP**, then extract the folder into `C:\xampp\htdocs` and name it `Shifaa Pharmacy`.
2. Start Apache and MySQL in the XAMPP Control Panel.
3. Open http://localhost/phpmyadmin, choose **Import**, select `database/shifaa_pharmacy.sql` and press **Import**. This brings in the demonstration data. It replaces an existing `shifaa_pharmacy` database.
4. Open http://localhost/Shifaa%20Pharmacy/ for the website, and choose **Login** to sign in with a demonstration account: `admin` or `cashier`, password `Demo1234`. Change these passwords before real use.

To start with an empty system instead, skip step 3: the site opens a setup page that asks for a new administrator account.

Database connection settings are in `config/config.php`.

## Where things are

| Path | Contents |
|---|---|
| `*.php` | One file per page |
| `includes/connection.php` | The database connection |
| `includes/auth.php`, `permissions.php` | Sign-in, sessions and the permission list |
| `includes/stock.php` | `move_stock()`, the only code that changes a quantity |
| `includes/sales.php` | `create_sale()`, used by the POS |
| `includes/lab.php`, `reports.php`, `notifications.php` | Laboratory, reports and alerts |
| `database/schema.sql` | Table definitions |
| `database/shifaa_pharmacy.sql` | The complete database with demonstration data |

## Back up

phpMyAdmin > `shifaa_pharmacy` > Export. Do this regularly and keep a copy off this computer.
