# GULOCOVT Records

GULOCOVT Records is an Expo app for the document-management workflows implemented in `GULOCOVT/`. The mobile client uses the same MySQL database and PHP sessions as the existing PHP site.

## App workflows

- Public welcome screen and staff sign-in
- Dashboard totals for archive size, documents expiring within seven days, expired documents, and unread alerts
- Search all records or records uploaded by the signed-in staff member
- Upload PDF, Office, image, or text documents with category and optional expiry date
- Read and mark notifications
- Admin category management, staff account management, and recent activity

## Run the PHP server

1. Copy the `GULOCOVT` folder into `C:\xampp\htdocs\GULOCOVT`.
2. Import `GULOCOVT/gulocovt_db.sql` into MySQL using phpMyAdmin.
3. Update the database credentials in `GULOCOVT/config/database.php` if your MySQL account differs from the local XAMPP defaults.
4. Ensure Apache has PDO MySQL enabled and `GULOCOVT/uploads/` is writable by PHP.
5. Confirm the website opens at `http://localhost/GULOCOVT/index.php` and the mobile endpoint responds at `http://localhost/GULOCOVT/mobile_api.php?action=login`.

For LAN testing, allow Apache through Windows Firewall and keep the device and computer on the same Wi-Fi network. Set the computer's LAN IPv4 address in `.env`:

```env
EXPO_PUBLIC_GULOCOVT_API_URL=http://192.168.1.25/GULOCOVT/mobile_api.php
```

Copy `.env.example` to `.env` and replace the example address. Do not use `localhost` from a physical phone; it refers to the phone itself.

## Run the Expo app

The mobile app targets Expo SDK 58 and requires an SDK 58-compatible Expo Go app.

```cmd
npm install
npx expo start
```

Sign in using an active account from the imported GULOCOVT database. The app stores the profile locally and keeps the PHP session identifier in Expo SecureStore.

## Password migration and deployment

The supplied database contains legacy plain-text passwords. A successful sign-in through the mobile API or PHP site upgrades that account to a password hash; new app-created accounts are hashed immediately. Change any seeded/default passwords before sharing the server beyond a trusted local network. Use HTTPS and restrict server access before production deployment.

The app requires the PHP server and MySQL to be running. Mobile uploads accept any file format up to 20 MB. `GULOCOVT/.htaccess` configures XAMPP's PHP upload limits and request timeouts; restart Apache after copying the updated folder. If Apache reports an internal server error, enable `.htaccess` overrides or set `upload_max_filesize` to `20M` and `post_max_size` to at least `22M` in XAMPP's `php.ini`, then restart Apache. The existing PHP website remains available alongside the Expo client.

## Checks

```cmd
npm run typecheck
npm run lint
```
