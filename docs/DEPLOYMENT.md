# WRJ HRIS – Deployment Process

How to put WRJ HRIS on the production server, step by step.

## The setup

| Part | What we use |
| --- | --- |
| Server | DigitalOcean Droplet `wrj-hris-prod`: Ubuntu 24.04, 2 GB RAM, 1 CPU, 50 GB SSD, Singapore, daily backups on |
| Domain | Namecheap (DNS points to the Droplet) |
| Web server and app | Nginx, PHP 8.4-FPM (**8.4.28 or newer**), MySQL 8, Node 22 (build only), Composer, set up by hand (no Laravel Forge) |
| HTTPS | Let's Encrypt via certbot (renews itself) |
| Background jobs | Cron (Laravel scheduler, backups) and Supervisor (queue worker) |
| Email (password reset) | Brevo, free plan |
| Deploys | GitHub Actions: tests pass on `main` → SSH into the server → `deploy.sh` |
| Backups | Database and clock-in photos to Backblaze B2 nightly; Healthchecks.io alerts if one is missed |
| Monitoring | UptimeRobot (site up) and DigitalOcean alerts (memory, disk, CPU) |

**Already done:** Droplet created, domain bought, SSH key on your Mac (`~/.ssh/wrj_hris_ed25519`).

## Before you start

- **On your Mac, nothing to install.** Terminal, `ssh`, `dig` and `pbcopy` come with macOS. Everything else is installed on the server.
- **A password manager** for the passwords and keys below. Several are **shown only once**.
- **The code must be on `main`.** The server deploys from `main`. Finish T-19, then merge `develop` into `main` by pull request before Step 9. Steps 1–8 can be done now.
- **In the commands:** replace `<SERVER_IP>` with the Droplet's IPv4 address (DigitalOcean → Droplets → `wrj-hris-prod`) and `yourdomain.com` with the real domain. Lines starting with `#` are comments.
- **Editing files on the server** uses `nano`: save with `Ctrl+O` then Enter, exit with `Ctrl+X`.

---

## Part 1 – Connect and secure the server

### Step 1 – Login shortcut on your Mac

1. Add a passphrase to the key (press Enter at "Old passphrase", then type the new one twice):

   ```bash
   ssh-keygen -p -f ~/.ssh/wrj_hris_ed25519
   ssh-add --apple-use-keychain ~/.ssh/wrj_hris_ed25519
   ```

2. Open the SSH config file:

   ```bash
   touch ~/.ssh/config && chmod 600 ~/.ssh/config
   open -e ~/.ssh/config
   ```

3. Add these lines with the real IP, and save:

   ```text
   Host wrj-hris
       HostName <SERVER_IP>
       User deploy
       IdentityFile ~/.ssh/wrj_hris_ed25519
       IdentitiesOnly yes
       AddKeysToAgent yes
       UseKeychain yes

   Host wrj-hris-root
       HostName <SERVER_IP>
       User root
       IdentityFile ~/.ssh/wrj_hris_ed25519
       IdentitiesOnly yes
       AddKeysToAgent yes
       UseKeychain yes
   ```

4. Log in as root (type `yes` the first time):

   ```bash
   ssh wrj-hris-root
   ```

   **If it says "Permission denied (publickey)":** open DigitalOcean → Droplet → **Access** → **Launch Droplet Console**, run `nano ~/.ssh/authorized_keys`, paste the line from `pbcopy < ~/.ssh/wrj_hris_ed25519.pub`, save, and try again.

### Step 2 – Secure the server

Run on the server, logged in as `root`.

1. Update everything (if asked about a config file, press Enter to keep the current one):

   ```bash
   apt update && apt upgrade -y
   ```

2. Create the `deploy` user, which runs the app (set a strong password; this is the sudo password):

   ```bash
   adduser deploy
   usermod -aG sudo deploy
   rsync --archive --chown=deploy:deploy ~/.ssh /home/deploy
   ```

3. **In a new Terminal window**, check you can log in as `deploy`:

   ```bash
   ssh wrj-hris
   sudo whoami        # must print: root
   ```

