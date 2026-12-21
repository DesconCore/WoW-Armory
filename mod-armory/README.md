# mod-armory

AzerothCore module that saves the full character sheet values to the
`armory_character_stats` table in the characters database, so the
[WoW-Armory](https://github.com/DesconCore/WoW-Armory) website can show
the exact in-game values.

Stock AzerothCore only saves base attack power in `character_stats`
(`UNIT_FIELD_ATTACK_POWER` / `UNIT_FIELD_RANGED_ATTACK_POWER`), without
equipment, talent, aspect or ammo contributions, and it does not save
weapon damage, attack speed or combat ratings at all. This module saves
all of them on logout and on every player save:

- Health, mana, attributes and armor
- Melee, off-hand and ranged damage min/max and attack speed (haste included)
- Total attack power and ranged attack power (mods and multiplier included)
- Spell power and healing power
- Hit, crit, haste, expertise, armor penetration, resilience and defense ratings
- Crit, dodge, parry and block percentages

## Installation

1. Copy this folder to `modules/mod-armory` in your AzerothCore source tree.
2. Re-run CMake and rebuild the worldserver. No `CMakeLists.txt` is needed:
   current AzerothCore detects `src/` automatically and loads the module
   through `Addmod_armoryScripts()` in `src/armory_loader.cpp`.
3. Import `data/sql/db-characters/base/mod_armory.sql` into your characters
   database, or let the database updater apply it on worldserver start
   (the file follows the standard module SQL layout).
4. Copy `conf/mod_armory.conf.dist` to your server config folder as
   `mod_armory.conf` and adjust if needed. All options default to enabled.
5. Start the worldserver, log in with a character and log out once.
   A row appears in `armory_character_stats`.

## Website side

The WoW-Armory site prefers `armory_character_stats` when a row exists
for the character and falls back to `character_stats` plus equipment
estimates when it does not, so the site keeps working without this module.

## Configuration

| Option | Default | Description |
| --- | --- | --- |
| `Armory.Enabled` | `1` | Enable or disable the module |
| `Armory.MinLevel` | `1` | Minimum character level to save stats |
| `Armory.SaveOnPlayerSave` | `1` | Also save on every player save, not only on logout |

## Notes

- Values are a snapshot from the last save/logout, including temporary
  buffs active at that moment, exactly like the in-game character sheet.
- Arena match history and feed events (loot, boss kills) are not covered
  yet; this module only saves character sheet stats.
