<?php

/**
 * HTML search and advanced item search pages.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/search/search.xsl and _layout/items/search.xsl
 * used to produce -- same tabs with counts, item filter form,
 * pager, result tables sorted as the XSLT sorted them and the
 * same related-info column choice includes.xsl made -- from the
 * same search data search.php/item-search.php emitted as XML,
 * inside the same interior page shell, but without building XML
 * or running an XSLT transform. Item tooltips stay as they were:
 * result rows keep the staticTip/itemToolTip classes and ids the
 * existing tooltip JavaScript hooks into.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/page-shell.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/item-filters.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** Escaped localized string; $section may be nested ('items/slots'). */
function ArmoryHtmlSearchEscStr($lang, $section, $id) {
    return ArmoryHtmlEsc(ArmoryHtmlStr($lang, explode('/', $section), $id));
}

/** Attribute value from a result row, '' when absent (as in XSLT). */
function ArmoryHtmlSearchValue($row, $key) {
    return (is_array($row) && isset($row[$key])) ? (string)$row[$key] : '';
}

/**
 * setTipText('...') attribute value. The XSLT interpolated the
 * text into a single-quoted JavaScript string; escape quotes and
 * backslashes as well as HTML so a name cannot break the handler.
 */
function ArmoryHtmlSearchTip($text) {
    return ArmoryHtmlEsc(str_replace(array('\\', "'", "\r", "\n"),
        array('\\\\', "\\'", '', ''), (string)$text));
}

/** Relevance bar cell shared by every result table. */
function ArmoryHtmlSearchRelevanceCell($relevance, $style = '') {
    $relevance = ArmoryHtmlEsc($relevance);
    return '<td' . $style . '><span style="display: none;">' . $relevance
        . '%</span>' . "\n"
        . '<q class="staticTip" onmouseover="setTipText(\'' . $relevance
        . '%\');">' . "\n"
        . '<del class="rel-container"><a><em style="width:' . $relevance
        . '%"></em></a></del>' . "\n"
        . '</q></td>' . "\n";
}

/**
 * Rows in the order the XSLT emitted them: xsl:sort on @relevance
 * with the default text data type, ascending, stable for ties.
 */
function ArmoryHtmlSearchSortByRelevance($rows) {
    if(!is_array($rows)) {
        return array();
    }
    $rows = array_values($rows);
    usort($rows, function($a, $b) {
        return strcmp(ArmoryHtmlSearchValue($a, 'relevance'),
            ArmoryHtmlSearchValue($b, 'relevance'));
    });
    return $rows;
}

/** No-results block (search.xsl noSearchResults). */
function ArmoryHtmlSearchNoResults($lang) {
    return '<div class="full-list notab" style="margin-top: 30px;">' . "\n"
        . '<div class="info-pane">' . "\n"
        . '<div class="generic-content">' . "\n"
        . '<div class="nrcontent">' . "\n"
        . '<div class="noresult-header">'
        . ArmoryHtmlSearchEscStr($lang, 'unsorted',
            'armory.search.label.noSearchResults')
        . '</div>' . "\n"
        . '<div class="noresults">' . "\n"
        . '<h5>'
        . ArmoryHtmlSearchEscStr($lang, 'unsorted',
            'armory.search.label.noSearchResultsText')
        . '</h5>' . "\n"
        . '<div class="default-list">' . "\n"
        . '<ul>' . "\n"
        . '<li>'
        . ArmoryHtmlSearchEscStr($lang, 'unsorted',
            'armory.search.label.search.categories')
        . '</li>' . "\n"
        . '<li>'
        . ArmoryHtmlSearchEscStr($lang, 'unsorted',
            'armory.search.label.search.name')
        . '</li>' . "\n"
        . '</ul>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="noresult-footer"><a href="index.xml">'
        . ArmoryHtmlSearchEscStr($lang, 'unsorted',
            'armory.search.label.search.return')
        . '</a></div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<script>' . "\n"
        . '$(document).ready(function(){ '
        . '$("#armorySearch").val(armory_query.searchQuery); });' . "\n"
        . '</script>' . "\n";
}