4. Back in the root window, turn off root and password logins:

   ```bash
   cat > /etc/ssh/sshd_config.d/99-hardening.conf <<'EOF'
   PermitRootLogin no
   PasswordAuthentication no
   KbdInteractiveAuthentication no
   EOF
   systemctl restart ssh
   ```

5. Firewall, protection against password guessing, automatic security updates:

   ```bash
   ufw allow OpenSSH
   ufw enable
   apt install -y fail2ban
   systemctl enable --now fail2ban
   dpkg-reconfigure --priority=low unattended-upgrades     # answer Yes
   ```

6. Add 2 GB of swap (a safety net for memory spikes):

   ```bash
   fallocate -l 2G /swapfile
   chmod 600 /swapfile
   mkswap /swapfile
   swapon /swapfile
   echo '/swapfile none swap sw 0 0' >> /etc/fstab
   ```

7. Type `exit`. **From now on always log in with `ssh wrj-hris`.** `ssh wrj-hris-root` no longer works.

---

## Part 2 – Install the software

Run on the server as `deploy` (`ssh wrj-hris`).

### Step 3 – PHP 8.4 (8.4.28 or newer) and Composer

**Required version: PHP 8.4.28 or newer.** 8.4.28 (19 November 2026) is the security release that fixes the critical PHP-FPM and session vulnerabilities announced that day; the app's `composer.json` refuses to install on anything older. Ubuntu 24.04 only ships PHP 8.3, so PHP comes from the `ondrej/php` package source, which always provides the latest 8.4 patch release.

```bash
sudo apt install -y software-properties-common
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update
sudo apt install -y php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml \
  php8.4-curl php8.4-zip php8.4-gd php8.4-intl php8.4-bcmath php8.4-opcache php8.4-readline \
  unzip git
```

Run PHP as the `deploy` user, sized for 2 GB:

```bash
sudo nano /etc/php/8.4/fpm/pool.d/www.conf
```

Change these lines (leave `listen.owner` and `listen.group` as they are):

```ini
user = deploy
group = deploy
pm.max_children = 10
```

PHP settings (photo uploads up to 2 MB, hide the PHP version, speed):

```bash
sudo tee /etc/php/8.4/fpm/conf.d/99-wrj-hris.ini > /dev/null <<'EOF'
upload_max_filesize = 8M
post_max_size = 8M
memory_limit = 256M
expose_php = Off
opcache.enable = 1
opcache.memory_consumption = 128
opcache.max_accelerated_files = 20000
EOF
sudo systemctl restart php8.4-fpm
```

Composer:

```bash
cd ~
curl -sS https://getcomposer.org/installer -o composer-setup.php
sudo php composer-setup.php --install-dir=/usr/local/bin --filename=composer
rm composer-setup.php
```

Check the version and extensions:

```bash
php -v                     # must show PHP 8.4.28 or higher (8.4.29, 8.4.30…)
php-fpm8.4 -v              # the web server's PHP: same version
php -m | grep -E 'gd|zip|intl|bcmath|pdo_mysql'   # all five listed
```

If `php -v` shows anything below 8.4.28, run `sudo apt update && sudo apt upgrade -y` and check again. Do not continue on an older version.

### Step 4 – Node 22

Used only to build the CSS and JavaScript.

```bash
curl -fsSL https://deb.nodesource.com/setup_22.x -o nodesource_setup.sh
sudo bash nodesource_setup.sh
sudo apt install -y nodejs
rm nodesource_setup.sh
```

Check: `node -v` shows v22.

### Step 5 – Nginx

```bash
sudo apt install -y nginx
sudo ufw allow 'Nginx Full'
```

Check: `sudo ufw status` shows only **OpenSSH** and **Nginx Full**.

### Step 6 – MySQL 8 and the database

```bash
sudo apt install -y mysql-server
sudo mysql_secure_installation
```

Answer **Yes** to every question and choose password level **2 (STRONG)**.

Create the database and its user. First generate a strong password (letters and numbers only) in the password manager:

```bash
sudo mysql
```

