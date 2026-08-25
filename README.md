# Full-Stack Portfolio Website

A PHP/MySQL portfolio web application with an admin dashboard for managing profile info, projects, blogs, education, experience, certifications, and skills.

## Structure

- `index.php`, `portfolio.php`, `view_portfolio.php`, `blog.php`, `view_blog.php` — public-facing pages
- `login.php`, `register.php`, `logout.php` — authentication
- `admin.php` — admin dashboard
- `*_crud.php` — CRUD handlers for each content type (profile, projects, blogs, education, experience, certifications, skills)
- `header.php`, `footer.php` — shared layout includes
- `process_contact.php` — contact form handler
- `db_connect.php` — database connection (reads credentials from environment variables)
- `schema.sql` — database schema
- `hash_passwords.php` — CLI utility to generate a bcrypt password hash

## Setup

1. Create a MySQL database and run `schema.sql` against it.
2. Copy `.env.example` to `.env` and fill in your database credentials.
3. Make sure your PHP setup loads the `.env` values into the environment (e.g. via `putenv`/a bootstrap script, or your server's environment configuration) so `getenv()` in `db_connect.php` can read them.
4. Serve the project with PHP (e.g. `php -S localhost:8000`) pointed at this directory.

## Security note

This project previously had database credentials hardcoded directly in several PHP files. They've been moved to environment variables (`db_connect.php` + `.env`). If this project was ever pushed anywhere with the old hardcoded credentials, **rotate the database password** on your hosting panel, since it should be considered exposed.
