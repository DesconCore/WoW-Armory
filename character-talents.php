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
define('load_characters_class', true);
define('load_achievements_class', true);
if(!@include('includes/armory_loader.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
// HTML page (migrated from XML/XSLT, same markup and CSS).
if(!@include('includes/html/character-talents-page.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
$name = isset($_GET['n']) ? $_GET['n']
    : (isset($_GET['cn']) ? $_GET['cn'] : false);
if(!isset($_GET['r'])) {
    $_GET['r'] = false;
}
$realmId = $utils->GetRealmIdByName($_GET['r']);
$characters->BuildCharacter($name, $realmId, true, true);
$isCharacter = $characters->CheckPlayer();
if($_GET['r'] === false || !$characters->GetRealmName()) {
    $isCharacter = false;
}
$tabUrl = $characters->GetUrlString();
// Get page cache. The cache id carries an -html suffix so a page
// cached as XML by the old XSLT version is never served as HTML.
$cache_id = null;
$cache_data = null;
if($isCharacter && Armory::$armoryconfig['useCache'] == true
    && !isset($_GET['skipCache'])) {
    $cache_id = $utils->GenerateCacheId('character-talents-html',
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
        'character-talents');
}

if(!$isCharacter) {
    ArmoryHtmlShowTalentsPage($tabUrl, false, array());
}
$character_title = $characters->GetChosenTitleInfo();
$character_element = $characters->GetHeader();
if(isset($character_element['guildUrl'])) {
    // Write-raw locales carried &amp; in the XML attribute; the
    // HTML renderer escapes the plain URL itself.
    $character_element['guildUrl'] = str_replace('&amp;', '&',
        $character_element['guildUrl']);
}
$talent_build = $characters->CalculateCharacterTalentBuild();
$talent_points = $characters->CalculateCharacterTalents();
$glyphs = $characters->GetCharacterGlyphs();
$groups = array();
for($i = 0; $i < 2; $i++) {
    $points_i = (isset($talent_points['points'][$i])
        && is_array($talent_points['points'][$i]))
        ? $talent_points['points'][$i] : array();
    $current_tree = $utils->GetMaxArray($points_i);
    $groups[] = array(
        'active' => ($i == $characters->GetActiveSpec()) ? 1 : 0,
        'group' => $i + 1,
        'icon' => $characters->ReturnTalentTreeIcon($current_tree),
        'prim' => $characters->ReturnTalentTreesNames($current_tree),
        'spec' => array(
            'treeOne' => isset($points_i[$characters->GetTalentTab(0)])
                ? $points_i[$characters->GetTalentTab(0)] : 0,
            'treeThree' =>
                isset($points_i[$characters->GetTalentTab(2)])
                ? $points_i[$characters->GetTalentTab(2)] : 0,
            'treeTwo' => isset($points_i[$characters->GetTalentTab(1)])
                ? $points_i[$characters->GetTalentTab(1)] : 0,
            'value' => isset($talent_build[$i])
                ? $talent_build[$i] : ''
        ),
        'glyphs' => isset($glyphs[$i]) ? $glyphs[$i] : array()
    );
}
ArmoryHtmlShowTalentsPage($tabUrl, $character_element, $groups,
    $cache_id, $cache_data);
?>
