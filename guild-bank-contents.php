<?php

/**
 * @package World of Warcraft Armory
 * @version Release 4.50
 * @revision 483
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
define('load_guilds_class', true);
define('load_items_class', true);
define('load_item_class', true);
if(!@include('includes/armory_loader.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
$isGuild = $guilds->InitGuild(isset($_GET['gn']) ? $_GET['gn'] : '', Armory::$currentRealmInfo['type']);
if(!$isGuild) {
    include_once(__ARMORYDIRECTORY__ . '/includes/html/error-page.php');
    ArmoryHtmlShowErrorPage();
}
// Guild bank pages are private: only a logged-in account with a
// character in this guild may browse Bank Contents / Bank Log.
// Anyone else -- logged out, or logged in with no character in
// this guild (e.g. a player from another guild) -- goes to the
// login page, with a return link to this bank page. The
// guildBank flag tells login.php to show the form even when a
// session already exists (account switch), instead of bouncing
// straight back here and looping.
if(!$utils->IsAllowedToGuildBank($guilds->GetGuildID(), Armory::$currentRealmInfo['id'])) {
    header('Location: login.xml?guildBank=1&ref=' . urlencode(sprintf('guild-bank-contents.xml?r=%s&gn=%s', Armory::$currentRealmInfo['name'], $guilds->GetGuildName())));
    exit;
}
// Get page cache. The cache id carries an -html suffix so a page
// cached as XML by the old XSLT version is never served as HTML.
$cache_id = null;
$cache_data = null;
if($guilds->GetGuildID() > 0 && $isGuild && Armory::$armoryconfig['useCache'] == true && !isset($_GET['skipCache'])) {
    $cache_id = $utils->GenerateCacheId('guild-bank-contents-html', $guilds->GetGuildName(), Armory::$currentRealmInfo['name']);
    if($cached_html = $utils->GetCache($cache_id, 'guilds')) {
        header('Content-Type: text/html; charset=UTF-8');
        echo $cached_html;
        echo sprintf('<!-- Restored from cache; id: %s -->', $cache_id);
        exit;
    }
    $cache_data = $utils->GenerateCacheData($guilds->GetGuildName(), $guilds->GetGuildID(), 'guild-bank-contents');
}
// HTML page (migrated from XML/XSLT, same markup and CSS).
if(!@include('includes/html/guild-page.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
/** Basic info **/
$guilds->BuildGuildInfo();
$guild_emblem = array(
    'emblemBackground'  => $guilds->GetEmblemBGColor(),
    'emblemBorderColor' => $guilds->GetBorderColor(),
    'emblemBorderStyle' => $guilds->GetBorderStyle(),
    'emblemIconColor'   => $guilds->GetEmblemColor(),
    'emblemIconStyle'   => $guilds->GetEmblemStyle()
);
$guild_header = array(
    'battleGroup'  => Armory::$armoryconfig['defaultBGName'],
    'members'        => $guilds->CountGuildMembers(),
    'faction'      => $guilds->GetGuildFaction(),
    'name'         => $guilds->GetGuildName(),
    'nameUrl'      => sprintf('r=%s&gn=%s', urlencode(Armory::$currentRealmInfo['name']), urlencode($guilds->GetGuildName())),
    'realm'        => Armory::$currentRealmInfo['name'],
    'realmUrl'     => urlencode(Armory::$currentRealmInfo['name']),
    'url'          => sprintf('r=%s&gn=%s', urlencode(Armory::$currentRealmInfo['name']), urlencode($guilds->GetGuildName()))
);
$guild_info = $guilds->GetGuildInfo();
$guild_ranks = $guilds->GetGuildRanks(); // fetched as before; the contents template never used the ranks
$guild_bank_money = $guilds->GetGuildBankMoney();
$guild_bags = $guilds->GetGuildBankTabs();
$bank_items = $guilds->BuildGuildBankItemList();
ArmoryHtmlShowGuildBankContentsPage($guild_header, $guild_emblem, $guild_info, $guild_bags, $bank_items, $guild_bank_money, $cache_id, $cache_data);
?>
