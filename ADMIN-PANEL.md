# WoW-Armory admin panel

A small admin panel at **`admin.xml`** (for example
`http://localhost/Armory/admin.xml`). It is two new files —
`admin.php` and `includes/html/admin-page.php` — and changes no
existing file, so updating the Armory ZIP over your folder keeps
working as before.

## Who can enter

1. Log in on the site with your game account (the normal Armory
   login). Opening `admin.xml` logged out sends you to the login
   page and back.
2. The account needs GM level **3** (administrator in
   AzerothCore, `account_access.gmlevel`) or higher. A player,
   moderator or GM account gets a plain "cannot use this panel"
   page.

To require a different level, add this line to the settings in
`includes/classes/configuration.php`:

```php
$ArmoryConfig['settings']['adminMinGmLevel'] = 3;
```

or just save the Settings form once — it writes the line for
you. The panel never lets you set it above your own GM level,
so you cannot lock yourself out.

## What it does

- **Dashboard** — accounts, characters, characters online,
  guilds, visitors today, news count, cached files; PHP and
  extension checks (mysqli, php_xsl); current settings at a
  glance. Database hosts, users and passwords are never shown.
- **News** — add, edit and delete the home-page news
  (`armory_news` table). If news is disabled, the page warns
  you and points at Settings. Title/text are saved for every
  locale (the site falls back to that text).
- **Settings** — maintenance mode, news on/off, page cache and
  its lifetime, minimum character level shown, GM characters
  shown up to a level, battlegroup name, default locale, debug
  log and level, and the panel's own minimum GM level. Saving
  rewrites only those lines in
  `includes/classes/configuration.php`, keeps a backup at
  `includes/classes/configuration.php.admin-backup.php`, and
  verifies the result (restoring the backup if anything is
  off). Database settings are never touched. The file must be
  writable by the web server (on USBWebServer/Windows it
  normally is).
- **Tools** — clear the page cache (`cache/*.cache` / `*.data`;
  the debug log folder is left alone).

The panel stays reachable while maintenance mode is on — that
is how you turn it back off.

## What it deliberately does not do

- The `tools/` install scripts (build loot tables, database
  dump, rename tables) are **not** run from the web. They are
  one-time install jobs, disabled by their `.default` suffix;
  exposing them in a browser would be a security risk. Run
  them by hand as before.
- No account/character editing. Use the game server's own
  tools for that; the Armory stays read-only over game data.
- No database credentials are displayed or editable here.

## Security notes

- Same SRP6 login as the site; no separate admin password to
  leak or forget.
- Every write is POST-only with a CSRF token.
- The panel sends `noindex` headers and uses no site assets,
  so it still renders if templates/CSS are broken.