```sql
CREATE DATABASE wrj_hris CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'wrj_hris'@'localhost' IDENTIFIED BY '<DB_PASSWORD>';
GRANT ALL PRIVILEGES ON wrj_hris.* TO 'wrj_hris'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

Memory setting for 2 GB:

```bash
sudo tee /etc/mysql/mysql.conf.d/zz-wrj-hris.cnf > /dev/null <<'EOF'
[mysqld]
innodb_buffer_pool_size = 512M
max_connections = 50
EOF
sudo systemctl restart mysql
```

MySQL only listens on the server itself. Never open port 3306.

### Step 7 – Supervisor, certbot and rclone

```bash
sudo apt install -y supervisor certbot python3-certbot-nginx rclone
```

---

## Part 3 – Domain, app and HTTPS

### Step 8 – Point the domain to the server

1. Namecheap → **Domain List** → your domain → **Manage** → **Advanced DNS**.
2. **Delete** the default records (`CNAME www → parkingpage.namecheap.com` and the `URL Redirect Record`).
3. Add:

   | Type | Host | Value |
   | --- | --- | --- |
   | A Record | `@` | `<SERVER_IP>` |
   | A Record | `www` | `<SERVER_IP>` |

4. Check from your Mac (can take minutes to a few hours):

   ```bash
   dig +short yourdomain.com
   dig +short www.yourdomain.com
   ```

   Both must print `<SERVER_IP>` before Step 10.

### Step 9 – Put the app on the server

**`develop` must be merged into `main` first** (see "Before you start").

1. Give the server read-only access to GitHub:

   ```bash
   ssh-keygen -t ed25519 -C "wrj-hris-server" -f ~/.ssh/github_deploy -N ""
   cat ~/.ssh/github_deploy.pub
   ```

   GitHub → `wrj-hris` → **Settings** → **Deploy keys** → **Add deploy key** → paste, title `wrj-hris-prod`, **do not** allow write access.

   ```bash
   cat >> ~/.ssh/config <<'EOF'
   Host github.com
       IdentityFile ~/.ssh/github_deploy
       IdentitiesOnly yes
   EOF
   chmod 600 ~/.ssh/config
   ssh -T git@github.com      # type yes; "successfully authenticated" is good
   ```

2. Download the code:

   ```bash
   sudo mkdir -p /var/www/wrj-hris
   sudo chown deploy:deploy /var/www/wrj-hris
   git clone --branch main git@github.com:dmansueto1/wrj-hris.git /var/www/wrj-hris
   cd /var/www/wrj-hris
   ```

3. Install the PHP packages. This creates the `vendor/` folder, which every `php artisan` command needs, so it must come first:

   ```bash
   composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
   ```

   If it says your PHP version does not satisfy `^8.4.28`, go back to Step 3 and upgrade PHP.

4. Create the `.env` file:

   ```bash
   cp .env.example .env
   nano .env
   ```

   Replace its contents with **Appendix A**, fill in `APP_URL` and `DB_PASSWORD` (mail settings come in Step 11), then:

   ```bash
   chmod 600 .env
   php artisan key:generate --force
   grep APP_KEY .env          # save this value in the password manager
   ```

   Build the CSS and JavaScript, and create the tables:

   ```bash
   npm ci
   npm run build
   php artisan migrate --force
   ```

5. Create the roles and the first admin. **Run this once only, never in a deploy:**

   ```bash
   php artisan db:seed --force
   ```

   **The admin password is printed once.** Save it in the password manager now.

6. Cache the settings:

   ```bash
   php artisan optimize
   ```

7. Nginx site: paste **Appendix B** into the new file, then turn it on:

   ```bash
   sudo nano /etc/nginx/sites-available/wrj-hris
   sudo ln -s /etc/nginx/sites-available/wrj-hris /etc/nginx/sites-enabled/
   sudo rm /etc/nginx/sites-enabled/default
   sudo nginx -t              # must say "test is successful"
   sudo systemctl reload nginx
   ```

### Step 10 – HTTPS

```bash
sudo certbot --nginx -d yourdomain.com -d www.yourdomain.com --redirect --agree-tos -m <your company email>
sudo certbot renew --dry-run   # must end with "all simulated renewals succeeded"
```

Check: open `http://yourdomain.com`. It must switch to `https://` and show the login page.

HTTPS is required: the login cookie is HTTPS-only, and phones only allow the camera (clock-in photos) on HTTPS.

---

