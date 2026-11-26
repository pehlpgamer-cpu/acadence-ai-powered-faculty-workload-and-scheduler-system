# Deploy Acadence on Hostinger Business

Hostinger serves the built React app and Laravel API from the same HTTPS subdomain. Laravel uses the site's MariaDB database and hPanel runs the queue on a schedule.

## Build from GitHub Actions

Once the workflow is on the default branch, open **Actions → Build Hostinger release → Run workflow**. The workflow also builds on relevant pushes and pull requests to `master`.

Download `acadence-hostinger.zip` from the workflow run. This workflow builds and verifies the release archive using the locked dependencies. Applying the archive to Hostinger requires a deployment connection or a manual upload.

## Build the ZIP

From a Windows checkout with Git, Node, Composer, PHP 8.4.1+ and the frontend dependencies installed, run:

```powershell
.\deploy\hostinger\package.ps1 -OutputZip C:\path\to\acadence.zip
```

The archive places `public_html/` beside `acadence/`. It includes the built SPA and Composer production packages. Keep the archive outside the document root.

## Install on the new site

1. Create a dedicated PHP/HTML site and MariaDB database in hPanel. Extract the ZIP in the new site's domain directory, one level above `public_html`.
2. In the private `acadence` folder, copy `shared.env.example` to `.env`, set both URLs to the HTTPS subdomain and enter the dedicated database credentials. Configure SMTP before relying on password reset email. Set AI provider credentials through the existing app configuration.
3. Create an hPanel custom cron job for every minute. Replace the account and domain with the actual site values. The first successful run creates the app key, migrates the database, installs reference records and caches configuration. Later runs process the queue and run maintenance.

```sh
/bin/sh /home/ACCOUNT/domains/DOMAIN/acadence/start.sh
```

4. On updates, follow the release procedure below.

5. Run `/opt/alt/php84/usr/bin/php artisan acadence:create-registrar` in an interactive terminal for the initial registrar. Enter the account password at the hidden prompt. Production seeding creates reference records and roles.
6. Check HTTPS, `/up`, the sign-in page and an authenticated request. Queue an export and verify the next cron run completes it.

## Redeploy and seed the live demo

Back up the existing database and site files. Apply the release archive over the site while keeping the private `acadence/.env`, its app key, and `acadence/storage/`. From the domain directory, run:

```sh
/bin/sh acadence/release.sh --demo
```

The release script applies pending migrations, runs Laravel's full `DatabaseSeeder`, and rebuilds the configuration cache. The full demo seed includes the sample registrar and professor accounts, curriculum, offerings, faculty designations, availability, and workload. Existing account passwords are preserved. The script uses the release's production dependencies and does not reset the database. Check `/up` and sign in with the seeded registrar to verify the deployment.

For a non-demo site, run `/bin/sh acadence/release.sh` to seed reference data only.

### Set up demo faculty logins

The nine `demo.*@example.test` accounts start with random passwords. After deploying this release and seeding the demo, run the following from the domain directory in an interactive SSH session:

```sh
/opt/alt/php84/usr/bin/php acadence/artisan acadence:set-demo-faculty-password demo.social@example.test
```

Enter and confirm a unique password at the hidden prompts. Repeat for the accounts you want to enable using the prefixes `demo.social`, `demo.melendres`, `demo.rodriguez`, `demo.binay`, `demo.cabrera`, `demo.deguzman`, `demo.reyes`, `demo.mendoza`, and `demo.santos` with the suffix `@example.test`. Setting a new password revokes the account's existing API tokens. Future runs of the demo seeder preserve the password you set.
