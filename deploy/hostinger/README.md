# Deploy Acadence on Hostinger Business

Hostinger serves the built React app and Laravel API from the same HTTPS subdomain. Laravel uses the site's MariaDB database and hPanel runs the queue on a schedule.

## Build from GitHub Actions

Open **Actions → Build Hostinger release → Run workflow** and select `master`. The **package** operation builds `acadence-hostinger.zip` from the locked dependencies and publishes it as an artifact. Relevant pushes and pull requests also build and test the release. The **preflight** and **deploy** operations are available for `master`.

## Enable auto-deploy on the existing site

1. Confirm that the target is `acadence.projectsmiledentalclinic.com` and take an initial site and database backup. With an existing administrator SSH session or the Hostinger File Manager terminal, install `deploy.sh` and `deploy.php` in `$HOME/domains/acadence.projectsmiledentalclinic.com/.acadence-deploy`. Set the directory to mode `700` and the files to `600`. The receiver is outside `public_html` and is installed independently of application releases. Reinstall these two trusted files manually whenever they change.
2. Generate a dedicated Ed25519 key pair for GitHub Actions. Add the public key to the hosting user's `~/.ssh/authorized_keys` with the forced command below. Keep any existing keys. Use mode `700` for `~/.ssh` and `600` for `authorized_keys`. Use the absolute receiver path shown below for this site. Test that the dedicated key rejects a command such as `whoami`.

   ```text
   restrict,command="/bin/bash /home/u317918921/domains/acadence.projectsmiledentalclinic.com/.acadence-deploy/deploy.sh" ssh-ed25519 PUBLIC_KEY_DATA acadence-github-actions
   ```

3. Replace the existing **Acadence** hPanel cron command with the following command, keeping its every-minute schedule. Keep one Acadence cron job and let any in-flight worker finish before the first release. The wrapper invokes `acadence/start.sh`, shares the deployment lock, and records when cron runs. Keep other sites' cron jobs in place.

   ```sh
   /bin/bash /home/u317918921/domains/acadence.projectsmiledentalclinic.com/.acadence-deploy/deploy.sh cron
   ```

4. Set GitHub Actions variables `HOSTINGER_SSH_HOST`, `HOSTINGER_SSH_PORT`, `HOSTINGER_SSH_USER`, and `HOSTINGER_SSH_KNOWN_HOSTS`. Use the SSH details from hPanel. The final variable contains the full OpenSSH `known_hosts` line for the endpoint, for example `[server-ip]:65002 ssh-ed25519 SERVER_PUBLIC_KEY`. Verify the line's SHA-256 fingerprint against hPanel before saving it. Put the private deploy key in `HOSTINGER_SSH_KEY` in the `hostinger-production` environment, restricted to `master` where supported. Use a repository Actions secret if environment secrets are unavailable. Keep `HOSTINGER_AUTO_DEPLOY` unset during setup.
5. Run **preflight** on `master`. It checks the live paths, SSH, cron, required tools, installed key, database connectivity, and `/up`. Confirm the first live update, run **deploy** on `master`, and verify sign-in and an authenticated request in Acadence. Queue a small export and confirm it completes on the next cron run.
6. Set `HOSTINGER_AUTO_DEPLOY=true` as a **repository Actions variable** and verify the next relevant push to `master` deploys its own ZIP. Set the variable to `false` to pause new automatic deployments. The workflow summary logs the commit and the private backup path.

### Recover or retry a release

The receiver preserves `acadence/.env`, `acadence/storage/`, and files outside the managed web entry points and `assets/`. It keeps the latest successful release's recovery backup and any newer failed attempts until the next successful release. It backs up MariaDB on Hostinger immediately before a release with pending migrations. Use SSH to examine backups in `.acadence-deploy/backup.*`.

- A failure before migration starts restores the previous code and exits maintenance mode when rollback succeeds. Fix the cause and rerun the latest deploy job or dispatch a new **deploy** run from `master`.
- If migration started and the release failed, `recovery-required` blocks deployments and cron and identifies the backup directory. Inspect the release logs, the backup, and `artisan migrate:status` before deciding whether to finish the migration or restore. Restore the database only after deciding how to handle changes made after the backup. Once the correct code and schema are verified, run `artisan up`, clear `recovery-required` under the shared deployment lock, and verify the next cron run.
- If a job was interrupted, use the same recovery procedure. `code.tar.gz` contains `acadence/` and the managed `public_html/` files. Restore application code while preserving `.env` and `storage/` and preserve non-managed web files. The normal release script seeds reference data. Use the separate manual demo procedure below for sample data.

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