## Part 4 – Email, background jobs and deploys

### Step 11 – Email with Brevo

1. Sign up at **brevo.com** (free) with the company email and turn on 2FA.
2. **Senders, Domains & Dedicated IPs** → **Domains** → **Add a domain**. Add every DNS record Brevo shows in **Namecheap → Advanced DNS**. In the Host field, type only the part before your domain (for example `mail._domainkey`). Click **Verify** in Brevo.
3. **Senders** → **Add a sender**: `WRJ HRIS`, `no-reply@yourdomain.com`.
4. **SMTP & API** → **SMTP** → **Generate a new SMTP key**. Save the login and key.
5. On the server, put them in `.env` (`MAIL_USERNAME`, `MAIL_PASSWORD`), then:

   ```bash
   cd /var/www/wrj-hris && php artisan optimize
   ```

Check: **Forgot password** on the login page sends an email that arrives in the inbox, not spam.

### Step 12 – Scheduler and queue worker

1. Scheduler (flags forgotten clock-outs hourly, archives old device requests daily):

   ```bash
   crontab -e
   ```

   Add this line, save:

   ```cron
   * * * * * cd /var/www/wrj-hris && php artisan schedule:run >> /dev/null 2>&1
   ```

2. Queue worker:

   ```bash
   sudo tee /etc/supervisor/conf.d/wrj-hris-worker.conf > /dev/null <<'EOF'
   [program:wrj-hris-worker]
   command=php /var/www/wrj-hris/artisan queue:work database --queue=default --sleep=3 --tries=3 --timeout=60 --max-time=3600
   directory=/var/www/wrj-hris
   user=deploy
   numprocs=1
   autostart=true
   autorestart=true
   stopasgroup=true
   killasgroup=true
   redirect_stderr=true
   stdout_logfile=/var/www/wrj-hris/storage/logs/worker.log
   stopwaitsecs=90
   EOF
   sudo supervisorctl reread
   sudo supervisorctl update
   ```

Check: `php artisan schedule:list` shows both jobs, and `sudo supervisorctl status` shows the worker **RUNNING**.

### Step 13 – Automatic deploys from GitHub

1. Create the deploy script from **Appendix C**:

   ```bash
   nano ~/deploy.sh
   chmod 700 ~/deploy.sh
   echo 'deploy ALL=(root) NOPASSWD: /usr/bin/systemctl reload php8.4-fpm' | sudo tee /etc/sudoers.d/deploy-php-reload
   sudo chmod 440 /etc/sudoers.d/deploy-php-reload
   ~/deploy.sh                # must end with "Deployed <commit>"
   ```

2. On your **Mac**, create a key for GitHub Actions:

   ```bash
   ssh-keygen -t ed25519 -C "github-actions-deploy" -f ~/wrj-hris-actions -N ""
   cat ~/wrj-hris-actions.pub
   ```

3. On the **server**, allow that key to run only the deploy script. Run `nano ~/.ssh/authorized_keys` and add one line at the end:

   ```text
   restrict,command="/home/deploy/deploy.sh" ssh-ed25519 AAAA...paste the key... github-actions-deploy
   ```

4. GitHub → `wrj-hris` → **Settings** → **Secrets and variables** → **Actions** → add three secrets:

   | Name | Value |
   | --- | --- |
   | `DEPLOY_HOST` | `<SERVER_IP>` |
   | `DEPLOY_SSH_KEY` | everything in `~/wrj-hris-actions` on your Mac (the private key) |
   | `DEPLOY_KNOWN_HOSTS` | the output of `ssh-keyscan -t ed25519 <SERVER_IP>` on your Mac |

   Then delete the two key files from your Mac: `rm ~/wrj-hris-actions ~/wrj-hris-actions.pub`.

5. Add the `deploy` job from **Appendix D** to `.github/workflows/tests.yml`, through a ticket branch → `develop` → `main` like any change.

From then on: **merge into `main` → tests run → if they pass, the server deploys.**

---

## Part 5 – Backups and monitoring

### Step 14 – Nightly backups

