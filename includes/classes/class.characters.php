<?php

/**
 * @package World of Warcraft Armory
 * @version Release 4.50
 * @revision 484
 * @copyright (c) 2009-2011 Shadez
 * @license http://opensource.org/licenses/gpl-license.php GNU Public License
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA
 **/

 // Turn off all error reporting
error_reporting(0);
ini_set('display_errors',0);
 
if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

Class Characters {

    /**
     * Player guid
     * @category Characters class
     * @access   private
     **/
    private $guid = false;

    /**
     * Player name
     * @category Characters class
     * @access   private
     **/
    private $name = false;

    /**
     * Player race id
     * @category Characters class
     * @access   private
     **/
    private $race = false;

    /**
     * Player class id
     * @category Characters class
     * @access   private
     **/
    private $class = false;

    /**
     * Player gender
     * (0 - male, 1 - female)
     * @category Characters class
     * @access   private
     **/
    private $gender = false;

    /**
     * Player level
     * @category Characters class
     * @access   private
     **/
    private $level = false;

    /**
     * Player money amount
     **/
    private $money;

    /**
     * Players last updated date
     */
    private $lastUpdated;

    /**
     * True when no usable `character_stats` row was found and the
     * sheet stats are estimates from equipment/level data.
     */
    private $statsMissing = false;

    public function IsStatsMissing() {
        return $this->statsMissing;
    }

    /**
     * Player model display info
     * @category Characters class
     * @access   private
     **/
    private $skin = false;
    private $face = false;
    private $hairStyle = false;
    private $hairColor = false;
    private $facialStyle = false;
    private $bankSlots = false;
    private $restState = false;
    private $playerFlags = false;

    /**
     * Player title ID
     * @category Characters class
     * @access   private
     **/
    private $chosenTitle = false;

    /**
     * Player health value
     * @category Characters class
     * @access   private
     **/
    private $health = false;

    /**
     * Player powers values
     * @category Characters class
     * @access   private
     **/
    private $power1 = false;
    private $power2 = false;
    private $power3 = false;

    /**
     * Account ID
     * (currently not used)
     * @category Characters class
     * @access   private
     **/
    private $account = false;

    /**
     * Talent specs count
     * @category Characters class
     * @access   private
     **/
    private $talentGroupsCount = false;

    /**
     * Active talent spec ID
     * (0 or 1)
     * @category Characters class
     * @access   private
     **/
    private $activeTalentGroup = false;

    /**
     * Player faction
     * (1 - Horde, 0 - Alliance)
     * @category Characters class
     * @access   private
     **/
    private $faction = false;

    /**
     * Array with player stats constants
     * (depends on character level)
     * @category Characters class
     * @access   private
     **/
    private $rating = false;

    /**
     * Player title data
     * (prefix, suffix, titleId)
     * @category Characters class
     * @access   private
     **/
    private $character_title = array('prefix' => null, 'suffix' => null, 'titleId' => null);

    /**
     * Player guild ID
     * @category Characters class
     * @access   private
     **/
    private $guild_id = false;

    /**
     * Player guild name
     * @category Characters class
     * @access   private
     **/
    private $guild_name = false;

    /**
     * Player guild rank ID
     * @category Characters class
     * @access   private
     **/
    private $guild_rank_id = false;

    /**
     * Player guild rank name
     * @category Characters class
     * @access   private
     **/
    private $guild_rank_name = false;

    /**
     * $this->class text
     * @category Characters class
     * @access   private
     **/
    private $classText = false;

    /**
     * $this->race text
     * @category Characters class
     * @access   private
     **/
    private $raceText = false;

    /**
     * Equipped item IDs
     * @category Characters class
     * @access   private
     **/
    private $equipmentCache = false;

    /**
     * Database handler
     * @category Characters class
     * @access   private
     **/
    private $db = null;

    /**
     * Character realm name
     * @category Characters class
     * @access   private
     **/
    private $realmName = false;

    /**
     * Character realm ID
     * @category Characters class
     * @access   private
     **/
    private $realmID = false;

    /**
     * Achievement MGR
     * @category Characters class
     * @access   private
     **/
    private $m_achievementMgr = null;

    /**
     * Equipped items storage
     * @category Characters class
     * @access   private
     **/
    private $m_items;

    /**
     * Server type (SERVER_MANGOS or SERVER_TRINITY)
     * @category Characters class
     * @access   private
     **/
    private $m_server = null;

    /**
     * Character feed data
     **/
    private $feed_data = array();

    /**
     * Character data
     **/
    private $char_data = array();

    /**
     *
     **/
    private $load_options = array();

    public function __construct() {
        // Reset load options
        $this->load_options = array(
            'load_achievements' => true,    // Achievement Manager
            'load_inventory'    => false,   // Inventory
            'load_feeds'        => false,   // Character Feed
            'load_data'         => false,   // Data field
            'load_info'         => true     // Class, race info
        );
        return true;
    }

    public function SetOptions($options) {
        if(!is_array($options)) {
            switch($options) {
                case LOAD_ALL:
                default:
                    foreach($this->load_options as $opt_key => $opt_value) {
                        $this->load_options[$opt_key] = true;
                    }
                    return true;
                    break;
                case LOAD_NOTHING:
                    foreach($this->load_options as $opt_key => $opt_value) {
                        $this->load_options[$opt_key] = false;
                    }
                    return true;
                    break;
            }
        }
        foreach($options as $op_key => $op_value) {
            if(isset($this->load_options[$op_key])) {
                $this->load_options[$op_key] = $op_value;
            }
        }
        return true;
    }

    private function IsCharacterFitsRequirements(&$player_data) {
        $gmLevel = 0;
        // Disable next SQL error
        Armory::$rDB->SkipNextError();
        if($this->m_server == SERVER_TRINITY) {
            $gmLevel = Armory::$rDB->selectCell("SELECT `gmlevel` FROM `account_access` WHERE `id`=%d AND `RealmID` IN (-1, %d)", $player_data['account'], Armory::$connectionData['id']);
        }
        elseif($this->m_server == SERVER_MANGOS) {
            $gmLevel = Armory::$rDB->selectCell("SELECT `gmlevel` FROM `account` WHERE `id`=%d LIMIT 1", $player_data['account']);
        }
        $allowed = ($gmLevel <= Armory::$armoryconfig['minGmLevelToShow']) ? true : false;
        if(!$allowed) {
            Armory::Log()->writeLog('%s : unable to display character %s (GUID: %d): GM level restriction!', __METHOD__, $player_data['name'], $player_data['guid']);
            return false;
        }
        if($player_data['level'] < Armory::$armoryconfig['minlevel']) {
            Armory::Log()->writeLog('%s : unable to load character %s (GUID: %d): level restriction.', __METHOD__, $player_data['name'], $player_data['guid']);
            return false;
        }
        if(Armory::$armoryconfig['skipBanned'] && Armory::$rDB->selectCell("SELECT 1 FROM `account_banned` WHERE `id` = %d AND `active` = 1", $player_data['account'])) {
            Armory::Log()->writeLog('%s : unable to load character %s (GUID: %d) from banned account %d.', __METHOD__, $player_data['name'], $player_data['guid'], $player_data['account']);
            return false;
        }
        // Class/race/faction checks
        if($player_data['class'] >= MAX_CLASSES) {
            // Unknown class
            Armory::Log()->writeError('%s : character %s (GUID: %d) has wrong data in DB: classID %d was not found. Unable to continue.', __METHOD__, $player_data['name'], $player_data['guid'], $player_data['class']);
            return false;
        }
        elseif($player_data['race'] >= MAX_RACES) {
            // Unknown race
            Armory::Log()->writeError('%s : character %s (GUID: %d) has wrong data in DB: raceID %d was not found. Unable to continue.', __METHOD__, $player_data['name'], $player_data['guid'], $player_data['race']);
            return false;
        }
        $this->faction = Utils::GetFactionId($player_data['race']);
        if($this->faction === false) {
            // Unknown faction
            Armory::Log()->writeError('%s : character %s (GUID: %d) has wrong data in DB: factionID %d was not found (raceID: %d).', __METHOD__, $player_data['name'], $player_data['guid'], $this->faction, $player_data['race']);
            return false;
        }
        return true;
    }

    /**
     * Init character, load data from DB, checks for requirements, etc.
     * @category Characters class
     * @access   public
     * @param    string $name
     * @param    int $realmId = 1
     * @param    bool $full = true
     * @param    bool $initialBuild = false
     * @param    int  $loadType
     * @return   bool
     **/
    public function BuildCharacter($name, $realmId = 1, $full = true, $initialBuild = false, $loadType = 0) {
        if(!is_string($name)) {
            Armory::Log()->writeLog('%s : name must be a string!', __METHOD__);
            return false;
        }
        if($realmId == false) {
            Armory::Log()->writeLog('%s : realmId not provided!', __METHOD__);
            return false;
        }
        if(!isset(Armory::$realmData[$realmId])) {
            Armory::Log()->writeError('%s : unable to find data for realmId %d', __METHOD__, $realmId);
            return false;
        }
        $realm_info = Armory::$realmData[$realmId];
        $this->db = new Armory::$dbClass($realm_info['host_characters'], $realm_info['user_characters'], $realm_info['pass_characters'], $realm_info['port_characters'], $realm_info['name_characters'], $realm_info['charset_characters']);
        if(!$this->db || !$this->db->TestLink()) {
            Armory::Log()->writeError('%s : unable to connect to MySQL server (realmId: %d). Check your configs.', __METHOD__, $realmId);
            return false;
        }
        // Set server type (SERVER_MANGOS or SERVER_TRINITY)
        $this->m_server = $realm_info['type'];
        if($this->m_server == UNK_SERVER) {
            Armory::Log()->writeError('%s : unknown server type! Unable to initialize characters class (character name: %s, realmId: %d)', __METHOD__, $name, $realmId);
            return false;
        }
        $name = ucfirst($name); // Because BINARY is used in SQL query.
        if($full == true) {
            $player_data = $this->db->selectRow("
            SELECT
            `characters`.`guid`,
            `characters`.`account`,
            `characters`.`name`,
            `characters`.`race`,
            `characters`.`class`,
            `characters`.`gender`,
            `characters`.`level`,
            `characters`.`money`,
            `characters`.`skin`,
	    `characters`.`face`,
	    `characters`.`hairStyle`,
	    `characters`.`hairColor`,
	    `characters`.`facialStyle`,
            `characters`.`bankSlots`,
            `characters`.`restState`,
            `characters`.`playerFlags`,
            `characters`.`talentGroupsCount`,
            `characters`.`activeTalentGroup`,
            `characters`.`chosenTitle`,
            `characters`.`health`,
            `characters`.`power1`,
            `characters`.`power2`,
            `characters`.`power3`,
            `characters`.`equipmentCache`,
            `guild_member`.`guildid` AS `guild_id`,
            `guild`.`name` AS `guild_name`
            FROM `characters` AS `characters`
            LEFT JOIN `guild_member` AS `guild_member` ON `guild_member`.`guid`=`characters`.`guid`
            LEFT JOIN `guild` AS `guild` ON `guild`.`guildid`=`guild_member`.`guildid`
            WHERE BINARY `characters`.`name`='%s' LIMIT 1", $name);
        }
        else {
            $player_data = $this->db->selectRow("
            SELECT
            `characters`.`guid`,
            `characters`.`account`,
            `characters`.`name`,
            `characters`.`race`,
            `characters`.`class`,
            `characters`.`gender`,
            `characters`.`level`,
            `characters`.`equipmentCache`,
            `guild_member`.`guildid` AS `guild_id`,
            `guild`.`name` AS `guild_name`
            FROM `characters` AS `characters`
            LEFT JOIN `guild_member` AS `guild_member` ON `guild_member`.`guid`=`characters`.`guid`
            LEFT JOIN `guild` AS `guild` ON `guild`.`guildid`=`guild_member`.`guildid`
            WHERE BINARY `characters`.`name`='%s' LIMIT 1", $name);
        }
        if($player_data == false || !is_array($player_data)) {
            Armory::Log()->writeError('%s: unable to get data from characters DB for player %s (realmId: %d, expected realmName: %s, currentRealmName: %s)', __METHOD__, $name, $realmId, (isset($_GET['r'])) ? $_GET['r'] : 'none', $realm_info['name']);
            return false;
        }
        if($this->load_options['load_data'] == true) {
            // Character data required for character-sheet.xml page only,
            // built from the standard AzerothCore tables.
            $this->BuildCharacterData($player_data);
        }
        // Can we display this character?
        if(!$this->IsCharacterFitsRequirements($player_data)) {
            return false;
            // Debug message will be added from Characters::IsCharacterFitsRequirements()
        }
        foreach($player_data as $pData_key => $pData_value) {
            if(is_string($pData_key)) {
                $this->{$pData_key} = $pData_value;
            }
        }
        $this->HandleEquipmentCacheData();
        if($this->load_options['load_info'] == true) {
            // Get race and class strings
            $race_class = Armory::$aDB->selectRow("
            SELECT
            `ARMORYDBPREFIX_races`.`name_%s` AS `race`,
            `ARMORYDBPREFIX_classes`.`name_%s` AS `class`
            FROM `ARMORYDBPREFIX_races` AS `ARMORYDBPREFIX_races`
            LEFT JOIN `ARMORYDBPREFIX_classes` AS `ARMORYDBPREFIX_classes` ON `ARMORYDBPREFIX_classes`.`id`=%d
            WHERE `ARMORYDBPREFIX_races`.`id`=%d", Armory::GetLocale(), Armory::GetLocale(), $player_data['class'], $player_data['race']);
            if(!$race_class) {
                Armory::Log()->writeError('%s : unable to find class/race text strings for player %d (name: %s, raceID: %d, classID: %d)', __METHOD__, $player_data['guid'], $player_data['name'], $player_data['race'], $player_data['class']);
                unset($player_data);
                return false;
            }
            $this->classText = $race_class['class'];
            $this->raceText = $race_class['race'];
            // Get title info
            if($this->chosenTitle > 0) {
                $this->HandleChosenTitleInfo();
            }
        }
        if($this->load_options['load_inventory'] == true) {
            // Load items
            $this->LoadInventory();
        }
        $this->realmName = $realm_info['name'];
        $this->realmID   = $realm_info['id'];
        if($this->load_options['load_achievements']) {
            // Initialize achievement manager
            $this->m_achievementMgr = new Achievements;
            $this->m_achievementMgr->InitAchievements($this->guid, $this->db, true);
        }
        if($this->load_options['load_feeds']) {
            // Load Feed data
            $this->LoadFeedData();
        }
        // Everything correct
        if($initialBuild == true) {
            Armory::Log()->writeLog('%s : all correct, player %s (GUID: %d, raceID: %d, classID: %d, level: %d) loaded, class has been initialized.', __METHOD__, $name, $this->guid, $this->race, $this->class, $this->level);
            if($this->GetLevel() > GT_MAX_LEVEL) {
                Armory::Log()->writeLog('%s : WARNING: %s\'s (GUID: %d) level is more than GT_MAX_LEVEL (%d) - %d. This may cause some errors at data generation.', __METHOD__, $this->GetName(), $this->GetGUID(), GT_MAX_LEVEL, $this->GetLevel());
            }
        }
        unset($realm_info);
        return true;
    }

    /**
     * Converts $this->equipmentCache from string to array
     * @category Characters class
     * @access   private
     * @return   bool
     **/
    private function HandleEquipmentCacheData() {
        if(!$this->equipmentCache) {
            Armory::Log()->writeError('%s : %s::$equipmentCache has NULL value, unable to generate array. Character items would not be shown.', __METHOD__, __METHOD__);
            return false;
        }
        $itemscache = explode(' ', $this->equipmentCache);
        if(!$itemscache) {
            Armory::Log()->writeError('%s : unable to convert %s::$equipmentCache from string to array (function.explode). Character items would not be shown.', __METHOD__, __METHOD__);
            return false;
        }
        $this->equipmentCache = $itemscache;
        $cacheCount = count($this->equipmentCache);
        if($cacheCount < 37) {
            for($i = $cacheCount; $i < 38; $i++) {
                $this->equipmentCache[$i] = null;
            }
        }
        return true;
    }

    /**
     * Constructs character title info
     * @category Characters class
     * @access   private
     * @return   bool
     **/
    private function HandleChosenTitleInfo() {
        $title_data = Armory::$aDB->selectRow("SELECT `title_F_%s` AS `titleF`, `title_M_%s` AS `titleM`, `place` FROM `ARMORYDBPREFIX_titles` WHERE `id`=%d", Armory::GetLocale(), Armory::GetLocale(), $this->chosenTitle);
        if(!$title_data) {
            Armory::Log()->writeError('%s: player %d (%s) has wrong chosenTitle id (%d) or there is no data for %s locale (locId: %d)', __METHOD__, $this->guid, $this->name, $this->chosenTitle, Armory::GetLocale(), Armory::GetLoc());
            return false;
        }
        switch($this->gender) {
            case 0:
                if($title_data['place'] == 'prefix') {
                    $this->character_title['prefix'] = $title_data['titleM'];
                }
                elseif($title_data['place'] == 'suffix') {
                    $this->character_title['suffix'] = $title_data['titleM'];
                }
                break;
            case 1:
                if($title_data['place'] == 'prefix') {
                    $this->character_title['prefix'] = $title_data['titleF'];
                }
                elseif($title_data['place'] == 'suffix') {
                    $this->character_title['suffix'] = $title_data['titleF'];
                }
                break;
        }
        $this->character_title['titleId'] = $this->chosenTitle;
        return true;
    }

    /**
     * Equipped items as slot => item entry, from stock AzerothCore
     * tables: character_inventory only holds the item guid, the entry
     * comes from item_instance.itemEntry.
     * @category Characters class
     * @access   private
     * @param    int $guid
     * @return   array
     **/
    private function GetEquippedSlotEntries($guid) {
        $inventory = $this->db->select(
            "SELECT `character_inventory`.`slot` AS `slot`,
                    `item_instance`.`itemEntry` AS `item_template`
             FROM `character_inventory`
             JOIN `item_instance`
               ON `item_instance`.`guid` = `character_inventory`.`item`
             WHERE `character_inventory`.`guid` = %d
               AND `character_inventory`.`bag` = 0
               AND `character_inventory`.`slot` < %d",
            $guid, INV_MAX);
        $slot_entry = array();
        if(is_array($inventory)) {
            foreach($inventory as $row) {
                $entry = (int) $row['item_template'];
                if($entry > 0) {
                    $slot_entry[(int) $row['slot']] = $entry;
                }
            }
        }
        return $slot_entry;
    }

    /**
     * Builds the update-field array used by the character sheet from
     * the standard AzerothCore tables.
     * `character_stats` (saved by the core on logout, see
     * PlayerSave.Stats.* in worldserver.conf) provides the main stats;
     * `characters` and `character_skills` fill the rest. Combat
     * ratings and weapon damage/speed are calculated from the
     * equipped items (see ApplyEquipmentStats()).
     * @category Characters class
     * @access   private
     * @param    array $player_data (by reference: health/power may be
     *           raised to the saved maximums)
     * @return   bool
     **/
    private function BuildCharacterData(&$player_data) {
        $data = array_fill(0, PLAYER_END + 1, 0);
        $float = function($value) {
            $packed = unpack('L', pack('f', (float) $value));
            return $packed[1];
        };
        $data[UNIT_FIELD_LEVEL] = (int) $player_data['level'];
        $data[UNIT_FIELD_HEALTH] = (int) $player_data['health'];
        $data[UNIT_FIELD_MAXHEALTH] = (int) $player_data['health'];
        $data[UNIT_FIELD_POWER1] = (int) $player_data['power1'];
        $data[UNIT_FIELD_MAXPOWER1] = (int) $player_data['power1'];
        // Visible items from equipmentCache (entry/enchant pairs).
        if(!empty($player_data['equipmentCache'])) {
            $cache = explode(' ', $player_data['equipmentCache']);
            for($i = 0; $i < 19; $i++) {
                $data[PLAYER_VISIBLE_ITEM_1_ENTRYID + $i * 2] = isset($cache[$i * 2]) ? (int) $cache[$i * 2] : 0;
                $data[PLAYER_VISIBLE_ITEM_1_ENCHANTMENT + $i * 2] = isset($cache[$i * 2 + 1]) ? (int) $cache[$i * 2 + 1] : 0;
            }
        }
        // Skills, in the packed layout Utils::GetSkillInfo() expects.
        $this->db->SkipNextError();
        $skills = $this->db->select("SELECT `skill`, `value`, `max` FROM `character_skills` WHERE `guid` = %d LIMIT 128", $player_data['guid']);
        if(is_array($skills)) {
            foreach($skills as $i => $skill) {
                $data[PLAYER_SKILL_INFO_1_1 + $i * 3] = (int) $skill['skill'];
                $data[PLAYER_SKILL_INFO_1_1 + $i * 3 + 1] = ((int) $skill['max'] << 16) | (int) $skill['value'];
            }
        }
        // Main stats saved by stock AzerothCore on logout.
        $this->db->SkipNextError();
        $stats = $this->db->selectRow("SELECT * FROM `character_stats` WHERE `guid` = %d LIMIT 1", $player_data['guid']);
        // A row full of zeros (never saved properly) is as useless as
        // no row at all: fall through to the equipment estimates.
        $has_stats = $stats && ((int) $stats['maxhealth'] > 0 || (int) $stats['strength'] > 0
            || (int) $stats['agility'] > 0 || (int) $stats['stamina'] > 0
            || (int) $stats['intellect'] > 0 || (int) $stats['spirit'] > 0);
        if($has_stats) {
            $data[UNIT_FIELD_MAXHEALTH] = (int) $stats['maxhealth'];
            $data[UNIT_FIELD_HEALTH] = (int) $stats['maxhealth'];
            if($stats['maxhealth'] > 0) {
                $player_data['health'] = (int) $stats['maxhealth'];
            }
            for($i = 1; $i <= 7; $i++) {
                $data[UNIT_FIELD_MAXPOWER1 + $i - 1] = (int) $stats['maxpower' . $i];
            }
            if($stats['maxpower1'] > 0) {
                $player_data['power1'] = (int) $stats['maxpower1'];
            }
            $data[UNIT_FIELD_STAT0] = (int) $stats['strength'];
            $data[UNIT_FIELD_STAT1] = (int) $stats['agility'];
            $data[UNIT_FIELD_STAT2] = (int) $stats['stamina'];
            $data[UNIT_FIELD_STAT3] = (int) $stats['intellect'];
            $data[UNIT_FIELD_STAT4] = (int) $stats['spirit'];
            $data[UNIT_FIELD_RESISTANCES] = (int) $stats['armor'];
            $data[UNIT_FIELD_RESISTANCES + 1] = (int) $stats['resHoly'];
            $data[UNIT_FIELD_RESISTANCES + 2] = (int) $stats['resFire'];
            $data[UNIT_FIELD_RESISTANCES + 3] = (int) $stats['resNature'];
            $data[UNIT_FIELD_RESISTANCES + 4] = (int) $stats['resFrost'];
            $data[UNIT_FIELD_RESISTANCES + 5] = (int) $stats['resShadow'];
            $data[UNIT_FIELD_RESISTANCES + 6] = (int) $stats['resArcane'];
            $data[PLAYER_BLOCK_PERCENTAGE] = $float($stats['blockPct']);
            $data[PLAYER_DODGE_PERCENTAGE] = $float($stats['dodgePct']);
            $data[PLAYER_PARRY_PERCENTAGE] = $float($stats['parryPct']);
            $data[PLAYER_CRIT_PERCENTAGE] = $float($stats['critPct']);
            $data[PLAYER_RANGED_CRIT_PERCENTAGE] = $float($stats['rangedCritPct']);
            for($i = 1; $i <= 6; $i++) {
                $data[PLAYER_SPELL_CRIT_PERCENTAGE1 + $i] = $float($stats['spellCritPct']);
                $data[PLAYER_FIELD_MOD_DAMAGE_DONE_POS + $i] = (int) $stats['spellPower'];
            }
            $data[PLAYER_FIELD_MOD_HEALING_DONE_POS] = (int) $stats['spellPower'];
            $data[UNIT_FIELD_ATTACK_POWER] = (int) $stats['attackPower'];
            $data[UNIT_FIELD_RANGED_ATTACK_POWER] = (int) $stats['rangedAttackPower'];
            $data[PLAYER_FIELD_CRIT_TAKEN_MELEE_RATING] = (int) $stats['resilience'];
            $data[PLAYER_FIELD_CRIT_TAKEN_RANGED_RATING] = (int) $stats['resilience'];
            $data[PLAYER_FIELD_CRIT_TAKEN_SPELL_RATING] = (int) $stats['resilience'];
        }
        else {
            $this->statsMissing = true;
            Armory::Log()->writeLog('%s : player %d (%s) has no usable `character_stats` row yet (enable PlayerSave.Stats.* in worldserver.conf and log out once); character sheet stats are estimated from equipment and level data.', __METHOD__, $player_data['guid'], $player_data['name']);
        }
        $this->ApplyEquipmentStats($data, $player_data, $has_stats ? $stats : false);
        // mod-armory (optional core module): when armory_character_stats
        // has a row for this character, its values are the exact in-game
        // sheet values (talents, aspects, ammo and haste included), so
        // they win over the character_stats + equipment estimates above.
        // Without the module/table this query fails quietly and nothing
        // changes.
        $this->db->SkipNextError();
        $armory = $this->db->selectRow("SELECT * FROM `armory_character_stats` WHERE `guid` = %d LIMIT 1", $player_data['guid']);
        if($armory && (int) $armory['maxhealth'] > 0) {
            $data[UNIT_FIELD_MAXHEALTH] = (int) $armory['maxhealth'];
            $data[UNIT_FIELD_HEALTH] = (int) $armory['maxhealth'];
            $player_data['health'] = (int) $armory['maxhealth'];
            if((int) $armory['maxmana'] > 0) {
                $data[UNIT_FIELD_MAXPOWER1] = (int) $armory['maxmana'];
                $player_data['power1'] = (int) $armory['maxmana'];
            }
            $data[UNIT_FIELD_STAT0] = (int) $armory['strength'];
            $data[UNIT_FIELD_STAT1] = (int) $armory['agility'];
            $data[UNIT_FIELD_STAT2] = (int) $armory['stamina'];
            $data[UNIT_FIELD_STAT3] = (int) $armory['intellect'];
            $data[UNIT_FIELD_STAT4] = (int) $armory['spirit'];
            $data[UNIT_FIELD_RESISTANCES] = (int) $armory['armor'];
            $data[UNIT_FIELD_MINDAMAGE] = $float($armory['meleeMinDamage']);
            $data[UNIT_FIELD_MAXDAMAGE] = $float($armory['meleeMaxDamage']);
            $data[UNIT_FIELD_BASEATTACKTIME] = $float($armory['meleeSpeed']);
            $data[UNIT_FIELD_MINOFFHANDDAMAGE] = $float($armory['offhandMinDamage']);
            $data[UNIT_FIELD_MAXOFFHANDDAMAGE] = $float($armory['offhandMaxDamage']);
            $data[UNIT_FIELD_BASEATTACKTIME + 1] = $float($armory['offhandSpeed']);
            $data[UNIT_FIELD_MINRANGEDDAMAGE] = $float($armory['rangedMinDamage']);
            $data[UNIT_FIELD_MAXRANGEDDAMAGE] = $float($armory['rangedMaxDamage']);
            $data[UNIT_FIELD_RANGEDATTACKTIME] = $float($armory['rangedSpeed']);
            $data[UNIT_FIELD_ATTACK_POWER] = (int) $armory['attackPower'];
            $data[UNIT_FIELD_RANGED_ATTACK_POWER] = (int) $armory['rangedAttackPower'];
            for($i = 1; $i <= 6; $i++) {
                $data[PLAYER_FIELD_MOD_DAMAGE_DONE_POS + $i] = (int) $armory['spellPower'];
            }
            $data[PLAYER_FIELD_MOD_HEALING_DONE_POS] = (int) $armory['healingPower'];
            $data[PLAYER_CRIT_PERCENTAGE] = $float($armory['critPct']);
            $data[PLAYER_RANGED_CRIT_PERCENTAGE] = $float($armory['rangedCritPct']);
            for($i = 1; $i <= 6; $i++) {
                $data[PLAYER_SPELL_CRIT_PERCENTAGE1 + $i] = $float($armory['spellCritPct']);
            }
            $data[PLAYER_DODGE_PERCENTAGE] = $float($armory['dodgePct']);
            $data[PLAYER_PARRY_PERCENTAGE] = $float($armory['parryPct']);
            $data[PLAYER_BLOCK_PERCENTAGE] = $float($armory['blockPct']);
            $ratings = array(
                CR_DEFENSE_SKILL => 'defenseRating',
                CR_HIT_MELEE => 'hitRating',
                CR_HIT_RANGED => 'rangedHitRating',
                CR_HIT_SPELL => 'spellHitRating',
                CR_CRIT_MELEE => 'critRating',
                CR_CRIT_RANGED => 'rangedCritRating',
                CR_CRIT_SPELL => 'spellCritRating',
                CR_HASTE_MELEE => 'hasteRating',
                CR_HASTE_RANGED => 'rangedHasteRating',
                CR_HASTE_SPELL => 'spellHasteRating',
                CR_EXPERTISE => 'expertiseRating',
                CR_ARMOR_PENETRATION => 'armorPenetrationRating',
                CR_CRIT_TAKEN_MELEE => 'resilienceRating',
                CR_CRIT_TAKEN_RANGED => 'resilienceRating',
                CR_CRIT_TAKEN_SPELL => 'resilienceRating'
            );
            foreach($ratings as $offset => $column) {
                $data[PLAYER_FIELD_COMBAT_RATING_1 + $offset] = (int) $armory[$column];
            }
            if(isset($armory['manaRegen'])) {
                $data[UNIT_FIELD_POWER_REGEN_FLAT_MODIFIER] = $float($armory['manaRegen']);
                $data[UNIT_FIELD_POWER_REGEN_INTERRUPTED_FLAT_MODIFIER] = $float($armory['manaRegenCasting']);
            }
            $this->statsMissing = false;
        }
        $this->char_data = $data;
        $this->lastUpdated = time();
        return true;
    }

    /**
     * Fills combat ratings, weapon damage/speed, equipment attribute
     * bonuses and mana regeneration in the character sheet
     * by summing the equipped items from the standard AzerothCore tables
     * (`character_inventory` + `item_instance` in the characters DB,
     * `item_template` in the world DB).
     *
     * Only the base item stats are summed: socketed gems and
     * enchantments are stored as SpellItemEnchantment IDs, whose
     * values live in client DBC data the server database does not
     * have, so they are not included. Talent/buff contributions to
     * ratings are likewise not included. Weapon damage adds the
     * attack-power bonus (AP / 14 * weapon speed) using the
     * `character_stats` attack power when available; off-hand damage
     * includes the standard 50% off-hand penalty. These are honest
     * estimates, close to but not always exactly the in-game values.
     * @category Characters class
     * @access   private
     * @param    array $data update-field array, modified in place
     * @param    array $player_data row from `characters`
     * @param    array|false $stats row from `character_stats`, if any
     * @return   bool
     **/
    private function ApplyEquipmentStats(&$data, $player_data, $stats) {
        $float = function($value) {
            $packed = unpack('L', pack('f', (float) $value));
            return $packed[1];
        };
        $slot_entry = $this->GetEquippedSlotEntries($player_data['guid']);
        if(!$slot_entry) {
            return false;
        }
        $entries = array_unique($slot_entry);
        $stat_columns = '';
        for($i = 1; $i <= 10; $i++) {
            $stat_columns .= ", `stat_type{$i}`, `stat_value{$i}`";
        }
        Armory::$wDB->SkipNextError();
        $items = Armory::$wDB->select(
            "SELECT `entry`, `class`, `InventoryType`, `subclass`, `dmg_min1`, `dmg_max1`, `dmg_min2`, `dmg_max2`, `delay`, `ScalingStatDistribution`, `ScalingStatValue`, `block`, `armor`, `holy_res`, `fire_res`, `nature_res`, `frost_res`, `shadow_res`, `arcane_res`{$stat_columns}
             FROM `item_template` WHERE `entry` IN (" . implode(',', $entries) . ")");
        if(!is_array($items) || !$items) {
            return false;
        }
        $templates = array();
        foreach($items as $item) {
            $templates[(int) $item['entry']] = $item;
        }
        // ITEM_MOD_* => combat rating offsets (PLAYER_FIELD_COMBAT_RATING_1 + n).
        // IDs confirmed against includes/defines.php (ITEM_MOD_* / CR_*).
        $rating_map = array(
            ITEM_MOD_DEFENSE_SKILL_RATING => array(CR_DEFENSE_SKILL),
            ITEM_MOD_DODGE_RATING => array(CR_DODGE),
            ITEM_MOD_PARRY_RATING => array(CR_PARRY),
            ITEM_MOD_BLOCK_RATING => array(CR_BLOCK),
            ITEM_MOD_HIT_MELEE_RATING => array(CR_HIT_MELEE),
            ITEM_MOD_HIT_RANGED_RATING => array(CR_HIT_RANGED),
            ITEM_MOD_HIT_SPELL_RATING => array(CR_HIT_SPELL),
            ITEM_MOD_CRIT_MELEE_RATING => array(CR_CRIT_MELEE),
            ITEM_MOD_CRIT_RANGED_RATING => array(CR_CRIT_RANGED),
            ITEM_MOD_CRIT_SPELL_RATING => array(CR_CRIT_SPELL),
            ITEM_MOD_HIT_TAKEN_MELEE_RATING => array(CR_HIT_TAKEN_MELEE),
            ITEM_MOD_HIT_TAKEN_RANGED_RATING => array(CR_HIT_TAKEN_RANGED),
            ITEM_MOD_HIT_TAKEN_SPELL_RATING => array(CR_HIT_TAKEN_SPELL),
            ITEM_MOD_CRIT_TAKEN_MELEE_RATING => array(CR_CRIT_TAKEN_MELEE),
            ITEM_MOD_CRIT_TAKEN_RANGED_RATING => array(CR_CRIT_TAKEN_RANGED),
            ITEM_MOD_CRIT_TAKEN_SPELL_RATING => array(CR_CRIT_TAKEN_SPELL),
            ITEM_MOD_HASTE_MELEE_RATING => array(CR_HASTE_MELEE),
            ITEM_MOD_HASTE_RANGED_RATING => array(CR_HASTE_RANGED),
            ITEM_MOD_HASTE_SPELL_RATING => array(CR_HASTE_SPELL),
            ITEM_MOD_HIT_RATING => array(CR_HIT_MELEE, CR_HIT_RANGED, CR_HIT_SPELL),
            ITEM_MOD_CRIT_RATING => array(CR_CRIT_MELEE, CR_CRIT_RANGED, CR_CRIT_SPELL),
            ITEM_MOD_HIT_TAKEN_RATING => array(CR_HIT_TAKEN_MELEE, CR_HIT_TAKEN_RANGED, CR_HIT_TAKEN_SPELL),
            ITEM_MOD_CRIT_TAKEN_RATING => array(CR_CRIT_TAKEN_MELEE, CR_CRIT_TAKEN_RANGED, CR_CRIT_TAKEN_SPELL),
            ITEM_MOD_RESILIENCE_RATING => array(CR_CRIT_TAKEN_MELEE, CR_CRIT_TAKEN_RANGED, CR_CRIT_TAKEN_SPELL),
            ITEM_MOD_HASTE_RATING => array(CR_HASTE_MELEE, CR_HASTE_RANGED, CR_HASTE_SPELL),
            ITEM_MOD_EXPERTISE_RATING => array(CR_EXPERTISE),
            ITEM_MOD_ARMOR_PENETRATION_RATING => array(CR_ARMOR_PENETRATION)
        );
        // ITEM_MOD_* => UNIT_FIELD_POSSTATn (equipment attribute bonus).
        $attribute_map = array(
            ITEM_MOD_STRENGTH => UNIT_FIELD_POSSTAT0,
            ITEM_MOD_AGILITY => UNIT_FIELD_POSSTAT1,
            ITEM_MOD_STAMINA => UNIT_FIELD_POSSTAT2,
            ITEM_MOD_INTELLECT => UNIT_FIELD_POSSTAT3,
            ITEM_MOD_SPIRIT => UNIT_FIELD_POSSTAT4
        );
        $ratings = array_fill(0, MAX_COMBAT_RATING, 0);
        $attributes = array_fill(0, 5, 0);
        $mana_regen = 0;      // ITEM_MOD_MANA_REGENERATION is per 5 seconds.
        $spell_penetration = 0;
        $block_value = 0;
        $armor_sum = 0;
        $resistance_sum = array_fill(0, 6, 0); // holy, fire, nature, frost, shadow, arcane
        $attack_power_sum = 0;
        $ranged_attack_power_sum = 0;
        $spell_power_sum = 0;
        foreach($slot_entry as $slot => $entry) {
            if(!isset($templates[$entry])) {
                continue;
            }
            $item = $templates[$entry];
            $item_stats = array();
            for($i = 1; $i <= 10; $i++) {
                $item_stats[] = array((int) $item['stat_type' . $i], (int) $item['stat_value' . $i]);
            }
            // Heirloom stats scale with level and are not in the
            // template stat columns; add the scaled values the same
            // way the item tooltip does (SSD distribution + SSV row).
            if(!empty($item['ScalingStatDistribution']) && !empty($item['ScalingStatValue'])) {
                Armory::$aDB->SkipNextError();
                $ssd = Armory::$aDB->selectRow("SELECT * FROM `ARMORYDBPREFIX_ssd` WHERE `entry` = %d LIMIT 1",
                    (int) $item['ScalingStatDistribution']);
                Armory::$aDB->SkipNextError();
                $ssv = Armory::$aDB->selectRow("SELECT * FROM `ARMORYDBPREFIX_ssv` WHERE `level` = %d LIMIT 1",
                    min((int) $player_data['level'], MAX_PLAYER_LEVEL));
                if(is_array($ssd) && is_array($ssv)) {
                    $mask = (int) $item['ScalingStatValue'];
                    $multiplier = 0;
                    foreach(array(0x1 => 'ssdMultiplier_0', 0x2 => 'ssdMultiplier_1', 0x4 => 'ssdMultiplier_2',
                                  0x8 => 'ssdMultiplier2', 0x10 => 'ssdMultiplier_3', 0x40000 => 'ssdMultiplier3') as $bit => $col) {
                        if($mask & $bit) { $multiplier = (float) $ssv[$col]; break; }
                    }
                    for($i = 0; $i < 10; $i++) {
                        if(!isset($ssd['StatMod_' . $i]) || $ssd['StatMod_' . $i] < 0) {
                            continue;
                        }
                        $scaled = round($multiplier * (float) $ssd['Modifier_' . $i] / 10000);
                        if($scaled > 0) {
                            $item_stats[] = array((int) $ssd['StatMod_' . $i], (int) $scaled);
                        }
                    }
                }
            }
            foreach($item_stats as $item_stat) {
                list($type, $value) = $item_stat;
                if($type == 0 || $value == 0) {
                    continue;
                }
                if(isset($rating_map[$type])) {
                    foreach($rating_map[$type] as $offset) {
                        $ratings[$offset] += $value;
                    }
                }
                elseif(isset($attribute_map[$type])) {
                    $attributes[$attribute_map[$type] - UNIT_FIELD_POSSTAT0] += $value;
                }
                elseif($type == ITEM_MOD_MANA_REGENERATION) {
                    $mana_regen += $value;
                }
                elseif($type == ITEM_MOD_SPELL_PENETRATION) {
                    $spell_penetration += $value;
                }
                elseif($type == ITEM_MOD_BLOCK_VALUE) {
                    $block_value += $value;
                }
                elseif($type == ITEM_MOD_ATTACK_POWER) {
                    $attack_power_sum += $value;
                }
                elseif($type == ITEM_MOD_RANGED_ATTACK_POWER) {
                    $ranged_attack_power_sum += $value;
                }
                elseif($type == ITEM_MOD_SPELL_POWER || $type == ITEM_MOD_SPELL_DAMAGE_DONE || $type == ITEM_MOD_SPELL_HEALING_DONE) {
                    $spell_power_sum += $value;
                }
            }
            if($slot == INV_OFF_HAND && (int) $item['block'] > 0) {
                $block_value += (int) $item['block'];
            }
            $armor_sum += (int) $item['armor'];
            $resistance_sum[0] += (int) $item['holy_res'];
            $resistance_sum[1] += (int) $item['fire_res'];
            $resistance_sum[2] += (int) $item['nature_res'];
            $resistance_sum[3] += (int) $item['frost_res'];
            $resistance_sum[4] += (int) $item['shadow_res'];
            $resistance_sum[5] += (int) $item['arcane_res'];
        }
        for($offset = 0; $offset < MAX_COMBAT_RATING; $offset++) {
            if($ratings[$offset] != 0) {
                // Resilience from character_stats (already written
                // above) is the real in-game value; keep it over the
                // equipment-only sum when available.
                $is_resilience = in_array($offset, array(CR_CRIT_TAKEN_MELEE, CR_CRIT_TAKEN_RANGED, CR_CRIT_TAKEN_SPELL));
                if($is_resilience && $stats && (int) $stats['resilience'] > 0) {
                    continue;
                }
                $data[PLAYER_FIELD_COMBAT_RATING_1 + $offset] = $ratings[$offset];
            }
        }
        // The sheet's expertise display reads the main-hand weapon
        // skill rating field; mirror the expertise rating there so
        // it shows instead of 0.
        if($ratings[CR_EXPERTISE] != 0) {
            $data[PLAYER_FIELD_COMBAT_RATING_1 + CR_WEAPON_SKILL_MAINHAND] = $ratings[CR_EXPERTISE];
        }
        for($i = 0; $i < 5; $i++) {
            if($attributes[$i] != 0) {
                $data[UNIT_FIELD_POSSTAT0 + $i] = $float($attributes[$i]);
            }
        }
        if($mana_regen != 0) {
            // Sheet multiplies these fields by 5 for display.
            $data[UNIT_FIELD_POWER_REGEN_FLAT_MODIFIER] = $float($mana_regen / 5);
            $data[UNIT_FIELD_POWER_REGEN_INTERRUPTED_FLAT_MODIFIER] = $float($mana_regen / 5);
        }
        if($spell_penetration != 0) {
            $data[PLAYER_FIELD_MOD_TARGET_RESISTANCE] = $spell_penetration;
        }
        if($ratings[CR_ARMOR_PENETRATION] != 0) {
            $data[PLAYER_FIELD_MOD_TARGET_PHYSICAL_RESISTANCE] = $ratings[CR_ARMOR_PENETRATION];
        }
        if($block_value != 0) {
            $data[PLAYER_SHIELD_BLOCK] = $block_value;
        }
        // Fill visible-item entries the equipmentCache did not have
        // (the ranged damage display checks the ranged slot entry).
        foreach($slot_entry as $slot => $entry) {
            $field = PLAYER_VISIBLE_ITEM_1_ENTRYID + $slot * 2;
            if(empty($data[$field])) {
                $data[$field] = $entry;
            }
        }
        // Estimates for when `character_stats` is missing (or a field
        // is zero): base attributes from `player_levelstats` in the
        // world DB plus the equipment bonuses summed above, armor and
        // resistances from the equipped items, attack/spell power from
        // attributes and gear, percentages from ratings. Honest
        // estimates until the core saves real stats on logout.
        $level_stats = false;
        if(empty($data[UNIT_FIELD_STAT0]) || empty($data[UNIT_FIELD_STAT1]) || empty($data[UNIT_FIELD_STAT2])
            || empty($data[UNIT_FIELD_STAT3]) || empty($data[UNIT_FIELD_STAT4])) {
            Armory::$wDB->SkipNextError();
            $level_stats = Armory::$wDB->selectRow(
                "SELECT `str`, `agi`, `sta`, `inte`, `spi` FROM `player_levelstats`
                 WHERE `race` = %d AND `class` = %d AND `level` = %d LIMIT 1",
                $player_data['race'], $player_data['class'], $player_data['level']);
        }
        $base_attributes = $level_stats
            ? array((int) $level_stats['str'], (int) $level_stats['agi'], (int) $level_stats['sta'],
                    (int) $level_stats['inte'], (int) $level_stats['spi'])
            : array(0, 0, 0, 0, 0);
        for($i = 0; $i < 5; $i++) {
            if(empty($data[UNIT_FIELD_STAT0 + $i])) {
                $data[UNIT_FIELD_STAT0 + $i] = $base_attributes[$i] + $attributes[$i];
            }
        }
        if(empty($data[UNIT_FIELD_RESISTANCES]) && $armor_sum > 0) {
            // Armor from gear plus 2 per agility point.
            $data[UNIT_FIELD_RESISTANCES] = $armor_sum + $data[UNIT_FIELD_STAT1] * ARMOR_PER_AGILITY;
        }
        for($i = 0; $i < 6; $i++) {
            if(empty($data[UNIT_FIELD_RESISTANCES + 1 + $i]) && $resistance_sum[$i] > 0) {
                $data[UNIT_FIELD_RESISTANCES + 1 + $i] = $resistance_sum[$i];
            }
        }
        if(empty($data[UNIT_FIELD_ATTACK_POWER])) {
            $ap = max(0, Utils::GetAttackPowerForStat(STAT_STRENGTH, $data[UNIT_FIELD_STAT0], $player_data['class']))
                + max(0, Utils::GetAttackPowerForStat(STAT_AGILITY, $data[UNIT_FIELD_STAT1], $player_data['class']))
                + $attack_power_sum;
            if($ap > 0) {
                $data[UNIT_FIELD_ATTACK_POWER] = (int) $ap;
            }
        }
        if(empty($data[UNIT_FIELD_RANGED_ATTACK_POWER])) {
            $rap = max(0, Utils::GetAttackPowerForStat(STAT_AGILITY, $data[UNIT_FIELD_STAT1], $player_data['class']))
                + $ranged_attack_power_sum + $attack_power_sum;
            if($rap > 0) {
                $data[UNIT_FIELD_RANGED_ATTACK_POWER] = (int) $rap;
            }
        }
        if($spell_power_sum > 0) {
            for($i = 1; $i <= 6; $i++) {
                if(empty($data[PLAYER_FIELD_MOD_DAMAGE_DONE_POS + $i])) {
                    $data[PLAYER_FIELD_MOD_DAMAGE_DONE_POS + $i] = $spell_power_sum;
                }
            }
            if(empty($data[PLAYER_FIELD_MOD_HEALING_DONE_POS])) {
                $data[PLAYER_FIELD_MOD_HEALING_DONE_POS] = $spell_power_sum;
            }
        }
        // Percentages from ratings when the saved ones are missing.
        $rating = Utils::GetRating((int) $player_data['level']);
        $pct_from_rating = function($value, $coefficient_id) use ($rating) {
            return $value > 0 ? $value / Utils::GetRatingCoefficient($rating, $coefficient_id) : 0;
        };
        if(empty($data[PLAYER_CRIT_PERCENTAGE])) {
            $crit = Utils::GetCritChanceFromAgility($rating, $player_data['class'], $data[UNIT_FIELD_STAT1]);
            $data[PLAYER_CRIT_PERCENTAGE] = $float(max(0, $crit) + $pct_from_rating($ratings[CR_CRIT_MELEE], 9));
        }
        if(empty($data[PLAYER_RANGED_CRIT_PERCENTAGE])) {
            $crit = Utils::GetCritChanceFromAgility($rating, $player_data['class'], $data[UNIT_FIELD_STAT1]);
            $data[PLAYER_RANGED_CRIT_PERCENTAGE] = $float(max(0, $crit) + $pct_from_rating($ratings[CR_CRIT_RANGED], 10));
        }
        if(empty($data[PLAYER_SPELL_CRIT_PERCENTAGE1 + 1])) {
            $spell_crit = Utils::GetSpellCritChanceFromIntellect($rating, $player_data['class'], $data[UNIT_FIELD_STAT3])
                + $pct_from_rating($ratings[CR_CRIT_SPELL], 11);
            for($i = 1; $i <= 6; $i++) {
                $data[PLAYER_SPELL_CRIT_PERCENTAGE1 + $i] = $float(max(0, $spell_crit));
            }
        }
        if(empty($data[PLAYER_DODGE_PERCENTAGE])) {
            // Rough estimate: agility crit-style base is not dodge, so
            // use rating only plus the 5% every character starts with
            // is wrong for casters; keep it simple and honest: rating.
            $data[PLAYER_DODGE_PERCENTAGE] = $float($pct_from_rating($ratings[CR_DODGE], 3));
        }
        if(empty($data[PLAYER_PARRY_PERCENTAGE])) {
            $data[PLAYER_PARRY_PERCENTAGE] = $float($pct_from_rating($ratings[CR_PARRY], 4));
        }
        if(empty($data[PLAYER_BLOCK_PERCENTAGE])) {
            $data[PLAYER_BLOCK_PERCENTAGE] = $float($pct_from_rating($ratings[CR_BLOCK], 5));
        }

        // character_stats stores base attack power only; the game
        // adds equipment attack-power mods on top, so do the same.
        if(!empty($data[UNIT_FIELD_ATTACK_POWER]) && $attack_power_sum > 0) {
            $data[UNIT_FIELD_ATTACK_POWER] += $attack_power_sum;
        }
        if(!empty($data[UNIT_FIELD_RANGED_ATTACK_POWER]) && ($ranged_attack_power_sum + $attack_power_sum) > 0) {
            $data[UNIT_FIELD_RANGED_ATTACK_POWER] += $ranged_attack_power_sum + $attack_power_sum;
        }
        // Weapon damage/speed for main hand, off hand and ranged.
        $attack_power = (int) $data[UNIT_FIELD_ATTACK_POWER];
        $ranged_attack_power = (int) $data[UNIT_FIELD_RANGED_ATTACK_POWER];
        $weapons = array(
            INV_MAIN_HAND => array(UNIT_FIELD_MINDAMAGE, UNIT_FIELD_MAXDAMAGE, UNIT_FIELD_BASEATTACKTIME, $attack_power, 1.0),
            INV_OFF_HAND => array(UNIT_FIELD_MINOFFHANDDAMAGE, UNIT_FIELD_MAXOFFHANDDAMAGE, UNIT_FIELD_BASEATTACKTIME + 1, $attack_power, 0.5),
            INV_RANGED_RELIC => array(UNIT_FIELD_MINRANGEDDAMAGE, UNIT_FIELD_MAXRANGEDDAMAGE, UNIT_FIELD_RANGEDATTACKTIME, $ranged_attack_power, 1.0)
        );
        foreach($weapons as $slot => $fields) {
            if(!isset($slot_entry[$slot]) || !isset($templates[$slot_entry[$slot]])) {
                continue;
            }
            $weapon = $templates[$slot_entry[$slot]];
            // Relics (libram/idol/totem/sigil) sit in the ranged slot
            // but are not weapons: no ranged damage/speed for them.
            if($slot == INV_RANGED_RELIC && (int) $weapon['class'] != 2) {
                continue;
            }
            $delay = (int) $weapon['delay'];
            if($delay <= 0) {
                continue;
            }
            list($min_field, $max_field, $time_field, $power, $penalty) = $fields;
            // Wands (subclass 19) do not scale with attack power.
            // A weapon whose template damage is zero (scaling/custom
            // items) still shows its speed and the attack-power part
            // instead of disappearing from the sheet.
            $ap_bonus = ((int) $weapon['subclass'] == 19) ? 0 : $power / 14 * ($delay / 1000);
            $dmg_min = (float) $weapon['dmg_min1'] + (float) $weapon['dmg_min2'];
            $dmg_max = (float) $weapon['dmg_max1'] + (float) $weapon['dmg_max2'];
            // Heirloom weapons scale with level: template damage is
            // near zero, real damage comes from the SSV dps mod for
            // the character level, same as the item tooltip.
            if(!empty($weapon['ScalingStatDistribution']) && !empty($weapon['ScalingStatValue'])) {
                Armory::$aDB->SkipNextError();
                $ssv = Armory::$aDB->selectRow("SELECT * FROM `ARMORYDBPREFIX_ssv` WHERE `level` = %d LIMIT 1",
                    min((int) $player_data['level'], MAX_PLAYER_LEVEL));
                $mask = (int) $weapon['ScalingStatValue'];
                $dps_mod = 0;
                if(is_array($ssv) && ($mask & 0x7E00)) {
                    foreach(array(0x200 => 'dpsMod_0', 0x400 => 'dpsMod_1', 0x800 => 'dpsMod_2',
                                  0x1000 => 'dpsMod_3', 0x2000 => 'dpsMod_4', 0x4000 => 'dpsMod_5') as $bit => $col) {
                        if($mask & $bit) { $dps_mod = (float) $ssv[$col]; break; }
                    }
                }
                if($dps_mod > 0) {
                    $average = $dps_mod * $delay / 1000;
                    $dmg_min = 0.7 * $average;
                    $dmg_max = 1.3 * $average;
                }
            }
            $data[$min_field] = $float(($dmg_min + $ap_bonus) * $penalty);
            $data[$max_field] = $float(($dmg_max + $ap_bonus) * $penalty);
            $data[$time_field] = $float($delay);
        }
        if(empty($data[UNIT_FIELD_BASEATTACKTIME])) {
            // No main-hand weapon: unarmed speed/damage estimate.
            $damage = max(1, $attack_power / 14 * 2);
            $data[UNIT_FIELD_MINDAMAGE] = $float($damage);
            $data[UNIT_FIELD_MAXDAMAGE] = $float($damage);
            $data[UNIT_FIELD_BASEATTACKTIME] = $float(2000);
        }
        return true;
    }

    /**
     * Checks current player (loaded or not).
     * @category Characters class
     * @access   public
     * @return   bool
     **/
    public function CheckPlayer() {
        if(!$this->guid || !$this->name) {
            return false;
        }
        return true;
    }

    /**
     * Returns player GUID
     * @category Characters class
     * @access   public
     * @return   int
     **/
    public function GetGUID() {
        return $this->guid;
    }

    /**
     * Returns player name
     * @category Characters class
     * @access   public
     * @return   string
     **/
    public function GetName() {
        return $this->name;
    }

    /**
     * Returns player class
     * @category Characters class
     * @access   public
     * @return   int
     **/
    public function GetClass() {
        return $this->class;
    }

    /**
     * Returns player race
     * @category Characters class
     * @access   public
     * @return   int
     **/
    public function GetRace() {
        return $this->race;
    }

    /**
     * Returns player level
     * @category Characters class
     * @access   public
     * @return   int
     **/
    public function GetLevel() {
        return $this->level;
    }

    /**
     * Returns player gender
     * @category Characters class
     * @access   public
     * @return   int
     **/
    public function GetGender() {
        return $this->gender;
    }

    /**
     * Returns player faction
     * @category Characters class
     * @access   public
     * @return   int
     **/
    public function GetFaction() {
        return $this->faction;
    }

    /**
     * Returns player account ID
     * @category Characters class
     * @access   public
     * @return   int
     **/
    public function GetAccountID() {
        return $this->account;
    }

    /**
     * Returns active talent spec ID
     * @category Characters class
     * @access   public
     * @return   int
     **/
    public function GetActiveSpec() {
        return $this->activeTalentGroup;
    }

    /**
     * Returns talent specs count
     * @category Characters class
     * @access   public
     * @return   int
     **/
    public function GetSpecCount() {
        return $this->talentGroupsCount;
    }

    /**
     * Returns array with player model info
     * @category Characters class
     * @access   public
     * @return   array
     **/
    public function GetPlayerBytes() {
        // playerBytes/playerBytes2 are update fields, not DB columns:
        // compose them from the appearance fields loaded from characters.
        return array(
            'playerBytes'  => $this->skin | ($this->face << 8) | ($this->hairStyle << 16) | ($this->hairColor << 24),
            'playerBytes2' => $this->facialStyle,
            'playerFlags'  => $this->playerFlags
        );
    }

    /**
     * Returns player guild name
     * @category Characters class
     * @access   public
     * @return   string
     **/
    public function GetGuildName() {
        return $this->guild_name;
    }

    /**
     * Returns player guild ID
     * @category Characters class
     * @access   public
     * @return   int
     **/
    public function GetGuildID() {
        return $this->guild_id;
    }

    /**
     * Returns array with chosen title info
     * @category Characters class
     * @access   public
     * @return   array
     **/
    public function GetChosenTitleInfo() {
        return $this->character_title;
    }

    /**
     * Returns text string for $this->class ID
     * @category Characters class
     * @access   public
     * @return   string
     **/
    public function GetClassText() {
        return $this->classText;
    }

    /**
     * Returns text string for $this->race ID
     * @category Characters class
     * @access   public
     * @return   string
     **/
    public function GetRaceText() {
        return $this->raceText;
    }

    /**
     * Returns character URL string (r=realmName&cn=CharName&gn=GuildName)
     * @category Characters class
     * @access   public
     * @return   string
     **/
    public function GetUrlString() {
        $url = sprintf('r=%s&cn=%s', urlencode($this->realmName), urlencode($this->name));
        if($this->guild_id > 0) {
            $url .= sprintf('&gn=%s', urlencode($this->guild_name));
        }
        return $url;
    }

    /**
     * Returns character realm name
     * @category Characters class
     * @access   public
     * @return   string
     **/
    public function GetRealmName() {
        return $this->realmName;
    }

    /**
     * Returns character realm ID
     * @category Characters class
     * @access   public
     * @return   int
     **/
    public function GetRealmID() {
        return $this->realmID;
    }

    /**
     * Returns server type
     * @category Characters class
     * @access   public
     * @return   int
     **/
    public function GetServerType() {
        return $this->m_server;
    }

    /**
     * Returns money amount
     * @category Characters class
     * @access   public
     * @return   int
     **/
    public function GetMoney() {
        return $this->money;
    }

    /**
     * Returns last updated date
     */
    public function GetLastUpdated() {
        return date("F j, Y", $this->lastUpdated);
    }

    public function GetAchievementMgr() {
        if(!is_object($this->m_achievementMgr)) {
            $this->m_achievementMgr = new Achievements();
            $this->m_achievementMgr->InitAchievements($this->GetGUID(), $this->db, true);
        }
        return $this->m_achievementMgr;
    }

    /**
     * Generates character header (for XML output)
     * @category Characters class
     * @access   public
     * @return   array
     **/
    public function GetHeader() {
        $header = array(
            'battleGroup'  => Armory::$armoryconfig['defaultBGName'],
            'charUrl'      => $this->GetUrlString(),
            'class'        => $this->classText,
            'classId'      => $this->class,
            'classUrl'     => sprintf("c=%s", urlencode($this->classText)),
            'faction'      => null,
            'factionId'    => $this->faction,
            'gender'       => null,
            'genderId'     => $this->gender,
            'guildName'    => ($this->guild_id > 0) ? $this->guild_name : null,
            'guildUrl'     => ($this->guild_id > 0) ? sprintf('r=%s&gn=%s', urlencode($this->GetRealmName()), urlencode($this->guild_name)) : null,
            'lastModified' => $this->GetLastUpdated(),
            'level'        => $this->level,
            'name'         => $this->name,
            'points'       => $this->GetAchievementMgr()->GetAchievementPoints(),
            'prefix'       => $this->character_title['prefix'],
            'race'         => $this->raceText,
            'raceId'       => $this->race,
            'realm'        => $this->GetRealmName(),
            'suffix'       => $this->character_title['suffix'],
            'titleId'      => $this->character_title['titleId'],
        );
        if(Utils::IsWriteRaw()) {
            $header['guildUrl'] = ($this->guild_id > 0) ? sprintf('r=%s&amp;gn=%s', urlencode($this->GetRealmName()), urlencode($this->guild_name)) : null;
        }
        return $header;
    }

    /**
     * Returns array with additional energy bar data (mana for paladins, mages, warlocks & hunters, etc.)
     * @category Characters class
     * @access   public
     * @return   array
     **/
    public function GetSecondBar() {
        if(!$this->class) {
            return false;
        }
        $mana   = 'm';
        $rage   = 'r';
        $energy = 'e';
        $runic  = 'p';

        $switch = array(
            '1' => $rage,
            '2' => $mana,
            '3' => $mana,
            '4' => $energy,
            '5' => $mana,
            '6' => $runic,
            '7' => $mana,
            '8' => $mana,
            '9' => $mana,
            '11'=> $mana
        );
        switch($this->class) {
            case 2:
            case 3:
            case 5:
            case 7:
            case 8:
            case 9:
            case 11:
                $data['casting']    = 0;
                $data['notCasting'] = '22';
                $data['effective']  = $this->GetMaxMana();
                $data['type']       = $switch[$this->class];
                break;
            case 1:
                $data['casting']    = '-1';
                $data['effective']  = $this->GetMaxRage();
                $data['notCasting'] = '-1';
                $data['perFive']    = '-1';
                $data['type']       = $switch[$this->class];
                break;
            case 4:
                $data['casting']   = '-1';
                $data['effective'] = $this->GetMaxEnergy();
                $data['type']      = $switch[$this->class];
                break;
            case 6:
                $data['casting']   = '-1';
                $data['effective'] = $this->GetMaxEnergy();
                $data['type']      = $switch[$this->class];
                break;
        }
        return $data;
    }

    /**
     * Returns the JSON config for the 3D character model viewer on
     * the sheet (race/gender/appearance/equipped items), or false
     * when the race has no known model. Appearance indices are the
     * raw 3.3.5 values; model-viewer.html maps them to modern
     * customization choices. Hide helm/cloak (playerFlags) are
     * respected by dropping those items.
     *
     * @category Character class
     * @access   public
     * @return   string|false
     **/
    public function GetModelViewerConfig() {
        // ChrModelId per race: array(male, female), verified against
        // wow.zamimg.com/modelviewer/live/meta/character/<id>.json
        $chrModels = array(
            1 => array(1, 2),    // Human
            2 => array(3, 4),    // Orc
            3 => array(5, 6),    // Dwarf
            4 => array(7, 8),    // Night Elf
            5 => array(9, 10),   // Undead
            6 => array(11, 12),  // Tauren
            7 => array(13, 14),  // Gnome
            8 => array(15, 16),  // Troll
            10 => array(19, 20), // Blood Elf
            11 => array(21, 22), // Draenei
        );
        if(!isset($chrModels[$this->race])) {
            return false;
        }
        $gender = (int) $this->gender;
        $items = array();
        if(is_array($this->equipmentCache)) {
            $hideHelm  = ((int) $this->playerFlags & PLAYER_FLAGS_HIDE_HELM) != 0;
            $hideCloak = ((int) $this->playerFlags & PLAYER_FLAGS_HIDE_CLOAK) != 0;
            // equipmentCache holds entry/enchant pairs per equip slot.
            // Keep the equip slot with each entry: the viewer keys
            // items by InventoryType, so a main-hand and an off-hand
            // weapon that share a type (both 21, say) would overwrite
            // each other in its item map and one hand would render
            // empty. Normalizing by equip slot below (main hand 21,
            // off hand 22) keeps both weapons.
            $slotEntries = array();
            for($slot = 0; $slot < 19; $slot++) {
                if($slot == 0 && $hideHelm) {
                    continue;
                }
                if($slot == 14 && $hideCloak) {
                    continue;
                }
                // Only visible slots go on the model. The ranged
                // slot is kept for hunters only: a wand/relic there
                // maps onto the same viewer hand slot as the main
                // weapon and would replace it (staff vanished).
                if(!in_array($slot, array(0, 2, 3, 4, 5, 6, 7, 8, 9, 14, 15, 16, 18))
                    && !($slot == 17 && (int) $this->class == 3)) {
                    continue;
                }
                $entry = isset($this->equipmentCache[$slot * 2]) ? (int) $this->equipmentCache[$slot * 2] : 0;
                if($entry > 0) {
                    $slotEntries[$slot] = $entry;
                }
            }
            if($slotEntries) {
                $rows = Armory::$wDB->select(
                    "SELECT `entry`, `displayid`, `InventoryType` FROM `item_template` WHERE `entry` IN (%s)",
                    implode(',', array_unique(array_values($slotEntries)))
                );
                if(is_array($rows)) {
                    // The modern viewer expects retail ItemDisplayInfo IDs
                    // (via ItemModifiedAppearance -> ItemAppearance), not
                    // the 3.3.5 item_template.displayid: most old IDs do
                    // not exist in the live CDN, so the model rendered
                    // naked. includes/model-items.json maps item entry to
                    // array(retail InventoryType, retail display ID),
                    // built from retail DBC data (ItemModifiedAppearance
                    // -> ItemAppearance, Item.InventoryType). It must
                    // cover one-hand weapons (13), shields (14) and
                    // tabards (19): an earlier build filtered those
                    // types out, so most one-hand weapons fell back
                    // to the old display ID, whose metadata is often
                    // missing from every CDN, and rendered invisible
                    // (Celle's dagger).
                    static $modelItems = null;
                    if($modelItems === null) {
                        $mapFile = dirname(__FILE__) . '/../model-items.json';
                        $modelItems = is_file($mapFile)
                            ? json_decode(file_get_contents($mapFile), true)
                            : array();
                        if(!is_array($modelItems)) {
                            $modelItems = array();
                        }
                    }
                    $rowsByEntry = array();
                    foreach($rows as $row) {
                        $rowsByEntry[(int) $row['entry']] = $row;
                    }
                    foreach($slotEntries as $slot => $entry) {
                        if(isset($modelItems[$entry])) {
                            $invType = (int) $modelItems[$entry][0];
                            $display = (int) $modelItems[$entry][1];
                        } elseif(isset($rowsByEntry[$entry])) {
                            // Unmapped (custom or removed-in-retail)
                            // item: fall back to the old display ID,
                            // skipping non-visual types. One-hand
                            // weapons (13) and shields (14) are
                            // visual and must be included: without
                            // them an unmapped weapon never reached
                            // the viewer at all.
                            $invType = (int) $rowsByEntry[$entry]['InventoryType'];
                            $display = (int) $rowsByEntry[$entry]['displayid'];
                            if($display <= 0 || !in_array($invType, array(1, 3, 4, 5, 6, 7, 8, 9, 10, 13, 14, 15, 16, 17, 19, 20, 21, 22, 23, 24, 25, 26, 29))) {
                                continue;
                            }
                        } else {
                            continue;
                        }
                        // Normalize hand weapons by equip slot so
                        // (shields keep type 14: the viewer attaches
                        // them to a different bone than off-hand
                        // weapons).
                        // main hand and off hand never collide in
                        // the viewer's InventoryType-keyed item map.
                        if($entry == 5976) {
                            // Guild Tabard renders blank otherwise.
                            continue;
                        }
                        if($display <= 0) {
                            continue;
                        }
                        if($slot == 15 && in_array($invType, array(13, 15, 17, 21, 23, 24, 25, 26, 29))) {
                            $invType = 21;
                        } elseif($slot == 16 && in_array($invType, array(13, 15, 17, 21, 22, 23, 24, 25, 26, 29))) {
                            $invType = 22;
                        }
                        $items[] = array($invType, $display);
                    }
                }
            }
        }
        return json_encode(array(
            'race'        => (int) $this->race,
            'gender'      => $gender,
            'cls'         => (int) $this->class,
            'chrModel'    => $chrModels[$this->race][$gender == 1 ? 1 : 0],
            'skin'        => (int) $this->skin,
            'face'        => (int) $this->face,
            'hairStyle'   => (int) $this->hairStyle,
            'hairColor'   => (int) $this->hairColor,
            'facialStyle' => (int) $this->facialStyle,
            'items'       => $items,
        ));
    }

    /**
     * Returns item ID from $slot (head, neck, shoulder, etc.). Requires $this->guid!
     * @category Character class
     * @param    string $slot
     * @return   int
     **/
    public function GetCharacterEquip($slot) {
        if(!$this->guid) {
            Armory::Log()->writeError('%s : player guid not defined', __METHOD__);
            return 0;
        }
        if(!is_array($this->equipmentCache)) {
            Armory::Log()->writeError('%s : equipmentCache must have array type!', __METHOD__);
            return 0;
        }
        switch($slot) {
            case 'head':
                return $this->equipmentCache[0];
                break;
            case 'neck':
				return $this->equipmentCache[2];
				break;
			case 'shoulder':
				return $this->equipmentCache[4];
				break;
			case 'shirt':
				return $this->equipmentCache[6];
				break;
			case 'chest':
				return $this->equipmentCache[8];
				break;
			case 'wrist':
				return $this->equipmentCache[16];
				break;
			case 'legs':
				return $this->equipmentCache[12];
				break;
			case 'boots':
				return $this->equipmentCache[14];
				break;
			case 'belt':
				return $this->equipmentCache[10];
				break;
			case 'gloves':
				return $this->equipmentCache[18];
				break;
			case 'ring1':
				return $this->equipmentCache[20];
				break;
			case 'ring2':
				return $this->equipmentCache[22];
				break;
			case 'trinket1':
				return $this->equipmentCache[24];
				break;
            case 'trinket2':
				return $this->equipmentCache[26];
				break;
			case 'back':
				return $this->equipmentCache[28];
				break;
			case 'mainhand':
				return $this->equipmentCache[30];
				break;
			case 'offhand':
				return $this->equipmentCache[32];
			    break;
			case 'relic':
				return $this->equipmentCache[34];
				break;
			case 'thrown':
				return $this->equipmentCache[35];
				break;
			case 'tabard':
				return $this->equipmentCache[36];
				break;
			default:
                Armory::Log()->writeError('%s : wrong item slot: %s', __METHOD__, $slot);
				return 0;
				break;
        }
    }

    /**
     * Returns enchantment id of item contained in $slot slot. If $guid not provided, function will use $this->guid.
     * @category Character class
     * @access   public
     * @param    string $slot
     * @return   int
     **/
    public function GetCharacterEnchant($slot) {
        if(!is_array($this->equipmentCache)) {
            Armory::Log()->writeError('%s : equipmentCache must have array type!', __METHOD__);
            return 0;
        }
        switch($slot) {
            case 'head':
                return $this->equipmentCache[1];
                break;
            case 'neck':
                return $this->equipmentCache[3];
                break;
            case 'shoulder':
                return $this->equipmentCache[5];
                break;
            case 'shirt':
                return $this->equipmentCache[7];
                break;
            case 'chest':
                return $this->equipmentCache[9];
                break;
            case 'wrist':
                return $this->equipmentCache[17];
                break;
            case 'legs':
                return $this->equipmentCache[13];
                break;
            case 'boots':
                return $this->equipmentCache[15];
                break;
            case 'belt':
                return $this->equipmentCache[11];
                break;
            case 'gloves':
                return $this->equipmentCache[19];
                break;
            case 'ring1':
                return $this->equipmentCache[21];
                break;
            case 'ring2':
                return $this->equipmentCache[23];
                break;
            case 'trinket1':
                return $this->equipmentCache[25];
                break;
            case 'trinket2':
                return $this->equipmentCache[27];
                break;
            case 'back':
                return $this->equipmentCache[29];
                break;
            case 'mainhand':
            case 'stave':
                return $this->equipmentCache[31] & 0x0000FFFF;
                break;
            case 'offhand':
                return $this->equipmentCache[33] & 0x0000FFFF;
                break;
            case 'relic':
            case 'sigil':
            case 'gun':
            case 'thrown':
                return $this->equipmentCache[35];
                break;
            case 'tabard':
                return $this->equipmentCache[37];
                break;
            default:
                Armory::Log()->writeLog('%s : wrong item slot: %s', __METHOD__, $slot);
                return 0;
                break;
        }
    }

    /**
     * Returns array with TalentTab IDs for current classID ($this->class)
     * @category Characters class
     * @access   public
     * @param    int $tab_count = -1
     * @return   array
     **/
    public function GetTalentTab($tab_count = -1) {
        if(!$this->class) {
            Armory::Log()->writeError('%s : player class not defined', __METHOD__);
            return false;
        }
        $talentTabId = array(
            1  => array(161, 164, 163), // Warior
            2  => array(382, 383, 381), // Paladin
            3  => array(361, 363, 362), // Hunter
            4  => array(182, 181, 183), // Rogue
            5  => array(201, 202, 203), // Priest
            6  => array(398, 399, 400), // Death Knight
            7  => array(261, 263, 262), // Shaman
            8  => array( 81,  41,  61), // Mage
            9  => array(302, 303, 301), // Warlock
            11 => array(283, 281, 282), // Druid
        );
        if(!isset($talentTabId[$this->class])) {
            return false;
        }
        $tab_class = $talentTabId[$this->class];
        if($tab_count >= 0) {
            $values = array_values($tab_class);
            return $values[$tab_count];
        }
        return $tab_class;
    }

    /**
     * Calculates and returns array with character talent specs. !Required $this->guid and $this->class!
     * Depends on $this->m_server value (SERVER_MANGOS or SERVER_TRINITY)
     * @category Character class
     * @access   public
     * @return   array
     **/
    public function CalculateCharacterTalents() {
        if(!$this->class || !$this->guid) {
            Armory::Log()->writeError('%s : player class or guid not defined', __METHOD__);
            return false;
        }
        $talentTree = array();
        $tab_class = self::GetTalentTab();
        if(!is_array($tab_class)) {
            Armory::Log()->writeError('%s : unable to find tab_class for class %d (player: %s (GUID: %d))', __METHOD__, $this->GetClass(), $this->GetName(), $this->GetGUID());
            return false;
        }
        $character_talents = $this->db->select("SELECT * FROM `character_talent` WHERE `guid`=%d", $this->guid);
        if(!$character_talents) {
            // No talents learned yet is normal, not an error: do not log it.
            return false;
        }
        $class_talents = Armory::$aDB->select("SELECT * FROM `ARMORYDBPREFIX_talents` WHERE `TalentTab` IN (%s) ORDER BY `TalentTab`, `Row`, `Col`", $tab_class);
        if(!$class_talents) {
            Armory::Log()->writeError('%s : unable to find talents for class %d (tabs are: %d, %d, %d)', __METHOD__, $this->GetClass(), $tab_class[0], $tab_class[1], $tab_class[2]);
            return false;
        }
        $talent_build = array();
        $talent_build[0] = null;
        $talent_build[1] = null;
        $talent_points = array();
        foreach($tab_class as $tab_val) {
            $talent_points[0][$tab_val] = 0;
            $talent_points[1][$tab_val] = 0;
        }
        $num_tabs = array();
        $i = 0;
        foreach($tab_class as $tab_key => $tab_value) {
            $num_tabs[$tab_key] = $i;
            $i++;
        }
        foreach($class_talents as $class_talent) {
            $current_found = false;
            $last_spec = 0;
            foreach($character_talents as $char_talent) {
				
                switch($this->m_server) {
                    case SERVER_MANGOS:
                        if($char_talent['talent_id'] == $class_talent['TalentID']) {
                            $talent_ranks = $char_talent['current_rank']+1;
                            $talent_build[$char_talent['spec']] .= $talent_ranks; // not 0-4, is 1-5
                            $current_found = true;
                            $talent_points[$char_talent['spec']][$class_talent['TalentTab']] += $talent_ranks;
                        }
                        $last_spec = $char_talent['spec'];
                        break;
                    case SERVER_TRINITY:
                        for($k = 1; $k < 6; $k++) {
                            if($char_talent['spell'] == $class_talent['Rank_' . $k]) {
                                // specMask is a bitmask: 1 = primary spec, 2 = secondary, 3 = both.
                                for($spec = 0; $spec < 2; $spec++) {
                                    if($char_talent['specMask'] & (1 << $spec)) {
                                        $talent_build[$spec] .= $k;
                                        $talent_points[$spec][$class_talent['TalentTab']] += $k;
                                    }
                                }
                                $current_found = true;
								//print("talent_build: ".$talent_build[$char_talent['specMask']].", char_talent: ".$char_talent['specMask'].", class_talent: ".$class_talent['TalentTab'].", k: ".$k.", talent_points: ".$talent_points[$char_talent['specMask']][$class_talent['TalentTab']]."\r\n");
                            }
                        }
                        $last_spec = ($char_talent['specMask'] & 2) ? 1 : 0;
                        break;
                    default:
                        Armory::Log()->writeError('%s : unknown server type');
                        return false;
                        break;
                }
            }
            if(!$current_found) 
                $talent_build[$last_spec] = 0;
			
        }
        $talent_data = array('points' => $talent_points);
        return $talent_data;
    }

    /**
     * Returns character talent build for all specs (2 if character has dual talent specialization)
     * @category Character class
     * @access   public
     * @return   array
     **/
		 
    public function CalculateCharacterTalentBuild() {
        if(!$this->guid || !$this->class) {
            Armory::Log()->writeError('%s : player class or guid not defined', __METHOD__);
            return false;
        }
        $build_tree = array(1 => null, 2 => null);
        $tab_class = self::GetTalentTab();
        $specs_talents = array();
        $character_talents = $this->db->select("SELECT * FROM `character_talent` WHERE `guid`=%d", $this->guid);
        $talent_data = array(0 => null, 1 => null); // Talent build
        if(!$character_talents) {
            // No talents learned yet is normal, not an error: do not log it.
            return false;
        }
        foreach($character_talents as $_tal) {
            if($this->m_server == SERVER_MANGOS) {
                $specs_talents[$_tal['spec']][$_tal['talent_id']] = $_tal['current_rank']+1;
            }
            elseif($this->m_server == SERVER_TRINITY) {
                // specMask is a bitmask: 1 = primary spec, 2 = secondary, 3 = both.
                for($spec = 0; $spec < 2; $spec++) {
                    if($_tal['specMask'] & (1 << $spec)) {
                        $specs_talents[$spec][$_tal['spell']] = true;
                    }
                }
            }
        }
        if($this->m_server == SERVER_TRINITY) {
            for($i = 0; $i < 3; $i++) {
                $current_tab = Armory::$aDB->select("SELECT * FROM `ARMORYDBPREFIX_talents` WHERE `TalentTab`=%d ORDER BY `TalentTab`, `Row`, `Col`", $tab_class[$i]);
                if(!$current_tab) {
                    continue;
                }
                 foreach($current_tab as $tab) {
                    for($j = 0; $j < 2; $j++) {
                        if(isset($specs_talents[$j][$tab['Rank_5']])) {
                            $talent_data[$j] .= 5;
                        }
                        elseif(isset($specs_talents[$j][$tab['Rank_4']])) {
                            $talent_data[$j] .= 4;
                        }
                        elseif(isset($specs_talents[$j][$tab['Rank_3']])) {
                            $talent_data[$j] .= 3;
                        }
                        elseif(isset($specs_talents[$j][$tab['Rank_2']])) {
                            $talent_data[$j] .= 2;
                        }
                        elseif(isset($specs_talents[$j][$tab['Rank_1']])) {
                            $talent_data[$j] .= 1;
                        }
                        else {
                            $talent_data[$j] .= 0;
                        }
                    }
                }			
            }
			//WORKAROUND TO TRANSLATE ALL ARRAY TO PREVIOUS ARRAY
        }
        elseif($this->m_server == SERVER_MANGOS) {
            for($i = 0; $i < 3; $i++) {
                if(!isset($tab_class[$i])) {
                    continue;
                }
                $current_tab = Armory::$aDB->select("SELECT `TalentID`, `TalentTab`, `Row`, `Col` FROM `ARMORYDBPREFIX_talents` WHERE `TalentTab`=%d ORDER BY `TalentTab`, `Row`, `Col`", $tab_class[$i]);
                if(!$current_tab) {
                    continue;
                }
                foreach($current_tab as $tab) {
                    for($j = 0; $j < 2; $j++) {
                        if(isset($specs_talents[$j][$tab['TalentID']])) {
                            $talent_data[$j] .= $specs_talents[$j][$tab['TalentID']];
                        }
                        else {
                            $talent_data[$j] .= 0;
                        }
                    }
                }
            }
        }
        return $talent_data;
    }

    /**
     * Returns array with glyph data for all specs
     * @category Character class
     * @access   public
     * @param    int $spec = -1
     * @return   array
     **/
    public function GetCharacterGlyphs($spec = -1) {
        if(!$this->guid) {
            Armory::Log()->writeError('%s : player guid not defined', __METHOD__);
            return false;
        }
        switch($this->m_server) {
            case SERVER_MANGOS:
                if($spec >= 0) {
                    $glyphs_data = $this->db->select("SELECT * FROM `character_glyphs` WHERE `guid`=%d AND `talentGroup`=%d ORDER BY `slot`", $this->guid, $spec);
                }
                else {
                    $glyphs_data = $this->db->select("SELECT * FROM `character_glyphs` WHERE `guid`=%d ORDER BY `talentGroup`, `slot`", $this->guid);
                }
                break;
            case SERVER_TRINITY:
                if($spec >= 0) {
                    $glyphs_data = $this->db->select("SELECT * FROM `character_glyphs` WHERE `guid`=%d AND `talentGroup`=%d", $this->guid, $spec);
                }
                else {
                    $glyphs_data = $this->db->select("SELECT * FROM `character_glyphs` WHERE `guid`=%d ORDER BY `talentGroup`", $this->guid);
                }
                break;
        }
        if(!$glyphs_data) {
            return false;
        }
        $data = array(0 => array(), 1 => array());
        $i = 0;
        foreach($glyphs_data as $glyph) {
            switch($this->m_server) {
                case SERVER_MANGOS:
                    if(in_array(Armory::GetLocale(), array('ru_ru', 'en_gb', 'zh_cn'))) {
                        $current_glyph = Armory::$aDB->selectRow("SELECT `name_%s` AS `name`, `description_%s` AS `effect`, `type` FROM `ARMORYDBPREFIX_glyphproperties` WHERE `id`=%d", Armory::GetLocale(), Armory::GetLocale(), $glyph['glyph']);
                    }
                    else {
                        $current_glyph = Armory::$aDB->selectRow("SELECT `name_en_gb` AS `name`, `description_en_gb` AS `effect`, `type` FROM `ARMORYDBPREFIX_glyphproperties` WHERE `id`=%d", $glyph['glyph']);
                    }
                    $data[$glyph['talentGroup']][$i] = array(
                        'effect' => str_replace('"', '&quot;', $current_glyph['effect']),
                        'id'     => $glyph['glyph'],
                        'name'   => str_replace('"', '&quot;', $current_glyph['name'])
                    );
                    if($current_glyph['type'] == 0) {
                        $data[$glyph['talentGroup']][$i]['type'] = 'major';
                    }
                    else {
                        $data[$glyph['talentGroup']][$i]['type'] = 'minor';
                    }
                    $i++;
                    break;
                case SERVER_TRINITY:
                    for($j = 1; $j < 7; $j++) {
                        $current_glyph = Armory::$aDB->selectRow("SELECT `name_%s` AS `name`, `description_%s` AS `effect`, `type` FROM `ARMORYDBPREFIX_glyphproperties` WHERE `id`=%d", Armory::GetLocale(), Armory::GetLocale(), $glyph['glyph' . $j]);
                        if(!$current_glyph) {
                            continue;
                        }
                        $data[$glyph['talentGroup']][$i] = array(
                            'effect' => str_replace('"', '&quot;', $current_glyph['effect']),
                            'id'     => $glyph['glyph' . $j],
                            'name'   => str_replace('"', '&quot;', $current_glyph['name'])
                        );
                        if($current_glyph['type'] == 0) {
                            $data[$glyph['talentGroup']][$i]['type'] = 'major';
                        }
                        else {
                            $data[$glyph['talentGroup']][$i]['type'] = 'minor';
                        }
                        $i++;
                    }
                    break;
            }
        }
        return $data;
    }

    /**
     * Returns talent tree name for selected class
     * @category Character class
     * @access   public
     * @param    int $spec
     * @return   string
     **/
    public function ReturnTalentTreesNames($spec) {
        if(!$this->class) {
            Armory::Log()->writeError('%s : class not provided', __METHOD__);
            return false;
        }
		return Armory::$aDB->selectCell("SELECT `name_%s` FROM `ARMORYDBPREFIX_talent_icons` WHERE `class`=%d AND `spec`=%d", Armory::GetLocale(), $this->class, $spec);
	}

    /**
     * Returns icon name for selected class & talent tree
     * @category Character class
     * @access   public
     * @param    int $tree
     * @return   string
     * @todo     Move this function to Utils class
     **/
    public function ReturnTalentTreeIcon($tree) {
        if(!$this->class) {
            Armory::Log()->writeError('%s : class not provided', __METHOD__);
            return false;
        }
        return Armory::$aDB->selectCell("SELECT `icon` FROM `ARMORYDBPREFIX_talent_icons` WHERE `class`=%d AND `spec`=%d LIMIT 1", $this->class, $tree);
    }

    /**
     * Returns array with character professions (name, icon & current skill value)
     * @category Character class
     * @access   public
     * @return   array
     **/
    public function GetCharacterProfessions() {
        $skills_professions = array(164, 165, 171, 182, 186, 197, 202, 333, 393, 755, 773);
        $professions = $this->db->select("SELECT * FROM `character_skills` WHERE `skill` IN (%s) AND `guid`=%d LIMIT 2", $skills_professions, $this->guid);
        if(!$professions) {
            return false;
        }
        $p = array();
        $i = 0;
        foreach($professions as $prof) {
            $p[$i] = Armory::$aDB->selectRow("SELECT `id`, `name_%s` AS `name`, `icon` FROM `ARMORYDBPREFIX_professions` WHERE `id`=%d LIMIT 1", Armory::GetLocale(), $prof['skill']);
            $p[$i]['value'] = $prof['value'];
            $p[$i]['key'] = str_replace('-sm', '', (isset($p[$i]['icon'])) ? $p[$i]['icon'] : '' );
            $p[$i]['max'] = 450;
            unset($p[$i]['icon']);
            $i++;
        }
        return $p;
    }

    /**
     * Returns array with character reputation (faction name, description, value)
     * @category Character class
     * @access   public
     * @todo     Make parent sections
     * @return   array
     **/
    public function GetCharacterReputation() {
        if(!$this->guid) {
            return false;
        }
        /*
        // Default categories
        $categories = array(
            // World of Warcraft (Classic)
            1118 => array(
                // Horde
                67 => array(
                    'order' => 1,
                    'side'  => 1
                ),
                // Horde Forces
                892 => array(
                    'order' => 2,
                    'side'  => 1
                ),
                // Alliance
                469 => array(
                    'order' => 1,
                    'side'  => 2
                ),
                // Alliance Forces
                891 => array(
                    'order' => 2,
                    'side'  => 2
                ),
                // Steamwheedle Cartel
                169 => array(
                    'order' => 3,
                    'side'  => -1
                )
            ),
            // The Burning Crusade
            980 => array(
                // Shattrath
                936 => array(
                    'order' => 1,
                    'side'  => -1
                )
            ),
            // Wrath of the Lich King
            1097 => array(
                // Sholazar Basin
                1117 => array(
                    'order' => 1,
                    'side'  => -1
                ),
                // Horde Expedition
                1052 => array(
                    'order' => 2,
                    'side'  => 1
                ),
                // Alliance Vanguard
                1037 => array(
                    'order' => 2,
                    'side'  => 2
                ),
            ),
            // Other
            0 => array(
                // Wintersaber trainers
                589 => array(
                    'order' => 1,
                    'side'  => 2
                ),
                // Syndicat
                70 => array(
                    'order' => 2,
                    'side'  => -1
                )
            )
        );
        */
        $repData = $this->db->select("SELECT `faction`, `standing`, `flags` FROM `character_reputation` WHERE `guid`=%d", $this->guid);
        if(!$repData) {
            return false;
        }
        $i = 0;
        foreach($repData as $faction) {
            if(!($faction['flags']&FACTION_FLAG_VISIBLE) || $faction['flags'] & (FACTION_FLAG_HIDDEN | FACTION_FLAG_INVISIBLE_FORCED)) {
                continue;
            }
            $factionReputation[$i] = Armory::$aDB->selectRow("SELECT `id`, `category`, `name_%s` AS `name`, `key` FROM `ARMORYDBPREFIX_faction` WHERE `id`=%d", Armory::GetLocale(), $faction['faction']);
            if($faction['standing'] > 42999) {
                $factionReputation[$i]['reputation'] = 42999;
            }
            else {
                $factionReputation[$i]['reputation'] = $faction['standing'];
            }
            $i++;
        }
        return $factionReputation;
    }

    private function GetFactionCategories($faction) {
        $path = array();
        $in_process = true;
        $id = $faction;
        while($in_process) {
            $id = Armory::$aDB->selectCell("SELECT `category` FROM `ARMORYDBPREFIX_faction` WHERE `id` = %d", $id);
            if($id > 0) {
                $path[] = $id;
            }
            else {
                $in_process = false;
            }
        }
        return $path;
    }

    /**
     * Returns value of $fieldNum field. Requires $this->guid or int $guid as second parameter!
     * @category Characters class
     * @access   public
     * @param    int $fieldNum
     * @param    int $guid = null
     * @return   int
     **/
    public function GetDataField($fieldNum, $guid = null) {
        if($guid == null && $this->guid > 0) {
            $guid = $this->guid;
        }
        if(!$guid) {
            Armory::Log()->writeError('%s : guid not provided', __METHOD__);
            return false;
        }
        return (isset($this->char_data[$fieldNum])) ? $this->char_data[$fieldNum] : 0;
    }

    /**
     * Returns current health value
     * @category Character class
     * @access   public
     * @return   int
     **/
    public function GetMaxHealth() {
        return $this->health;
    }

    /**
     * Returns current mana value
     * @category Character class
     * @access   public
     * @return   int
     **/
    public function GetMaxMana() {
        return $this->power1;
    }

    /**
     * Returns current rage value
     * @category Character class
     * @access   public
     * @return   int
     **/
    public function GetMaxRage() {
        return 100;
    }

    /**
     * Returns current energy (for Rogues) or Runic power (for Death Knight) value
     * @category Character class
     * @access   public
     * @return   int
     **/
    public function GetMaxEnergy() {
        $maxPower = 100;
        if($this->class == CLASS_DK) {
            // Check for 50147, 49455 spells (Runic power mastery) in current talent spec
            $tRank = $this->HasTalent(2020);
            if($tRank === 0) {
                // Runic power mastery (Rank 1)
                $maxPower = 115;
            }
            elseif($tRank == 1) {
                // Runic power mastery (Rank 2)
                $maxPower = 130;
            }
        }
        elseif($this->class == CLASS_ROGUE) {
            // Check for 14983 spell (Vigor) in current talent spec
            $tRank = $this->HasTalent(382);
            if($tRank) {
                $maxPower = 110;
            }
            // Also, check for Glyph of Vigor (id 408)
            switch($this->m_server) {
                case SERVER_MANGOS:
                    $isGlyphed = $this->db->selectCell("SELECT 1 FROM `character_glyphs` WHERE `guid`=%d AND `glyph`=408 AND `spec`=%d", $this->guid, $this->activeTalentGroup);
                    if($isGlyphed) {
                        $maxPower = 120;
                    }
                    break;
                case SERVER_TRINITY:
                    $isGlyphed = $this->db->selectCell("SELECT 1 FROM `character_glyphs` WHERE `guid`=%d AND (`glyph1`=408 OR `glyph2`=408 OR `glyph3`=408 OR `glyph4`=408 OR `glyph5`=408 OR `glyph6`=408) AND `talentGroup`=%d", $this->guid, $this->activeTalentGroup);
                    if($isGlyphed) {
                        $maxPower = 120;
                    }
                    break;
                default:
                    break;
            }
        }
        return $maxPower;
    }

    /**
     * Assigns $this->rating variable (or returns it if it was already assigned)
     * @category Character class
     * @access   public
     * @return   array
     **/
    public function SetRating() {
        if(is_array($this->rating)) {
            return $this->rating;
        }
        else {
            $this->rating = Utils::GetRating($this->level);
            return $this->rating;
        }
    }

    /**
     * Calls internal function to calculate character stat
     * @category Character class
     * @access   public
     * @param    string $stat_string
     * @param    int $type
     * @return   int
     **/
    /**
     * Resistance values from the character data fields, in the order
     * the sheet expects them.
     * @return array
     */
    public function GetCharacterResistances() {
        return array(
            'holy'   => (int) $this->GetDataField(UNIT_FIELD_RESISTANCES + 1),
            'fire'   => (int) $this->GetDataField(UNIT_FIELD_RESISTANCES + 2),
            'nature' => (int) $this->GetDataField(UNIT_FIELD_RESISTANCES + 3),
            'frost'  => (int) $this->GetDataField(UNIT_FIELD_RESISTANCES + 4),
            'shadow' => (int) $this->GetDataField(UNIT_FIELD_RESISTANCES + 5),
            'arcane' => (int) $this->GetDataField(UNIT_FIELD_RESISTANCES + 6)
        );
    }

    public function GetCharacterStat($stat_string, $type = false) {
        switch($stat_string) {
            case 'strength':
                return $this->GetCharacterStrength();
                break;
            case 'agility':
                return $this->GetCharacterAgility();
                break;
            case 'stamina':
                return $this->GetCharacterStamina();
                break;
            case 'intellect':
                return $this->GetCharacterIntellect();
                break;
            case 'spirit':
                return $this->GetCharacterSpirit();
                break;
            case 'armor':
                return $this->GetCharacterArmor();
                break;
            case 'mainHandDamage':
                return $this->GetCharacterMainHandMeleeDamage();
                break;
            case 'offHandDamage':
                return $this->GetCharacterOffHandMeleeDamage();
                break;
            case 'mainHandSpeed':
                return $this->GetCharacterMainHandMeleeHaste();
                break;
            case 'offHandSpeed':
                return $this->GetCharacterOffHandMeleeHaste();
                break;
            case 'power':
                if($type === false) {
                    return $this->GetCharacterAttackPower();
                }
                elseif($type == 1) {
                    return $this->GetCharacterRangedAttackPower();
                }
                break;
            case 'hitRating':
                if(!$type) {
                    return $this->GetCharacterMeleeHitRating();
                }
                elseif($type == 1) {
                    return $this->GetCharacterRangedHitRating();
                }
                elseif($type == 2) {
                    return $this->GetCharacterSpellHitRating();
                }
                break;
            case 'critChance':
                if(!$type) {
                    return $this->GetCharacterMeleeCritChance();
                }
                elseif($type == 1) {
                    return $this->GetCharacterRangedCritChance();
                }
                elseif($type == 2) {
                    return $this->GetCharacterSpellCritChance();
                }
                break;
            case 'expertise':
                return $this->GetCharacterMainHandMeleeSkill();
                break;
            case 'damage':
                return $this->GetCharacterRangedDamage();
                break;
            case 'speed':
                return $this->GetCharacterRangedHaste();
                break;
            case 'weaponSkill':
                return $this->GetCharacterRangedWeaponSkill();
                break;
            case 'bonusDamage':
                return $this->GetCharacterSpellBonusDamage();
                break;
            case 'bonusHealing':
                return $this->GetCharacterSpellBonusHeal();
                break;
            case 'hasteRating':
                return $this->GetCharacterSpellHaste();
                break;
            case 'penetration':
                return $this->GetCharacterSpellPenetration();
                break;
            case 'manaRegen':
                return $this->GetCharacterSpellManaRegen();
                break;
            case 'defense':
                return $this->GetCharacterDefense();
                break;
            case 'dodge':
                return $this->GetCharacterDodge();
                break;
            case 'parry':
                return $this->GetCharacterParry();
                break;
            case 'block':
                return $this->GetCharacterBlock();
                break;
            case 'resilience':
                return $this->GetCharacterResilence();
                break;
            default:
                return false;
                break;
        }
    }

    /**
     * Returns array with Strength value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterStrength() {
        $tmp_stats = array();
        $tmp_stats['bonus_strenght'] = Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_POSSTAT0), 0);
        $tmp_stats['negative_strenght'] = Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_NEGSTAT0), 0);
        $tmp_stats['effective'] = $this->GetDataField(UNIT_FIELD_STAT0);
        $tmp_stats['attack'] = Utils::GetAttackPowerForStat(STAT_STRENGTH, $tmp_stats['effective'], $this->class);
        $tmp_stats['base'] = $tmp_stats['effective']-$tmp_stats['bonus_strenght'] - $tmp_stats['negative_strenght'];
        if(in_array($this->class, array(CLASS_WARRIOR, CLASS_PALADIN, CLASS_SHAMAN))) {
            $tmp_stats['block'] = max(0, $tmp_stats['effective'] * BLOCK_PER_STRENGTH - 10);
        }
        else {
            $tmp_stats['block'] = -1;
        }
        $player_stats = array(
            'attack'    => $tmp_stats['attack'],
            'base'      => $tmp_stats['base'],
            'block'     => $tmp_stats['block'],
            'effective' => $tmp_stats['effective']
        );
        unset($tmp_stats);
        return $player_stats;
    }

    /**
     * Returns array with Agility value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterAgility() {
        $tmp_stats    = array();
        $rating       = $this->SetRating();
        $tmp_stats['effective'] = $this->GetDataField(UNIT_FIELD_STAT1);
        $tmp_stats['bonus_agility'] = Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_POSSTAT1), 0);
        $tmp_stats['negative_agility'] = Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_NEGSTAT1), 0);
        $tmp_stats['base'] = $tmp_stats['effective'] - $tmp_stats['bonus_agility'] - $tmp_stats['negative_agility'];
        $tmp_stats['critHitPercent'] = floor(Utils::GetCritChanceFromAgility($rating, $this->class, $tmp_stats['effective']));
        $tmp_stats['attack'] = Utils::GetAttackPowerForStat(STAT_AGILITY, $tmp_stats['effective'], $this->class);
        $tmp_stats['armor'] = $tmp_stats['effective'] * ARMOR_PER_AGILITY;
        if($tmp_stats['attack'] == 0) {
            $tmp_stats['attack'] = -1;
        }
        $player_stats = array(
            'armor'          => $tmp_stats['armor'],
            'attack'         => $tmp_stats['attack'],
            'base'           => $tmp_stats['base'],
            'critHitPercent' => $tmp_stats['critHitPercent'],
            'effective'      => $tmp_stats['effective']
        );
        unset($rating, $tmp_stats);
        return $player_stats;
    }

    /**
     * Returns array with Stamina value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterStamina() {
        $tmp_stats = array();
        $tmp_stats['effective'] = $this->GetDataField(UNIT_FIELD_STAT2);
        $tmp_stats['bonus_stamina'] = Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_POSSTAT2), 0);
        $tmp_stats['negative_stamina'] = Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_NEGSTAT2), 0);
        $tmp_stats['base'] = $tmp_stats['effective'] - $tmp_stats['bonus_stamina'] - $tmp_stats['negative_stamina'];
        $tmp_stats['base_stamina'] = min(20, $tmp_stats['effective']);
        $tmp_stats['more_stamina'] = $tmp_stats['effective'] - $tmp_stats['base_stamina'];
        $tmp_stats['health'] = $tmp_stats['base_stamina'] + ($tmp_stats['more_stamina'] * HEALTH_PER_STAMINA);
        $tmp_stats['petBonus'] = Utils::ComputePetBonus(2, $tmp_stats['effective'], $this->class);
        if($tmp_stats['petBonus'] == 0) {
            $tmp_stats['petBonus'] = -1;
        }
        $player_stats = array(
            'base'      => $tmp_stats['base'],
            'effective' => $tmp_stats['effective'],
            'health'    => $tmp_stats['health'],
            'petBonus'  => $tmp_stats['petBonus']
        );
        unset($tmp_stats);
        return $player_stats;
    }

    /**
     * Returns array with Intellect value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterIntellect() {
        $tmp_stats = array();
        $rating    = $this->SetRating();
        $tmp_stats['effective'] =$this->GetDataField(UNIT_FIELD_STAT3);
        $tmp_stats['bonus_intellect'] = Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_POSSTAT3), 0);
        $tmp_stats['negative_intellect'] = Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_NEGSTAT3), 0);
        $tmp_stats['base'] = $tmp_stats['effective']-$tmp_stats['bonus_intellect']-$tmp_stats['negative_intellect'];
        if($this->IsManaUser()) {
            $tmp_stats['base_intellect'] = min(20, $tmp_stats['effective']);
            $tmp_stats['more_intellect'] = $tmp_stats['effective'] - $tmp_stats['base_intellect'];
            $tmp_stats['mana'] = $tmp_stats['base_intellect'] + $tmp_stats['more_intellect'] * MANA_PER_INTELLECT;
            $tmp_stats['critHitPercent'] = round(Utils::GetSpellCritChanceFromIntellect($rating, $this->class, $tmp_stats['effective']), 2);
        }
        else {
            $tmp_stats['base_intellect'] = -1;
            $tmp_stats['more_intellect'] = -1;
            $tmp_stats['mana'] = -1;
            $tmp_stats['critHitPercent'] = -1;
        }
        $tmp_stats['petBonus'] = Utils::ComputePetBonus(7, $tmp_stats['effective'], $this->class);
        if($tmp_stats['petBonus'] == 0) {
            $tmp_stats['petBonus'] = -1;
        }
        $player_stats = array(
            'base' => $tmp_stats['base'],
            'critHitPercent' => $tmp_stats['critHitPercent'],
            'effective'      => $tmp_stats['effective'],
            'mana'           => $tmp_stats['mana'],
            'petBonus'       => $tmp_stats['petBonus']
        );
        unset($rating, $tmp_stats);
        return $player_stats;
    }

    /**
     * Returns array with Spirit value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterSpirit() {
        $tmp_stats = array();
        $rating    = $this->SetRating();
        $tmp_stats['effective'] =$this->GetDataField(UNIT_FIELD_STAT4);
        $tmp_stats['bonus_spirit'] = Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_POSSTAT4), 0);
        $tmp_stats['negative_spirit'] = Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_NEGSTAT4), 0);
        $tmp_stats['base'] = $tmp_stats['effective']-$tmp_stats['bonus_spirit']-$tmp_stats['negative_spirit'];
        $baseRatio = array(0, 0.625, 0.2631, 0.2, 0.3571, 0.1923, 0.625, 0.1724, 0.1212, 0.1282, 1, 0.1389);
        $tmp_stats['base_spirit'] = $tmp_stats['effective'];
        if($tmp_stats['base_spirit'] > 50) {
            $tmp_stats['base_spirit'] = 50;
        }
        $tmp_stats['more_spirit'] = $tmp_stats['effective'] - $tmp_stats['base_spirit'];
        $tmp_stats['healthRegen'] = floor($tmp_stats['base_spirit'] * $baseRatio[$this->class] + $tmp_stats['more_spirit'] * Utils::GetHRCoefficient($rating, $this->class));

        if($this->IsManaUser()) {
            $intellect_tmp = $this->GetCharacterIntellect();
            $tmp_stats['manaRegen'] = sqrt($intellect_tmp['effective']) * $tmp_stats['effective'] * Utils::GetMRCoefficient($rating, $this->class);
            $tmp_stats['manaRegen'] = floor($tmp_stats['manaRegen'] * 5);
        }
        else {
            $tmp_stats['manaRegen'] = -1;
        }
        $player_stats = array(
            'base'        => $tmp_stats['base'],
            'effective'   => $tmp_stats['effective'],
            'healthRegen' => $tmp_stats['healthRegen'],
            'manaRegen'   => $tmp_stats['manaRegen']
        );
        unset($rating, $tmp_stats);
        return $player_stats;
    }

    /**
     * Returns array with Armor value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterArmor() {
        $tmp_stats = array();
        $levelModifier = 0;
        $tmp_stats['effective'] = $this->GetDataField(UNIT_FIELD_RESISTANCES);
        $tmp_stats['bonus_armor'] = Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_RESISTANCEBUFFMODSPOSITIVE), 0);
        $tmp_stats['negative_armor'] = Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_RESISTANCEBUFFMODSNEGATIVE), 0);
        $tmp_stats['base'] = $tmp_stats['effective']-$tmp_stats['bonus_armor']-$tmp_stats['negative_armor'];
        if($this->level > 59 ) {
            $levelModifier = $this->level + (4.5 * ($this->level-59));
        }
        $tmp_stats['reductionPercent'] = 0.1*$tmp_stats['effective']/(8.5*$levelModifier + 40);
    	$tmp_stats['reductionPercent'] = round($tmp_stats['reductionPercent']/(1+$tmp_stats['reductionPercent'])*100, 2);
    	if($tmp_stats['reductionPercent'] > 75) {
    	   $tmp_stats['reductionPercent'] = 75;
    	}
    	if($tmp_stats['reductionPercent'] <  0) {
    	   $tmp_stats['reductionPercent'] = 0;
    	}
        $tmp_stats['petBonus'] = Utils::ComputePetBonus(4, $tmp_stats['effective'], $this->class);
        if($tmp_stats['petBonus'] == 0) {
            $tmp_stats['petBonus'] = '-1';
        }
        $player_stats = array(
            'base'      => $tmp_stats['base'],
            'effective' => $tmp_stats['effective'],
            'percent'   => $tmp_stats['reductionPercent'],
            'petBonus'  => $tmp_stats['petBonus']
        );
        unset($tmp_stats);
        return $player_stats;
    }

    /**
     * Returns array with Expertise (MH melee) value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterMainHandMeleeSkill() {
        $tmp_stats = array();
        $rating    = $this->SetRating();
        $tmp_stats['melee_skill_id'] = Utils::GetSkillIDFromItemID($this->GetCharacterEquip('mainhand'));
        $tmp_stats['melee_skill'] = Utils::GetSkillInfo($tmp_stats['melee_skill_id'], is_array($this->char_data) ? $this->char_data : array());
        // Expertise points, like the in-game sheet: expertise rating
        // converted at the level's rating-per-point coefficient.
        $tmp_stats['rating'] = $this->GetDataField(PLAYER_FIELD_COMBAT_RATING_1+CR_EXPERTISE);
        $tmp_stats['additional'] = floor($tmp_stats['rating']/Utils::GetRatingCoefficient($rating, 24));
        $tmp_stats['value'] = $tmp_stats['additional'];
        $player_stats = array(
            'value'      => $tmp_stats['value'],
            'rating'     => $tmp_stats['rating'],
            'additional' => $tmp_stats['additional'],
            'percent'    => number_format($tmp_stats['value'] * 0.25, 2)
        );
        unset($tmp_stats, $rating);
        return $player_stats;
    }

    /**
     * Returns array with Expertise (OH melee) value
     * @category Character class
     * @access   private
     * @return   array
     * @todo     correctly handle this stat
     **/
    private function GetCharacterOffHandMeleeSkill() {
        return array('value' => null, 'rating' => null);
    }

    /**
     * Returns array with Main hand melee damage value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterMainHandMeleeDamage() {
        $tmp_stats = array();
        $tmp_stats['min'] = floor(Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_MINDAMAGE), 2));
        $tmp_stats['max'] = ceil(Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_MAXDAMAGE), 2));
        $tmp_stats['speed'] = round(Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_BASEATTACKTIME), 2) / 1000, 2);
        $tmp_stats['melee_dmg'] = ($tmp_stats['min'] + $tmp_stats['max']) * 0.5;
        if($tmp_stats['speed'] < 0.1) {
            $tmp_stats['speed'] = 0;
        }
        $tmp_stats['dps'] = ($tmp_stats['melee_dmg'] > 0 && $tmp_stats['speed'] > 0) ? round(($tmp_stats['melee_dmg'] / $tmp_stats['speed']), 1) : 0;
        $player_stats = array(
            'dps'     => $tmp_stats['dps'],
            'max'     => $tmp_stats['max'],
            'min'     => $tmp_stats['min'],
            'percent' => 0,
            'speed'   => $tmp_stats['speed']
        );
        unset($tmp_stats);
        return $player_stats;
    }

    /**
     * Returns array with Off hand melee damage value
     * @category Character class
     * @access   private
     * @return   array
     * @todo     correctly handle this stat
     **/
    private function GetCharacterOffHandMeleeDamage() {
        $tmp_stats = array();
        $tmp_stats['min'] = floor(Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_MINOFFHANDDAMAGE), 2));
        $tmp_stats['max'] = ceil(Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_MAXOFFHANDDAMAGE), 2));
        $tmp_stats['speed'] = round(Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_BASEATTACKTIME + 1), 2) / 1000, 2);
        $tmp_stats['melee_dmg'] = ($tmp_stats['min'] + $tmp_stats['max']) * 0.5;
        if($tmp_stats['speed'] < 0.1) {
            $tmp_stats['speed'] = $tmp_stats['melee_dmg'] > 0 ? 0.1 : 0;
        }
        $tmp_stats['dps'] = ($tmp_stats['melee_dmg'] > 0 && $tmp_stats['speed'] > 0) ? round(($tmp_stats['melee_dmg'] / $tmp_stats['speed']), 1) : '0.0';
        $player_stats = array(
            'dps'     => $tmp_stats['dps'],
            'max'     => $tmp_stats['max'],
            'min'     => $tmp_stats['min'],
            'percent' => 0,
            'speed'   => $tmp_stats['speed']
        );
        unset($tmp_stats);
        return $player_stats;
    }

    /**
     * Returns array with Main hand melee haste value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterMainHandMeleeHaste() {
        $tmp_stats = array();
        $rating    = $this->SetRating();
        $tmp_stats['value'] = round(Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_BASEATTACKTIME), 2)/1000, 2);
        $tmp_stats['hasteRating'] = $this->GetDataField(PLAYER_FIELD_COMBAT_RATING_1 + 17);
        $tmp_stats['hastePercent'] = round($tmp_stats['hasteRating'] / Utils::GetRatingCoefficient($rating, 19), 2);
        unset($rating);
        return $tmp_stats;
    }

    /**
     * Returns array with Off hand melee haste value
     * @category Character class
     * @access   private
     * @return   array
     * @todo     correctly handle this stat
     **/
    private function GetCharacterOffHandMeleeHaste() {
        $tmp_stats = array();
        $rating    = $this->SetRating();
        $tmp_stats['value'] = round(Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_BASEATTACKTIME + 1), 2) / 1000, 2);
        $tmp_stats['hasteRating'] = $this->GetDataField(PLAYER_FIELD_COMBAT_RATING_1 + 17);
        $tmp_stats['hastePercent'] = round($tmp_stats['hasteRating'] / Utils::GetRatingCoefficient($rating, 19), 2);
        unset($rating);
        return $tmp_stats;
    }

    /**
     * Returns array with Attack power value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterAttackPower() {
        $tmp_stats = array();
        $tmp_stats['multipler_melee_ap'] = Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_ATTACK_POWER_MULTIPLIER), 8);
        if($tmp_stats['multipler_melee_ap'] < 0) {
            $tmp_stats['multipler_melee_ap'] = 0;
        }
        else {
            $tmp_stats['multipler_melee_ap']+=1;
        }
        $tmp_stats['base'] = $this->GetDataField(UNIT_FIELD_ATTACK_POWER) * $tmp_stats['multipler_melee_ap'];
        $tmp_stats['bonus_melee_ap'] = $this->GetDataField(UNIT_FIELD_ATTACK_POWER_MODS) * $tmp_stats['multipler_melee_ap'];
        $tmp_stats['effective'] = $tmp_stats['base'] + $tmp_stats['bonus_melee_ap'];
        $tmp_stats['increasedDps'] = floor(max($tmp_stats['effective'], 0) / 14);
        $player_stats = array(
            'base'         => round($tmp_stats['base']),
            'effective'    => round($tmp_stats['effective']),
            'increasedDps' => round($tmp_stats['increasedDps'])
        );
        unset($tmp_stats);
        return $player_stats;
    }

    /**
     * Returns array with Hit rating (melee) value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterMeleeHitRating() {
        $player_stats = array();
        $rating       = $this->SetRating();
        $player_stats['value'] = $this->GetDataField(PLAYER_FIELD_COMBAT_RATING_1+5);
        $player_stats['increasedHitPercent'] = floor($player_stats['value'] / Utils::GetRatingCoefficient($rating, 6));
        $player_stats['armorPenetration'] = $this->GetDataField(PLAYER_FIELD_MOD_TARGET_PHYSICAL_RESISTANCE);
        $player_stats['reducedArmorPercent'] = '0.00';
        unset($rating);
        return $player_stats;
    }

    /**
     * Returns array with Melee crit value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterMeleeCritChance() {
        $rating = $this->SetRating();
        $player_stats = array();
        $player_stats['percent'] = Utils::GetFloatValue($this->GetDataField(PLAYER_CRIT_PERCENTAGE), 2);
        $player_stats['rating'] = $this->GetDataField(PLAYER_FIELD_COMBAT_RATING_1+8);
        $player_stats['plusPercent'] = floor($player_stats['rating'] / Utils::GetRatingCoefficient($rating, 9));
        unset($rating);
        return $player_stats;
    }

    /**
     * Returns array with Ranged Expertise value
     * @category Character class
     * @access   private
     * @return   array
     * @todo     correctly handle this stat
     **/
    private function GetCharacterRangedWeaponSkill() {
        return array('value' => -1, 'rating' => -1);
    }

    /**
     * Returns array with Ranged weapon damage value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterRangedDamage() {
        $tmp_stats     = array();
        // Show the ranged weapon whenever damage/speed fields are
        // present, even if the visible-item entry is missing or does
        // not map to a weapon skill (wands, relics, custom items).
        $tmp_stats['min'] =  floor(Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_MINRANGEDDAMAGE), 2));
        $tmp_stats['max'] =  ceil(Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_MAXRANGEDDAMAGE), 2));
        $tmp_stats['speed'] = round( Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_RANGEDATTACKTIME), 2)/1000, 2);
        $tmp_stats['ranged_dps'] = ($tmp_stats['min'] + $tmp_stats['max']) * 0.5;
        if($tmp_stats['speed'] < 0.1) {
            $tmp_stats['speed'] = 0;
        }
        $tmp_stats['dps'] = ($tmp_stats['ranged_dps'] > 0 && $tmp_stats['speed'] > 0) ? round(($tmp_stats['ranged_dps'] / $tmp_stats['speed'])) : 0;
        $player_stats = array(
            'speed'   => $tmp_stats['speed'],
            'min'     => $tmp_stats['min'],
            'max'     => $tmp_stats['max'],
            'dps'     => $tmp_stats['dps'],
            'percent' => '0.00'
        );
        unset($tmp_stats);
        return $player_stats;
    }

    /**
     * Returns array with Ranged weapon haste value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterRangedHaste() {
        $player_stats  = array();
        $rating        = $this->SetRating();
        $player_stats['value'] = round(Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_RANGEDATTACKTIME),2)/1000, 2);
        if($player_stats['value'] > 0) {
            $player_stats['hasteRating'] = round($this->GetDataField(PLAYER_FIELD_COMBAT_RATING_1+18));
            $player_stats['hastePercent'] = round($player_stats['hasteRating']/ Utils::GetRatingCoefficient($rating, 19), 2);
        }
        else {
            $player_stats['hasteRating'] = 0;
            $player_stats['hastePercent'] = 0;
        }
        unset($rating);
        return $player_stats;
    }

    /**
     * Returns array with Ranged Attack Power value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterRangedAttackPower() {
        $player_stats = array();
        $multipler =  Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_RANGED_ATTACK_POWER_MULTIPLIER), 8);
        if($multipler < 0) {
            $multipler = 0;
        }
        else {
            $multipler += 1;
        }
        $effectiveStat = $this->GetDataField(UNIT_FIELD_RANGED_ATTACK_POWER) * $multipler;
        $buff = $this->GetDataField(UNIT_FIELD_RANGED_ATTACK_POWER_MODS) * $multipler;
        $multiple =  Utils::GetFloatValue($this->GetDataField(UNIT_FIELD_RANGED_ATTACK_POWER_MULTIPLIER), 2);
        $posBuff = 0;
        $negBuff = 0;
        if($buff > 0) {
            $posBuff = $buff;
        }
        elseif($buff < 0) {
            $negBuff = $buff;
        }
        $stat = $effectiveStat+$buff;
        $player_stats['base'] = floor($effectiveStat);
        $player_stats['effective'] = floor($stat);
        $player_stats['increasedDps'] = floor(max($stat, 0) / 14);
        $player_stats['petAttack'] = floor(Utils::ComputePetBonus(0, $stat, $this->class));
        $player_stats['petSpell'] = floor(Utils::ComputePetBonus(1, $stat, $this->class));
        return $player_stats;
    }

    /**
     * Returns array with Ranged Hit Rating value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterRangedHitRating() {
        $player_stats = array();
        $rating       = $this->SetRating();
        $player_stats['value'] = $this->GetDataField(PLAYER_FIELD_COMBAT_RATING_1 + 6);
        $player_stats['increasedHitPercent'] = floor($player_stats['value'] / Utils::GetRatingCoefficient($rating, 7));
        $player_stats['reducedArmorPercent'] = $this->GetDataField(PLAYER_FIELD_MOD_TARGET_PHYSICAL_RESISTANCE);
        $player_stats['penetration'] = 0;
        unset($rating);
        return $player_stats;
    }

    /**
     * Returns array with Ranged Crit value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterRangedCritChance() {
        $player_stats = array();
        $rating       = $this->SetRating();
        $player_stats['percent'] =  Utils::GetFloatValue($this->GetDataField(PLAYER_RANGED_CRIT_PERCENTAGE), 2);
        $player_stats['rating'] = $this->GetDataField(PLAYER_FIELD_COMBAT_RATING_1 + 9);
        $player_stats['plusPercent'] = floor($player_stats['rating']/ Utils::GetRatingCoefficient($rating, 10));
        unset($rating);
        return $player_stats;
    }

    /**
     * Returns array with Spell Power (damage) value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterSpellBonusDamage() {
        $tmp_stats  = array();
        $holySchool = SPELL_SCHOOL_HOLY;
        $minModifier = Utils::GetSpellBonusDamage($holySchool, $this->guid, $this->db);
        for ($i = 1; $i < 7; $i++) {
            $bonusDamage[$i] = Utils::GetSpellBonusDamage($i, $this->guid, $this->db);
            if(!$bonusDamage[$i]) {
                // No saved spell power: use the equipment estimate.
                $bonusDamage[$i] = $this->GetDataField(PLAYER_FIELD_MOD_DAMAGE_DONE_POS + $i);
            }
            $minModifier = min($minModifier, $bonusDamage);
        }
        $tmp_stats['holy']   = round($bonusDamage[1]);
        $tmp_stats['fire']   = round($bonusDamage[2]);
        $tmp_stats['nature'] = round($bonusDamage[3]);
        $tmp_stats['frost']  = round($bonusDamage[4]);
        $tmp_stats['shadow'] = round($bonusDamage[5]);
        $tmp_stats['arcane'] = round($bonusDamage[6]);
        $tmp_stats['attack'] = -1;
        $tmp_stats['damage'] = -1;
        if($this->class == CLASS_HUNTER || $this->class == CLASS_WARLOCK) {
            $shadow = Utils::GetSpellBonusDamage(5, $this->guid, $this->db);
            $fire   = Utils::GetSpellBonusDamage(2, $this->guid, $this->db);
            $tmp_stats['attack'] = Utils::ComputePetBonus(6, max($shadow, $fire), $this->class);
            $tmp_stats['damage'] = Utils::ComputePetBonus(5, max($shadow, $fire), $this->class);
        }
        $tmp_stats['fromType'] = 0;
        return $tmp_stats;
    }

    /**
     * Returns array with Spell Crit value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterSpellCritChance() {
        $player_stats = array();
        $spellCrit    = array();
        $rating       = $this->SetRating();
        $player_stats['rating'] = $this->GetDataField(PLAYER_FIELD_COMBAT_RATING_1 + 10);
        $player_stats['spell_crit_pct'] = $player_stats['rating'] / Utils::GetRatingCoefficient($rating, 11);
        $minCrit = $this->GetDataField(PLAYER_SPELL_CRIT_PERCENTAGE1 + 1);
        for($i = 1; $i < 7; $i++) {
            $scfield = PLAYER_SPELL_CRIT_PERCENTAGE1 + $i;
            $s_crit_value = $this->GetDataField($scfield);
            $spellCrit[$i] =  Utils::GetFloatValue($s_crit_value, 2);
            $minCrit = min($minCrit, $spellCrit[$i]);
        }
        $player_stats['holy']   = $spellCrit[1];
        $player_stats['fire']   = $spellCrit[2];
        $player_stats['nature'] = $spellCrit[3];
        $player_stats['frost']  = $spellCrit[4];
        $player_stats['arcane'] = $spellCrit[5];
        $player_stats['shadow'] = $spellCrit[6];
        unset($rating, $spellCrit, $player_stats['spell_crit_pct']);
        return $player_stats;
    }

    /**
     * Returns array with Spell Hit value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterSpellHitRating() {
        $player_stats = array();
        $rating       = $this->SetRating();
        $player_stats['value'] = $this->GetDataField(PLAYER_FIELD_COMBAT_RATING_1 + 7);
        $player_stats['increasedHitPercent'] = floor($player_stats['value'] / Utils::GetRatingCoefficient($rating, 8));
        $player_stats['penetration'] = $this->GetDataField(PLAYER_FIELD_MOD_TARGET_RESISTANCE);
        $player_stats['reducedResist'] = 0;
        unset($rating);
        return $player_stats;
    }

    /**
     * Returns array with Spell Power (heal) value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterSpellBonusHeal() {
        return array('value' => $this->GetDataField(PLAYER_FIELD_MOD_HEALING_DONE_POS));
    }

    /**
     * Returns array with Spell Haste value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterSpellHaste() {
        $player_stats = array();
        $rating       = $this->SetRating();
        $player_stats['hasteRating'] = $this->GetDataField(PLAYER_FIELD_COMBAT_RATING_1 + 19);
        $player_stats['hastePercent'] = round($player_stats['hasteRating']/ Utils::GetRatingCoefficient($rating, 20), 2);
        unset($rating);
        return $player_stats;
    }

    /**
     * Returns array with Spell Penetration value
     * @category Character class
     * @access   private
     * @return   array
     * @todo     correctly handle this stat
     **/
    private function GetCharacterSpellPenetration() {
        return array('value' => abs($this->GetDataField(PLAYER_FIELD_MOD_TARGET_RESISTANCE)));
    }

    /**
     * Returns array with Mana Regeneration value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterSpellManaRegen() {
        $player_stats = array();
        $player_stats['notCasting'] = $this->GetDataField(UNIT_FIELD_POWER_REGEN_FLAT_MODIFIER);
        $player_stats['casting'] = $this->GetDataField(UNIT_FIELD_POWER_REGEN_INTERRUPTED_FLAT_MODIFIER);
        $player_stats['notCasting'] =  floor(Utils::GetFloatValue($player_stats['notCasting'], 2) * 5);
        $player_stats['casting'] =  round(Utils::GetFloatValue($player_stats['casting'], 2) * 5, 2);
        return $player_stats;
    }

    /**
     * Returns array with Defense value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterDefense() {
        $tmp_stats = array();
        $rating    = $this->SetRating();
        $gskill    = $this->db->selectRow("SELECT * FROM `character_skills` WHERE `guid`=%d AND `skill`=95", $this->guid);
        $tmp_value = $this->GetDataField(PLAYER_FIELD_COMBAT_RATING_1 + 1);
        $tmp_stats['defense_rating_skill'] = $gskill ? $gskill['value'] : 0;
        $tmp_stats['plusDefense'] = round($tmp_value / Utils::GetRatingCoefficient($rating, 2));
        $tmp_stats['value'] = $gskill ? $gskill['value'] : 0;
        $tmp_stats['rating'] = $tmp_value;
        $tmp_stats['increasePercent'] = DODGE_PARRY_BLOCK_PERCENT_PER_DEFENSE * ($tmp_stats['rating'] - $this->level * 5);
        $tmp_stats['decreasePercent'] = $tmp_stats['increasePercent'];
        if($tmp_stats['increasePercent'] < 0) {
            $tmp_stats['increasePercent'] = 0;
        }
        if($tmp_stats['decreasePercent'] < 0) {
            $tmp_stats['decreasePercent'] = 0;
        }
        unset($rating, $gskill, $tmp_stats['defense_rating_skill']);
        return $tmp_stats;
    }

    /**
     * Returns array with Dodge value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterDodge() {
        $tmp_stats = array();
        $rating    = $this->SetRating();
        $tmp_stats['percent'] = Utils::GetFloatValue($this->GetDataField(PLAYER_DODGE_PERCENTAGE), 2);
        $tmp_stats['rating'] = $this->GetDataField(PLAYER_FIELD_COMBAT_RATING_1 + 2);
        $tmp_stats['increasePercent'] = floor($tmp_stats['rating']/Utils::GetRatingCoefficient($rating, 3));
        unset($rating);
        return $tmp_stats;
    }

    /**
     * Returns array with Parry value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterParry() {
        $tmp_stats = array();
        $rating    = $this->SetRating();
        $tmp_stats['percent'] = Utils::GetFloatValue($this->GetDataField(PLAYER_PARRY_PERCENTAGE), 2);
        $tmp_stats['rating'] = $this->GetDataField(PLAYER_FIELD_COMBAT_RATING_1 + 3);
        $tmp_stats['increasePercent'] = floor($tmp_stats['rating']/Utils::GetRatingCoefficient($rating, 4));
        unset($rating);
        return $tmp_stats;
    }

    /**
     * Returns array with Block value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterBlock() {
        $tmp_stats = array();
        $blockvalue = $this->GetDataField(PLAYER_BLOCK_PERCENTAGE);
        $tmp_stats['percent'] =  Utils::GetFloatValue($blockvalue, 2);
        $tmp_stats['increasePercent'] = $this->GetDataField(PLAYER_FIELD_COMBAT_RATING_1 + 4);
        $tmp_stats['rating'] = $this->GetDataField(PLAYER_SHIELD_BLOCK);
        return $tmp_stats;
    }

    /**
     * Returns array with Resilence value
     * @category Character class
     * @access   private
     * @return   array
     **/
    private function GetCharacterResilence() {
        $tmp_stats = array();
        $rating    = $this->SetRating();
        $tmp_stats['melee_resilence'] = $this->GetDataField(PLAYER_FIELD_CRIT_TAKEN_MELEE_RATING);
        $tmp_stats['ranged_resilence'] = $this->GetDataField(PLAYER_FIELD_CRIT_TAKEN_RANGED_RATING);
        $tmp_stats['spell_resilence'] = $this->GetDataField(PLAYER_FIELD_CRIT_TAKEN_SPELL_RATING);
        $tmp_stats['value'] = min($tmp_stats['melee_resilence'], $tmp_stats['ranged_resilence'], $tmp_stats['spell_resilence']);
        $tmp_stats['damagePercent'] = $tmp_stats['melee_resilence']/Utils::GetRatingCoefficient($rating, 15);
        $tmp_stats['ranged_resilence_pct'] = $tmp_stats['ranged_resilence']/Utils::GetRatingCoefficient($rating, 16);
        $tmp_stats['hitPercent'] = $tmp_stats['spell_resilence']/Utils::GetRatingCoefficient($rating, 17);
        $player_stats = array(
            'value'         => $tmp_stats['value'],
            'hitPercent'    => round($tmp_stats['hitPercent'], 2),
            'damagePercent' => round($tmp_stats['damagePercent'], 2)
        );
        unset($rating, $tmp_stats);
        return $player_stats;
    }

    /**
     * Returns skill info for $skill. If $guid not provided, function will use $this->guid. Not used now.
     * @category Character class
     * @access   public
     * @param    int $skill
     * @param    int $guid = 0
     * @return   array
     **/
    public function GetCharacterSkill($skill, $guid = 0) {
        if($guid == 0 && $this->guid > 0) {
            $guid = $this->guid;
        }
        if($guid == 0) {
            Armory::Log()->writeError('%s : guid not provided', __METHOD__);
            return false;
        }
        return $this->db->selectRow("SELECT * FROM `character_skills` WHERE `guid`=%d AND `skill`=%d", $guid, $skill);
    }

    /**
     * Returns data for 2x2, 3x3 and 5x5 character arena teams (if exists).
     * If $check == true, function will return boolean type.
     * Used by character-*.php to check show or not 'Arena' button
     * @category Character class
     * @access   public
     * @param    bool $check = false
     * @return   array
     **/
    public function GetCharacterArenaTeamInfo($check = false) {
        if(!$this->guid) {
            Armory::Log()->writeError('%s : player guid not defined', __METHOD__);
            return false;
        }
        $arenaTeamInfo = array();
        $tmp_info = $this->db->select(
        "SELECT
        `arena_team_member`.`arenaTeamId` AS `arenateamid`,
        `arena_team_member`.`guid`,
        `arena_team_member`.`personalRating` AS `personal_rating`,
        `arena_team`.`name`,
        `arena_team`.`type`,
        `arena_team`.`rating`,
        `arena_team`.`rank`
        FROM `arena_team_member` AS `arena_team_member`
        LEFT JOIN `arena_team` AS `arena_team` ON `arena_team`.`arenaTeamId`=`arena_team_member`.`arenaTeamId`
        WHERE `arena_team_member`.`guid`=%d", $this->guid);
        if(!$tmp_info) {
            return false;
        }
        if($check == true && is_array($tmp_info)) {
            return true;
        }
        for($i = 0; $i < 3; $i++) {
            switch($tmp_info[$i]['type']) {
                case 2:
                    $arenaTeamInfo['2x2'] = array(
                        'name' => $tmp_info[$i]['name'],
                        'rank' => $tmp_info[$i]['rank'],
                        'rating' => $tmp_info[$i]['rating'],
                        'personalrating' => $tmp_info[$i]['personal_rating']
                    );
                    break;
                case 3:
                    $arenaTeamInfo['3x3'] = array(
                        'name' => $tmp_info[$i]['name'],
                        'rank' => $tmp_info[$i]['rank'],
                        'rating' => $tmp_info[$i]['rating'],
                        'personalrating' => $tmp_info[$i]['personal_rating']
                    );
                    break;
                case 5:
                    $arenaTeamInfo['5x5'] = array(
                        'name' => $tmp_info[$i]['name'],
                        'rank' => $tmp_info[$i]['rank'],
                        'rating' => $tmp_info[$i]['rating'],
                        'personalrating' => $tmp_info[$i]['personal_rating']
                    );
                    break;
                default:
                    return false;
                    break;
            }
            return $arenaTeamInfo;
        }
    }

    /**
     * Loads character feed data from DB
     * @category Characters class
     * @access   private
     * @return   bool
     **/
    private function LoadFeedData() {
        if($this->feed_data) {
            return true;
        }
        // The feed is built from the achievement dates the core itself
        // stores in character_achievement. Loot and boss-kill events
        // have no honest date source in the standard tables, so the
        // feed contains achievements only.
        $achievements = $this->db->select("SELECT `achievement`, `date` FROM `character_achievement` WHERE `guid` = %d AND `date` > 0 ORDER BY `date` DESC LIMIT 50", $this->GetGUID());
        $this->feed_data = array();
        if(is_array($achievements)) {
            foreach($achievements as $achievement) {
                $this->feed_data[] = array(
                    'guid'       => $this->GetGUID(),
                    'type'       => TYPE_ACHIEVEMENT_FEED,
                    'data'       => $achievement['achievement'],
                    'date'       => $achievement['date'],
                    'counter'    => 0,
                    'difficulty' => 0
                );
            }
        }
        if(!$this->feed_data) {
            Armory::Log()->writeLog('%s : no feed data for character %s (GUID: %d).', __METHOD__, $this->GetName(), $this->GetGUID());
            return false;
        }
        return true;
    }

    /**
     * Returns info about last character activity. The feed is built
     * from the achievement dates in character_achievement
     * (see LoadFeedData()).
     * bool $full used only in character-feed.php
     * @category Characters class
     * @access   public
     * @param    bool $full = false
     * @return   array
     **/
    public function GetCharacterFeed($full = false) {
        if(!$this->guid) {
            Armory::Log()->writeError('%s : player guid not defined', __METHOD__);
            return false;
        }
        if(!$this->feed_data) {
            // No feed events (or feed was not loaded in
            // Character::BuildCharacter()): an empty feed, not an error.
            return array();
        }
        $limit = ($full == true) ? 50 : 10;
        $currently_added = 0;
        $i = 0;
        $key = 0;
        $feed_data = array();
        // Strings
        $feed_strings = Armory::$aDB->select("SELECT `id`, `string_%s` AS `string` FROM `ARMORYDBPREFIX_string` WHERE `id` IN (13, 14, 15, 16, 17, 18)", Armory::GetLocale());
        if(!$feed_strings) {
            Armory::Log()->writeError('%s : unable to load strings from ARMORYDBPREFIX_string (current locale: %s; locId: %d)', __METHOD__, Armory::GetLocale(), Armory::GetLoc());
            return false;
        }
        $_strings = array();
        foreach($feed_strings as $str) {
            $_strings[$str['id']] = $str['string'];
        }
        foreach($this->feed_data as $event) {
            if($currently_added == $limit) {
                break;
            }
            $event_date = $event['date'];
            $event_type = $event['type'];
            $event_data = $event['data'];
            $date_string = date('d.m.Y', $event_date);
            $feed_data[$i]['hard_date'] = $event_date;
            $feed_data[$i]['hard_data'] = $event_data;
            if(date('d.m.Y') == $date_string) {
                $sort = 'today';
                $diff = max(0, time() - $event_date);
                if(Armory::GetLocale() == 'ru_ru') {
                    $periods = array('сек.', 'мин.', 'ч.');
                    $ago_str = 'назад';
                }
                elseif(Armory::GetLocale() == 'zh_cn') {
					$periods = array('秒', '分', '时');
                    $ago_str = '前';
                }
                else {
                    $periods = array('seconds', 'minutes', 'hours');
                    $ago_str = 'ago';
                }
                $lengths = array(60, 60, 24);
                for($j = 0; $diff >= $lengths[$j]; $j++) {
                    $diff /= $lengths[$j];
                }
                $diff = round($diff);
                $date_string = sprintf('%s %s %s', $diff, $periods[$j], $ago_str);
            }
            elseif(date('d.m.Y', strtotime('yesterday')) == $date_string) {
                $sort = 'yesterday';
            }
            else {
                $sort = 'earlier';
            }
            switch($event_type) {
                case TYPE_ACHIEVEMENT_FEED:
                    $send_data = array('achievement' => $event_data, 'date' => $event_date);
                    $achievement_info = $this->GetAchievementMgr()->GetAchievementInfo($send_data);
                    if(!$achievement_info || !isset($achievement_info['title']) || !$achievement_info['title'] || empty($achievement_info['title'])) {
                        // Wrong achievement ID or achievement not found in DB.
                        continue 2; // skip to next loop item (continue in switch = break in PHP 8)
                    }
                    if(date('d/m/Y', $event_date) != $this->GetAchievementMgr()->GetAchievementDate($event['data'])) {
                        // Wrong achievement date, skip. Related to Vasago's issue.
                        continue 2; // skip to next loop item (continue in switch = break in PHP 8)
                    }
                    if(!isset($achievement_info['points'])) {
                        $achievement_info['points'] = 0; // Feat of Strength has no points.
                    }
                    $feed_data[$i]['event'] = array(
                        'type'   => 'achievement',
                        'date'   => $date_string,
                        'time'   => date('H:i:s', $event_date),
                        'id'     => $event_data,
                        'points' => $achievement_info['points'],
                        'sort'   => $sort
                    );
                    $achievement_info['desc'] = str_replace("'", "\'", $achievement_info['desc']);
                    $achievement_info['title'] = str_replace("'", "\'", $achievement_info['title']);
                    $tooltip = sprintf('&lt;div class=\&quot;myTable\&quot;\&gt;&lt;img src=\&quot;wow-icons/_images/51x51/%s.jpg\&quot; align=\&quot;left\&quot; class=\&quot;ach_tooltip\&quot; /\&gt;&lt;strong style=\&quot;color: #fff;\&quot;\&gt;%s (%d)&lt;/strong\&gt;&lt;br /\&gt;%s', $achievement_info['icon'], $achievement_info['title'], $achievement_info['points'], $achievement_info['desc']);
                    if($achievement_info['categoryId'] == 81) {
                        // Feats of strenght
                        $feed_data[$i]['title'] = sprintf('%s [%s].', $_strings[14], $achievement_info['title']);
                        $feed_data[$i]['desc'] = sprintf('%s [<a class="achievement staticTip" href="character-achievements.xml?r=%s&amp;cn=%s" onMouseOver="setTipText(\'%s\')">%s</a>]', $_strings[14], urlencode($this->GetRealmName()), urlencode($this->name), $tooltip, $achievement_info['title']);
                    }
                    else {
                        $points_string = sprintf($_strings[18], $achievement_info['points']);
                        $feed_data[$i]['title'] = sprintf('%s [%s].', $_strings[13], $achievement_info['title']);
                        $feed_data[$i]['desc'] = sprintf('%s [<a class="achievement staticTip" href="character-achievements.xml?r=%s&amp;cn=%s" onMouseOver="setTipText(\'%s\')">%s</a>] %s.', $_strings[13], urlencode($this->GetRealmName()), urlencode($this->name), $tooltip, $achievement_info['title'], $points_string);
                    }
                    $feed_data[$i]['tooltip'] = $tooltip;
                    break;
                default:
                    continue 2; // skip to next loop item (continue in switch = break in PHP 8)
                    break;
            }
            $i++;
            $currently_added++;
        }
        return $feed_data;
    }

    /**
     * Returns array with data for item placed in $slot['slot']
     * @category Character class
     * @access   public
     * @param    array $slot
     * @return   array
     **/
    public function GetCharacterItemInfo($slot) {
        if(!$this->guid) {
            Armory::Log()->writeError('%s : player guid not provided', __METHOD__);
            return false;
        }
        if(!isset($this->m_items[$slot['slotid']])) {
            // An empty slot is normal (nothing equipped there), not an error:
            // do not log it, or the debug log fills up on every sheet view.
            return false;
        }
        $item = $this->m_items[$slot['slotid']];
        $gems = array(
            'g0' => $item->GetSocketInfo(1),
            'g1' => $item->GetSocketInfo(2),
            'g2' => $item->GetSocketInfo(3)
        );
        $durability = $item->GetItemDurability();
        if(!is_array($durability)) {
            $durability = array('current' => 0, 'max' => 0);
        }
        $item_data = Armory::$wDB->selectRow("SELECT `name`, `displayid`, `ItemLevel`, `Quality` FROM `item_template` WHERE `entry`=%d", $item->GetEntry());
        $enchantment = $item->GetEnchantmentId();
        $originalSpell = 0;
        $enchItemData = array();
        $enchItemDisplayId = 0;
        if($enchantment > 0) {
            $originalSpell = Armory::$aDB->selectCell("SELECT `id` FROM `ARMORYDBPREFIX_spellenchantment` WHERE `Value`=%d", $enchantment);
            if($originalSpell > 0) {
                $enchItemData = Armory::$wDB->selectRow("SELECT `entry`, `displayid` FROM `item_template` WHERE `spellid_1`=%d LIMIT 1", $originalSpell);
                if($enchItemData) {
                    // Item
                    $enchItemDisplayId = Armory::$aDB->selectCell("SELECT `icon` FROM `ARMORYDBPREFIX_icons` WHERE `displayid`=%d", $enchItemData['displayid']);
                }
                else {
                    // Spell
                    $spellEnchData = Items::GenerateEnchantmentSpellData($originalSpell);
                }
            }
        }
        $item_info = array(
            'displayInfoId'          => $item_data['displayid'],
            'durability'             => $durability['current'],
            'icon'                   => Items::GetItemIcon($item->GetEntry(), $item_data['displayid']),
            'id'                     => $item->GetEntry(),
            'level'                  => $item_data['ItemLevel'],
            'maxDurability'          => $durability['max'],
            'name'                   => (Armory::GetLocale() == 'en_gb' || Armory::GetLocale() == 'en_us') ? $item_data['name'] : Items::GetItemName($item->GetEntry()),
            'permanentenchant'       => $enchantment,
            'pickUp'                 => 'PickUpLargeChain',
            'putDown'                => 'PutDownLArgeChain',
            'randomPropertiesId'     => 0,
            'rarity'                 => $item_data['Quality'],
            'seed'                   => $item->GetGUID(),
            'slot'                   => $slot['slotid']
        );
        if(is_array($gems)) {
            for($i = 0; $i < 3; $i++) {
                if(isset($gems['g' . $i]['item']) && $gems['g' . $i]['item'] > 0) {
                    $item_info['gem' . $i . 'Id'] = $gems['g' . $i]['item'];
                    $item_info['gemIcon' . $i ] = $gems['g' . $i]['icon'];
                }
            }
        }
        if(is_array($enchItemData) && isset($enchItemData['entry'])) {
            $item_info['permanentEnchantIcon'] = $enchItemDisplayId;
            $item_info['permanentEnchantItemId'] = $enchItemData['entry'];
        }
        elseif(isset($spellEnchData) && is_array($spellEnchData) && isset($spellEnchData['name'])) {
            $item_info['permanentEnchantIcon'] = 'trade_engraving';
            $item_info['permanentEnchantSpellName'] = $spellEnchData['name'];
            $item_info['permanentEnchantSpellDesc'] = $spellEnchData['desc'];
        }
        return $item_info;
    }

    /**
     * Checks is item with entry $itemID currently equipped on character.
     * @category Character class
     * @access   public
     * @param    int $itemID
     * @return   bool
     **/
    public function IsItemEquipped($itemID) {
        if(!is_array($this->equipmentCache)) {
            return false;
        }
        if(in_array($itemID, $this->equipmentCache)) {
            return true;
        }
        return false;
    }

    /**
     * Returns currently equipped item's GUID (depends on $slot_id)
     * @category Character class
     * @access   public
     * @param    string $slot_id
     * @return   int
     **/
    public function GetEquippedItemGuidBySlot($slot_id) {
        if(!$this->guid) {
            Armory::Log()->writeError('%s : player guid not provided', __METHOD__);
            return 0;
        }
        switch($slot_id) {
            case 'head':
                return $this->GetDataField(PLAYER_SLOT_ITEM_HEAD);
                break;
            case 'neck':
                return $this->GetDataField(PLAYER_SLOT_ITEM_NECK);
                break;
            case 'shoulder':
                return $this->GetDataField(PLAYER_SLOT_ITEM_SHOULDER);
                break;
            case 'shirt':
                return $this->GetDataField(PLAYER_SLOT_ITEM_SHIRT);
                break;
            case 'chest':
                return $this->GetDataField(PLAYER_SLOT_ITEM_CHEST);
                break;
            case 'belt':
                return $this->GetDataField(PLAYER_SLOT_ITEM_BELT);
                break;
            case 'legs':
                return $this->GetDataField(PLAYER_SLOT_ITEM_LEGS);
                break;
            case 'wrist':
                return $this->GetDataField(PLAYER_SLOT_ITEM_WRIST);
                break;
            case 'boots':
                return $this->GetDataField(PLAYER_SLOT_ITEM_FEET);
                break;
            case 'gloves':
                return $this->GetDataField(PLAYER_SLOT_ITEM_GLOVES);
                break;
            case 'ring1':
                return $this->GetDataField(PLAYER_SLOT_ITEM_FINGER1);
                break;
            case 'ring2':
                return $this->GetDataField(PLAYER_SLOT_ITEM_FINGER2);
                break;
            case 'trinket1':
                return $this->GetDataField(PLAYER_SLOT_ITEM_TRINKET1);
                break;
            case 'trinket2':
                return $this->GetDataField(PLAYER_SLOT_ITEM_TRINKET2);
                break;
            case 'back':
                return $this->GetDataField(PLAYER_SLOT_ITEM_BACK);
                break;
            case 'stave':
            case 'mainhand':
                return $this->GetDataField(PLAYER_SLOT_ITEM_MAIN_HAND);
                break;
            case 'offhand':
                return $this->GetDataField(PLAYER_SLOT_ITEM_OFF_HAND);
                break;
            case 'gun':
            case 'relic':
                return $this->GetDataField(PLAYER_SLOT_ITEM_RANGED);
                break;
            case 'tabard':
                return $this->GetDataField(PLAYER_SLOT_ITEM_TABARD);
                break;
            default:
                Armory::Log()->writeLog('%s : wrong item_slot: %s', __METHOD__, $slot_id);
                return 0;
                break;
        }
    }

    /**
     * Returns database handler instance
     * @category Characters class
     * @access   public
     * @return   object
     **/
    public function GetDB() {
        return $this->db;
    }

    /**
     * Returns array with player model scales according with player race
     * @category Characters class
     * @access   public
     * @return   array
     **/
    public function GetModelData() {
        if(!$this->guid) {
            Armory::Log()->writeError('%s : player guid not provided', __METHOD__);
            return false;
        }
        switch($this->race) {
            case RACE_HUMAN:
                if($this->gender == 1) {
                    return array('baseY' => 1.05, 'facedY' => 1.625, 'scale' => 1.65);
                }
                return array('baseY' => 1.05, 'facedY' => 1.5, 'scale' => 1.65);
                break;
            case RACE_ORC:
                if($this->gender == 1) {
                    return array('baseY' => 1.05, 'facedY' => 1.7, 'scale' => 1.7);
                }
                return array('baseY' => 1.25, 'facedY' => 1.7, 'scale' => 1.3);
                break;
            case RACE_DWARF:
                return array('baseY' => 0.75, 'facedY' => 1.45, 'scale' => 1.75);
                break;
            case RACE_NIGHTELF:
                if($this->gender == 1) {
                    return array('baseY' => 1.15, 'facedY' => 2.0, 'scale' => 1.5);
                }
                return array('baseY' => 1.25, 'facedY' => 2.0, 'scale' => 1.4);
                break;
            case RACE_UNDEAD:
                return array('baseY' => 0.95, 'facedY' => 1.5, 'scale' => 1.8);
                break;
            case RACE_TAUREN:
                return array('baseY' => 1.05, 'facedY' => 1.7, 'scale' => 1.55);
                break;
            case RACE_GNOME:
                return array('baseY' => 0.55, 'facedY' => 0.7, 'scale' => 2.7);
                break;
            case RACE_TROLL:
                return array('baseY' => 1.2, 'facedY' => 1.9, 'scale' => 1.45);
                break;
            case RACE_BLOODELF:
                if($this->gender == 1) {
                    return array('baseY' => 0.97, 'facedY' => 1.6, 'scale' => 1.7);
                }
                return array('baseY' => 1.05, 'facedY' => 1.75, 'scale' => 1.7);
                break;
            case RACE_DRAENEI:
                return array('baseY' => 1.275, 'facedY' => 1.9, 'scale' => 1.375);
                break;
            default:
                Armory::Log()->writeError('%s : wrong character raceId: %d (player: %s, realm: %s)', __METHOD__, $this->race, $this->name, $this->realmName);
                return false;
                break;
        }
    }

    /**
     * Checks for spell ID in character's spellbook
     * @category Characters class
     * @access   public
     * @param    int $spell_id
     * @return   bool
     **/
    public function HasSpell($spell_id) {
        return (bool) $this->db->selectCell("SELECT 1 FROM `character_spell` WHERE `spell`=%d AND `guid`=%d LIMIT 1", $spell_id, $this->guid);;
    }

    /**
     * Checks for talent ID in active or all specs
     * @category Characters class
     * @access   public
     * @param    int $talent_id
     * @param    bool $active_spec = true
     * @param    int $rank = -1
     * @return   bool
     **/
    public function HasTalent($talent_id, $active_spec = true, $rank = -1) {
        switch($this->GetServerType()) {
            case SERVER_MANGOS:
                $sql_data = array(
                    'activeTalentGroup' => array(
                        sprintf('SELECT `current_rank` + 1 FROM `character_talent` WHERE `talent_id`=%d AND `guid`=%%d AND `spec`=%%d', $talent_id),
                        sprintf('SELECT 1 FROM `character_talent` WHERE `talent_id`=%d AND `guid`=%%d AND `spec`=%%d AND `current_rank`=%d', $talent_id, $rank)
                    ),
                    'specMask' => array(
                        sprintf('SELECT `current_rank` + 1 FROM `character_talent` WHERE `talent_id`=%d AND `guid`=%%d', $talent_id),
                        sprintf('SELECT 1 FROM `character_talent` WHERE `talent_id`=%d AND `guid`=%%d AND `current_rank`=%d', $talent_id, $rank)
                    )
                );
                break;
            case SERVER_TRINITY:
                $talent_spells = Armory::$aDB->selectRow("SELECT `Rank_1`, `Rank_2`, `Rank_3`, `Rank_4`, `Rank_5` FROM `ARMORYDBPREFIX_talents` WHERE `TalentID` = %d LIMIT 1", $talent_id);
                if(!$talent_spells || !is_array($talent_spells) || ($rank >= 0 && !isset($talent_spells['Rank_' . $rank + 1]))) {
                    Armory::Log()->writeError('%s : talent ranks for talent %d was not found in DB!', __METHOD__, $talent_id);
                    return false;
                }
                $sql_data = array(
                    'activeTalentGroup' => array(
                        sprintf('SELECT `spell` FROM `character_talent` WHERE `spell` IN (%s) AND `guid`=%%d AND (`specMask` & (1 << %%d)) != 0 LIMIT 1', $talent_spells['Rank_1'] . ', ' . $talent_spells['Rank_2'] . ', ' . $talent_spells['Rank_3'] . ', ' . $talent_spells['Rank_4'] . ', ' . $talent_spells['Rank_5']),
                        sprintf('SELECT 1 FROM `character_talent` WHERE `spell`=%d AND `guid`=%%d AND (`specMask` & (1 << %%d)) != 0', $rank == -1 ? $talent_spells['Rank_1'] : $talent_spells['Rank_' . ($rank + 1)])
                    ),
                    'specMask' => array(
                        sprintf('SELECT `spell` FROM `character_talent` WHERE `spell` IN (%s) AND `guid`=%%d LIMIT 1', $talent_spells['Rank_1'] . ', ' . $talent_spells['Rank_2'] . ', ' . $talent_spells['Rank_3'] . ', ' . $talent_spells['Rank_4'] . ', ' . $talent_spells['Rank_5']),
                        sprintf('SELECT 1 FROM `character_talent` WHERE `spell`=%d AND `guid`=%%d', $rank == -1 ? $talent_spells['Rank_1'] : $talent_spells['Rank_' . ($rank + 1)])
                    )
                );
                break;
            default:
                Armory::Log()->writeError('%s : unknown server type %d!', __METHOD__, $this->GetServerType());
                return false;
                break;
        }

        if($active_spec) {
            if($rank == -1) {
                $has = $this->db->selectCell($sql_data['activeTalentGroup'][0], $this->guid, $this->activeTalentGroup);
            }
            elseif($rank >= 0) {
                $has = $this->db->selectCell($sql_data['activeTalentGroup'][1], $this->guid, $this->activeTalentGroup);
            }
        }
        else {
            if($rank == -1) {
                $has = $this->db->selectCell($sql_data['specMask'][0], $this->guid);
            }
            elseif($rank >= 0) {
                $has = $this->db->selectCell($sql_data['specMask'][1], $this->guid);
            }
        }
        if($this->GetServerType() == SERVER_TRINITY && $rank == -1 && $has != false) {
            for($i = 0; $i < 5; $i++) {
                if(isset($talent_spells['Rank_' . ($i + 1)]) && $talent_spells['Rank_' . ($i + 1)] == $has) {
                    return $i;
                }
            }
        }
        if($this->GetServerType() == SERVER_MANGOS && $has) {
            return $has - 1;
        }
        return $has;
    }

    /**
     * Returns talent rank by talent ID (if player has this talent)
     * @category Characters class
     * @access   public
     * @param    int $talent_id
     * @param    bool $active_spec = true
     * @return   int
     **/
    public function GetTalentRankByID($talent_id, $active_spec = true) {
        return $this->HasTalent($talent_id, $active_spec);
    }

    /**
     * Returns skill value by skill ID (if player has this skill)
     * @category Characters class
     * @access   public
     * @param    int $skill
     * @return   int
     **/
    public function GetSkillValue($skill) {
        return $this->db->selectCell("SELECT `value` FROM `character_skills` WHERE `guid`=%d AND `skill`=%d", $this->guid, $skill);
    }

    /**
     * Returns reputation value with selected faction. If $returnAsRank == true, function will return reputation rank ID.
     * @category Characters class
     * @access   public
     * @param    int $faction_id
     * @param    bool $returnAsRank = false
     * @return   int
     **/
    public function GetReputationWith($faction_id, $returnAsRank = false) {
        $standing = $this->db->selectCell("SELECT `standing` FROM `character_reputation` WHERE `faction`=%d AND `guid`=%d", $faction_id, $this->guid);
        if($returnAsRank == true) {
            $PointsInRank = array(36000, 3000, 3000, 3000, 6000, 12000, 21000, 1000);
            $RepRanks  = array(REP_HATED, REP_HOSTILE, REP_UNFRIENDLY, REP_NEUTRAL, REP_FRIENDLY, REP_HONORED, REP_REVERED, REP_EXALTED);
            $limit = 43000;
            for($i = 7; $i >= 0; $i--) {
                $limit -= $PointsInRank[$i];
                if($standing >= $limit) {
                    return $RepRanks[$i];
                }
            }
        }
        return $standing;
    }

    /**
     * Load character inventory (equipped items only). Must be called from Characters::BuildCharacter() only!
     * @category Characters class
     * @access   private
     * @return   bool
     **/
    private function LoadInventory() {
        if(!$this->guid) {
            Armory::Log()->writeError('%s : player guid is not defined.', __METHOD__);
            return false;
        }
        switch($this->m_server) {
            case SERVER_MANGOS:
                $inv = $this->db->select("SELECT `item`, `slot`, `item_template`, `bag` FROM `character_inventory` WHERE `bag` = 0 AND `slot` < %d AND `guid` = %d", INV_MAX, $this->guid);
                break;
            case SERVER_TRINITY:
                $inv = $this->db->select("SELECT `item`, `slot`, `bag` FROM `character_inventory` WHERE `bag` = 0 AND `slot` < %d AND `guid` = %d", INV_MAX, $this->guid);
        }
        if(!$inv) {
            return false;
        }
        foreach($inv as $item) {
            $item['enchants'] = $this->GetCharacterEnchant(Utils::GetItemSlotTextBySlotId($item['slot']));
            $this->m_items[$item['slot']] = new Item($this->m_server);
            $this->m_items[$item['slot']]->LoadFromDB($item, $this->guid, $this->db);
            // Do not load itemproto from here!
        }
        return true;
    }

    /**
     * Load equipped item from character_inventory (by SLOT ID)
     * @category Characters class
     * @access   public
     * @param    int $slotID
     * @param    bool $addToInventoryStorage = true
     * @return   mixed
     **/
    private function LoadItemFromDBBySlotID($slotID, $addToInventoryStorage = true) {
        if(!$this->guid) {
            Armory::Log()->writeError('%s : player guid is not defined.', __METHOD__);
            return false;
        }
        switch($this->m_server) {
            case SERVER_MANGOS:
                $inv = $this->db->selectRow("SELECT `item`, `slot`, `item_template`, `bag` FROM `character_inventory` WHERE `bag` = 0 AND `slot` = %d AND `guid` = %d LIMIT 1", $slotID, $this->guid);
                break;
            case SERVER_TRINITY:
                $inv = $this->db->selectRow("SELECT `item`, `slot`, `bag` FROM `character_inventory` WHERE `bag` = 0 AND `slot` = %d AND `guid` = %d LIMIT 1", $slotID, $this->guid);;
                break;
        }
        if(!$inv) {
            return false;
        }
        if($addToInventoryStorage == true) {
            $inv['enchants'] = $this->GetCharacterEnchant(Utils::GetItemSlotTextBySlotId($item['slot']));
            $this->m_items[$inv['slot']] = new Item($this->m_server);
            $this->m_items[$inv['slot']]->LoadFromDB($inv, $this->guid, $this->GetDB());
            // Do not load itemproto from here!
        }
        return $inv;
    }

    /**
     * Return Item by SlotID
     * Note: m_items must be initialized in Characters::BuildCharacter()!
     * @category Characters class
     * @access   public
     * @param    int $slot
     * @return   object
     **/
    public function GetItemBySlot($slot) {
        if(!isset($this->m_items[$slot])) {
            // An empty slot is normal (nothing equipped there), not an error.
            return null;
        }
        elseif(!is_object($this->m_items[$slot])) {
            // Try to reload item
            $item_temporary = $this->LoadItemFromDBBySlotID($slot, true);
            if($item_temporary->IsCorrect()) {
                return $item_temporary;
            }
            Armory::Log()->writeError('%s : slot %d is not an object (character: %s, GUID: %d).', __METHOD__, $slot, $this->name, $this->guid);
            return null;
        }
        elseif(!$this->m_items[$slot]->IsCorrect()) {
            Armory::Log()->writeError('%s : item in slot %d has wrong data (Item::IsCorrect() fail)', __METHOD__, $slot);
            return null;
        }
        return $this->m_items[$slot];
    }

    /**
     * Return item handler by item entry (from item storage)
     * Note: m_items must be initialized in Characters::BuildCharacter()!
     * @category Characters class
     * @access   public
     * @param    int $entry
     * @return   object
     **/
    public function GetItemByEntry($entry) {
        if(!is_array($this->m_items)) {
            Armory::Log()->writeError('%s : m_items must be an array!', __METHOD__);
            return false;
        }
        foreach($this->m_items as $mItem) {
            if($mItem->GetEntry() == $entry) {
                return $mItem;
            }
        }
        return false;
    }

    /**** DEVELOPMENT SECTION ****/

    /**
     * Checks if player has any active pet
     * @category Characters class
     * @access   public
     * @return   bool
     **/
    public function IsHaveAnyPet() {
        if(!$this->IsCanHavePet()) {
            return false;
        }
        return $this->db->selectCell("SELECT 1 FROM `character_pet` WHERE `owner` = %d AND `PetType` = 1", $this->GetGUID());
    }

    /**
     * Checks if player mana user
     * @category Characters class
     * @access   private
     * @return   bool
     **/
    private function IsManaUser() {
        if(!in_array($this->class, array(CLASS_DK, CLASS_ROGUE, CLASS_WARRIOR/*, CLASS_HUNTER*/))) {
            return true;
        }
        return false;
    }

    /**
     * Checks if player can has pet.
     * Note: self::CalculatePetTalents() must has internal check (CLASS_HUNTER)
     * @category Characters class
     * @access   private
     * @return   bool
     **/
    private function IsCanHavePet() {
        if(in_array($this->class, array(CLASS_DK, CLASS_HUNTER, CLASS_WARLOCK))) {
            return true;
        }
        return false;
    }
}
?>