/**
 * Tabs and their init script (searchTabs in both XSL files).
 * $data carries selected, tabs, searchType, searchText and
 * filters; $advancedItemSearch selects the items/search.xsl
 * variant, whose single tab is labelled as the advanced item
 * search and shows no count.
 */
function ArmoryHtmlSearchTabs($lang, $data, $advancedItemSearch) {
    $selected = isset($data['selected']) ? (string)$data['selected'] : '';
    $relColIndex = array('characters' => 8, 'guilds' => 4, 'items' => 3,
        'arenateams' => 6);
    $html = '<script type="text/javascript" src="_js/items/functions.js">'
        . '</script>' . "\n"
        . '<script type="text/javascript" src="_js/search/search.js">'
        . '</script>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . '$(document).ready(function(){' . "\n"
        . 'changetype(\'all\');' . "\n"
        . 'var filterValues = [];' . "\n";
    if(isset($data['filters']) && is_array($data['filters'])) {
        foreach($data['filters'] as $filter) {
            $html .= 'filterValues['
                . ArmoryHtmlItemFilterJsString(
                    isset($filter['name']) ? $filter['name'] : '')
                . '] = '
                . ArmoryHtmlItemFilterJsString(
                    isset($filter['value']) ? $filter['value'] : '')
                . ';' . "\n";
        }
    }
    $html .= 'function initSearchr(){ initSearchResults('
        . ArmoryHtmlItemFilterJsString($selected) . ', '
        . ArmoryHtmlItemFilterJsString(
            isset($data['searchText']) ? $data['searchText'] : '') . ', '
        . ArmoryHtmlItemFilterJsString(
            isset($data['itemsPn']) ? $data['itemsPn'] : '')
        . ', filterValues, '
        . ArmoryHtmlItemFilterJsString(isset($relColIndex[$selected])
            ? $relColIndex[$selected] : '')
        . ');  }' . "\n"
        . 'if( Browser.safari || Browser.chrome ) '
        . 'setTimeout(function() { initSearchr() }, 0);' . "\n"
        . 'else initSearchr()' . "\n"
        . '});' . "\n"
        . '</script>' . "\n"
        . '<div class="tabs">' . "\n";
    $searchType = isset($data['searchType']) ? (string)$data['searchType'] : '';
    $searchText = isset($data['searchText']) ? (string)$data['searchText'] : '';
    foreach($data['tabs'] as $tab) {
        if(!($tab['count'] > 0)) {
            continue;
        }
        $html .= '<div class="'
            . (($tab['type'] === $selected) ? 'selected-tab' : 'tab') . '">' . "\n"
            . '<a href="search.xml?searchType=' . ArmoryHtmlEsc($searchType)
            . '&amp;searchQuery=' . ArmoryHtmlEsc($searchText)
            . '&amp;selectedTab=' . ArmoryHtmlEsc($tab['type']) . '">';
        if($advancedItemSearch) {
            $html .= ArmoryHtmlSearchEscStr($lang, 'unsorted',
                    'armory.menu.adv-item-search')
                . ' <span class="tab-count" style="display: inline;"></span>';
        }
        else {
            $count = ($tab['count'] > 200) ? 200 : $tab['count'];
            $html .= ArmoryHtmlSearchEscStr($lang, 'unsorted', $tab['label'])
                . ' <span class="tab-count" style="display: inline;">('
                . ArmoryHtmlEsc($count) . ')</span>';
        }
        $html .= '</a>' . "\n"
            . '</div>' . "\n";
    }
    $html .= '<div class="clear"></div>' . "\n"
        . '</div>' . "\n"
        . '<div class="subTabs" style="height: 1px;">' . "\n"
        . '<div class="upperLeftCorner" style="height: 5px;"></div>' . "\n"
        . '<div class="upperRightCorner" style="height: 5px;"></div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** Character result rows (search.xsl characterResults). */
function ArmoryHtmlSearchCharacterRows($lang, $characters) {
    $html = '<thead>' . "\n"
        . '<tr class="masthead">' . "\n";
    foreach(array(
        array('unsorted', 'armory.labels.character-name', ''),
        array('unsorted', 'armory.labels.level', ''),
        array('unsorted', 'armory.labels.race', ''),
        array('unsorted', 'armory.labels.class', ''),
        array('semicommon', 'faction', ''),
        array('unsorted', 'armory.labels.guild', ''),
        array('semicommon', 'realm', ''),
        array('arena', 'battlegroup', ''),
        array('common', 'search.relevance', ' style="width: 90px;"'),
    ) as $column) {
        $html .= '<th' . $column[2] . '><a>'
            . ArmoryHtmlSearchEscStr($lang, $column[0], $column[1])
            . '<span class=\'sortArw\'> </span></a></th>' . "\n";
    }
    $html .= '</tr>' . "\n"
        . '</thead>' . "\n"
        . '<tbody>' . "\n";
    foreach(ArmoryHtmlSearchSortByRelevance($characters) as $character) {
        $classTxt = ArmoryHtmlStr($lang, 'classes',
            'armory.classes.class.' . ArmoryHtmlSearchValue($character, 'classId')
            . '.' . ArmoryHtmlSearchValue($character, 'genderId'));
        $raceTxt = ArmoryHtmlStr($lang, 'races',
            'armory.races.race.' . ArmoryHtmlSearchValue($character, 'raceId')
            . '.' . ArmoryHtmlSearchValue($character, 'genderId'));
        $factionTxt = ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.faction.'
            . ArmoryHtmlSearchValue($character, 'factionId'));
        $html .= '<tr>' . "\n"
            . '<td><a href="character-sheet.xml?'
            . ArmoryHtmlEsc(ArmoryHtmlSearchValue($character, 'url')) . '">'
            . ArmoryHtmlEsc(ArmoryHtmlSearchValue($character, 'name'))
            . '</a></td>' . "\n"
            . '<td class="rightNum">'
            . ArmoryHtmlEsc(ArmoryHtmlSearchValue($character, 'level'))
            . '</td>' . "\n"
            . '<td style="text-align:right;">' . "\n"
            . '<span style="display: none;">' . ArmoryHtmlEsc($raceTxt)
            . '</span>' . "\n"
            . '<img class="staticTip" onmouseover="setTipText(\''
            . ArmoryHtmlSearchTip($raceTxt)
            . '\');" src="images/icons/race/'
            . ArmoryHtmlEsc(ArmoryHtmlSearchValue($character, 'raceId'))
            . '-' . ArmoryHtmlEsc(ArmoryHtmlSearchValue($character, 'genderId'))
            . '.gif" /></td>' . "\n"
            . '<td>' . "\n"
            . '<span style="display: none;">' . ArmoryHtmlEsc($classTxt)
            . '</span>' . "\n"
            . '<img class="staticTip" onmouseover="setTipText(\''
            . ArmoryHtmlSearchTip($classTxt)
            . '\');" src="images/icons/class/'
            . ArmoryHtmlEsc(ArmoryHtmlSearchValue($character, 'classId'))
            . '.gif" /></td>' . "\n"
            . '<td class="centNum"><img class="staticTip" '
            . 'onmouseover="setTipText(\'' . ArmoryHtmlSearchTip($factionTxt)
            . '\');" src="images/icons/faction/icon-'
            . ArmoryHtmlEsc(ArmoryHtmlSearchValue($character, 'factionId'))
            . '.gif" /></td>' . "\n"
            . '<td><a href="guild-info.xml?'
            . ArmoryHtmlEsc(ArmoryHtmlSearchValue($character, 'guildUrl'))
            . '">' . ArmoryHtmlEsc(ArmoryHtmlSearchValue($character, 'guild'))
            . '</a></td>' . "\n"
            . '<td>' . ArmoryHtmlEsc(ArmoryHtmlSearchValue($character, 'realm'))
            . '</td>' . "\n"
            . '<td>'
            . ArmoryHtmlEsc(ArmoryHtmlSearchValue($character, 'battleGroup'))
            . '</td>' . "\n"
            . ArmoryHtmlSearchRelevanceCell(
                ArmoryHtmlSearchValue($character, 'relevance'))
            . '</tr>' . "\n";
    }
    $html .= '</tbody>' . "\n";
    return $html;
}

/** Guild result rows (search.xsl guildResults). */
function ArmoryHtmlSearchGuildRows($lang, $guilds) {
    $html = '<thead>' . "\n"
        . '<tr class="masthead">' . "\n";
    foreach(array(
        array('unsorted', 'armory.labels.guild', ''),
        array('semicommon', 'realm', ' style="width: 200px;"'),
        array('arena', 'battlegroup', ' style="width: 200px;"'),
        array('semicommon', 'faction', ' style="width: 100px;"'),
        array('common', 'search.relevance', ' style="width: 120px;"'),
    ) as $column) {
        $html .= '<th' . $column[2] . '><a>'
            . ArmoryHtmlSearchEscStr($lang, $column[0], $column[1])
            . '<span class=\'sortArw\'> </span></a></th>' . "\n";
    }
    $html .= '</tr>' . "\n"
        . '</thead>' . "\n"
        . '<tbody>' . "\n";
    foreach(ArmoryHtmlSearchSortByRelevance($guilds) as $guild) {
        $factionTxt = ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.faction.' . ArmoryHtmlSearchValue($guild, 'factionId'));
        $html .= '<tr>' . "\n"
            . '<td><a href="guild-info.xml?'
            . ArmoryHtmlEsc(ArmoryHtmlSearchValue($guild, 'url')) . '">'
            . ArmoryHtmlEsc(ArmoryHtmlSearchValue($guild, 'name'))
            . '</a></td>' . "\n"
            . '<td>' . ArmoryHtmlEsc(ArmoryHtmlSearchValue($guild, 'realm'))
            . '</td>' . "\n"
            . '<td>'
            . ArmoryHtmlEsc(ArmoryHtmlSearchValue($guild, 'battleGroup'))
            . '</td>' . "\n"
            . '<td class="centNum"><img class="staticTip" '
            . 'onmouseover="setTipText(\'' . ArmoryHtmlSearchTip($factionTxt)
            . '\');" src="images/icons/faction/icon-'
            . ArmoryHtmlEsc(ArmoryHtmlSearchValue($guild, 'factionId'))
            . '.gif" /></td>' . "\n"
            . ArmoryHtmlSearchRelevanceCell(
                ArmoryHtmlSearchValue($guild, 'relevance'))
            . '</tr>' . "\n";
    }
    $html .= '</tbody>' . "\n";
    return $html;
}

/** First item filter with the given name, or null. */
function ArmoryHtmlSearchItemFilter($item, $name) {
    if(isset($item['filters']) && is_array($item['filters'])) {
        foreach($item['filters'] as $filter) {
            if(isset($filter['name']) && $filter['name'] === $name) {
                return $filter;
            }
        }
    }
    return null;
}

/** Item result rows (search.xsl itemResults). */
function ArmoryHtmlSearchItemRows($lang, $items) {
    $html = '<thead>' . "\n"
        . '<tr class="masthead">' . "\n";
    foreach(array(
        array('unsorted', 'armory.labels.item', ''),
        array('itemsSearch', 'armory.search.itemLevel',
            ' style="width: 150px;"'),
        array('itemsSearchColumns', 'armory.searchColumn.source',
            ' style="width: 250px;"'),
        array('common', 'search.relevance', ' style="width: 150px;"'),
    ) as $column) {
        $html .= '<th' . $column[2] . '><a>'
            . ArmoryHtmlSearchEscStr($lang, $column[0], $column[1])
            . '<span class=\'sortArw\'> </span></a></th>' . "\n";
    }
    $html .= '</tr>' . "\n"
        . '</thead>' . "\n"
        . '<tbody>' . "\n";
    // Items carry relevance in a filter, not in @relevance, so the
    // XSLT sort left them in search order; keep that order.
    if(is_array($items)) {
        foreach($items as $item) {
            $data = isset($item['data']) ? $item['data'] : array();
            $itemLevel = ArmoryHtmlSearchItemFilter($item, 'itemLevel');
            $source = ArmoryHtmlSearchItemFilter($item, 'source');
            $relevance = ArmoryHtmlSearchItemFilter($item, 'relevance');
            $html .= '<tr>' . "\n"
                . '<td><a id="'
                . ArmoryHtmlEsc(ArmoryHtmlSearchValue($data, 'id'))
                . '" href="item-info.xml?i='
                . ArmoryHtmlEsc(ArmoryHtmlSearchValue($data, 'id'))
                . '" class="rarity'
                . ArmoryHtmlEsc(ArmoryHtmlSearchValue($data, 'rarity'))
                . ' staticTip itemToolTip" style="background: url(\''
                . 'wow-icons/_images/21x21/'
                . ArmoryHtmlEsc(ArmoryHtmlSearchValue($data, 'icon'))
                . '.png\') 0 0 no-repeat; padding: 2px 0 4px 25px;">'
                . ArmoryHtmlEsc(ArmoryHtmlSearchValue($data, 'name'))
                . '</a></td>' . "\n"
                . '<td class="leftNum">'
                . ArmoryHtmlEsc(ArmoryHtmlSearchValue($itemLevel, 'value'))
                . '</td>' . "\n"
                . '<td>' . "\n";
            if(is_array($source) && array_key_exists('areaName', $source)) {
                $html .= '<a href="search.xml?source=dungeon&amp;dungeon='
                    . ArmoryHtmlEsc(ArmoryHtmlSearchValue($source, 'areaKey'))
                    . '&amp;boss=all&amp;difficulty=all&amp;type=all'
                    . '&amp;searchType=items">'
                    . ArmoryHtmlEsc($source['areaName']) . '</a>' . "\n";
            }
            else {
                $html .= ArmoryHtmlSearchEscStr($lang, 'itemsSearchColumns',
                    'armory.searchColumn.'
                    . ArmoryHtmlSearchValue($source, 'value')) . "\n";
            }
            $html .= '</td>' . "\n"
                . ArmoryHtmlSearchRelevanceCell(
                    ArmoryHtmlSearchValue($relevance, 'value'),
                    ' style="text-align:left;"')
                . '</tr>' . "\n";
        }
    }
    $html .= '</tbody>' . "\n";
    return $html;
}

/** Arena team result rows (search.xsl arenaResults). */
function ArmoryHtmlSearchArenaRows($lang, $teams) {
    $html = '<thead>' . "\n"
        . '<tr class="masthead">' . "\n";
    foreach(array(
        array('arena', 'team-name', ' style="width: 100%;"', ''),
        array('unsorted', 'armory.labels.rating', '', ' '),
        array('arena', 'team-type', '', ' '),
        array('semicommon', 'realm', ' style="min-width: 150px;"', ''),
        array('arena', 'battlegroup', ' style="min-width: 150px;"', ''),
        array('semicommon', 'faction', ' style="min-width: 100px;"', ''),
        array('common', 'search.relevance', ' style="width: 120px;"', ''),
    ) as $column) {
        $html .= '<th' . $column[2] . '><a>'
            . ArmoryHtmlSearchEscStr($lang, $column[0], $column[1])
            . $column[3] . '<span class=\'sortArw\'> </span></a></th>' . "\n";
    }
    $html .= '</tr>' . "\n"
        . '</thead>' . "\n"
        . '<tbody>' . "\n";
    foreach(ArmoryHtmlSearchSortByRelevance($teams) as $team) {
        $factionTxt = ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.faction.' . ArmoryHtmlSearchValue($team, 'factionId'));
        $teamSize = ArmoryHtmlEsc(ArmoryHtmlSearchValue($team, 'teamSize'));
        $html .= '<tr>' . "\n"
            . '<td><a href="team-info.xml?'
            . ArmoryHtmlEsc(ArmoryHtmlSearchValue($team, 'url')) . '">'
            . ArmoryHtmlEsc(ArmoryHtmlSearchValue($team, 'name'))
            . '</a></td>' . "\n"
            . '<td class="rightNum"><span style="font-weight: bold">'
            . ArmoryHtmlEsc(ArmoryHtmlSearchValue($team, 'rating'))
            . '</span></td>' . "\n"
            . '<td class="centNum">' . $teamSize
            . ArmoryHtmlSearchEscStr($lang, 'arenaReport', 'versus')
            . $teamSize . '</td>' . "\n"
            . '<td>' . ArmoryHtmlEsc(ArmoryHtmlSearchValue($team, 'realm'))
            . '</td>' . "\n"
            . '<td>'
            . ArmoryHtmlEsc(ArmoryHtmlSearchValue($team, 'battleGroup'))
            . '</td>' . "\n"
            . '<td class="centNum"><img class="staticTip" '
            . 'onmouseover="setTipText(\'' . ArmoryHtmlSearchTip($factionTxt)
            . '\');" src="images/icons/faction/icon-'
            . ArmoryHtmlEsc(ArmoryHtmlSearchValue($team, 'factionId'))
            . '.gif" /></td>' . "\n"
            . ArmoryHtmlSearchRelevanceCell(
                ArmoryHtmlSearchValue($team, 'relevance'))
            . '</tr>' . "\n";
    }
    $html .= '</tbody>' . "\n";
    return $html;
}

/**
 * Result table block (search.xsl searchTable): header, item
 * filter box on the items tab, pager and the selected table.
 */
function ArmoryHtmlSearchTable($lang, $data) {
    $selected = isset($data['selected']) ? (string)$data['selected'] : '';
    $selectedLabel = '';
    $selectedCount = '';
    foreach($data['tabs'] as $tab) {
        if($tab['type'] === $selected) {
            $selectedLabel = $tab['label'];
            $selectedCount = $tab['count'];
            break;
        }
    }
    $html = '<blockquote>' . "\n"
        . '<b class="i' . ArmoryHtmlEsc($selected) . '">' . "\n"
        . '<h4><a href="index.xml">'
        . ArmoryHtmlSearchEscStr($lang, 'common', 'search-armory')
        . '</a></h4>' . "\n"
        . '<h3 id="replaceHeaderTitle">'
        . ArmoryHtmlSearchEscStr($lang, 'unsorted', $selectedLabel)
        . '</h3>' . "\n"
        . '</b>' . "\n"
        . '</blockquote>' . "\n";
    if($selected === 'items'
        && !(isset($data['itemsPn']) && (string)$data['itemsPn'] !== '')) {
        $textShowFilters = ArmoryHtmlSearchEscStr($lang, 'items',
            'armory.item-search.showitemfilters');
        $html .= '<div class="filter-containter" '
            . 'style="display: block; margin-bottom: 25px;">' . "\n"
            . '<p>' . "\n"
            . '<div class="filter-loc">' . "\n"
            . '<div class="open-filter">' . "\n"
            . '<em class="copy-link-left">' . "\n"
            . '<a href="javascript: toggleItemFilter();triggerRender();" '
            . 'class="filter-red">' . "\n"
            . '<strong id="replaceShowFilters1">' . $textShowFilters
            . '</strong>' . "\n"
            . '<b id="replaceShowFilters2">' . $textShowFilters . '</b>' . "\n"
            . '</a>' . "\n"
            . '</em>' . "\n"
            . '</div>' . "\n"
            . '</div>' . "\n"
            . '</p>' . "\n"
            . '</div>' . "\n"
            . '<div class="clear"></div>' . "\n"
            . '<div id="showHideItemFilters" class="searchPageIeFix">' . "\n"
            . ArmoryHtmlItemSearchFilterForm($lang, 'detail-search-results',
                isset($data['filters']) ? $data['filters'] : array(),
                isset($data['searchString']) ? $data['searchString'] : '')
            . '<div class="clear"></div>' . "\n"
            . '</div>' . "\n";
    }
    $html .= '<div class="clear" style="border:1px solid transparent">'
        . '</div>' . "\n"
        . '<div id="pager" class="pager page-body" style="text-align:right;">'
        . "\n"
        . '<form id="pagingForm" style="margin: 0; padding: 0; '
        . 'display: inline;" onsubmit="return false;">' . "\n"
        . '<div id="searchTypeHolder"></div>' . "\n"
        . '<div style="float: left; margin-left: 5px;">' . "\n"
        . ArmoryHtmlPrintf(
            ArmoryHtmlStrNode($lang, 'itemsOptions', 'armory.search.paging'),
            array(1 => '<input id="pagingInput" type="text" />',
                2 => '<span id="totalPages"></span>'))
        . '</div>' . "\n"
        . '<div style="float: left; margin-left: 25px; line-height: 24px; '
        . 'height: 24px;">' . "\n"
        . ArmoryHtmlPrintf(
            ArmoryHtmlStrNode($lang, 'itemsOptions', 'armory.search.showing'),
            array(1 => '<span id="currResults" class="bold"></span>',
                2 => '<span id="totalResults" class="bold">'
                    . ArmoryHtmlEsc($selectedCount) . '</span>'))
        . '</div>' . "\n"
        . '<div id="pageSelector" style="float: right">' . "\n"
        . '<a class="firstPg firstPg-on" href="javascript:void(0)"> </a>' . "\n"
        . '<a class="prevPg prevPg-on" href="javascript:void(0)"> </a>' . "\n"
        . '<a id="pageSelect1" class="p" href="javascript:void(0)"> </a>' . "\n"
        . '<a id="pageSelect2" class="p" href="javascript:void(0)"> </a>' . "\n"
        . '<a id="pageSelect3" class="p" href="javascript:void(0)"> </a>' . "\n"
        . '<a class="nextPg nextPg-on" href="javascript:void(0)"> </a>' . "\n"
        . '<a class="lastPg lastPg-on" href="javascript:void(0)"> </a>' . "\n"
        . '</div>' . "\n"
        . ArmoryHtmlSearchEscStr($lang, 'arena', 'resultsPerPage') . "\n"
        . '<select id="pageSize">' . "\n"
        . '<option value="10">10</option>' . "\n"
        . '<option selected="selected" value="20">20</option>' . "\n"
        . '<option value="30">30</option>' . "\n"
        . '<option value="40">40</option>' . "\n"
        . '</select>' . "\n"
        . '</form>' . "\n"
        . '</div>' . "\n"
        . '<div class="data">' . "\n"
        . '<table id="searchResultsTable" class="data-table sortTable" '
        . 'cellpadding="0" cellspacing="0" style="width: 100%">' . "\n";
    if($selected === 'characters') {
        $html .= ArmoryHtmlSearchCharacterRows($lang,
            isset($data['characters']) ? $data['characters'] : null);
    }
    elseif($selected === 'guilds') {
        $html .= ArmoryHtmlSearchGuildRows($lang,
            isset($data['guilds']) ? $data['guilds'] : null);
    }
    elseif($selected === 'items') {
        $html .= ArmoryHtmlSearchItemRows($lang,
            isset($data['items']) ? $data['items'] : null);
    }
    elseif($selected === 'arenateams') {
        $html .= ArmoryHtmlSearchArenaRows($lang,
            isset($data['arenaTeams']) ? $data['arenaTeams'] : null);
    }
    $html .= '</table>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/**
 * Search body (search.xsl page/armorySearch). $data is the array
 * search.php builds: totalCount, selected, tabs (count/label/type
 * in tab order), searchType, searchText (urlencoded query),
 * searchString (raw query), filters (submitted item filters or
 * null) and the selected result list under characters, guilds,
 * arenaTeams or items (null when that element was not emitted).
 */
function ArmoryHtmlSearchContent($lang, $data) {
    $lang = ArmoryHtmlValidLang($lang);
    $html = '<div id="dataElement">' . "\n"
        . '<div class="parchment-top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="list">' . "\n";
    if((string)$data['totalCount'] === '0') {
        $html .= ArmoryHtmlSearchNoResults($lang);
    }
    else {
        $html .= ArmoryHtmlSearchTabs($lang, $data, false)
            . '<div class="full-list">' . "\n"
            . '<div class="info-pane">' . "\n"
            . ArmoryHtmlSearchTable($lang, $data)
            . '</div>' . "\n"
            . '</div>' . "\n";
    }
    $html .= '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/**
 * Related-info file includes.xsl chose for a search page, based
 * on which result element was emitted (arena teams, characters,
 * guilds, recommended items, items, otherwise the armory one).
 */
function ArmoryHtmlSearchRelatedSrc($data) {
    if(isset($data['arenaTeams']) && is_array($data['arenaTeams'])) {
        return 'ri-arena-ladder.xml';
    }
    if(isset($data['characters']) && is_array($data['characters'])) {
        return 'ri-character-sheet.xml';
    }
    if(isset($data['guilds']) && is_array($data['guilds'])) {
        return 'ri-guild-info.xml';
    }
    if(isset($data['filters']) && is_array($data['filters'])) {
        foreach($data['filters'] as $filter) {
            if(isset($filter['name']) && $filter['name'] === 'recc'
                && isset($filter['value']) && $filter['value'] == 1) {
                return 'ri-item-info-recommended.xml';
            }
        }
    }
    if(isset($data['items']) && is_array($data['items'])) {
        return 'ri-item-info.xml';
    }
    return 'ri-armory.xml';
}

/** Full search page as HTML, same URL/visual as the XML/XSLT version. */
function ArmoryHtmlSearchPage($lang, $data) {
    return ArmoryHtmlInteriorPage(
        $lang,
        ArmoryHtmlSearchContent($lang, $data),
        array('globalSearch' => 1, 'requestUrl' => 'search.xml',
            'relatedSrc' => ArmoryHtmlSearchRelatedSrc($data)));
}

/** Send the search page as HTML and stop. */
function ArmoryHtmlShowSearchPage($data) {
    header('Content-Type: text/html; charset=UTF-8');
    echo ArmoryHtmlSearchPage(Armory::GetLocale(), $data);
    exit;
}

/**
 * Advanced item search body (items/search.xsl page/itemSearch):
 * the single items tab and the filter form, no result table.
 * item-search.php emitted no searchResults, so the tab link and
 * the filter-restore script see empty search text/filters.
 */
function ArmoryHtmlItemSearchContent($lang) {
    $lang = ArmoryHtmlValidLang($lang);
    $data = array(
        'selected' => 'items',
        'tabs' => array(array('count' => 200,
            'label' => 'armory.tabs.items', 'type' => 'items')),
        'searchType' => '',
        'searchText' => '',
        'searchString' => '',
        'filters' => array(),
    );
    return '<div id="dataElement">' . "\n"
        . '<div class="parchment-top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="list">' . "\n"
        . ArmoryHtmlSearchTabs($lang, $data, true)
        . '<div class="full-list">' . "\n"
        . '<div class="info-pane">' . "\n"
        . '<div id="showHideItemFilters" class="searchPageIeFix">' . "\n"
        . ArmoryHtmlItemSearchFilterForm($lang, 'detail-search-results',
            array(), '')
        . '<div class="clear"></div>' . "\n"
        . '</div>' . "\n"
        . '<div class="clear" style="border:1px solid transparent">'
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
}

/** Full advanced item search page as HTML, same URL/visual as before. */
function ArmoryHtmlItemSearchPage($lang) {
    // item-search.php set no requestUrl, so the login link keeps
    // the old "?login&cr" href and related info falls back to
    // ri-armory.xml, as includes.xsl did for page/itemSearch.
    return ArmoryHtmlInteriorPage(
        $lang,
        ArmoryHtmlItemSearchContent($lang),
        array('globalSearch' => 1, 'requestUrl' => '',
            'relatedSrc' => 'ri-armory.xml'));
}

/** Send the advanced item search page as HTML and stop. */
function ArmoryHtmlShowItemSearchPage() {
    header('Content-Type: text/html; charset=UTF-8');
    echo ArmoryHtmlItemSearchPage(Armory::GetLocale());
    exit;
}
