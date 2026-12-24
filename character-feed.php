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
if(!@include('includes/armory_loader.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
// HTML page (migrated from XML/XSLT, same markup and CSS).
if(!@include('includes/html/character-feed-page.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
$name = isset($_GET['n']) ? $_GET['n']
    : (isset($_GET['cn']) ? $_GET['cn'] : false);
if(!isset($_GET['r'])) {
    $_GET['r'] = false;
}
$realmId = $utils->GetRealmIdByName($_GET['r']);
// The XSLT pulled the events in through a character-feed-data.xml
// document() sub-request; load the feed directly instead. The
// other default load options (achievements, info) stay as they
// were for the character header.
$characters->SetOptions(array('load_feeds' => true));
$characters->BuildCharacter($name, $realmId, true, true);
$isCharacter = $characters->CheckPlayer();
if($_GET['r'] === false || !$characters->GetRealmName()) {
    $isCharacter = false;
}
$tabUrl = $characters->GetUrlString();
if(!$isCharacter) {
    ArmoryHtmlShowFeedPage($tabUrl, false, array(), false);
}
$character_title = $characters->GetChosenTitleInfo();
$character_element = $characters->GetHeader();
if(isset($character_element['guildUrl'])) {
    // Write-raw locales carried &amp; in the XML attribute; the
    // HTML renderer escapes the plain URL itself.
    $character_element['guildUrl'] = str_replace('&amp;', '&',
        $character_element['guildUrl']);
}
$character_feed = $characters->GetCharacterFeed(true);
// The owned flag formerly came from a character-model.xml
// document() sub-request.
$owned = $utils->IsAccountHaveCurrentCharacter(
    $characters->GetGUID(), $characters->GetRealmID());
ArmoryHtmlShowFeedPage($tabUrl, $character_element,
    is_array($character_feed) ? $character_feed : array(), $owned);
?>
