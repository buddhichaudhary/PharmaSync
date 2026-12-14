# PharmaSync

Web-based pharmacy management system (PHP 8 + MySQL + Bootstrap). This is the **project setup + authentication backend**.

## What is included

| Requirement | Where |
| --- | --- |
| FR-01 Login, passwords stored as hashes | `src/Auth.php`, `public/login.php` |
| FR-02 Admin manages users and roles | `public/users.php`, `public/user_form.php`, `src/UserRepository.php` |
| FR-03 Access by role and pharmacy | `require_role()` in `src/bootstrap.php`, `Auth::canAccessPharmacy()` |
| FR-04 Admin manages pharmacies | `public/pharmacies.php`, `public/pharmacy_form.php`, `src/PharmacyRepository.php` |
| NFR-02 Security | prepared statements (PDO), `password_hash`, CSRF token on every form, output escaping with `e()`, 30-minute session timeout, HttpOnly + SameSite cookies |

## Folder structure

```
pharmasync/
  config/config.php        database settings, base URL, session timeout
  database/schema.sql      tables: pharmacies, users
  database/create_admin.php  creates the first Admin from the command line
  src/                     PHP classes (Auth, Csrf, UserRepository, PharmacyRepository, Database)
  src/views/               shared page header and footer
  public/                  the web pages (this is the only folder the browser opens)
  tests/AuthTest.php       PHPUnit tests
```

## Setup on XAMPP (Mac) - 3 steps

1. Copy the `pharmasync` folder to `/Applications/XAMPP/xamppfiles/htdocs/`.
2. Start **Apache** and **MySQL** in the XAMPP control panel.
3. Open `http://localhost/pharmasync/` in the browser. The setup page opens by itself:
   enter your name, an Admin username and a password, click **Set up PharmaSync**.
   It creates the database, the tables and the Admin account, then you can log in.

The setup page works only once. After the Admin exists it just says "already set up".
If your MySQL root user has a password or the folder has another name, edit `config/config.php`.

(Optional) `database/schema.sql` can also be imported by hand in phpMyAdmin, and
`php database/create_admin.php <username> <password> "<full name>"` creates an Admin from Terminal.

## Theme

`public/assets/css/theme.css` holds the whole look (colours, cards, navbar, login page).
The background picture is `public/assets/img/pharmacy-background.png` and is used by the `.hero` class.
Change the colours at the top of `theme.css` (`--ps-blue-500` and the others).

## Run the tests (PHPUnit)

```
/Applications/XAMPP/xamppfiles/bin/php /path/to/composer.phar install
vendor/bin/phpunit
```

(or `composer install` if Composer is installed). The tests use an in-memory SQLite database, so they do not touch your MySQL data.

## Try it

- Log in as Admin, open **Pharmacies** and rename "Main Pharmacy".
- Open **Users**, add a Pharmacist and a Cashier, log out, log in as the Cashier.
- As a Cashier open `http://localhost/pharmasync/public/users.php` -> you get **403 Forbidden**.
- Deactivate a user -> that user can no longer log in.