1. **Backblaze:** sign up at **backblaze.com** → B2 Cloud Storage (turn on 2FA, add a card).
   - Create two **Private** buckets: `wrj-hris-db` and `wrj-hris-photos`. On `wrj-hris-photos`, **Lifecycle Settings** → keep prior versions **30** days.
   - **Application Keys** → **Add a New Application Key** (Read and Write). Save the **keyID** and **applicationKey**.

2. **Healthchecks.io:** sign up (free), create two checks, `db backup` and `photo backup`, each **Period 1 day**, **Grace 2 hours**. Copy each **ping URL**.

3. On the server, connect rclone to Backblaze:

   ```bash
   rclone config
   ```

   `n` → name `b2` → type `b2` → `account` = keyID → `key` = applicationKey → Enter through the rest → `q`. Check: `rclone lsd b2:` lists both buckets.

4. Database login file for the backup:

   ```bash
   printf '[client]\nuser=wrj_hris\npassword=<DB_PASSWORD>\n' > ~/.my.cnf
   chmod 600 ~/.my.cnf
   ```

5. Create the two scripts from **Appendix E** (with your ping URLs) and run them once:

   ```bash
   nano ~/backup-db.sh
   nano ~/backup-photos.sh
   chmod 700 ~/backup-db.sh ~/backup-photos.sh
   mkdir -p ~/backups
   ~/backup-db.sh && ~/backup-photos.sh
   ```

   Check: `rclone ls b2:wrj-hris-db` shows today's file, and both checks are green in Healthchecks.io.

6. Run them every night (`crontab -e`, add under the scheduler line). Server time is UTC, so 15:00 = 11 PM Manila:

   ```cron
   0 15 * * * /home/deploy/backup-db.sh >> /home/deploy/backups/backup.log 2>&1
   30 15 * * * /home/deploy/backup-photos.sh >> /home/deploy/backups/backup.log 2>&1
   ```

7. **Test a restore once** before go-live:

   ```bash
   rclone copy b2:wrj-hris-db/wrj_hris-<date>.sql.gz /tmp/
   sudo mysql -e "CREATE DATABASE restore_test"
   gunzip -c /tmp/wrj_hris-<date>.sql.gz | sudo mysql restore_test
   sudo mysql -e "SELECT COUNT(*) FROM restore_test.users"
   sudo mysql -e "DROP DATABASE restore_test"
   ```

### Step 15 – Monitoring

1. **UptimeRobot** (free): add an **HTTP(s)** monitor for `https://yourdomain.com/up`, every 5 minutes, alerts to the company email.
2. **DigitalOcean** → **Monitoring** → **Create Resource Alert** for `wrj-hris-prod`: memory above 80% (10 min), disk above 75%, CPU above 90% (10 min).

---

## Part 6 – Go live

### Step 16 – Set up the app

1. Open `https://yourdomain.com`, log in as `admin` with the password from Step 9.5, and set a new password.
2. **System Settings:** idle logout minutes, photo requirement, open-attendance flag time.
3. Add projects, materials and users. Register and approve the site tablets.

### Step 17 – Go-live checklist

- [ ] `ssh wrj-hris-root` is refused; `ssh wrj-hris` works
- [ ] `http://` redirects to `https://`; `APP_DEBUG=false`
- [ ] Login lockout after 5 wrong passwords; inactive users blocked
- [ ] Admin and Staff logged out after the idle time
- [ ] Clock In / Clock Out works on a worker's phone and the site tablet, with the camera
- [ ] Password-reset email arrives in the inbox
- [ ] Excel and PDF exports download and open
- [ ] An attendance left Clocked In past the flag time gets flagged
- [ ] A merge into `main` deploys automatically
- [ ] Backups are in Backblaze and a restore worked
- [ ] UptimeRobot and DigitalOcean alerts arrive
- [ ] All passwords and keys are in the password manager: `deploy` sudo password, `DB_PASSWORD`, `APP_KEY`, admin password, Brevo SMTP key, Backblaze keys, SSH key passphrase

---

## Viewing the database from your Mac

Use a database app on your Mac that connects **through SSH**. MySQL's port 3306 stays closed to the internet; the app logs in to the server with your SSH key (like `ssh wrj-hris`) and talks to MySQL from there. Do **not** open port 3306 or install phpMyAdmin on the server.

