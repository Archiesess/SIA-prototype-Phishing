# PhishDefense local setup

PhishDefense is a disclosed awareness-training prototype. Use fictional exercise details. The system records submissions and anonymous exercise events; it never asks participants for passwords.

## Requirements

- Windows with XAMPP installed at `C:\xampp` (or adjust the paths below)
- Apache and MySQL from XAMPP
- PHP 8 with PDO MySQL and mbstring
- MariaDB 10.6 or newer

## Install locally

1. Put the project at `C:\xampp\htdocs\PhishDefense`. Confirm that `C:\xampp\htdocs\PhishDefense\README.md` exists.
2. Open XAMPP Control Panel and start **Apache** and **MySQL**.
3. Open `http://localhost/phpmyadmin`. If this is an existing database, export a backup first.
4. In phpMyAdmin, select **Import** and import `C:\xampp\htdocs\PhishDefense\database\schema.sql`. This creates the `phishdefense` database, tables, activity-event structure, and the seven approved organizations.
5. Copy `config\config.example.php` to `config\config.local.php`. Edit `config.local.php` to match your local MySQL connection. Mind the port number as mySQL's default port is 3306. Use the port shown by phpMyAdmin; for example:

   ```php
   'dsn' => 'mysql:host=127.0.0.1;port=3306;dbname=phishdefense;charset=utf8mb4',
   'user' => 'root',
   'password' => 'YOUR_MYSQL_PASSWORD',
   'base_url' => 'http://localhost/PhishDefense',
   ```

   Keep this file private. The MySQL password is separate from the PhishDefense admin password.
6. In PowerShell, create the first admin account. Run these lines separately:

   ```powershell
   Set-Location C:\xampp\htdocs\PhishDefense
   $credential = Get-Credential -UserName 'instructor@example.org' -Message 'Choose the admin password'
   $credential.GetNetworkCredential().Password | & C:\xampp\php\php.exe .\database\seed.php $credential.UserName 'CCIS Instructor'
   Remove-Variable credential
   ```

   Use an admin password between 12 and 72 bytes. A successful run prints `Admin created.`
7. In phpMyAdmin, import `C:\xampp\htdocs\PhishDefense\database\seed.sql`. This adds clearly fictional demo templates, members, campaigns, submissions, and activity records for the seven approved organizations. Import it after creating the admin because sample campaigns reference that account.
8. Open `http://localhost/PhishDefense/login/login.html` and sign in with the admin email and password.

## Optional SMTP setup

Email sending is disabled until SMTP is configured. In the `mail` array of `config.local.php`, set the SMTP host, port, encryption (`tls` or `ssl`), username, password or app password, sender email, and sender name. Use credentials from your mail provider; do not put them in `config.example.php` or share them.

Mailing can send a disclosed exercise email to an individual roster member, a custom address only when it matches a Members record, or all roster members in the selected organization. Organization-wide sending asks for confirmation first. Messages are clearly labeled as training exercises.

## Local workflow

- In **Members**, add participants using one of the approved organizations: IbITS, Microsoft, AWS, GDG, CISCO, AsCII, or ARK.
- In **Templates**, create a disclosed practice message and warning signs.
- In **Campaigns**, choose one or more approved organization codes, link a template, and set the campaign to **Active**.
- In **Mailing**, choose the campaign and recipient type. Use the exercise link or, after SMTP setup, send the disclosed practice email.
- Submit only fictional details in the exercise. The Overview shows submission and activity records; email opens are estimates.
- Archive a campaign to make its exercise link unavailable. Sign out and confirm that protected dashboard pages require login.

`schema.sql` must be imported before `seed.sql`. The sample seed is intended for local demonstration and removes the project’s prior fixed demo IDs and records with unapproved organizations.
