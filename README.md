<<<<<<< HEAD
## Student Online Complaint & Feedback Management System

### Prerequisites
- XAMPP (Apache + PHP 8+, MySQL)
- Optional: MailHog (for local email testing) listening on port 1025

### Folder Structure
- `frontend/` HTML pages for landing, auth, and student area
- `backend/` PHP API routes and config
- `assets/` shared CSS and JS
- `database/` MySQL schema and seeds (`schema.sql`)

### Setup
1. Import DB: open phpMyAdmin → Import `database/schema.sql`.
2. Configure DB creds in `backend/config.php` (`$DB_USER`, `$DB_PASS`).
3. Place the project folder in `C:/xampp/htdocs/project1`.
4. Start Apache and MySQL in XAMPP.
5. Visit `http://localhost/project1/frontend/`.

### Test Accounts (password: `Pass@123`)
- Admin: `admin@cms.test`
- Faculty: `anika.rao@cms.test`, `rahul.mehta@cms.test`
- Students: `dev.anand@cms.test`, `priya.singh@cms.test`

### APIs (key routes)
- Auth: `backend/routes/auth.php?action=register|login|logout|me`
- Complaints: `backend/routes/complaints.php?action=create|list|update|responses`
- Feedback: `backend/routes/feedback.php?action=create|list`
- Analytics: `backend/routes/analytics.php`
- CSV Export: `backend/routes/export.php?type=complaints|feedback`

### Notes
- Passwords are hashed with bcrypt.
- All SQL uses prepared statements. Text is HTML-escaped before output to prevent XSS.
- File uploads (images/PDF) are stored under `assets/uploads/` (max 5MB).
- Update PHPMailer SMTP in `backend/config.php` for production.



=======
# complaint-feedback-system
>>>>>>> ca109550678dcbc72f11d1a5024c9a71757db6bd
