ALTER TABLE `armory_character_stats`
  ADD COLUMN `manaRegen` float NOT NULL DEFAULT 0,
  ADD COLUMN `manaRegenCasting` float NOT NULL DEFAULT 0;
