# PhishDefense

CCIS awareness training with a same-origin PHP dashboard, MariaDB records and disclosed practice exercises. Mailing previews training content and copies exercise links. Participants should use fictional practice details. Both admin and tester accounts can manage the shared workspace.

## XAMPP setup

1. Place this directory in `C:\xampp\htdocs\PhishDefense`. Start Apache and MySQL in XAMPP. Use PHP 8 with PDO MySQL and mbstring, and MariaDB 10.6 or newer.
2. Back up any existing database. Import [database/schema.sql](database/schema.sql) through phpMyAdmin. It creates and selects `phishdefense`, creates missing tables and adds a nullable campaign reference to existing lowercase `respondent` rows. Keep `respondent.sql` as a historical reference. For an existing custom user table, first check that `id` is an unsigned INT primary key, email is unique, and `password_hash` holds 255 characters.
3. Copy `config/config.example.php` to `config/config.local.php`. Set the PDO DSN, database user, password and browser-facing base URL. The default URL is `http://localhost/PhishDefense`. For shared links use a reachable HTTPS URL with the exact application path. Keep the local file private. The mail settings array is reserved for future use.
4. From PowerShell in the project directory, create the first admin using a secure prompt. The CLI accepts the password through standard input and stores a bcrypt hash. Use 12–72 bytes.

```powershell
$credential = Get-Credential -UserName 'instructor@example.org' -Message 'Choose the first admin password'
$credential.GetNetworkCredential().Password | & C:\xampp\php\php.exe database/seed.php $credential.UserName 'CCIS Instructor'
Remove-Variable credential
```

On Linux, run the following in Bash with PHP on PATH.

```bash
read -rs -p 'Admin password: ' training_password
printf '%s\n' "$training_password" | php database/seed.php instructor@example.org 'CCIS Instructor'
unset training_password
```

5. Open [Sign in](http://localhost/PhishDefense/login/login.html) through Apache. Keep the same host and port throughout. Production servers should restrict HTTP access to configuration, SQL dumps and database scripts. The application uses PHP session cookies. Authenticated writes require the `X-Training: 1` header supplied by `request.js`.

## Verify the workflow

- Visit `Mailing/mailing.html` signed out. Check the sign-in notice, log in and verify the account email.
- Add a template with one warning sign per line, a fictional participant and a campaign linked to that template. Edit each, reload and verify persistence. Set the campaign to active.
- Select the campaign and participant in Mailing. Open the exercise, verify its title and organization, submit fictional details and dismiss the educational notice with Escape.
- Return to Overview. Refresh or allow 30 seconds for polling. Filter by campaign and organization, export CSV and compare the matching records. Times use Asia/Manila.
- Archive the campaign and verify its link is unavailable. Test deletion with disposable records. Deleting a campaign unassigns its submissions. Deleting a template clears campaign references.
- Sign out and revisit the dashboard to verify the session guard.
