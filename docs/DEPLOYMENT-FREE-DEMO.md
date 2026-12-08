# Free hosting deployment for a class demo

This walkthrough uses a free PHP/MySQL shared host such as InfinityFree. Use fictional/demo accounts and sample exams for a class exhibition. Do not use it for official exams, consequential grades, sensitive student records, or the only copy of any data.

## 1. Create the hosting account

1. Create an account at [InfinityFree](https://www.infinityfree.com/) and verify your email.
2. Create a free hosting account and choose one of the free subdomains. Skip any paid domain or hosting offers.
3. Open the hosting control panel and note the public website address.

## 2. Create the hosted database

1. In the hosting control panel, create a MySQL database.
2. Record the database host, database name, username, and password privately. The database host will be supplied by the provider; it is not usually `localhost`.
3. Open that database's phpMyAdmin and select the database.
4. Import `database/schema-hosted.sql`. Use this hosting-specific schema because the provider creates the database for you; `database/schema.sql` tries to create/select a database and is for local XAMPP setup.

## 3. Create the first administrator

The free shared host may not provide command-line PHP, so generate an SQL insert on your computer:

```powershell
Set-Location D:\SPM_Final_Project
& C:\xampp\php\php.exe tools\create-hosted-admin-sql.php "Platform Admin" admin@example.test
```

The command prints one SQL statement and a random temporary password. With the hosted database selected in phpMyAdmin, open the **SQL** tab and paste/run the statement. Keep the temporary password private; the administrator will be forced to change it after first sign-in.

## 4. Upload and configure the application

1. Use the provider's File Manager or FTP client to upload the application files into the website's web-root folder (InfinityFree calls it `htdocs`). Put `index.php` directly inside that folder, not inside another nested project folder.
2. Do not upload `.git`, `.gitignore`, `Junk`, local database files, screenshots, or credential exports. Do not upload `backend/config.local.php` from another computer.
3. Create `backend/config.local.php` on the host with the database values from the control panel:

   ```php
   <?php
   return [
       'db_host' => 'HOST_FROM_CONTROL_PANEL',
       'db_name' => 'DATABASE_NAME_FROM_CONTROL_PANEL',
       'db_user' => 'DATABASE_USERNAME_FROM_CONTROL_PANEL',
       'db_password' => 'DATABASE_PASSWORD_FROM_CONTROL_PANEL',
       'timezone' => 'UTC',
   ];
   ```

   Keep the values private. The `backend/.htaccess` rule also blocks direct web requests to files in the backend folder.
4. Enable HTTPS for the free subdomain in the hosting panel, wait until the certificate is active, then use the `https://` website address.

## 5. Set up the exhibition

1. Sign in as the administrator and change the temporary password.
2. Create one classroom, then create demo student accounts (the CSV importer generates temporary passwords) and enroll them in that class.
3. Create an examiner account, create and publish a short practice exam, and set a current availability window using your computer's local time.
4. Have each participant sign in using their own demo account and submit the practice exam. Sign in as the examiner to review submissions and release results.
5. Before the presentation, export the database in phpMyAdmin and save the export on your computer. Free hosting does not provide a backup you should rely on.

The provider's database host, credentials, PHP version, SSL status, and usage limits are controlled by the hosting panel and can change. Check those values there rather than copying your XAMPP settings.
