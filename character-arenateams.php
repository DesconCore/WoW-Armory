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
define('load_arenateams_class', true);
if(!@include('includes/armory_loader.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
// HTML page (migrated from XML/XSLT, same markup and CSS).
if(!@include('includes/html/character-arenateams-page.php')) {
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
if($characters->GetGUID() > 0 && $isCharacter && Armory::$armoryconfig['useCache'] == true
    && !isset($_GET['skipCache'])) {
    $cache_id = $utils->GenerateCacheId('character-arenateams-html',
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
        'character-arenateams');
}

$achievements = $characters->GetAchievementMgr();
$arenateams->guid = $characters->GetGUID();
if(!$isCharacter) {
    ArmoryHtmlShowArenaTeamsPage($tabUrl, false, array());
}
$character_title = $characters->GetChosenTitleInfo();
$character_element = $characters->GetHeader();
if(isset($character_element['guildUrl'])) {
    // Write-raw locales carried &amp; in the XML attribute; the
    // HTML renderer escapes the plain URL itself.
    $character_element['guildUrl'] = str_replace('&amp;', '&',
        $character_element['guildUrl']);
}
$character_arenateams = $arenateams->GetCharacterArenaTeamInfo();
ArmoryHtmlShowArenaTeamsPage($tabUrl, $character_element,
    is_array($character_arenateams) ? $character_arenateams : array(),
    $cache_id, $cache_data);
?>
