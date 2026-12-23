<?php

/**
 * Shared HTML helpers for the arena pages.
 *
 * Page-by-page migration away from XML/XSLT: these render the same
 * markup the shared arena XSLT templates used to produce --
 * template-common.xsl "tabs" and "positionSuffix",
 * arena/header.xsl "arenareport-header"/"teamSubInfo" and the
 * emblem, no-data, pager and rating-change fragments repeated by
 * the arena report stylesheets -- inside the same interior page
 * shell, but without building XML or running an XSLT transform.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/page-shell.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** One value from a data array, '' when missing (as in XSLT). */
function ArmoryHtmlArenaVal($data, $key) {
    return (is_array($data) && isset($data[$key]) && $data[$key] !== null)
        ? $data[$key] : '';
}

/** Escaped value from a data array. */
function ArmoryHtmlArenaEscVal($data, $key) {
    return ArmoryHtmlEsc(ArmoryHtmlArenaVal($data, $key));
}

/**
 * A JavaScript string literal for a value the XSLT inserted between
 * double quotes. json_encode keeps quotes/backslashes in team or
 * battlegroup names from breaking the script; plain values render
 * exactly as before.
 */
function ArmoryHtmlArenaJsStr($value) {
    $encoded = json_encode((string)$value,
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return ($encoded === false) ? '""' : $encoded;
}

/**
 * A localized string with its inner markup, keeping the <str>
 * wrapper the identity template in includes.xsl copied into the
 * page for xsl:apply-templates without mode="printf".
 */
function ArmoryHtmlArenaStrHtml($lang, $section, $id) {
    $node = ArmoryHtmlStrNode($lang, $section, $id);
    if(!$node) {
        return '';
    }
    return '<str id="' . ArmoryHtmlEsc($id) . '">'
        . ArmoryHtmlInnerHtml($node) . '</str>';
}

/**
 * Arena team emblem (the inline-CSS replacement for the old Flash
 * banner): $emblem has background/borderColor/iconColor as
 * '0xRRGGBB' strings and iconStyle, as GetArenaTeamEmblem()
 * returns them. $size is the box size in pixels; the ladder uses
 * 24, the report headers 72.
 */
function ArmoryHtmlArenaEmblem($emblem, $size) {
    // substring(@background, 3) in XSLT drops the leading '0x'.
    $background = substr((string)ArmoryHtmlArenaVal($emblem, 'background'), 2);
    $borderColor = substr((string)ArmoryHtmlArenaVal($emblem, 'borderColor'), 2);
    $iconColor = substr((string)ArmoryHtmlArenaVal($emblem, 'iconColor'), 2);
    $iconStyle = ArmoryHtmlArenaVal($emblem, 'iconStyle');
    if($size === 24) {
        $boxStyle = 'display:inline-block;vertical-align:middle;'
            . 'margin:0 6px 0 0;width:24px;height:24px;box-sizing:border-box;';
    }
    else {
        $boxStyle = 'width:72px;height:72px;margin:3px;box-sizing:border-box;';
    }
    $mask = 'url(images/icons/team/pvp-banner-emblem-'
        . ArmoryHtmlEsc($iconStyle) . '.png)';
    return '<div style="' . $boxStyle
        . 'background-color:#' . ArmoryHtmlEsc($background)
        . ';border:3px solid #' . ArmoryHtmlEsc($borderColor)
        . ';border-radius:6px;">'
        . '<div style="width:100%;height:100%;background-color:#'
        . ArmoryHtmlEsc($iconColor)
        . ';-webkit-mask-image:' . $mask
        . ';-webkit-mask-size:contain;-webkit-mask-repeat:no-repeat;'
        . '-webkit-mask-position:center;mask-image:' . $mask
        . ';mask-size:contain;mask-repeat:no-repeat;'
        . 'mask-position:center;"></div></div>';
}

/**
 * Emblem from the flat emblem* fields GetGameInfo() puts on each
 * team (emblemBackground, emblemBorderColor, emblemIconColor,
 * emblemIconStyle).
 */
function ArmoryHtmlArenaGameEmblem($team) {
    return ArmoryHtmlArenaEmblem(array(
        'background' => ArmoryHtmlArenaVal($team, 'emblemBackground'),
        'borderColor' => ArmoryHtmlArenaVal($team, 'emblemBorderColor'),
        'iconColor' => ArmoryHtmlArenaVal($team, 'emblemIconColor'),
        'iconStyle' => ArmoryHtmlArenaVal($team, 'emblemIconStyle'),
    ), 72);
}

/**
 * Top-level tabs (template-common.xsl "tabs") for one tab group
 * from _layout/nav/tabs.xml. $tabUrlAppend is appended after '?'
 * to every tab link, or '' for the bare hrefs. None of the arena
 * groups (arenaLadder, arenaTeam, tools/arenaCalculator) has
 * sub-tabs on the current tab, so the sub-tab bar is the empty
 * 1px variant; sub-tabs are still rendered if a group gains any.
 */
function ArmoryHtmlArenaTabs($lang, $tabGroup, $currTab, $tabUrlAppend) {
    $lang = ArmoryHtmlValidLang($lang);
    $doc = ArmoryHtmlLoadXml('_layout/nav/tabs.xml');
    $tabs = array();
    if($doc) {
        $xpath = new DOMXPath($doc);
        foreach($xpath->query("/tabGroups/tabGroup[@id='" . $tabGroup . "']/tab")
                as $tab) {
            $tabs[] = $tab;
        }
    }

    $html = '<div class="tabs">' . "\n";
    $currTabNode = null;
    foreach($tabs as $tab) {
        if($tab->getAttribute('id') === $currTab) {
            $currTabNode = $tab;
        }
        // Tabs excluded for this region are not displayed.
        $excluded = false;
        foreach($tab->getElementsByTagName('exclude') as $exclude) {
            if($exclude->getAttribute('region') === ARMORY_HTML_REGION) {
                $excluded = true;
            }
        }
        if($excluded) {
            continue;
        }
        $href = $tab->getAttribute('href');
        if($tabUrlAppend !== '' && $tabUrlAppend !== null) {
            $href .= '?' . $tabUrlAppend;
        }
        $html .= '<div id="tab_' . ArmoryHtmlEsc($tab->getAttribute('id'))
            . '" class="'
            . ($tab->getAttribute('id') === $currTab ? 'selected-tab' : 'tab')
            . '">' . "\n"
            . '<a href="' . ArmoryHtmlEsc($href) . '">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
                $tab->getAttribute('key')))
            . '</a>' . "\n"
            . '</div>' . "\n";
    }
    $html .= '<div class="clear"></div>' . "\n"
        . '</div>' . "\n";

    $subTabs = array();
    if($currTabNode) {
        foreach($currTabNode->childNodes as $child) {
            if($child->nodeType === XML_ELEMENT_NODE
                && $child->nodeName === 'subTab') {
                $subTabs[] = $child;
            }
        }
    }
    if(count($subTabs)) {
        $html .= '<div class="subTabs">' . "\n"
            . '<div class="upperLeftCorner"></div>' . "\n"
            . '<div class="upperRightCorner"></div>' . "\n";
        foreach($subTabs as $subTab) {
            // The character/arena sub-tab needs the character's
            // arena teams, which no arena page has; the XSLT
            // count was 0 there, so it never rendered.
            if($subTab->getAttribute('id') === 'arena') {
                continue;
            }
            $href = $subTab->getAttribute('href');
            $onclick = $subTab->getAttribute('onclick');
            if($onclick !== '' && $href === '') {
                $href = 'javascript:;';
            }
            $class = '';
            if($subTab->getAttribute('id') === '') {
                $class = 'selected-subTab';
                if($subTab->getAttribute('login') === 'true') {
                    $class .= ' selected-subTabLocked';
                }
            }
            elseif($subTab->getAttribute('login') === 'true') {
                $class = 'subTabLocked';
            }
            $html .= '<a id="' . ArmoryHtmlEsc($subTab->getAttribute('id'))
                . '_subTab" href="' . ArmoryHtmlEsc($href) . '"';
            if($onclick !== '') {
                $html .= ' onclick="' . ArmoryHtmlEsc($onclick) . '"';
            }
            $html .= ' class="' . $class . '"><span>'
                . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
                    $subTab->getAttribute('key')))
                . '</span></a>' . "\n";
        }
        $html .= '</div>' . "\n";
    }
    else {
        $html .= '<div class="subTabs" style="height: 1px;">' . "\n"
            . '<div class="upperLeftCorner" style="height: 5px;"></div>' . "\n"
            . '<div class="upperRightCorner" style="height: 5px;"></div>' . "\n"
            . '</div>' . "\n";
    }
    return $html;
}

