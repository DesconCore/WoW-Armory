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

define('__ARMORY__', true);
define('load_arenateams_class', true);
define('load_characters_class', true);
if(!@include('includes/armory_loader.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
// HTML page (migrated from XML/XSLT, same markup and CSS).
if(!@include('includes/html/arena-ladder-page.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
if(!isset($_GET['ts'])) {
    $current_type = 2;
}
else {
    $current_type = (int) $_GET['ts'];
}
if(!isset($_GET['p'])) {
    $page = 1;
}
else {
    $page = (int) $_GET['p'];
}
$maxPage = $arenateams->CountPageNum($current_type);
if($page > $maxPage) {
    $page = 1;
}
$sortDir = (isset($_GET['sd'])) ? $_GET['sd'] : 'a';
$sortField = (isset($_GET['sf'])) ? $_GET['sf'] : 'rating';

$ladder_result = array(
    'battleGroup'      => Armory::$armoryconfig['defaultBGName'],
    'filterField'      => null,
    'filterValue'      => null,
    'level'            => 80,
    'maxPage'          => $maxPage,
    'page'             => $page,
    'sortDir'          => $sortDir,
    'sortField'        => $sortField,
    'teamSize'         => $current_type,
    'url'              => sprintf('b=%s&ts=%d', urlencode(Armory::$armoryconfig['defaultBGName']), $current_type),
    'xmlSchemaVersion' => '1.0'
);
$teams_count = $arenateams->CountArenaTeams($current_type);
if($page == 1) {
    $limit_query = 0;
}
else {
    $page--;
    $limit_query = $page*20;
}
$sort = 'rank';
$type = 'ASC';
if(isset($_GET['sf'])) {
    switch($_GET['sf']) {
        case 'rank':   // rank
        case 'name':   // name
        case 'sgw':    // wins
        case 'sgl':    // lose
        case 'rating': // rating
            if($_GET['sf'] == 'name') {
                $sort = '`arena_team`.`name`';
            }
            elseif($_GET['sf'] == 'sgw') {
                switch(Armory::$currentRealmInfo['type']) {
                    default:
                    case SERVER_MANGOS:
                        $sort = '`arena_team_stats`.`wins2`';
                        break;
                    case SERVER_TRINITY:
                        $sort = '`arena_team`.`weekWins`';
                        break;
                }
            }
            elseif($_GET['sf'] == 'sgl') {
                $sort = 'lose'; // Unique sorting
            }
            else {
                switch(Armory::$currentRealmInfo['type']) {
                    default:
                    case SERVER_MANGOS:
                        $sort = '`arena_team_stats`.`' . $_GET['sf'] .'`';
                        break;
                    case SERVER_TRINITY:
                        $sort = '`arena_team`.`' . $_GET['sf'] .'`';
                        break;
                }
            }
            if(!isset($_GET['sd'])) {
                $type = 'ASC';
            }
            elseif($_GET['sd'] == 'a') {
                $type = 'ASC';
            }
            elseif($_GET['sd'] == 'd') {
                $type = 'DESC';
            }
            break;
    }
}
$teams = $arenateams->BuildArenaLadderList($current_type, $limit_query, false, $sort, $type);
ArmoryHtmlShowArenaLadderPage($ladder_result, $teams ? $teams : array());
exit;
?>
