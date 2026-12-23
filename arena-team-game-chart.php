<?php

/**
 * @package World of Warcraft Armory
 * @version Release 4.50
 * @revision 450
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

define('__ARMORY__', true);
define('load_arenateams_class', true);
define('load_characters_class', true);
if(!@include('includes/armory_loader.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
// HTML page (migrated from XML/XSLT, same markup and CSS).
if(!@include('includes/html/arena-team-game-chart-page.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
if(!isset($_GET['ts'])) {
    $current_type = 2;
}
else {
    $current_type = (int) $_GET['ts'];
}
$page_fail = false;
if(isset($_GET['t'])) {
    $arenateams->teamname = $utils->escape($_GET['t']);
}
elseif(isset($_GET['select'])) {
    $arenateams->teamname = $utils->escape($_GET['select']);
}
$isTeam = $arenateams->IsTeam();
if(!$isTeam || !$arenateams->teamname) {
    include_once(__ARMORYDIRECTORY__ . '/includes/html/error-page.php');
    ArmoryHtmlShowErrorPage();
}
if($arenateams->teamname && $isTeam && Armory::$armoryconfig['useCache'] == true && !isset($_GET['skipCache'])) {
    $cache_id = $utils->GenerateCacheId('arena-team-game-chart', $arenateams->teamname, Armory::$currentRealmInfo['name']);
    if($cache_data = $utils->GetCache($cache_id, 'arena')) {
        header('Content-Type: text/html; charset=UTF-8');
        echo $cache_data;
        echo sprintf('<!-- Restored from cache; id: %s -->', $cache_id);
        exit;
    }
}
$arenateams->InitTeam();
$team_info = $arenateams->GetArenaTeamInfo();
if(!is_array($team_info)) {
    include_once(__ARMORYDIRECTORY__ . '/includes/html/error-page.php');
    ArmoryHtmlShowErrorPage();
}
$season = array('end' => 'today', 'id' => 8, 'start' => 1265068800000);
$html_cache_data = ArmoryHtmlShowArenaTeamGameChartPage($team_info, $arenateams->BuildGameChart(), $arenateams->MatchHistoryAvailable(), $season);
if(Armory::$armoryconfig['useCache'] == true && !isset($_GET['skipCache'])) {
    // Write cache to file
    $cache_data = $utils->GenerateCacheData($arenateams->teamname, $arenateams->arenateamid, 'arena-team-game-chart');
    $cache_handler = $utils->WriteCache($cache_id, $cache_data, $html_cache_data, 'arena');
}
exit;
?>
