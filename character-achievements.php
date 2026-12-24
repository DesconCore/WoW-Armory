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
if(isset($_GET['c'])) {
    define('load_mangos_class', true);
}
if(!@include('includes/armory_loader.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
// HTML page (migrated from XML/XSLT, same markup and CSS). The
// async category fragment stays a single-root text/xml response,
// as _js/achievements.js reads it through responseXML.
if(!@include('includes/html/character-achievements-page.php')) {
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
if($characters->GetGUID() > 0 && $isCharacter && Armory::$armoryconfig['useCache'] == true
    && !isset($_GET['skipCache'])) {
    $cache_page = $achievement_category > 0
        ? 'character-achievements-c' . $achievement_category . '-html'
        : 'character-achievements-html';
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
            ? 'character-achievements' : 'character-achievements');
}

if($achievement_category > 0) {
    $pages = false;
    if(is_array($comparison)) {
        $pages = array();
        foreach($comparison as $char) {
            $pages[] = $char->GetAchievementMgr()
                ->LoadAchievementPage($achievement_category,
                    ($char->GetFaction() == 1) ? 0 : 1);
        }
    }
    $achievements_page = $achievements->LoadAchievementPage(
        $achievement_category,
        ($characters->GetFaction() == 1) ? 0 : 1);
    if($achievement_category == 81 && is_array($comparisonData)) {
        // Generate all available achievements
        $owner_fos = $achievements->BuildFoSListForComparison($pages);
        $pages = $owner_fos;
        $achievements_page = $owner_fos[0];
    }
    $normalized = array();
    foreach(array('completed', 'incompleted') as $section) {
        if(!isset($achievements_page[$section])
            || !is_array($achievements_page[$section])) {
            continue;
        }
        foreach($achievements_page[$section] as $achievement) {
            if(isset($achievement['display'])
                && $achievement['display'] == 0) {
                continue;
            }
            $data = isset($achievement['data'])
                && is_array($achievement['data'])
                ? $achievement['data'] : array();
            if(is_array($pages)) {
                if($section === 'completed') {
                    // The old XML carried only these fields for
                    // completed comparison achievements.
                    $data = array(
                        'desc' => isset($data['desc'])
                            ? $data['desc'] : null,
                        'icon' => isset($data['icon'])
                            ? $data['icon'] : null,
                        'title' => isset($data['title'])
                            ? $data['title'] : null
                    );
                }
                $cells = array();
                foreach($pages as $page) {
                    $date = null;
                    if(isset($achievement['data']['id'])
                        && isset($page['completed']
                            [$achievement['data']['id']]['data']
                            ['dateCompleted'])
                        && $page['completed']
                            [$achievement['data']['id']]['data']
                            ['dateCompleted'] != null) {
                        $date = $page['completed']
                            [$achievement['data']['id']]['data']
                            ['dateCompleted'];
                    }
                    $cells[] = $date;
                }
                $normalized[] = array('data' => $data,
                    'c' => $cells);
            }
            else {
                $normalized[] = array(
                    'data' => $data,
                    'criteria' => isset($achievement['criteria'])
                        ? $achievement['criteria'] : array(),
                    'tree' => isset($achievement['achievement_tree'])
                        ? $achievement['achievement_tree'] : array()
                );
            }
        }
    }
    ArmoryHtmlShowAchievementsAsync($normalized, is_array($pages),
        $cache_id, $cache_data);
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
$summary = array('c' => array(), 'categories' => array(),
    'last' => array());
if(is_array($comparison)) {
    foreach($comparison as $char) {
        $info_summary = $char->GetAchievementMgr()
            ->GetSummaryAchievementData(0);
        $summary['c'][] = is_array($info_summary)
            ? $info_summary : array();
    }
}
elseif($isCharacter) {
    $info_summary = $achievements->GetSummaryAchievementData(0);
    $summary['c'][] = is_array($info_summary)
        ? $info_summary : array();
}
$info_categories = array(92, 96, 97, 95, 168, 169, 201, 155, 81);
foreach($info_categories as $info_category) {
    $cells = array();
    if(is_array($comparison)) {
        foreach($comparison as $char) {
            $comp_category = $char->GetAchievementMgr()
                ->GetSummaryAchievementData($info_category);
            if($comp_category) {
                $cells[] = $comp_category;
            }
        }
    }
    elseif($isCharacter) {
        $current_category = $achievements
            ->GetSummaryAchievementData($info_category);
        if($current_category) {
            $cells[] = $current_category;
        }
    }
    $summary['categories'][] = $cells;
}
// Last 5 achievements
if($isCharacter) {
    $last_achievements = $achievements->GetLastAchievements();
    if(is_array($last_achievements)) {
        $summary['last'] = $last_achievements;
    }
}
$root_categories = $isCharacter
    ? $achievements->BuildCategoriesTree() : array();
ArmoryHtmlShowAchievementsPage($tabUrl, $headers, $summary,
    is_array($root_categories) ? $root_categories : array(),
    $cache_id, $cache_data);
?>
