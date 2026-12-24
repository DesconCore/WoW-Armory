<?php

/**
 * @package World of Warcraft Armory
 * @version Release 4.50
 * @revision 465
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
// HTML page (migrated from XML/XSLT, same markup and CSS). The
// async category fragment stays a single-root text/xml response,
// as _js/achievements.js reads it through responseXML.
if(!@include('includes/html/character-statistics-page.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
$achievement_category = isset($_GET['c']) ? (int) $_GET['c'] : 0;
$name = isset($_GET['n']) ? $_GET['n']
    : (isset($_GET['cn']) ? $_GET['cn'] : false);
if(!isset($_GET['r'])) {
    $_GET['r'] = false;
}
$comparisonData = false;
$comparison = false;
// Check for achievement comparison
if($comparisonData = $utils->IsAchievementsComparison()) {
    $comparison = array();
    $i = 0;
    foreach($comparisonData as $char) {
        $comparison[$i] = new Characters();
        $comparison[$i]->BuildCharacter($char['name'],
            $utils->GetRealmIdByName($char['realm']), true);
        if(!$comparison[$i]->CheckPlayer()) {
            array_pop($comparison);
        }
        else {
            $i++;
        }
    }
    $name = $comparisonData[0]['name'];
}
$realmId = $utils->GetRealmIdByName($_GET['r']);
$characters->BuildCharacter($name, $realmId, true, true);
$isCharacter = $characters->CheckPlayer();
$achievements = $characters->GetAchievementMgr();
if($_GET['r'] === false || !$characters->GetRealmName()) {
    $isCharacter = false;
}
$tabUrl = $characters->GetUrlString();
// Get page cache. The cache ids carry an -html suffix so a page
// cached as XML by the old XSLT version is never served as HTML.
$cache_id = null;
$cache_data = null;
if($isCharacter && Armory::$armoryconfig['useCache'] == true
    && !isset($_GET['skipCache'])) {
    $cache_page = $achievement_category > 0
        ? 'character-statistics-c' . $achievement_category . '-html'
        : 'character-statistics-html';
    if(is_array($comparisonData)) {
        $cache_id = $utils->GenerateCacheId($cache_page,
            $utils->GenerateCacheIdForComparisons($comparisonData));
    }
    else {
        $cache_id = $utils->GenerateCacheId($cache_page,
            $characters->GetName(), $characters->GetRealmName());
    }
    if($cached_html = $utils->GetCache($cache_id)) {
        header('Content-Type: '
            . ($achievement_category > 0
                ? 'text/xml' : 'text/html; charset=UTF-8'));
        echo $cached_html;
        echo sprintf('<!-- Restored from cache; id: %s -->',
            $cache_id);
        exit;
    }
    $cache_data = $utils->GenerateCacheData(
        $characters->GetName(), $characters->GetGUID(),
        $achievement_category > 0
            ? 'character-achievements' : 'character-statistics');
}

if($achievement_category > 0) {
    $category_name = Armory::$aDB->selectCell(
        "SELECT `name_%s` FROM `ARMORYDBPREFIX_achievement_category`"
        . " WHERE `id`=%d",
        Armory::GetLocale(), $achievement_category);
    $pages = false;
    if(is_array($comparison)) {
        $pages = array();
        foreach($comparison as $char) {
            $pages[] = $char->GetAchievementMgr()
                ->LoadStatisticsPage($achievement_category,
                    ($char->GetFaction() == 1) ? 0 : 1);
        }
    }
    $statistics_page = $achievements->LoadStatisticsPage(
        $achievement_category,
        ($characters->GetFaction() == 1) ? 0 : 1);
    $normalized = array();
    if($statistics_page) {
        foreach($statistics_page as $stat) {
            if(is_array($pages)) {
                $cells = array();
                foreach($pages as $page) {
                    if(isset($page[$stat['id']])) {
                        $quantity = $page[$stat['id']]['quantity'];
                        if($quantity == null || $quantity == 0) {
                            $quantity = '--';
                        }
                        $cells[] = array('id' => $stat['id'],
                            'quantity' => $quantity);
                    }
                    else {
                        $cells[] = array();
                    }
                }
                $normalized[] = array('name' => $stat['name'],
                    'c' => $cells);
            }
            else {
                $normalized[] = $stat;
            }
        }
    }
    ArmoryHtmlShowStatisticsAsync($category_name, $normalized,
        is_array($pages), $cache_id, $cache_data);
}
$headers = array();
if($isCharacter) {
    $character_title = $characters->GetChosenTitleInfo();
    if(is_array($comparison)) {
        foreach($comparison as $char) {
            $headers[] = $char->GetHeader();
        }
    }
    else {
        $headers[] = $characters->GetHeader();
    }
    foreach($headers as $header_index => $header_value) {
        if(isset($header_value['guildUrl'])) {
            // Write-raw locales carried &amp; in the XML
            // attribute; the HTML renderer escapes the plain
            // URL itself.
            $headers[$header_index]['guildUrl'] =
                str_replace('&amp;', '&',
                    $header_value['guildUrl']);
        }
    }
}
$statistics = array();
if($isCharacter) {
    $summary_data = $achievements
        ->GetSummaryDataForStatisticsPage();
    if(is_array($summary_data)) {
        if(is_array($comparison)) {
            $summary = array();
            foreach($comparison as $char) {
                $summary[] = $char->GetAchievementMgr()
                    ->GetSummaryDataForStatisticsPage();
            }
            foreach($summary_data as $summ) {
                $cells = array();
                foreach($summary as $sChar) {
                    if(isset($sChar[$summ['id']])) {
                        $cells[] = array(
                            'id' => $sChar[$summ['id']]['id'],
                            'quantity' =>
                                $sChar[$summ['id']]['quantity']
                        );
                    }
                }
                $statistics[] = array('name' => $summ['name'],
                    'c' => $cells);
            }
        }
        else {
            foreach($summary_data as $summ) {
                $statistics[] = array(
                    'id' => $summ['id'],
                    'name' => $summ['name'],
                    'quantity' => $summ['quantity']
                );
            }
        }
    }
}
$root_categories = $isCharacter
    ? $achievements->BuildStatisticsCategoriesTree() : array();
ArmoryHtmlShowStatisticsPage($tabUrl, $headers, $statistics,
    is_array($root_categories) ? $root_categories : array(),
    $cache_id, $cache_data);
?>
