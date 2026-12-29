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
define('load_achievements_class', true);
define('load_items_class', true);
define('load_mangos_class', true);
define('load_arenateams_class', true);
define('load_item_class', true);
define('load_itemprototype_class', true);
if(!@include('includes/armory_loader.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
// HTML page (migrated from XML/XSLT, same markup and CSS).
if(!@include('includes/html/character-sheet-page.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
if(isset($_GET['n'])) {
    $name = $_GET['n'];
}
elseif(isset($_GET['cn'])) {
    $name = $_GET['cn'];
}
else {
    $name = false;
}
if(!isset($_GET['r'])) {
    $_GET['r'] = false;
}
$realmId = $utils->GetRealmIdByName($_GET['r']);
$characters->SetOptions(LOAD_ALL);
$characters->BuildCharacter($name, $realmId, true, true);
$isCharacter = $characters->CheckPlayer();
if($_GET['r'] === false || !$characters->GetRealmName()) {
    $isCharacter = false;
}
$tabUrl = $characters->GetUrlString();
// Get page cache. The cache id carries an -html-prof suffix so
// a page cached as XML by the old XSLT version, or as HTML
// before the primary professions block, is never served.
$cache_id = null;
$cache_data = null;
if($isCharacter && Armory::$armoryconfig['useCache'] == true
    && !isset($_GET['skipCache'])) {
    $cache_id = $utils->GenerateCacheId('character-sheet-html-prof',
        $characters->GetName(), $characters->GetRealmName());
    if($cached_html = $utils->GetCache($cache_id)) {
        header('Content-Type: text/html; charset=UTF-8');
        echo $cached_html;
        echo sprintf('<!-- Restored from cache; id: %s -->',
            $cache_id);
        exit;
    }
    $cache_data = $utils->GenerateCacheData(
        $characters->GetName(), $characters->GetGUID(),
        'character-sheet');
}
if(!$isCharacter) {
    ArmoryHtmlShowSheetErrorPage();
}
$character_title = $characters->GetChosenTitleInfo();
$character_element = $characters->GetHeader();
if(isset($character_element['guildUrl'])) {
    // Write-raw locales carried &amp; in the XML attribute; the
    // HTML renderer escapes the plain URL itself.
    $character_element['guildUrl'] = str_replace('&amp;', '&',
        $character_element['guildUrl']);
}
$arenateams->guid = $characters->GetGUID();
$character_arenateams = $arenateams->GetCharacterArenaTeamInfo();
// Paperdoll/3D data.
$paperdoll_items = array();
foreach(array(INV_HEAD, INV_NECK, INV_SHOULDER, INV_SHIRT,
        INV_CHEST, INV_BRACERS, INV_LEGS, INV_BOOTS, INV_BELT,
        INV_GLOVES, INV_RING_1, INV_RING_2, INV_TRINKET_1,
        INV_TRINKET_2, INV_BACK, INV_MAIN_HAND, INV_OFF_HAND,
        INV_RANGED_RELIC, INV_TABARD) as $slotid) {
    $item_info = $characters->GetCharacterItemInfo(
        array('slotid' => $slotid));
    if($item_info && is_array($item_info)) {
        $paperdoll_items[$slotid] = $item_info;
    }
}
// Stats column data.
$sheet_stats = array('base' => array(), 'melee' => array(),
    'ranged' => array(), 'spell' => array(),
    'defenses' => array(),
    'resistances' => $characters->GetCharacterResistances());
foreach(array('strength', 'agility', 'stamina', 'intellect',
        'spirit', 'armor') as $stat) {
    $sheet_stats['base'][$stat] =
        $characters->GetCharacterStat($stat);
}
foreach(array('mainHandDamage', 'offHandDamage',
        'mainHandSpeed', 'offHandSpeed', 'power', 'hitRating',
        'critChance', 'expertise') as $stat) {
    $sheet_stats['melee'][$stat] =
        $characters->GetCharacterStat($stat);
}
foreach(array('weaponSkill', 'damage', 'speed', 'power',
        'hitRating', 'critChance') as $stat) {
    $sheet_stats['ranged'][$stat] =
        $characters->GetCharacterStat($stat, 1);
}
foreach(array('bonusDamage', 'critChance', 'bonusHealing',
        'hitRating', 'penetration', 'manaRegen',
        'hasteRating') as $stat) {
    $sheet_stats['spell'][$stat] =
        $characters->GetCharacterStat($stat, 2);
}
foreach(array('armor', 'defense', 'dodge', 'parry', 'block',
        'resilience') as $stat) {
    $sheet_stats['defenses'][$stat] =
        $characters->GetCharacterStat($stat, 1);
}
// Right column data (talent specs, professions, arena teams)
// plus the feed and owned flag the XSL pulled in through
// document() requests.
// LOAD_ALL already loaded the feed data.
$sheet_specs = array();
$talent_data = $characters->CalculateCharacterTalents();
if($talent_data && is_array($talent_data)) {
    $activeSpec = $characters->GetActiveSpec();
    $specCount = $characters->GetSpecCount();
    for($i = 0; $i < $specCount; $i++) {
        $current_tree = $utils->GetMaxArray(
            $talent_data['points'][$i]);
        $sheet_specs[$i + 1] = array(
            'group' => $i + 1,
            'icon' => $characters->ReturnTalentTreeIcon(
                $current_tree),
            'prim' => $characters->ReturnTalentTreesNames(
                $current_tree),
            'treeOne' => $talent_data['points'][$i]
                [$characters->GetTalentTab(0)],
            'treeTwo' => $talent_data['points'][$i]
                [$characters->GetTalentTab(1)],
            'treeThree' => $talent_data['points'][$i]
                [$characters->GetTalentTab(2)],
        );
        if($activeSpec == $i) {
            $sheet_specs[$i + 1]['active'] = 1;
        }
    }
}
if(!isset($sheet_specs[1])) {
    $sheet_specs[1] = array(
        'group' => 1,
        'icon' => 'ability_seal',
        'prim' => null,
        'treeOne' => 0,
        'treeTwo' => 0,
        'treeThree' => 0,
    );
}
$sheet_feed = $characters->GetCharacterFeed();
ArmoryHtmlShowSheetPage($tabUrl,
    $character_element,
    is_array($character_arenateams)
        ? count($character_arenateams) : 0,
    array(
        'health' => $characters->GetMaxHealth(),
        'secondBar' => $characters->GetSecondBar(),
        'items' => $paperdoll_items,
        'modelConfig' => $characters->GetModelViewerConfig(),
        'stats' => $sheet_stats,
        'rightColumn' => array(
            'specs' => $sheet_specs,
            'professions' =>
                $characters->GetCharacterProfessions(),
            'arenaTeams' => $character_arenateams,
            'feed' => is_array($sheet_feed)
                ? $sheet_feed : array(),
            'owned' => $utils->IsAccountHaveCurrentCharacter(
                $characters->GetGUID(),
                $characters->GetRealmID()),
        ),
        'statsNotice' => $characters->IsStatsMissing()
            ? 'Character stats are estimated from equipment '
            . 'because the server has not saved them yet. '
            . 'Enable PlayerSave.Stats.MinLevel = 1 and '
            . 'PlayerSave.Stats.SaveOnlyOnLogout = 1 in '
            . 'worldserver.conf, restart the world server and '
            . 'log out once with this character to show the '
            . 'real values.'
            : null,
    ), $cache_id, $cache_data);
?>
