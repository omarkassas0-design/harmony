# Harmony Decor v2 — PHP + SQLite, no external database service required

## Runtime
- PHP 8.2+
- PDO SQLite, Fileinfo, GD (WebP support) and mbstring extensions
- Writable private storage directory (default: `.private` under the project root)
- No Supabase, Firebase or external database is used.

## Deploy on noconfig
Import this repository from GitHub and select its PHP runtime. Configure these environment secrets before opening the setup page:
- `HD_SETUP_KEY`: a unique random secret of at least 32 characters.
- `HD_APP_KEY`: optional 64-character hexadecimal key for signing private identifiers.
- `HD_STORAGE_PATH`: optional persistent writable path outside the public web root. If omitted, the app uses `.private`.

The host must provide persistent writable storage for SQLite and uploaded media. Confirm that the platform preserves this directory across redeploys before production use.

## First administrator
Open `/admin/setup-v2.php` once after configuring `HD_SETUP_KEY`. Create a unique username and a password of at least 14 characters. Setup closes after the first administrator is created. Then sign in at `/admin/login-v2.php`.

## Security notes
- Prepared SQLite statements and strict input validation.
- Password hashing using PHP `password_hash`.
- Session strict mode, HttpOnly cookies, SameSite cookies and session ID rotation.
- CSRF tokens on state-changing forms.
- Security headers and a restrictive Content Security Policy.
- Private storage for the database and uploaded media; media is served through a constrained image endpoint.
- Never commit secrets, database files, backups or user uploads to Git.

## Important
This is an initial production-oriented rebuild, not a claim of completed penetration testing or a guarantee against all vulnerabilities. Verify the hosting platform's PHP version, PDO SQLite/Fileinfo support, persistent storage, HTTPS enforcement, backup/restore and file permission behavior before launch. Run an independent security review before handling sensitive client information.
