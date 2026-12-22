<?php

/**
 * @package World of Warcraft Armory
 * @version Release 4.50
 * @revision 499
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

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

Class Arenateams {

    public $arenateamid = 0;
    public $teamname = null;
    public $captainguid;
    public $teamfaction;
    public $teamlogostyle;
    public $teamtype;
    public $players;
    public $guid;
    private $gameid = false;
    private $m_server;

    public function __construct() {
        $this->m_server = Armory::$currentRealmInfo['type'];
    }

    /**
     * Builds team info
     * @category Arenateams class
     * @access   public
     * @return   bool
     **/
    public function InitTeam() {
        if(!$this->teamname && !$this->arenateamid) {
            Armory::Log()->writeError('%s : teamname and arenateamid are not defined', __METHOD__);
            return false;
        }
        if($this->teamname != null) {
            if($this->m_server == SERVER_MANGOS) {
                $arenaInfo = Armory::$cDB->selectRow("SELECT `arenateamid`, `captainguid`, `type`, `name` FROM `arena_team` WHERE `name` = '%s' LIMIT 1", $this->teamname);
            }
            else {
                $arenaInfo = Armory::$cDB->selectRow("SELECT `arenaTeamId` AS `arenateamid`, `captainGuid` AS `captainguid`, `type`, `name` FROM `arena_team` WHERE `name` = '%s' LIMIT 1", $this->teamname);
            }
        }
        elseif($this->arenateamid != 0) {
            if ($this->m_server == SERVER_MANGOS) {
                $arenaInfo = Armory::$cDB->selectRow("SELECT `arenateamid`, `captainguid`, `type`, `name` FROM `arena_team` WHERE `arenateamid` = %d LIMIT 1", $this->arenateamid);
            }
            else {
                $arenaInfo = Armory::$cDB->selectRow("SELECT `arenaTeamId` AS `arenateamid`, `captainGuid` AS `captainguid`, `type`, `name` FROM `arena_team` WHERE `arenaTeamId` = %d LIMIT 1", $this->arenateamid);
            }
        }
        if(!$arenaInfo || !isset($arenaInfo)) {
            Armory::Log()->writeError('%s : unable to find arenateam %s (id: %d)!', __METHOD__, $this->teamname, $this->arenateamid);
            return false;
        }
        $this->arenateamid   = $arenaInfo['arenateamid'];
        $this->captainguid   = $arenaInfo['captainguid'];
        $this->teamname      = $arenaInfo['name'];
        $this->teamlogostyle = self::GetArenaTeamEmblem($this->arenateamid);
        $this->teamfaction   = Utils::GetFactionId(Armory::$cDB->selectCell("SELECT `race` FROM `characters` WHERE `guid`=%d LIMIT 1", $this->captainguid));
        $this->teamtype      = $arenaInfo['type'];
        self::GetTeamList();
    }

    /**
     * Returns array with team info, member list and stats
     * @category Arenateams class
     * @access   public
     * @return   array
     **/
    public function GetArenaTeamInfo() {
        if(!$this->arenateamid) {
            Armory::Log()->writeError('%s : arenateamid not defined', __METHOD__);
            return false;
        }
        $arenateaminfo = array();
        switch($this->m_server) {
            case SERVER_MANGOS:
                $arenateaminfo['data'] = Armory::$cDB->selectRow("
                SELECT
                `rating`,
                `games_week`   AS `gamesPlayed`,
                `wins_week`    AS `gamesWon`,
                `rank`         AS `ranking`,
                `games_season` AS `seasonGamesPlayed`,
                `wins_season`  AS `seasonGamesWon`
                 FROM `arena_team_stats`
                 WHERE `arenateamid`=%d", $this->arenateamid);
                break;
            case SERVER_TRINITY:
                $arenateaminfo['data'] = Armory::$cDB->selectRow("
                SELECT
                `rating`,
                `weekGames`   AS `gamesPlayed`,
                `weekWins`    AS `gamesWon`,
                `rank`        AS `ranking`,
                `seasonGames` AS `seasonGamesPlayed`,
                `seasonWins`  AS `seasonGamesWon`
                 FROM `arena_team`
                 WHERE `arenateamid`=%d", $this->arenateamid);
                $sql = "";
                break;
        }
        if(!$arenateaminfo['data']) {
            Armory::Log()->writeError('%s : unable to get data from DB for arenateam %d (%s)', __METHOD__, $this->arenateamid, $this->teamname);
            return false;
        }
        $arenateaminfo['data']['battleGroup'] = Armory::$armoryconfig['defaultBGName'];
        $arenateaminfo['data']['lastSeasonRanking'] = 0;
        $arenateaminfo['data']['name'] = $this->teamname;
        $arenateaminfo['data']['realm'] = Armory::$currentRealmInfo['name'];
        $arenateaminfo['data']['realmName'] = sprintf(Armory::$currentRealmInfo['name']);
        $arenateaminfo['data']['realmUrl'] = sprintf('b=%s&r=%s&ts=%d', urlencode(Armory::$armoryconfig['defaultBGName']), urlencode(Armory::$currentRealmInfo['name']), $this->teamtype);
        $arenateaminfo['data']['relevance'] = 0;
        $arenateaminfo['data']['season'] = 0;
        $arenateaminfo['data']['size'] = $this->teamtype;
        $arenateaminfo['data']['teamSize'] = $this->teamtype;
        $arenateaminfo['data']['teamUrl'] = sprintf('r=%s&t=%s', urlencode(Armory::$currentRealmInfo['name']), urlencode($this->teamname));
        $arenateaminfo['data']['url'] = sprintf('r=%s&ts=%d&t=%s', urlencode(Armory::$currentRealmInfo['name']), $this->teamtype, urlencode($this->teamname));
        // Highest/lowest rating from the recorded match history
        // (mod-armory); without it, both are the current rating.
        $arenateaminfo['data']['highestRating'] = (int) $arenateaminfo['data']['rating'];
        $arenateaminfo['data']['lowestRating'] = (int) $arenateaminfo['data']['rating'];
        Armory::$cDB->SkipNextError();
        $rating_range = Armory::$cDB->selectRow(
            "SELECT MIN(CASE WHEN `winnerTeamId`=%d THEN `winnerRatingAfter` ELSE `loserRatingAfter` END) AS `lowest`, "
            . "MAX(CASE WHEN `winnerTeamId`=%d THEN `winnerRatingAfter` ELSE `loserRatingAfter` END) AS `highest` "
            . "FROM `armory_arena_history` WHERE `winnerTeamId`=%d OR `loserTeamId`=%d",
            $this->arenateamid, $this->arenateamid, $this->arenateamid, $this->arenateamid);
        if($rating_range && $rating_range['highest'] !== null) {
            $arenateaminfo['data']['highestRating'] = max((int) $rating_range['highest'], (int) $arenateaminfo['data']['rating']);
            $arenateaminfo['data']['lowestRating'] = min((int) $rating_range['lowest'], (int) $arenateaminfo['data']['rating']);
        }
        $arenateaminfo['emblem'] = self::GetArenaTeamEmblem();
        if(is_array($this->players)) {
            $arenateaminfo['members'] = $this->players;
        }
        else {
            $arenateaminfo['members'] = self::GetTeamList();
        }
        $arenateaminfo['data']['factionId'] = Utils::GetFactionId($arenateaminfo['members'][0]['raceId']);
        return $arenateaminfo;
    }

    /**
     * Checks is arena team exists
     * @category Arenateams class
     * @access   public
     * @return   bool
     **/
    public function IsTeam() {
        if(!$this->teamname && !$this->arenateamid) {
            Armory::Log()->writeError('%s : teamname and arenateamid are not defined', __METHOD__);
            return false;
        }
        if($this->teamname != null) {
            return Armory::$cDB->selectCell("SELECT 1 FROM `arena_team` WHERE `name`='%s' LIMIT 1", $this->teamname);
        }
        elseif($this->arenateamid != 0) {
            return Armory::$cDB->selectCell("SELECT 1 FROM `arena_team` WHERE `arenateamid`=%d LIMIT 1", $this->arenateamid);
        }
    }

    /**
     * Generates and returns info about character's (this->guid) arena teams.
     * @category Arenateams class
     * @access   public
     * @return   array
     **/
    public function GetCharacterArenaTeamInfo() {
        if(!$this->guid) {
            Armory::Log()->writeError('%s : player guid not defined', __METHOD__);
            return false;
        }
        $team_names = Armory::$cDB->select("SELECT `name` FROM `arena_team` WHERE `arenateamid` IN (SELECT `arenateamid` FROM `arena_team_member` WHERE `guid`=%d)", $this->guid);
        if(!$team_names) {
            return false;
        }
        $count_teams = count($team_names);
        $teams_result = array();
        for($i=0;$i<$count_teams;$i++) {
            $this->teamname = $team_names[$i]['name'];
            self::InitTeam();
            $teams_result[$i] = self::GetArenaTeamInfo();
        }
        return $teams_result;
    }

    /**
     * Generates arena team member list
     * @category Arenateams class
     * @access   public
     * @return   bool
     **/
    public function GetTeamList() {
        if($this->m_server == SERVER_MANGOS) {
            $this->players = Armory::$cDB->select("
            SELECT
            `arena_team_member`.`played_season` AS `seasonGamesPlayed`,
            `arena_team_member`.`wons_season` AS `seasonGamesWon`,
            `arena_team_member`.`personal_rating` AS `contribution`,
            `characters`.`guid`,
            `characters`.`name`,
            `characters`.`race` AS `raceId`,
            `characters`.`class` AS `classId`,
            `characters`.`gender` AS `genderId`
            FROM `arena_team_member` AS `arena_team_member`
            LEFT JOIN `characters` AS `characters` ON `characters`.`guid`=`arena_team_member`.`guid`
            WHERE `arena_team_member`.`arenateamid`=%d", $this->arenateamid);
        }
        elseif($this->m_server == SERVER_TRINITY) {
            switch($this->teamtype) {
                case 2:
                default:
                    $slot = 0;
                    break;
                case 3:
                    $slot = 1;
                    break;
                case 5:
                    $slot = 2;
                    break;
            }
            $this->players = Armory::$cDB->select("
            SELECT
            `arena_team_member`.`seasonGames` AS `seasonGamesPlayed`,
            `arena_team_member`.`seasonWins` AS `seasonGamesWon`,
            `arena_team_member`.`personalRating` AS `contribution`,
            `characters`.`guid`,
            `characters`.`name`,
            `characters`.`race` AS `raceId`,
            `characters`.`class` AS `classId`,
            `characters`.`gender` AS `genderId`
            FROM `arena_team_member` AS `arena_team_member`
            LEFT JOIN `characters` AS `characters` ON `characters`.`guid`=`arena_team_member`.`guid`
            WHERE `arena_team_member`.`arenateamid` = %d", $this->arenateamid);
        }
        if(!$this->players) {
            Armory::Log()->writeLog('%s : unable to get player list for arena team %d (%s)', __METHOD__, $this->arenateamid, $this->teamname);
            return;
        }
        $count_players = count($this->players);
        for($i = 0; $i < $count_players; $i++) {
            if($this->players[$i]['guildId'] = Armory::$cDB->selectCell("SELECT `guildid` FROM `guild_member` WHERE `guid`=%d", $this->players[$i]['guid'])) {
                $this->players[$i]['guild'] = Armory::$cDB->selectCell("SELECT `name` FROM `guild` WHERE `guildid`=%d", $this->players[$i]['guildId']);
                $this->players[$i]['guildUrl'] = sprintf('r=%s&gn=%s', urlencode(Armory::$currentRealmInfo['name']), urlencode($this->players[$i]['guild']));
            }
            $this->players[$i]['battleGroup'] = Armory::$armoryconfig['defaultBGName'];
            $this->players[$i]['charUrl'] = sprintf('r=%s&cn=%s', urlencode(Armory::$currentRealmInfo['name']), urlencode($this->players[$i]['name']));
            unset($this->players[$i]['guid']);
        }
        return true;
    }

    /**
     * Builds arena ladder list
     * @category Arenateams class
     * @access   public
     * @param    int $type
     * @param    bool $num = false
     * @param    string $order = 'rating'
     * @param    string $sort = 'ASC'
     * @return   array
     **/
    public function BuildArenaLadderList($type, $page, $num = false, $order = 'rating', $sort = 'ASC') {
        // RANK is a reserved word in MySQL 8, so ordering by the
        // bare column name is a syntax error there; order by the
        // quoted ranking alias the queries below select instead.
        // The core leaves rank at 0 until it assigns ladder ranks,
        // so unranked teams sort after ranked ones and fall back to
        // rating order (see the secondary ORDER BY below) instead
        // of being filtered out of the ladder entirely.
        $order_by_rank = ($order === 'rank');
        if($order_by_rank) {
            $order = '(CASE WHEN `ranking` > 0 THEN `ranking` ELSE 2147483647 END)';
        }
        if($num == true) {
            $summary = 0;
            foreach(Armory::$realmData as $realm_info) {
                $db = new Armory::$dbClass($realm_info['host_characters'], $realm_info['user_characters'], $realm_info['pass_characters'], $realm_info['port_characters'], $realm_info['name_characters'], $realm_info['charset_characters']);
		 switch($this->m_server) {
            case SERVER_MANGOS:
                $current_count = $db->selectCell("SELECT COUNT(`arena_team`.`arenateamid`) FROM `arena_team` AS `arena_team` LEFT JOIN `arena_team_stats` AS `arena_team_stats` ON `arena_team_stats`.`arenateamid` = `arena_team`.`arenateamid` WHERE `arena_team`.`type` = %d", $type);
		 break;
            case SERVER_TRINITY:
	        $current_count = $db->selectCell("SELECT COUNT(`arena_team`.`arenateamid`) FROM `arena_team` AS `arena_team` WHERE `arena_team`.`type` = %d", $type);
                break;
                }	 			 
                $summary += $current_count;
            }
            return $summary;
        }
        $result_areanteams = array();
        $i = 0;
        foreach(Armory::$realmData as $realm_info) {
            $db = new Armory::$dbClass($realm_info['host_characters'], $realm_info['user_characters'], $realm_info['pass_characters'], $realm_info['port_characters'], $realm_info['name_characters'], $realm_info['charset_characters']);
            if($order == 'lose') {
                // Special sorting
                switch($realm_info['type']) {
                    default:
                    case SERVER_MANGOS:
                        $realmArenaTeamInfo = $db->select("
                        SELECT
                        `arena_team`.`arenateamid`,
                        `arena_team`.`name`,
                        `arena_team_stats`.`rating`,
                        `arena_team_stats`.`games_week`  AS `gamesPlayed`,
                        `arena_team_stats`.`wins_week`   AS `gamesWon`,
                        `arena_team_stats`.`rank`   AS `ranking`,
                        `arena_team_stats`.`games_season` AS `seasonGamesPlayed`,
                        `arena_team_stats`.`wins_season`  AS `seasonGamesWon`,
                        `characters`.`race`,
                        `arena_team_stats`.`games_season`-`arena_team_stats`.`wins_season` AS `lose`
                        FROM `arena_team` AS `arena_team`
                        LEFT JOIN `arena_team_stats` AS `arena_team_stats` ON `arena_team_stats`.`arenateamid`=`arena_team`.`arenateamid`
                        LEFT JOIN `characters` AS `characters` ON `characters`.`guid`=`arena_team`.`captainguid`
                        WHERE `arena_team`.`type`=%d
                        ORDER BY `lose` %s, `rating` DESC LIMIT %d, 20", $type, $sort, $page);
                        break;
                    case SERVER_TRINITY:
                        $realmArenaTeamInfo = $db->select("
                        SELECT
                        `arena_team`.`arenaTeamId` AS `arenateamid`,
                        `arena_team`.`name`,
                        `arena_team`.`rating`,
                        `arena_team`.`weekGames`   AS `gamesPlayed`,
                        `arena_team`.`weekWins`    AS `gamesWon`,
                        `arena_team`.`rank`        AS `ranking`,
                        `arena_team`.`seasonGames` AS `seasonGamesPlayed`,
                        `arena_team`.`seasonWins`  AS `seasonGamesWon`,
                        `characters`.`race`,
                        `arena_team`.`seasonGames`-`arena_team`.`seasonWins` AS `lose`
                        FROM `arena_team` AS `arena_team`
                        LEFT JOIN `characters` AS `characters` ON `characters`.`guid`=`arena_team`.`captainguid`
                        WHERE `arena_team`.`type`=%d
                        ORDER BY `lose` %s, `rating` DESC LIMIT %d, 20", $type, $sort, $page);
                        break;
                }
            }
            else {
                switch($realm_info['type']) {
                    default:
                    case SERVER_MANGOS:
                        $realmArenaTeamInfo = $db->select("
                        SELECT
                        `arena_team`.`arenateamid`,
                        `arena_team`.`name`,
                        `arena_team_stats`.`rating`,
                        `arena_team_stats`.`games_week`  AS `gamesPlayed`,
                        `arena_team_stats`.`wins_week`   AS `gamesWon`,
                        `arena_team_stats`.`rank`   AS `ranking`,
                        `arena_team_stats`.`games_season` AS `seasonGamesPlayed`,
                        `arena_team_stats`.`wins_season`  AS `seasonGamesWon`,
                        `characters`.`race`
                        FROM `arena_team` AS `arena_team`
                        LEFT JOIN `arena_team_stats` AS `arena_team_stats` ON `arena_team_stats`.`arenateamid`=`arena_team`.`arenaTeamId`
                        LEFT JOIN `characters` AS `characters` ON `characters`.`guid`=`arena_team`.`captainGuid`
                        WHERE `arena_team`.`type`=%d
                        ORDER BY %s %s, `rating` DESC LIMIT %d, 20", $type, $order, $sort, $page);
                        break;
                    case SERVER_TRINITY:
                        $realmArenaTeamInfo = $db->select("
                        SELECT
                        `arena_team`.`arenaTeamId` AS `arenateamid`,
                        `arena_team`.`name`,
                        `arena_team`.`rating`,
                        `arena_team`.`weekGames`   AS `gamesPlayed`,
                        `arena_team`.`weekWins`    AS `gamesWon`,
                        `arena_team`.`rank`        AS `ranking`,
                        `arena_team`.`seasonGames` AS `seasonGamesPlayed`,
                        `arena_team`.`seasonWins`  AS `seasonGamesWon`,
                        `characters`.`race`
                        FROM `arena_team` AS `arena_team`
                        LEFT JOIN `characters` AS `characters` ON `characters`.`guid`=`arena_team`.`captainGuid`
                        WHERE `arena_team`.`type`=%d
                        ORDER BY %s %s, `rating` DESC LIMIT %d, 20", $type, $order, $sort, $page);
                        break;
                }
            }
            foreach($realmArenaTeamInfo as $team) {
                if($order_by_rank && empty($team['ranking'])) {
                    // No stored rank yet: show the ladder position.
                    $team['ranking'] = $page + $i + 1;
                }
                $result_areanteams[$i]['data'] = $team;
                $result_areanteams[$i]['data']['num'] = $i+1;
                $result_areanteams[$i]['data']['battleGroup'] = Armory::$armoryconfig['defaultBGName'];
                $result_areanteams[$i]['data']['faction'] = null;
                $result_areanteams[$i]['data']['factionId'] = Utils::GetFactionId($result_areanteams[$i]['data']['race']);
                $result_areanteams[$i]['data']['lastSeasonRanking'] = null;
                $result_areanteams[$i]['data']['realm'] = $realm_info['name'];
                $result_areanteams[$i]['data']['realmUrl'] = sprintf('b=%s&r=%s&ts=%d&select=%s', urlencode(Armory::$armoryconfig['defaultBGName']), urlencode($realm_info['name']), $type, urlencode($team['name']));
                $result_areanteams[$i]['data']['relevance'] = 0;
                $result_areanteams[$i]['data']['season'] = 0;
                $result_areanteams[$i]['data']['size'] = $type;
                $result_areanteams[$i]['data']['teamSize'] = $type;
                $result_areanteams[$i]['data']['teamUrl'] = sprintf('r=%s&ts=%d&t=%s', urlencode(Armory::$armoryconfig['defaultBGName']), urlencode($realm_info['name']), $type, urlencode($team['name']));
                $result_areanteams[$i]['emblem'] = self::GetArenaTeamEmblem($team['arenateamid'], $db);
                unset($result_areanteams[$i]['data']['arenateamid'], $result_areanteams[$i]['data']['captainguid']);
                $i++;
            }
        }
        if(!isset($result_areanteams[0]['data'])) {
            return false;
        }
        return $result_areanteams;
    }

    /**
     * Returns arena team emblem info.
     * @category Arenateams class
     * @access   public
     * @param    int $teamId = 0
     * @param    object $db = null
     * @return   array
     **/
    public function GetArenaTeamEmblem($teamId = 0, $db = null) {
        if($teamId == 0) {
            $teamId = $this->arenateamid;
        }
        if($db == null) {
            $arenaTeamEmblem = Armory::$cDB->selectRow("SELECT `BackgroundColor` AS `background`, `BorderColor` AS `borderColor`, `BorderStyle` AS `borderStyle`, `EmblemColor` AS `iconColor`, `EmblemStyle` AS `iconStyle` FROM `arena_team` WHERE `arenateamid`=%d", $teamId);

            // Displaying correct Team Emblem
            // We have DECIMAL value here in DB (4294106805 e.g.)
            // We need to reduce it to 255 (4294106550)
            // Then convert it to HEX (FFF2DDB6)
            // Remove 2 first symbols FF (F2DDB6)
            // And somehow add '0x' substring to our HEX value (0xF2DDB6).
            // If I'm doing it wrong (and I'm totally sure that I'm doing it in wrong way),
            // please report on GitHub.com/Shadez/wowarmory/issues/

            $arenaTeamEmblem['background'] = '0x' . substr(dechex($arenaTeamEmblem['background']-255), 2);
            $arenaTeamEmblem['borderColor'] = '0x' . substr(dechex($arenaTeamEmblem['borderColor']-255), 2);
            $arenaTeamEmblem['iconColor'] = '0x' . substr(dechex($arenaTeamEmblem['iconColor']-255), 2);
            return $arenaTeamEmblem;
        }
        elseif(is_object($db)) {
            $arenaTeamEmblem = $db->selectRow("SELECT `BackgroundColor` AS `background`, `BorderColor` AS `borderColor`, `BorderStyle` AS `borderStyle`, `EmblemColor` AS `iconColor`, `EmblemStyle` AS `iconStyle` FROM `arena_team` WHERE `arenateamid`=%d", $teamId);
            $arenaTeamEmblem['background'] = '0x' . substr(dechex($arenaTeamEmblem['background']-255), 2);
            $arenaTeamEmblem['borderColor'] = '0x' . substr(dechex($arenaTeamEmblem['borderColor']-255), 2);
            $arenaTeamEmblem['iconColor'] = '0x' . substr(dechex($arenaTeamEmblem['iconColor']-255), 2);
            return $arenaTeamEmblem;
        }
    }

    /**
     * Count all arena teams (by type) in all available realms.
     * @category Arenateams class
     * @access   public
     * @param    int $type
     * @return   int
     **/
    public function CountArenaTeams($type) {
        $summary = 0;
        foreach(Armory::$realmData as $realm_info) {
            $db = new Armory::$dbClass($realm_info['host_characters'], $realm_info['user_characters'], $realm_info['pass_characters'], $realm_info['port_characters'], $realm_info['name_characters'], $realm_info['charset_characters']);
            $current_count = $db->selectCell("SELECT COUNT(`arenateamid`) FROM `arena_team` WHERE `type`=%d", $type);
            $summary += $current_count;
        }
        return $summary;
    }

    /**
     * Returns number of pages (arena ladder)
     * @category Arenateams class
     * @access   public
     * @param    int $type
     * @return   int
     **/
    public function CountPageNum($type) {
        return max(1, (int) ceil(self::CountArenaTeams($type) / 20));
    }

    /**
     * Sets game id (arena chart)
     * @category Arenateams class
     * @access   public
     * @param    int $gameid
     * @return   bool
     **/
    public function SetGameID($gameid) {
        $this->gameid = $gameid;
        return true;
    }

    /**
     * Returns game id (arena ladder)
     * @category Arenateams class
     * @access   public
     * @return   int
     **/
    public function GetGameID() {
        return $this->gameid;
    }

    /**
     * Rated arena match history recorded by the optional mod-armory
     * module in armory_arena_history. Without the module (or before
     * the first recorded match) every method below quietly returns
     * empty/false and the pages show their notice with the team's
     * current record instead.
     * @category Arenateams class
     * @access   public
     * @return   bool
     **/
    public function MatchHistoryAvailable() {
        if(!$this->arenateamid) {
            return false;
        }
        Armory::$cDB->SkipNextError();
        return (bool) Armory::$cDB->selectCell(
            "SELECT 1 FROM `armory_arena_history` WHERE `winnerTeamId`=%d OR `loserTeamId`=%d LIMIT 1",
            $this->arenateamid, $this->arenateamid);
    }

    /**
     * Recent recorded matches for the current team, newest first,
     * normalized to this team's point of view.
     * @param    int $limit
     * @return   array
     **/
    public function GetRecentArenaGames($limit = 10) {
        $games = array();
        foreach(self::GetArenaHistoryRows($limit) as $row) {
            $games[] = self::NormalizeHistoryRow($row);
        }
        return $games;
    }

    private function GetArenaHistoryRows($limit = 500) {
        if(!$this->arenateamid) {
            return array();
        }
        Armory::$cDB->SkipNextError();
        $rows = Armory::$cDB->select(
            "SELECT * FROM `armory_arena_history` WHERE `winnerTeamId`=%d OR `loserTeamId`=%d "
            . "ORDER BY `matchTime` DESC, `id` DESC LIMIT %d",
            $this->arenateamid, $this->arenateamid, (int) $limit);
        return is_array($rows) ? $rows : array();
    }

    private function NormalizeHistoryRow($row) {
        $is_winner = (int) $row['winnerTeamId'] === (int) $this->arenateamid;
        $opponent_id = $is_winner ? (int) $row['loserTeamId'] : (int) $row['winnerTeamId'];
        $opponent_name = $is_winner ? $row['loserTeamName'] : $row['winnerTeamName'];
        return array(
            'id' => (int) $row['id'],
            'matchTime' => (int) $row['matchTime'],
            'arenaType' => (int) $row['arenaType'],
            'mapId' => (int) $row['mapId'],
            'duration' => (int) $row['duration'],
            'result' => !empty($row['isDraw']) ? 'draw' : ($is_winner ? 'win' : 'loss'),
            'opponentId' => $opponent_id,
            'opponentName' => $opponent_name,
            'ratingBefore' => (int) ($is_winner ? $row['winnerRatingBefore'] : $row['loserRatingBefore']),
            'ratingAfter' => (int) ($is_winner ? $row['winnerRatingAfter'] : $row['loserRatingAfter']),
            'ratingChange' => (int) ($is_winner ? $row['winnerRatingChange'] : $row['loserRatingChange']),
            'opponentRatingBefore' => (int) ($is_winner ? $row['loserRatingBefore'] : $row['winnerRatingBefore']),
            'opponentRatingAfter' => (int) ($is_winner ? $row['loserRatingAfter'] : $row['winnerRatingAfter']),
            'teamUrl' => sprintf('r=%s&t=%s', urlencode(Armory::$currentRealmInfo['name']), urlencode($opponent_name)),
        );
    }

    private function ExistingTeamIds($team_ids) {
        $existing = array();
        $team_ids = array_values(array_unique(array_filter(array_map('intval', $team_ids))));
        if(!$team_ids) {
            return $existing;
        }
        Armory::$cDB->SkipNextError();
        $rows = Armory::$cDB->select(
            "SELECT `arenaTeamId` AS `id` FROM `arena_team` WHERE `arenaTeamId` IN (%s)",
            implode(',', $team_ids));
        if(is_array($rows)) {
            foreach($rows as $row) {
                $existing[(int) $row['id']] = true;
            }
        }
        return $existing;
    }

    public static function ArenaMapName($map_id) {
        $maps = array(
            559 => 'Nagrand Arena',
            562 => "Blade's Edge Arena",
            572 => 'Ruins of Lordaeron',
            617 => 'Dalaran Arena',
            618 => 'The Ring of Valor',
        );
        return isset($maps[$map_id]) ? $maps[$map_id] : 'Arena';
    }

    /**
     * Single recorded match for arena-game.php.
     * @category Arenateams class
     * @access   public
     * @return   array|bool
     **/
    public function GetGameInfo() {
        if(!$this->gameid) {
            return false;
        }
        Armory::$cDB->SkipNextError();
        $row = Armory::$cDB->selectRow(
            "SELECT * FROM `armory_arena_history` WHERE `id`=%d LIMIT 1", (int) $this->gameid);
        if(!$row) {
            return false;
        }
        $existing = self::ExistingTeamIds(array($row['winnerTeamId'], $row['loserTeamId']));
        $make_team = function($team_id, $team_name, $result, $rating_after, $rating_change) use ($existing) {
            $team = array(
                'name' => $team_name,
                'realm' => Armory::$currentRealmInfo['name'],
                'result' => $result,
                'ratingNew' => (int) $rating_after,
                'ratingDelta' => (int) $rating_change,
                'deleted' => isset($existing[(int) $team_id]) ? 'false' : 'true',
                'teamUrl' => sprintf('r=%s&t=%s', urlencode(Armory::$currentRealmInfo['name']), urlencode($team_name)),
                'emblemBackground' => '0x000000',
                'emblemBorderColor' => '0x000000',
                'emblemIconColor' => '0xFFFFFF',
                'emblemIconStyle' => 1,
            );
            if(isset($existing[(int) $team_id])) {
                $emblem = $this->GetArenaTeamEmblem((int) $team_id);
                if(is_array($emblem)) {
                    $team['emblemBackground'] = $emblem['background'];
                    $team['emblemBorderColor'] = $emblem['borderColor'];
                    $team['emblemIconColor'] = $emblem['iconColor'];
                    $team['emblemIconStyle'] = $emblem['iconStyle'];
                }
            }
            return array('teamData' => $team, 'members' => array());
        };
        return array(
            'gameData' => array(
                'id' => (int) $row['id'],
                'teamSize' => (int) $row['arenaType'],
                'map' => self::ArenaMapName((int) $row['mapId']),
                'matchStartTime' => ((int) $row['matchTime'] - (int) $row['duration']) * 1000,
                'matchLength' => (int) $row['duration'],
                'realmOffset' => 0,
                'battleGroup' => Armory::$armoryconfig['defaultBGName'],
                'isDraw' => !empty($row['isDraw']) ? 'true' : 'false',
            ),
            $make_team($row['winnerTeamId'], $row['winnerTeamName'], 'win', $row['winnerRatingAfter'], $row['winnerRatingChange']),
            $make_team($row['loserTeamId'], $row['loserTeamName'], 'loss', $row['loserRatingAfter'], $row['loserRatingChange']),
        );
    }

    /**
     * Checks is team exists
     * @category Arenateams class
     * @access   public
     * @param    int $teamId
     * @return   bool
     **/
    public function TeamExists($teamId) {
        return Armory::$cDB->selectCell("SELECT 1 FROM `arena_team` WHERE `arenateamid`=%d LIMIT 1", $teamId);
    }

    /**
     * Builds game list for current arena team from the recorded
     * match history, oldest first for the rating graph/table.
     * @category Arenateams class
     * @access   public
     * @return   array
     **/
    public function BuildGameChart() {
        $rows = array_reverse(self::GetArenaHistoryRows(500));
        $opponent_ids = array();
        $games = array();
        foreach($rows as $row) {
            $game = self::NormalizeHistoryRow($row);
            $opponent_ids[] = $game['opponentId'];
            $games[] = $game;
        }
        $existing = self::ExistingTeamIds($opponent_ids);
        $chart = array();
        foreach($games as $game) {
            $chart[] = array(
                'id' => $game['id'],
                'ot' => $game['opponentName'],
                'r' => $game['ratingAfter'],
                'rd' => $game['ratingChange'],
                'result' => $game['result'],
                'st' => $game['matchTime'] * 1000,
                'duration' => $game['duration'],
                'mapId' => $game['mapId'],
                'realmOffset' => 0,
                'deleted' => isset($existing[$game['opponentId']]) ? 'false' : 'true',
                'teamUrl' => $game['teamUrl'],
            );
        }
        return $chart;
    }

    /**
     * Build opponents list for current arena team, aggregated from
     * the recorded match history.
     * @category Arenateams class
     * @access   public
     * @return   array
     **/
    public function BuildOpposingTeamList() {
        $opponents = array();
        foreach(self::GetArenaHistoryRows(1000) as $row) {
            $game = self::NormalizeHistoryRow($row);
            $key = $game['opponentId'];
            if(!isset($opponents[$key])) {
                $opponents[$key] = array(
                    'teamName' => $game['opponentName'],
                    'realm' => Armory::$currentRealmInfo['name'],
                    'games' => 0,
                    'wins' => 0,
                    'losses' => 0,
                    'draws' => 0,
                    'rd' => 0,
                    'teamUrl' => $game['teamUrl'],
                    'opponentId' => $key,
                );
            }
            $opponents[$key]['games']++;
            if($game['result'] === 'win') {
                $opponents[$key]['wins']++;
            }
            elseif($game['result'] === 'loss') {
                $opponents[$key]['losses']++;
            }
            else {
                $opponents[$key]['draws']++;
            }
            $opponents[$key]['rd'] += $game['ratingChange'];
        }
        $existing = self::ExistingTeamIds(array_keys($opponents));
        $list = array();
        foreach($opponents as $opponent) {
            $opponent['winPer'] = $opponent['games'] > 0
                ? round(($opponent['wins'] / $opponent['games']) * 100) : 0;
            $opponent['deleted'] = isset($existing[$opponent['opponentId']]) ? 'false' : 'true';
            unset($opponent['opponentId']);
            $list[] = $opponent;
        }
        usort($list, function($a, $b) { return $b['games'] - $a['games']; });
        return $list;
    }
}
?>