/** Ordinal suffix (template-common.xsl "positionSuffix"). */
function ArmoryHtmlArenaPositionSuffix($lang, $pos) {
    $pos = (int)$pos;
    $section = array('arena', 'arenaLadderData');
    if($pos === 1) {
        $id = 'armory.arena-ladder-data.1st';
    }
    elseif($pos % 10 > 3 || $pos % 10 === 0
        || ($pos % 100 >= 11 && $pos % 100 <= 13)) {
        $id = 'armory.arena-ladder-data.th';
    }
    elseif($pos % 10 === 1) {
        $id = 'armory.arena-ladder-data.st';
    }
    elseif($pos % 10 === 2) {
        $id = 'armory.arena-ladder-data.nd';
    }
    elseif($pos % 10 === 3) {
        $id = 'armory.arena-ladder-data.rd';
    }
    else {
        $id = 'armory.arena-ladder-data.th';
    }
    return ArmoryHtmlStr($lang, $section, $id);
}

/**
 * Team report header (arena/header.xsl "arenareport-header" with
 * whichPage='team'): emblem, team name with bracket size, and the
 * realm/battlegroup frames. $team is the GetArenaTeamInfo() data
 * array, $emblem its emblem array.
 */
function ArmoryHtmlArenaReportHeader($lang, $team, $emblem, $teamSize) {
    $lang = ArmoryHtmlValidLang($lang);
    if((string)$teamSize === '5') {
        $sizeText = '&lt;5v5&gt;';
    }
    elseif((string)$teamSize === '3') {
        $sizeText = '&lt;3v3&gt;';
    }
    else {
        $sizeText = '&lt;2v2&gt;';
    }
    $name = ArmoryHtmlArenaEscVal($team, 'name');

    $html = '<div class="arenareport-header-single">' . "\n"
        . '<div class="arenareport-moldingleft-s">' . "\n"
        . '<div class="reldiv">' . "\n"
        . '<div class="arenareport-moldingleft-s-flash">' . "\n"
        . ArmoryHtmlArenaEmblem($emblem, 72) . "\n"
        . '</div>' . "\n"
        . '<div class="arenareport-moldingleft-name">' . "\n"
        . '<div class="reldiv">' . "\n"
        . '<div class="teamnameshadow">' . $name
        . ' <span style="font-family:Arial, Helvetica, sans-serif;">'
        . $sizeText . '</span></div>' . "\n"
        . '<div class="teamnamehighlight">'
        . '<a class="teamnamehighlight" href="team-info.xml?'
        . ArmoryHtmlArenaEscVal($team, 'url') . '">' . $name
        . ' <span style="font-family:Arial, Helvetica, sans-serif; display: inline;">'
        . $sizeText . '</span></a></div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";

    // teamSubInfo, whichPage='team'. The shell region is CN, not
    // US/EU, so the forum frames are the inert javascript:void(0)
    // variant the XSLT produced for other regions.
    $html .= '<div class="arenareport-moldingleft-info">' . "\n"
        . '<div style="float: left; margin: 10px 0 0 -25px">' . "\n"
        . '<a class="smFrame" href="javascript:void(0)" onmouseover="" '
        . 'onclick="window.open(this.href);return false;">'
        . '<div>' . ArmoryHtmlArenaEscVal($team, 'realm') . '</div>'
        . '<img src="images/icon-header-realm.gif" />'
        . '</a>' . "\n"
        . '<a class="smFrame" style="margin-left: -20px;" '
        . 'href="javascript:void(0)" onmouseover="" '
        . 'onclick="window.open(this.href);return false;">'
        . '<div>' . ArmoryHtmlArenaEscVal($team, 'battleGroup') . '</div>'
        . '<img src="images/icon-header-battlegroup.gif" />'
        . '</a>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";

    $html .= '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** The "no data" pane the arena report stylesheets show. */
function ArmoryHtmlArenaNoDataContent($lang) {
    $lang = ArmoryHtmlValidLang($lang);
    return '<div id="dataElement">' . "\n"
        . '<div class="parchment-top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="list">' . "\n"
        . '<div class="full-list notab">' . "\n"
        . '<div class="info-pane" style="height: 300px;">' . "\n"
        . '<div style="height: 200px; padding: 10px; text-align:center;">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'error.nodata'))
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
}

/**
 * Signed, colored rating change (the "ratingChange" template in
 * arenareport-graph.xsl and opposing-teams.xsl; the latter adds
 * class="graphTxt" and a trailing ';' in the green style).
 */
function ArmoryHtmlArenaRatingChange($ratingNum, $opposingStyle = false) {
    $style = 'font-weight: bold; color: #336600; text-align:right'
        . ($opposingStyle ? ';' : '');
    if((float)$ratingNum < 0) {
        $style = 'font-weight: bold; color: #CC0000;';
    }
    $text = ((float)$ratingNum > 0 ? '+' : '') . $ratingNum;
    return '<span' . ($opposingStyle ? ' class="graphTxt"' : '')
        . ' style="' . $style . '">'
        . ArmoryHtmlEsc($text) . '</span>';
}

/**
 * Static pager bar of the match-history and opponent-history
 * tables; their scripts fill in the page numbers and counts.
 * $count is the number of rows shown.
 */
function ArmoryHtmlArenaReportPager($lang, $count) {
    $lang = ArmoryHtmlValidLang($lang);
    $paging = ArmoryHtmlPrintf(
        ArmoryHtmlStrNode($lang, 'itemsOptions', 'armory.search.paging'),
        array(1 => '<input id="pagingInput" type="text" />',
              2 => '<span id="totalPages"></span>'));
    $showing = ArmoryHtmlPrintf(
        ArmoryHtmlStrNode($lang, 'itemsOptions', 'armory.search.showing'),
        array(1 => '<span id="currResults" class="bold">'
                   . ArmoryHtmlEsc($count) . '</span>',
              2 => '<span id="totalResults" class="bold">'
                   . ArmoryHtmlEsc($count) . '</span>'));

    return '<div id="pager" class="pager page-body" style="text-align:right;">' . "\n"
        . '<form id="pagingForm" style="margin: 0; padding: 0; display: inline;" onsubmit="return false;">' . "\n"
        . '<div id="searchTypeHolder"></div>' . "\n"
        . '<div style="float: left; margin-left: 5px;">' . "\n"
        . $paging . "\n"
        . '</div>' . "\n"
        . '<div style="float: left; margin-left: 25px; line-height: 24px; height: 24px;">' . "\n"
        . $showing . "\n"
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
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'resultsPerPage'))
        . '<select id="pageSize">' . "\n"
        . '<option selected="selected" value="10">10</option>' . "\n"
        . '<option value="20">20</option>' . "\n"
        . '<option value="30">30</option>' . "\n"
        . '<option value="40">40</option>' . "\n"
        . '</select>' . "\n"
        . '</form>' . "\n"
        . '</div>' . "\n";
}

