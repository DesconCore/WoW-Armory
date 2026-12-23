<?php

/**
 * @package World of Warcraft Armory
 * @version Release 4.50
 * @revision 456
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
define('load_characters_class', true);
define('load_mangos_class', true);
define('load_items_class', true);
define('load_search_class', true);
if(!@include('includes/armory_loader.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
$advancedItemsSearch = false;
$findGearUpgrade     = false;
if(isset($_GET['searchQuery'])) {
    if(mb_strlen(urldecode($_GET['searchQuery']), 'UTF-8') < 2) {
        include_once(__ARMORYDIRECTORY__ . '/includes/html/error-page.php');
        ArmoryHtmlShowErrorPage();
    }
    elseif(mb_strlen(urldecode($_GET['searchQuery']), 'UTF-8') < 4) {
        // Search items with mb_strlen() > 4 only (offlike).
        $search->itemSearchSkip = true;
    }
    $search->SetSearchQuery($utils->escape($_GET['searchQuery']));
}
// Old links (e.g. arena calculator item costs) wrap the filters in fl[...].
if(isset($_GET['fl']) && is_array($_GET['fl'])) {
    foreach($_GET['fl'] as $fl_key => $fl_value) {
        if(!isset($_GET[$fl_key])) {
            $_GET[$fl_key] = $fl_value;
        }
    }
}
if(isset($_GET['source'])) {
    $advancedItemsSearch = true;
    $search->get_array = $_GET;
}
// Item search without any filter (e.g. an old or hand-typed
// search.xml?searchType=items link) opens the unfiltered advanced
// item listing instead of the error page.
if(!isset($_GET['searchQuery']) && !isset($_GET['source']) && !isset($_GET['pi']) && !isset($_GET['rrt'])
    && isset($_GET['searchType']) && $_GET['searchType'] == 'items') {
    $_GET['source'] = 'all';
    $_GET['type'] = 'all';
    $advancedItemsSearch = true;
    $search->get_array = $_GET;
}
if(isset($_GET['pi']) && is_numeric($_GET['pi']) && $_GET['pi'] > 0) {
    $findGearUpgrade = true;
    $itemID = (int) $_GET['pi'];
    $characters->SetOptions(LOAD_NOTHING);
    $characters->BuildCharacter($_GET['pn'], $utils->GetRealmIdByName($_GET['pr']), false);
    if(!$characters->CheckPlayer()) {
        $plLevel = 80;
    }
    else {
        $plLevel = $characters->GetLevel();
    }
}
if(isset($_GET['rrt']) && $_GET['rrt'] == 'hm') {
    $search->heirloom = true;
}
if(!isset($_GET['searchQuery']) && !isset($_GET['source']) && !isset($_GET['pi']) && !isset($_GET['rrt'])) {
    include_once(__ARMORYDIRECTORY__ . '/includes/html/error-page.php');
    ArmoryHtmlShowErrorPage();
}
// HTML page (migrated from XML/XSLT, same markup and CSS).
if(!@include('includes/html/search-page.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
$totalCount = 0;
$selected = null;
if($count_characters = $search->PerformCharactersSearch(true)) {
    $totalCount = $totalCount+$count_characters;
    $selected = 'characters';
}
if($count_guilds = $search->PerformGuildsSearch(true)) {
    $totalCount = $totalCount+$count_guilds;
    if($selected != 'characters') {
        $selected = 'guilds';
    }
}
if($count_teams = $search->PerformArenaTeamsSearch(true)) {
    $totalCount = $totalCount+$count_teams;
    if($selected != 'characters') {
        $selected = 'arenateams';
    }
}
if($advancedItemsSearch) {
    if($count_items = $search->PerformAdvancedItemsSearch(true)) {
        $totalCount = $totalCount+$count_items;
        if($selected != 'characters') {
            $selected = 'items';
        }
    }
}
elseif($findGearUpgrade) {
    if($count_items = $search->PerformItemsSearch(true, $itemID, $plLevel)) {
        $totalCount = $totalCount+$count_items;
        if($selected != 'characters') {
            $selected = 'items';
        }
    }
}
else {
    if($count_items = $search->PerformItemsSearch(true)) {
        $totalCount = $totalCount+$count_items;
        if($selected != 'characters') {
            $selected = 'items';
        }
    }
}
if(isset($_GET['selectedTab'])) {
    $selected = $_GET['selectedTab'];
}
$searchType = (isset($_GET['searchType'])) ? $_GET['searchType'] : 'characters';
$searchData = array(
    'totalCount' => $totalCount,
    'selected' => $selected,
    'tabs' => array(
        array('count' => $count_characters,
            'label' => 'armory.tabs.characters', 'type' => 'characters'),
        array('count' => $count_teams,
            'label' => 'armory.tabs.arenateams', 'type' => 'arenateams'),
        array('count' => $count_items,
            'label' => 'armory.tabs.items', 'type' => 'items'),
        array('count' => $count_guilds,
            'label' => 'armory.tabs.guilds', 'type' => 'guilds'),
    ),
    'searchType' => $searchType,
    'searchText' => urlencode((string)$search->GetSearchQuery()),
    'searchString' => $search->GetSearchQuery(),
    'filters' => null,
    'characters' => null,
    'guilds' => null,
    'arenaTeams' => null,
    'items' => null,
);
if(isset($_GET['source'])) {
    $searchData['filters'] = array();
    $maxCount = 30;
    $filtersCount = 0;
    foreach($_GET as $filter_get_key => $filter_get_value) {
        if($filtersCount >= $maxCount) {
            break;
        }
        if(is_string($filter_get_key) && is_string($filter_get_value)) {
            $searchData['filters'][] = array(
                'name' => $filter_get_key, 'value' => $filter_get_value);
        }
        $filtersCount++;
    }
}
if($count_characters > 0 && $selected == 'characters') {
    $characters_search = $search->PerformCharactersSearch();
    if(is_array($characters_search)) {
        $searchData['characters'] = $characters_search;
    }
}
if($count_guilds > 0 && $selected == 'guilds') {
    $guilds_search = $search->PerformGuildsSearch();
    if(is_array($guilds_search)) {
        $searchData['guilds'] = $guilds_search;
    }
}
if($count_teams && $selected == 'arenateams') {
    $teams_search = $search->PerformArenaTeamsSearch();
    if(is_array($teams_search)) {
        $searchData['arenaTeams'] = $teams_search;
    }
}
if($count_items > 0 && $selected == 'items') {
    if($advancedItemsSearch) {
        $items_search = $search->PerformAdvancedItemsSearch();
    }
    elseif($findGearUpgrade) {
        $items_search = $search->PerformItemsSearch(false, $itemID, $plLevel);
    }
    else {
        $items_search = $search->PerformItemsSearch();
    }
    if(is_array($items_search)) {
        $searchData['items'] = $items_search;
    }
}
ArmoryHtmlShowSearchPage($searchData);
?>