### 1. Create a read-only database user (once, on the server)

For browsing and checking data, use a user that can only read, so a wrong click cannot change or delete production records. Generate a password first (20+ characters, letters, numbers and `-` or `_`):

```bash
sudo mysql
```

```sql
CREATE USER 'wrj_readonly'@'localhost' IDENTIFIED BY '<READONLY_PASSWORD>';
GRANT SELECT, SHOW VIEW ON wrj_hris.* TO 'wrj_readonly'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

Save the password in the password manager. Use the full `wrj_hris` user only when you really need to change data, and take a backup first (`~/backup-db.sh`).

### 2. Install a database app on your Mac

Either of these works (both free):

- **TablePlus** (tableplus.com): free version allows 2 open tabs, enough for this.
- **Sequel Ace** (Mac App Store): free and open source, MySQL only.

### 3. Create the connection

**TablePlus:** **Create a new connection** → **MySQL** → **Create**, then click **Over SSH**:

| Field | Value |
| --- | --- |
| Name | `WRJ HRIS – Production (read-only)` |
| Color / Tag | red / **production** (so you always know it is live data) |
| Host / Port | `127.0.0.1` / `3306` |
| User | `wrj_readonly` |
| Password | the read-only password |
| Database | `wrj_hris` |
| Server (SSH) / Port | `<SERVER_IP>` / `22` |
| User (SSH) | `deploy` |
| Use SSH key | `~/.ssh/wrj_hris_ed25519` (in the file picker, press `Cmd + Shift + .` to show the hidden `.ssh` folder) |

Click **Test** (all green), then **Connect**. If asked, enter the SSH key's passphrase.

**Sequel Ace:** new connection → **SSH** tab:

| Field | Value |
| --- | --- |
| MySQL Host | `127.0.0.1` |
| Username / Password | `wrj_readonly` / the read-only password |
| Database / Port | `wrj_hris` / `3306` |
| SSH Host | `<SERVER_IP>` |
| SSH User | `deploy` |
| SSH Key | `~/.ssh/wrj_hris_ed25519` (allow Sequel Ace to access the folder when macOS asks) |

Click **Test connection**, then **Connect**.

### Rules for production data

- The database holds personal data (names, hourly rates, attendance, clock-in photos). Under the Data Privacy Act, only open it for a work reason, and never export it to personal devices or share screenshots.
- Correct attendance through the app (Admin → corrections), not by editing tables: the app recomputes labor cost and writes the audit log; a direct edit does neither.
- If you must change data directly, connect as `wrj_hris`, run `~/backup-db.sh` first, and note what you changed and why.

---

## After go-live

**Deploying updates:** ticket branch → `develop` → pull request into `main`. GitHub runs the tests and deploys. Merge after 8 PM, never during the morning or afternoon clock-in rush. Before a deploy with migrations, run `~/backup-db.sh` first.

**Rolling back:** `ssh wrj-hris`, find the last good commit with `cd /var/www/wrj-hris && git log --oneline -10`, then run `~/deploy.sh <commit>`.

**If a deploy fails:** the site stays on the maintenance page. Fix the problem and run `~/deploy.sh` again, or roll back.

**Monthly (after 8 PM):**

```bash
ssh wrj-hris
sudo apt update && sudo apt upgrade -y          # also installs new PHP 8.4 security patches
php -v                                          # note the PHP version
[ -f /var/run/reboot-required ] && sudo reboot
```

**PHP security releases:** PHP publishes patch releases about once a month. The monthly upgrade above installs them. When a critical PHP security release is announced (like 8.4.28), do not wait for the monthly check: run the upgrade that evening. Raise the minimum in `composer.json` (`"php": "^8.4.xx"`) through a ticket at the same time, so no machine can run an older version.

Also check the DigitalOcean graphs, that Healthchecks.io is green, and the newest log in `/var/www/wrj-hris/storage/logs/`.

**Every 3 months:** test a restore (Step 14.7).

**Disk space:** clock-in photos use about 3 GB a month. When the disk alert fires, attach a DigitalOcean Volume for the photos or agree a retention period with management.

**If the server is slow in the morning rush:** DigitalOcean → Droplet → **Resize** → CPU and RAM only → 4 GB. Then set `pm.max_children = 20` and `innodb_buffer_pool_size = 1G`.

---

## Appendix A – `.env`

```dotenv
APP_NAME="WRJ HRIS"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://yourdomain.com