/**
 * Opponent team cell shared by the match-history, opponent-history
 * and arena-game tables: graph icon link plus team name link, or
 * the deleted-team variant. $nameKey is the data key holding the
 * opponent name ('ot', 'teamName'); the arena-game table passes
 * the team name directly and adds truncateMe to the name link.
 */
function ArmoryHtmlArenaOpponentCell($lang, $row, $name, $truncate) {
    $lang = ArmoryHtmlValidLang($lang);
    $deletedTip = ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'deletedTeam'));
    $nameClass = ($truncate ? 'truncateMe ' : '') . 'graphTxt staticTip';
    if(ArmoryHtmlArenaVal($row, 'deleted') === 'true'
        || ArmoryHtmlArenaVal($row, 'deleted') === true) {
        return '<a href="javascript:void(0)" class="graphLink delGraphLink staticTip" '
            . 'onmouseover="setTipText(\'' . $deletedTip . '\');"></a>'
            . '<a href="javascript:void(0)" class="' . $nameClass
            . ' deletedTeam" onmouseover="setTipText(\'' . $deletedTip
            . '\');">' . ArmoryHtmlEsc($name) . '</a>';
    }
    $teamUrl = ArmoryHtmlArenaEscVal($row, 'teamUrl');
    return '<a href="arena-team-game-chart.xml?' . $teamUrl
        . '" class="graphLink staticTip" onmouseover="setTipText(\''
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaReport', 'viewTeamHistory'))
        . '\');"></a>'
        . '<a class="' . $nameClass . '" onmouseover="setTipText(\''
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaReport', 'viewTeamProfile'))
        . '\');" href="team-info.xml?' . $teamUrl . '">'
        . ArmoryHtmlEsc($name) . '</a>';
}
