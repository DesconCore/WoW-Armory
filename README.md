# WoW-Armory

Web armory for World of Warcraft 3.3.5a (Wrath of the Lich King),
made for AzerothCore servers: character sheets, talents, achievements,
reputation, guilds, arena teams and ladders, items and search.

> **Status:** this project was last updated in 2019 and is being brought
> back step by step. Step 1 made it run on current PHP (7.4 / 8.x)
> again. Step 2 checked the queries against today's AzerothCore
> database schema and ran the site against a test database: search,
> guilds, arena teams/ladders, items, talents, achievements and the
> site login (now SRP6, like AzerothCore accounts) work. Step 3 made
> the character sheet work on a stock AzerothCore too: when the
> patched-core `armory_character_stats` table is missing or empty,
> the sheet is built from the standard `characters`,
> `character_stats` (saved by the core on logout — see
> `PlayerSave.Stats.*` in `worldserver.conf`) and `character_skills`
> tables. In that mode, combat ratings (hit, crit, haste,
> expertise, armor penetration, defense, dodge, parry, block,
> resilience, spell hit/crit/haste and spell penetration),
> weapon damage/speed (main hand, off hand and ranged, including
> the attack-power bonus), equipment attribute bonuses and mana
> regeneration are calculated from the equipped items in
> `character_inventory` / `item_template`. Only base item stats
> are summed: socketed gems and enchantments are stored as
> SpellItemEnchantment IDs whose values live in client DBC data,
> so they (and talent/buff rating contributions) are not
> included, and the numbers are close estimates rather than
> always exactly the in-game values. To have the main stats on
> the sheet, enable stat saving in `worldserver.conf`, e.g.
> `PlayerSave.Stats.MinLevel = 1` and
> `PlayerSave.Stats.SaveOnlyOnLogout = 1`, so the core writes
> `character_stats` when a player logs out. Until a character has
> logged out with that enabled, the sheet shows estimates from the
> equipped items and `player_levelstats` instead of zeros, with a
> notice explaining how to get the real values. Step 4 did the same
> for the character feed and the arena history pages: without a
> patched core, the feed is built from the achievement dates in
> `character_achievement` (loot and boss-kill events have no
> reliable date in the standard tables, so they only appear with
> the patched-core `character_feed_log` table, which still takes
> priority when present), and the arena match-history graph /
> opposing-teams pages show the team's current rating and
> season/week record instead of breaking. Match-by-match arena
> history is simply not recorded by stock AzerothCore, so the
> graph, the opposing-teams report and single-match pages still
> need a patched core (or a module) that fills
> `armory_game_chart`. Pages are now rendered to HTML on the server
> (PHP `xsl` extension), since current Chrome removed browser-side
> XSLT and showed the raw XML instead of the site. Expect rough
> edges while the revival continues.

## Requirements

1. Apache HTTP Server with `mod_rewrite`
2. PHP 7.4 or 8.x with the `mysqli`, `xmlwriter` and `xsl` extensions
   enabled (the old `mysql` extension was removed in PHP 7.0). Pages
   are rendered on the server with the `xsl` extension because current
   browsers (Chrome) no longer apply XSLT themselves; if pages show a
   message about the missing extension, enable `extension=xsl` in
   `php.ini` (on Windows: `extension=php_xsl.dll`, for example in
   USBWebServer's `php/php.ini`) and restart the web server. The `gmp`
   extension is optional: it only makes the SRP6 login check faster.
3. MySQL 5.7 / 8.0 or MariaDB
4. An AzerothCore 3.3.5 server database (`auth`, `characters`, `world`)

## Install

1. Extract `sql/wowarmory.rar` and import the SQL inside it into a
   database named `wowarmory` (create/select that database first: the
   dump has no `USE` statement). Then apply the files in
   `sql/updates/armory/` in date order, so the database version matches
   what the site expects.
2. Rename `includes/classes/configuration.php.default` to
   `includes/classes/configuration.php` and edit it:
   - `$ArmoryConfig['mysql']` — connection for the `wowarmory` database
     and for the auth (`realmd`) database. Keep
     `$ArmoryConfig['mysql']['DbExtension'] = 'mysqli';` on PHP 7/8.
   - `$ArmoryConfig['multiRealm'][1]` — your realm: name, server type
     (`SERVER_TRINITY` for AzerothCore) and the `characters` / `world`
     database connections.
3. Make sure the web server can write to the `cache` folder. When
   updating an existing install, clear the `cache` folder once so old
   cached XML pages are rebuilt as HTML.
4. For the 3D viewer, see `3DViewer_info.txt`. Note that it is based on
   Flash, which modern browsers no longer run.

## Notes

- Characters below the configured minimum level (`minlevel`, default
  10) are not shown in the armory.
- The old `README` file describes the original MaNGOS/TrinityCore-era
  install (PHP 5.3, a `patch` folder and `armory.sql`); those files no
  longer exist in this repository, so follow the steps above instead.

World of Warcraft and Blizzard Entertainment are trademarks or
registered trademarks of Blizzard Entertainment, Inc. This is a
fan-made tool for private servers and is not affiliated with Blizzard.
