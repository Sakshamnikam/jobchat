# JobChat — Naukri-like Mini Job Portal (PHP + MySQL + Bootstrap)

A lightweight starter where the **entry point is a chatbot** that asks a few questions and then lists matching jobs. Includes email/password auth backed by MySQL.

## Tech stack
- PHP 8+ with PDO (no framework)
- MySQL 5.7+/8.0
- Bootstrap 5 (CDN) + vanilla JS
- Sessions for auth; password hashing with `password_hash`

## Quick start
1. Ensure PHP and MySQL are installed (XAMPP/MAMP/WAMP or native).  
2. Create a database (example: `jobchat`). Import `sql/schema.sql` then `sql/seed.sql`.
3. Copy `config/db.example.php` to `config/db.php` and set your DB credentials.
4. Start a PHP dev server from the project root:
   ```bash
   php -S localhost:8000 -t public
   ```
5. Visit http://localhost:8000  
   - Register a user, login, and chat will be your entry point.
   - The bot will ask: role keywords → experience → location → job type → min salary → skills.
   - It will then show matching jobs.

## Project structure
```
public/           # Web root
  index.php       # Chatbot UI (requires login)
  login.php       # Login form + handler
  register.php    # Registration form + handler
  logout.php      # Destroy session
  assets/
    styles.css    # Minimal styles
    chat.js       # Chat UI logic (fetch /api/chat.php)
  api/
    chat.php      # Chat state machine + job matching (JSON)

config/
  db.php          # (ignored in repo) Your DB DSN & credentials
  db.example.php  # Template for db.php

sql/
  schema.sql      # Tables
  seed.sql        # Example jobs
```

## Notes
- This is a starter; add pagination, CSRF, email verification, admin CRUD for jobs, file uploads for resumes, etc., as you evolve.
- The chatbot keeps state in the session. You can persist per-user preferences later.
