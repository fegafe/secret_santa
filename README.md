# Secret Santa (Amigo Secreto)

A small PHP web app to run a Secret Santa gift exchange: add the participants, set the rules, draw, and email each person a private link that reveals who they give a gift to. The interface is in Spanish.

## Features

- **Organizer page** (`/sorteos/`): add participants (name, email, and optionally someone they must not give to), set rules, draw and send the emails. Progress steps show what's left to do.
- **Rules**: nobody gives to themselves, no reciprocal pairs (A ⇄ B), and per-person "doesn't give to" exclusions. The draw searches for a valid assignment and only fails when none exists.
- **Participant page** (`/uniqueurl/{key}`): a roulette-style reveal of their giftee. From the same page they can email a wishlist to whoever gives to them, or send an anonymous message to their giftee.
- **Emails**: the organizer receives the admin link when a draw is created; each participant receives their personal link. All emails share one HTML layout with a plain-text fallback.
- **Footer per draw**: a message (date, place, budget…) shown in every email and on the participant page, with an emoji picker.
- **Light text formatting** in the footer, wishlist and message boxes: `**bold**`, `*italic*`, `__underline__`, `~~strike~~` and `- ` bullet lists, with a toolbar and live preview. Text is HTML-escaped before the markers are applied, so user input can't inject HTML.
- **Organizer tools**: reveal a participant's giftee, fix an email address, and resend a single person's link. Badges show whether each person's email was sent and whether they opened their link.

## How access works

There are no user accounts. Each draw has a random 16-character ID, and its admin page `/sorteos/{ID}` works like a secret link: anyone who has it can manage the draw and see who gives to whom. Each participant gets their own random link, which only shows their own giftee. Random values come from PHP's `random_int()`.

## Requirements

- PHP 7.4+ with `mysqli` (using the `mysqlnd` driver)
- MySQL or MariaDB
- Apache with `mod_rewrite` (and `mod_headers`, optional) and `AllowOverride` enabled for `.htaccess`
- An SMTP account for sending email (SSL on port 465 by default)

## Setup

1. **Copy the files** to a folder served by Apache, for example `public_html/site/secret_santa/`.

2. **Create the database tables** (MySQL / MariaDB):

   ```sql
   CREATE TABLE `secret_santa_sorteos` (
     `ID` varchar(16) NOT NULL,                  -- random draw ID (the admin link key)
     `name` text NOT NULL,
     `created` timestamp NOT NULL DEFAULT current_timestamp(),
     `org_mail` text NOT NULL,
     `sorted` tinyint(1) NOT NULL DEFAULT 0,
     `mail_sent` tinyint(1) NOT NULL DEFAULT 0,
     `notself` tinyint(1) NOT NULL,              -- rule: nobody gives to themselves
     `noPartners` tinyint(1) NOT NULL,           -- rule: no reciprocal pairs (A ⇄ B)
     `footer` text DEFAULT NULL,                 -- message shown in emails and the participant page
     PRIMARY KEY (`ID`)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

   CREATE TABLE `secret_santa` (
     `ID` int(11) NOT NULL AUTO_INCREMENT,
     `sorteo_id` varchar(50) NOT NULL,           -- secret_santa_sorteos.ID
     `name` varchar(50) NOT NULL,
     `AS_ID` int(11) DEFAULT NULL,               -- giftee (secret_santa.ID), set by the draw
     `from_mail` text DEFAULT NULL,
     `unique_url` varchar(16) NOT NULL,          -- personal link key
     `forbidden` int(11) DEFAULT NULL,           -- must not give to (secret_santa.ID)
     `mail_sent` tinyint(1) DEFAULT NULL,
     `seen` tinyint(1) DEFAULT 0,
     `lastseen` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
     PRIMARY KEY (`ID`),
     UNIQUE KEY `unique_url` (`unique_url`),
     KEY `idx_sorteo_id` (`sorteo_id`)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
   ```

   Upgrading an existing install: run the files in `sql/` in date order (see [Upgrading to utf8mb4](#upgrading-to-utf8mb4)).

3. **Create the configuration.** Copy `config.sample.php`, fill in the database and SMTP credentials (keep `'charset' => 'utf8mb4'` for the tables above), `base_url` (no trailing slash) and the default texts. The app looks for it in this order:
   1. the path in the `SECRET_SANTA_CONFIG` environment variable
   2. `secret_santa_config.php` one level above the web root (recommended: outside `public_html`)
   3. `config.php` in the app folder (blocked from the web by `.htaccess`, and ignored by git)

4. **Open** `{base_url}/sorteos/` to create the first draw.

## Upgrading to utf8mb4

Installs created before December 2026 have `latin1` tables, which can't store emoji. To upgrade:

1. **Back up** both tables (phpMyAdmin > Export).
2. **Check a name with an accent** in phpMyAdmin (for example `Pérez`) and note how it shows: correctly, or garbled like `PÃ©rez`.
3. **Run** `sql/2026-12-09_utf8mb4_and_fixes.sql`.
4. **Add the charset to the server config**, in the `db` section: `'charset' => 'utf8mb4',`
5. **Check the names again** on the organizer page. If they were garbled in step 2, they will now also look garbled in the app: fix them by hand in phpMyAdmin.

Do steps 3 and 4 together: the `charset` setting expects utf8mb4 tables.

## Project structure

```
index.php                 Router: pages and JSON API
.htaccess                 Rewrites to index.php; blocks modules/, sql/, logs and config
style.css                 Styles for both pages
editor.js                 Formatting toolbar and preview for text areas
config.sample.php         Configuration template
modules/
  config.php              Config loader and helpers (escaping, text formatting)
  get_data.php            Database access, draw algorithm, email sending logic
  sendmail.php            SMTP sending (PHPMailer) and email rendering
  mail_layout.html        Shared HTML email layout
  page_sorteos.php        Organizer page
  page_ver_amigo.php      Participant page
  PHPMailer/              Bundled PHPMailer (LGPL 2.1)
sql/                      Database migrations
```

## API

All endpoints are under `{base_url}/api/` and exchange JSON.

| Method | Path | Purpose |
| --- | --- | --- |
| POST | `newsorteo` | Create a draw (optionally draw at once with `"sortear": true`) |
| POST | `newsorteo/{id}` | Update participants and rules (only before the draw) |
| POST | `mails/{id}` | Email the personal links (`uid: 0` for everyone, or one participant's ID) |
| PUT | `mails/{id}` | Change a participant's email address |
| PUT | `footer/{id}` | Change the draw's footer message |
| GET | `reveal/{id}/{uid}` | Organizer: show a participant's giftee |
| POST | `msg` | Participant: send a wishlist or an anonymous message |

## License

MIT, see [LICENSE](LICENSE). The bundled PHPMailer in `modules/PHPMailer/` keeps its own license (LGPL 2.1).