APP_MAINTENANCE_DRIVER=file

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=wrj_hris
DB_USERNAME=wrj_hris
DB_PASSWORD=<DB_PASSWORD>

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local

# Leave TRUSTED_PROXIES unset. Only set it if Cloudflare or a load balancer is
# put in front, or one person's failed logins would lock out everyone.

MAIL_MAILER=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_USERNAME=<Brevo SMTP login>
MAIL_PASSWORD=<Brevo SMTP key>
MAIL_FROM_ADDRESS="no-reply@yourdomain.com"
MAIL_FROM_NAME="WRJ HRIS"
```

After changing `.env`: `php artisan optimize && sudo supervisorctl restart all`.

## Appendix B – Nginx site (`/etc/nginx/sites-available/wrj-hris`)

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name yourdomain.com www.yourdomain.com;
    root /var/www/wrj-hris/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;
    charset utf-8;
    server_tokens off;
    client_max_body_size 10M;    # clock-in photos are up to 2 MB

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/var/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

## Appendix C – Deploy script (`/home/deploy/deploy.sh`)

```bash
#!/usr/bin/env bash
set -euo pipefail

APP=/var/www/wrj-hris
TARGET="${1:-origin/main}"

cd "$APP"
echo "Deploying $TARGET..."

git fetch --prune origin main
php artisan down --retry=60 || true
git reset --hard "$TARGET"

composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
npm ci --no-audit --no-fund
npm run build

php artisan migrate --force
php artisan optimize
php artisan queue:restart
sudo /usr/bin/systemctl reload php8.4-fpm

php artisan up
echo "Deployed $(git rev-parse --short HEAD)"
```

## Appendix D – GitHub Actions deploy job

Add under `jobs:` in `.github/workflows/tests.yml`, after the `ci` job:

```yaml
  deploy:
    needs: ci
    if: github.event_name == 'push' && github.ref == 'refs/heads/main'
    runs-on: ubuntu-latest
    concurrency: production-deploy
    steps:
      - name: Deploy to the server
        env:
          DEPLOY_HOST: ${{ secrets.DEPLOY_HOST }}
          DEPLOY_SSH_KEY: ${{ secrets.DEPLOY_SSH_KEY }}
          DEPLOY_KNOWN_HOSTS: ${{ secrets.DEPLOY_KNOWN_HOSTS }}
        run: |
          mkdir -p ~/.ssh
          printf '%s\n' "$DEPLOY_SSH_KEY" > ~/.ssh/deploy_key
          chmod 600 ~/.ssh/deploy_key
          printf '%s\n' "$DEPLOY_KNOWN_HOSTS" > ~/.ssh/known_hosts
          ssh -T -i ~/.ssh/deploy_key deploy@"$DEPLOY_HOST"
```

## Appendix E – Backup scripts

`/home/deploy/backup-db.sh`:

```bash
#!/usr/bin/env bash
set -euo pipefail

FILE="/home/deploy/backups/wrj_hris-$(date -u +%Y-%m-%d).sql.gz"

mysqldump --single-transaction --quick --no-tablespaces --routines wrj_hris | gzip > "$FILE"
rclone copy "$FILE" b2:wrj-hris-db/
rclone delete --min-age 30d b2:wrj-hris-db/
find /home/deploy/backups -name 'wrj_hris-*.sql.gz' -mtime +7 -delete

curl -fsS -m 10 --retry 3 <db backup ping URL> > /dev/null
echo "$(date -u) database backup OK"
```

`/home/deploy/backup-photos.sh`:

```bash
#!/usr/bin/env bash
set -euo pipefail

PHOTOS=/var/www/wrj-hris/storage/app/private/attendance-photos
mkdir -p "$PHOTOS"    # exists before the first clock-in photo
rclone sync "$PHOTOS" b2:wrj-hris-photos/attendance-photos

curl -fsS -m 10 --retry 3 <photo backup ping URL> > /dev/null
echo "$(date -u) photo backup OK"
```
