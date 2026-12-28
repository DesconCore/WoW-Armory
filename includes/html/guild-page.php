<?php

/**
 * HTML guild pages (roster, stats, bank contents, bank log).
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/guild/roster.xsl, stats.xsl, bank-contents.xsl and
 * bank-log.xsl (with header.xsl) used to produce -- same guild tabs
 * and header (guild emblem as CSS masks, no Flash), same
 * filters, tables and localized strings, inside the same interior
 * page shell -- but without building XML or running an XSLT
 * transform. The entry pages (guild-info.php and friends) keep
 * their data logic and hand the same arrays they used to emit as
 * XML attributes to the renderers below.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/page-shell.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** One data value as a string, '' when absent (as an XML attribute). */
function ArmoryHtmlGuildVal($data, $key) {
    return (is_array($data) && isset($data[$key]) && $data[$key] !== false)
        ? (string)$data[$key] : '';
}

/** A list data value, empty when the class returned false. */
function ArmoryHtmlGuildList($data) {
    return is_array($data) ? array_values($data) : array();
}

/**
 * Plain text of a stringorder template (includes.xsl): the parts of
 * strs/order[@id=$orderId] in order, datainsert1..4 replaced by the
 * given values, a non-breaking space after parts marked space="yes"
 * (except the last). The XSLT callers took the value-of the result,
 * so the wrapping spans never reached the page.
 */
function ArmoryHtmlGuildStringOrderText($lang, $orderId, $inserts) {
    $doc = ArmoryHtmlLoadXml('_content/' . ArmoryHtmlValidLang($lang)
        . '/strings.xml');
    if(!$doc) {
        return '';
    }
    $xpath = new DOMXPath($doc);
    $parts = $xpath->query("/strs/order[@id='" . $orderId . "']/str");
    if(!$parts) {
        return '';
    }
    $text = '';
    $count = $parts->length;
    for($i = 0; $i < $count; $i++) {
        $part = $parts->item($i);
        if($part->hasAttribute('id')) {
            $nodes = $xpath->query("/strs/str[@id='"
                . $part->getAttribute('id') . "']");
            $text .= ($nodes && $nodes->length)
                ? $nodes->item(0)->textContent : '';
        }
        elseif(preg_match('/^datainsert([1-4])$/',
                $part->getAttribute('select'), $m)) {
            $text .= isset($inserts[(int)$m[1]]) ? $inserts[(int)$m[1]] : '';
        }
        if($i + 1 < $count && $part->hasAttribute('space')) {
            $text .= "\xC2\xA0";
        }
    }
    return $text;
}

/**
 * Guild tabs (header.xsl newGuildTabs over template-common.xsl
 * tabs, tabGroup "guild", current tab "guild"). $tabUrl is the
 * r=...&gn=... suffix the entry page built for tabInfo/@tabUrl.
 */
function ArmoryHtmlGuildTabs($lang, $subTab, $tabUrl) {
    $lang = ArmoryHtmlValidLang($lang);
    // header.xsl also linked _css/guild/global.css here, but that
    // file never existed in this repo (the guild tab/header styles
    // live in _css/int.css), so the link only produced a 404 in
    // the browser console on every guild page. Dropped.
    $html = '';
    $doc = ArmoryHtmlLoadXml('_layout/nav/tabs.xml');
    $group = null;
    if($doc) {
        $xpath = new DOMXPath($doc);
        $nodes = $xpath->query("/tabGroups/tabGroup[@id='guild']");
        $group = ($nodes && $nodes->length) ? $nodes->item(0) : null;
    }
    if(!$group) {
        return $html;
    }
    $html .= '<div class="tabs">' . "\n";
    $currTab = null;
    foreach($group->childNodes as $tab) {
        if($tab->nodeType !== XML_ELEMENT_NODE || $tab->nodeName !== 'tab') {
            continue;
        }
        $excluded = false;
        foreach($tab->childNodes as $child) {
            if($child->nodeType === XML_ELEMENT_NODE
                && $child->nodeName === 'exclude'
                && $child->getAttribute('region') === ARMORY_HTML_REGION) {
                $excluded = true;
            }
        }
        if($tab->getAttribute('id') === 'guild') {
            $currTab = $tab;
        }
        if($excluded) {
            continue;
        }
        $href = $tab->getAttribute('href');
        if($tabUrl !== '') {
            $href .= '?' . $tabUrl;
        }
        $html .= '<div id="tab_' . ArmoryHtmlEsc($tab->getAttribute('id'))
            . '" class="'
            . ($tab->getAttribute('id') === 'guild' ? 'selected-tab' : 'tab')
            . '"><a href="' . ArmoryHtmlEsc($href) . '">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
                $tab->getAttribute('key')))
            . '</a></div>' . "\n";
    }
    $html .= '<div class="clear"></div>' . "\n" . '</div>' . "\n";

    $subTabs = array();
    if($currTab) {
        foreach($currTab->childNodes as $child) {
            if($child->nodeType === XML_ELEMENT_NODE
                && $child->nodeName === 'subTab') {
                $subTabs[] = $child;
            }
        }
    }
    if(!count($subTabs)) {
        $html .= '<div class="subTabs" style="height: 1px;">' . "\n"
            . '<div class="upperLeftCorner" style="height: 5px;"></div>' . "\n"
            . '<div class="upperRightCorner" style="height: 5px;"></div>' . "\n"
            . '</div>' . "\n";
        return $html;
    }
    $html .= '<div class="subTabs">' . "\n"
        . '<div class="upperLeftCorner"></div>' . "\n"
        . '<div class="upperRightCorner"></div>' . "\n";
    foreach($subTabs as $tab) {
        $href = $tab->getAttribute('href');
        if($tabUrl !== '') {
            $href .= '?' . $tabUrl;
        }
        $onclick = '';
        if($tab->hasAttribute('onclick')) {
            if(!$tab->hasAttribute('href')) {
                $href = 'javascript:;';
            }
            $onclick = ' onclick="'
                . ArmoryHtmlEsc($tab->getAttribute('onclick')) . '"';
        }
        $locked = $tab->getAttribute('login') === 'true';
        if($tab->getAttribute('id') === $subTab) {
            $class = 'selected-subTab' . ($locked ? ' selected-subTabLocked' : '');
        }
        elseif($locked) {
            $class = 'subTabLocked';
        }
        else {
            $class = '';
        }
        $html .= '<a id="' . ArmoryHtmlEsc($tab->getAttribute('id'))
            . '_subTab" href="' . ArmoryHtmlEsc($href) . '"' . $onclick
            . ' class="' . $class . '"><span>'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
                $tab->getAttribute('key')))
            . '</span></a>' . "\n";
    }
    $html .= '</div>' . "\n";
    return $html;
}

/**
 * Guild emblem without Flash: the tabard background, border and
 * icon are CSS masks over one sprite
 * (images/tabard_images/emblem-sprite.png, extracted from the old
 * Emblem_*.swf / border_0*.swf artwork), tinted with the palettes
 * emblem_ex.swf used. The guild table stores palette indexes:
 * background 0-51, emblem/border color 0-17, border style 1-5,
 * emblem style 0-169 (5 has no artwork in the game either).
 * Sprite cells are 148x160, 13 columns: emblem styles in order,
 * then border styles 1-5 and the tabard shape on the last row.
 */
function ArmoryHtmlGuildEmblemColor($palette, $index) {
    $index = (int)$index;
    if($index < 0) {
        $index = 0;
    }
    if($index >= count($palette)) {
        $index = count($palette) - 1;
    }
    return $palette[$index];
}

function ArmoryHtmlGuildEmblemLayer($cell, $color) {
    $col = $cell % 13;
    $row = (int)($cell / 13);
    // Rendered at the artwork's native 148x160, centered in the
    // old 230x200 Flash box (41px sides, 20px top/bottom), so the
    // tabard aligns with the header banner instead of filling
    // the whole box and hanging over the content below.
    $mask = 'url(images/tabard_images/emblem-sprite.png)';
    $pos = (-$col * 148) . 'px ' . (-$row * 160) . 'px';
    return '<div style="position:absolute;left:41px;top:20px;width:148px;'
        . 'height:160px;background-color:' . $color . ';'
        . '-webkit-mask-image:' . $mask . ';-webkit-mask-size:1924px 2400px;'
        . '-webkit-mask-position:' . $pos . ';-webkit-mask-repeat:no-repeat;'
        . 'mask-image:' . $mask . ';mask-size:1924px 2400px;'
        . 'mask-position:' . $pos . ';mask-repeat:no-repeat;"></div>' . "\n";
}

function ArmoryHtmlGuildEmblem($emblem) {
    $bgPalette = array(
        'rgb(140,107,229)','rgb(198,211,211)','rgb(159,166,156)',
        'rgb(139,145,136)','rgb(120,124,117)','rgb(31,26,15)',
        'rgb(0,16,53)','rgb(15,66,108)','rgb(44,108,160)',
        'rgb(68,0,121)','rgb(97,0,149)','rgb(160,30,219)',
        'rgb(116,0,124)','rgb(162,0,173)','rgb(191,17,202)',
        'rgb(128,8,108)','rgb(155,42,145)','rgb(195,75,188)',
        'rgb(98,39,0)','rgb(145,85,38)','rgb(193,125,72)',
        'rgb(111,81,0)','rgb(139,109,3)','rgb(214,177,33)',
        'rgb(74,107,0)','rgb(122,152,4)','rgb(169,206,29)',
        'rgb(11,110,0)','rgb(63,157,4)','rgb(96,210,30)',
        'rgb(0,108,65)','rgb(3,154,108)','rgb(27,206,153)',
        'rgb(0,115,112)','rgb(3,161,159)','rgb(24,209,206)',
        'rgb(0,128,133)','rgb(0,177,183)','rgb(20,216,226)',
        'rgb(0,113,158)','rgb(0,162,207)','rgb(20,207,239)',
        'rgb(0,61,155)','rgb(0,110,205)','rgb(22,151,237)',
        'rgb(0,11,133)','rgb(0,56,180)','rgb(26,105,225)',
        'rgb(0,0,87)','rgb(76,0,171)','rgb(112,32,215)');
    $iconPalette = array(
        'rgb(90,163,221)','rgb(22,20,16)','rgb(176,183,177)',
        'rgb(10,54,84)','rgb(79,10,93)','rgb(94,9,86)',
        'rgb(94,42,9)','rgb(102,72,0)','rgb(86,102,0)',
        'rgb(30,102,0)','rgb(0,102,54)','rgb(0,102,80)',
        'rgb(0,102,98)','rgb(0,69,103)','rgb(0,35,103)',
        'rgb(32,0,102)');
    $borderPalette = array(
        'rgb(54,124,188)','rgb(21,21,15)','rgb(176,182,176)',
        'rgb(10,54,85)','rgb(79,8,93)','rgb(93,8,87)',
        'rgb(93,43,8)','rgb(103,73,0)','rgb(87,103,0)',
        'rgb(30,103,0)','rgb(0,103,55)','rgb(0,103,81)',
        'rgb(0,103,99)','rgb(0,87,103)','rgb(0,68,103)',
        'rgb(0,34,103)','rgb(33,0,103)');
    $style = (int)ArmoryHtmlGuildVal($emblem, 'emblemIconStyle');
    if($style < 0 || $style > 169) {
        $style = 0;
    }
    $borderStyle = (int)ArmoryHtmlGuildVal($emblem, 'emblemBorderStyle');
    if($borderStyle < 1 || $borderStyle > 5) {
        $borderStyle = 1;
    }
    return '<div id="guild_emblem" style="position:relative;'
        . 'width:230px;height:200px;">' . "\n"
        . ArmoryHtmlGuildEmblemLayer(14 * 13 + 5,
            ArmoryHtmlGuildEmblemColor($bgPalette,
                ArmoryHtmlGuildVal($emblem, 'emblemBackground')))
        . ArmoryHtmlGuildEmblemLayer(14 * 13 + $borderStyle - 1,
            ArmoryHtmlGuildEmblemColor($borderPalette,
                ArmoryHtmlGuildVal($emblem, 'emblemBorderColor')))
        . ArmoryHtmlGuildEmblemLayer($style,
            ArmoryHtmlGuildEmblemColor($iconPalette,
                ArmoryHtmlGuildVal($emblem, 'emblemIconColor')))
        . '</div>' . "\n";
}

/**
 * Guild header (header.xsl newGuildHeader). $header and $emblem are
 * the arrays the entry pages built for guildHeader/emblem.
 */
function ArmoryHtmlGuildHeader($lang, $header, $emblem) {
    $lang = ArmoryHtmlValidLang($lang);
    $members = ArmoryHtmlGuildVal($header, 'members');
    $stringMembers = ArmoryHtmlGuildStringOrderText($lang,
        'armory.order.guild.members',
        array(1 => $members,
            2 => ArmoryHtmlStr($lang, 'guild',
                ($members !== '' && (float)$members == 1)
                    ? 'member' : 'members')));
    // The XSLT tested guildHeader/@factionId, which the entry pages
    // never set (they set @faction), so the horde banner always
    // showed. Keep that: only a factionId of 0 switches the banner.
    $factionClass = (ArmoryHtmlGuildVal($header, 'factionId') === '0')
        ? 'guildbanks-faction-alliance' : 'guildbanks-faction-horde';

    $html = '<div class="' . $factionClass . '" style="margin-bottom: 40px;">' . "\n"
        . '<div class="profile-left">' . "\n"
        . '<div class="profile-right">' . "\n"
        . '<div style="height: 140px; width: 100%;">' . "\n"
        . '<div class="reldiv">' . "\n"
        . '<div class="guildheadertext">' . "\n"
        . '<div class="guild-details">' . "\n";
    foreach(array('guild-shadow', 'guild-white') as $shadowClass) {
        $html .= '<div class="' . $shadowClass . '">' . "\n"
            . '<table><tr><td>' . "\n"
            . '<h1>' . ArmoryHtmlEsc(ArmoryHtmlGuildVal($header, 'name'))
            . '</h1>' . "\n"
            . '<h2>' . ArmoryHtmlEsc($stringMembers) . '</h2>' . "\n"
            . '</td></tr></table>' . "\n"
            . '</div>' . "\n";
    }
    $html .= '</div>' . "\n"
        . '</div>' . "\n"
        . '<div style="position: absolute; margin: -10px 0 0 -10px; z-index: 10000;">' . "\n"
        . ArmoryHtmlGuildEmblem($emblem)
        . '</div>' . "\n"
        . '<div style="position: absolute; margin: 116px 0 0 210px;">' . "\n";
    $forumLinks = array(
        array('realm', 'armory.forum.link.realm', 'images/icon-header-realm.gif'),
        array('battleGroup', 'armory.forum.link.battleGroup',
            'images/icon-header-battlegroup.gif'),
    );
    foreach($forumLinks as $link) {
        $value = ArmoryHtmlGuildVal($header, $link[0]);
        if(ARMORY_HTML_REGION === 'US' || ARMORY_HTML_REGION === 'EU') {
            $html .= '<a class="smFrame staticTip" href="'
                . ArmoryHtmlEsc(ArmoryHtmlRegionLink('forums')
                    . 'board.html?sid=1&forumName=' . $value)
                . '" onmouseover="setTipText(\''
                . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', $link[1]))
                . '\');">' . "\n";
        }
        else {
            $html .= '<a class="smFrame" href="javascript:void(0)" '
                . 'onmouseover="">' . "\n";
        }
        $html .= '<div>' . ArmoryHtmlEsc($value) . '</div>' . "\n"
            . '<img src="' . $link[2] . '" />' . "\n"
            . '</a>' . "\n";
    }
    $html .= '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** Money as gold/silver/copper spans (header.xsl goldFormat). */
function ArmoryHtmlGuildGold($totalMoney, $styleSuffix) {
    $total = is_numeric($totalMoney) ? (float)$totalMoney : 0;
    $gold = floor($total / 10000);
    $silver = floor(($total - $gold * 10000) / 100);
    $copper = ($total - $gold * 10000) - $silver * 100;
    $html = '';
    if($gold > 0) {
        $html .= '<span class="goldCoin' . ArmoryHtmlEsc($styleSuffix) . '">'
            . ArmoryHtmlEsc($gold) . '</span>';
    }
    if($silver > 0) {
        $html .= '<span class="silverCoin' . ArmoryHtmlEsc($styleSuffix) . '">'
            . ArmoryHtmlEsc($silver) . '</span>';
    }
    if($copper > 0) {
        $html .= '<span class="copperCoin' . ArmoryHtmlEsc($styleSuffix) . '">'
            . ArmoryHtmlEsc($copper) . '</span>';
    }
    return $html;
}

/** Pager block shared by the roster and bank tables. */
function ArmoryHtmlGuildPager($lang, $count) {
    $html = '<div id="pager" class="pager page-body" style="text-align:right;">' . "\n"
        . '<form id="pagingForm" style="margin: 0; padding: 0; display: inline;" onsubmit="return false;">' . "\n"
        . '<div id="searchTypeHolder"></div>' . "\n"
        . '<div style="float: left; margin-left: 5px;">' . "\n"
        . ArmoryHtmlPrintf(
            ArmoryHtmlStrNode($lang, 'itemsOptions', 'armory.search.paging'),
            array(1 => '<input id="pagingInput" type="text" />',
                2 => '<span id="totalPages"></span>'))
        . '</div>' . "\n"
        . '<div style="float: left; margin-left: 25px; line-height: 24px; height: 24px;">' . "\n"
        . ArmoryHtmlPrintf(
            ArmoryHtmlStrNode($lang, 'itemsOptions', 'armory.search.showing'),
            array(1 => '<span id="currResults" class="bold">'
                    . ArmoryHtmlEsc($count) . '</span>',
                2 => '<span id="totalResults" class="bold">'
                    . ArmoryHtmlEsc($count) . '</span>'))
        . '</div>' . "\n"
        . '<div id="pageSelector" style="float: right">' . "\n";
    foreach(array('firstPg firstPg-on', 'prevPg prevPg-on') as $class) {
        $html .= '<a class="' . $class . '" href="javascript:void(0)"> </a>' . "\n";
    }
    for($i = 1; $i <= 3; $i++) {
        $html .= '<a id="pageSelect' . $i . '" class="p" '
            . 'href="javascript:void(0)"> </a>' . "\n";
    }
    foreach(array('nextPg nextPg-on', 'lastPg lastPg-on') as $class) {
        $html .= '<a class="' . $class . '" href="javascript:void(0)"> </a>' . "\n";
    }
    $html .= '</div>' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'resultsPerPage')) . "\n"
        . '<select id="pageSize">' . "\n"
        . '<option selected="selected" value="10">10</option>' . "\n"
        . '<option value="20">20</option>' . "\n"
        . '<option value="30">30</option>' . "\n"
        . '<option value="40">40</option>' . "\n"
        . '</select>' . "\n"
        . '</form>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** Rank cell contents shared by the roster and bank log tables. */
function ArmoryHtmlGuildRankInner($lang, $rank) {
    $html = '<span style="display: none">' . ArmoryHtmlEsc($rank) . '</span>' . "\n";
    if($rank !== '0') {
        $html .= '<strong>'
            . ArmoryHtmlPrintf(
                ArmoryHtmlStrNode($lang, 'guild', 'guild-rank-strOrder'),
                array(1 => $rank))
            . '</strong>' . "\n";
    }
    else {
        $html .= '<q style="line-height:18px;">'
            . '<img src="images/icons/icon-guildmaster.gif" align="absmiddle" hspace="5" />' . "\n"
            . '<strong>'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guild', 'guild-leader'))
            . '</strong>' . "\n"
            . '</q>' . "\n";
    }
    return $html;
}

/** Message of the day / guild info block of the bank pages. */
function ArmoryHtmlGuildMessages($lang, $guildInfo) {
    $motd = ArmoryHtmlGuildVal($guildInfo, 'motd');
    $html = '<div class="filterTitle">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'guildmsgotd'))
        . '<a id="guildInfoToggler" class="dropdownicon" onclick="javascript:;">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'showguildinfo'))
        . '</a>' . "\n"
        . '</div>' . "\n"
        . '<div class="filtercontainer" style="padding-left: 20px; margin: 0 10px;">' . "\n"
        . '<div style="width:820px; font-weight: bold;">' . "\n"
        // XPath substring() counts characters, not bytes.
        . ArmoryHtmlEsc(mb_substr($motd, 0, 100, 'UTF-8'));
    if(mb_strlen($motd, 'UTF-8') > 100) {
        $html .= '<br />' . ArmoryHtmlEsc(mb_substr($motd, 100, null, 'UTF-8'));
    }
    $html .= '</div>' . "\n"
        . '<div id="guildInfoContainer">' . "\n"
        . '<strong>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'guildmsginfo'))
        . '</strong><br />' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlGuildVal($guildInfo, 'info')) . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** First bag with this id, or null (XPath bag[@id=...] node-set). */
function ArmoryHtmlGuildBagById($bags, $id) {
    foreach($bags as $bag) {
        if(ArmoryHtmlGuildVal($bag, 'id') === (string)$id) {
            return $bag;
        }
    }
    return null;
}

/** Opening markup of every guild page body (guildInfo template). */
function ArmoryHtmlGuildContentOpen($lang, $subTab, $header) {
    return '<div id="dataElement">' . "\n"
        . '<div class="parchment-top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="list">' . "\n"
        . ArmoryHtmlGuildTabs($lang, $subTab,
            ArmoryHtmlGuildVal($header, 'url'))
        . '<div class="full-list">' . "\n"
        . '<div class="info-pane">' . "\n"
        . '<div class="profile-wrapper">' . "\n"
        . '<div class="profile">' . "\n";
}

/** Closing markup matching ArmoryHtmlGuildContentOpen(). */
function ArmoryHtmlGuildContentClose() {
    return '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
}

/**
 * Full guild page in the interior shell. Related info follows
 * includes.xsl relatedContainer: roster/stats matched
 * /page/guildInfo/guild (ri-guild-info.xml), the bank pages never
 * matched /page/guildBank (the element is guildInfo/guildBank), so
 * they fell back to ri-armory.xml. The title keeps the guild
 * suffix includes.xsl added for tab="guild".
 */
function ArmoryHtmlGuildPage($lang, $subTab, $requestUrl, $header,
        $contentHtml) {
    $lang = ArmoryHtmlValidLang($lang);
    $relatedSrc = ($subTab === 'guildRoster' || $subTab === 'guildStats')
        ? 'ri-guild-info.xml' : 'ri-armory.xml';
    $title = ArmoryHtmlStr($lang, 'common', 'the-wow-armory')
        . ' - ' . ArmoryHtmlGuildVal($header, 'name')
        . ' @ ' . ArmoryHtmlGuildVal($header, 'realm')
        . ' - ' . ArmoryHtmlStr($lang, 'unsorted', 'armory.tabs.' . $subTab);
    return ArmoryHtmlInteriorPage($lang, $contentHtml,
        array('globalSearch' => 1, 'requestUrl' => $requestUrl,
            'relatedSrc' => $relatedSrc, 'title' => $title));
}

/** Send a rendered guild page, writing the page cache when asked. */
function ArmoryHtmlShowGuildPage($html, $cacheId, $cacheData) {
    global $utils;
    header('Content-Type: text/html; charset=UTF-8');
    echo $html;
    if($cacheId !== null && $cacheData !== null) {
        $utils->WriteCache($cacheId, $cacheData, $html, 'guilds');
    }
    exit;
}

/** Guild roster body (roster.xsl guildContent). */
function ArmoryHtmlGuildRosterContent($lang, $header, $emblem, $members) {
    $lang = ArmoryHtmlValidLang($lang);
    $members = ArmoryHtmlGuildList($members);
    $all = ArmoryHtmlStr($lang, array('items', 'rarity'),
        'armory.item-search.all');

    $html = ArmoryHtmlGuildContentOpen($lang, 'guildRoster', $header)
        . ArmoryHtmlGuildHeader($lang, $header, $emblem)
        . '<script type="text/javascript" src="_js/guild/roster.js"></script>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . '$(document).ready(function(){' . "\n"
        // Localized string inside the script, unescaped as in the XSLT.
        . 'initGuildRoster("'
        . ArmoryHtmlStr($lang, 'unsorted',
            'armory.search.label.noSearchResults')
        . '"); //"' . "\n"
        . '});' . "\n"
        . '</script>' . "\n"
        . '<div class="filtercrest"><div class="filterTitle">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank',
            'guildrosterfilters'))
        . '</div></div>' . "\n"
        . '<div class="filtercontainer">' . "\n"
        . '<div id="nameFilter" class="filterBox">' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'charnamec'))
        . '<br />' . "\n"
        . '<input id="filCharName" type="text" maxlength="20" value="" '
        . 'class="filterInput" style="width: 150px;" />' . "\n"
        . '</div>' . "\n"
        . '<div id="nameFilter" class="filterBox">' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'character', 'character-level'))
        . '<br />' . "\n"
        . '<input id="filMinLevel" type="text" size="2" maxlength="2" '
        . 'value="10" class="filterInput" style="width: 30px;" />' . "\n"
        . '<span class="inlineTxt"> - </span>' . "\n"
        . '<input id="filMaxLevel" type="text" size="2" maxlength="2" '
        . 'value="80" class="filterInput" style="width: 30px;" />' . "\n"
        . '</div>' . "\n"
        . '<div id="nameFilter" class="filterBox">' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'general', 'race'))
        . '<br />' . "\n"
        . '<select id="filRaceSelect" onchange="runGuildRosterFilters();">' . "\n"
        . '<option value="-1">' . ArmoryHtmlEsc($all) . '</option>' . "\n";
    $raceIds = (ArmoryHtmlGuildVal($header, 'faction') === '0')
        ? array(3, 1, 4, 7, 11) : array(2, 5, 10, 6, 8);
    foreach($raceIds as $raceId) {
        $html .= '<option value="' . $raceId . '">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'races',
                'armory.races.race.' . $raceId))
            . '</option>' . "\n";
    }
    $html .= '</select>' . "\n"
        . '</div>' . "\n"
        . '<div id="nameFilter" class="filterBox">' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'gender'))
        . '<br />' . "\n"
        . '<select id="filGenderSelect" onchange="runGuildRosterFilters();">' . "\n"
        . '<option value="-1">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'both'))
        . '</option>' . "\n"
        . '<option value="0">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'male'))
        . '</option>' . "\n"
        . '<option value="1">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'female'))
        . '</option>' . "\n"
        . '</select>' . "\n"
        . '</div>' . "\n"
        . '<div id="nameFilter" class="filterBox">' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'general', 'class'))
        . '<br />' . "\n"
        . '<select id="filClassSelect" onchange="runGuildRosterFilters();">' . "\n"
        . '<option value="-1">' . ArmoryHtmlEsc($all) . '</option>' . "\n";
    foreach(array(6, 11, 2, 3, 4, 5, 7, 8, 9, 1) as $classId) {
        $html .= '<option value="' . $classId . '">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'classes',
                'armory.classes.class.' . $classId))
            . '</option>' . "\n";
    }
    $html .= '</select>' . "\n"
        . '</div>' . "\n"
        . '<div id="nameFilter" class="filterBox">' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'general', 'rank'))
        . '<br />' . "\n"
        . '<select id="filRankSelect" onchange="runGuildRosterFilters();">' . "\n"
        . '<option value="-1">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaReport', 'filter.all'))
        . '</option>' . "\n";
    // Unique ranks: character[not(@rank=following::character/@rank)]
    // keeps the last member of each rank, then xsl:sort by @rank
    // (text sort, as in the XSLT).
    $lastOfRank = array();
    foreach($members as $index => $member) {
        $lastOfRank[ArmoryHtmlGuildVal($member, 'rank')] = $index;
    }
    $uniqueRanks = array();
    foreach($members as $index => $member) {
        if($lastOfRank[ArmoryHtmlGuildVal($member, 'rank')] === $index) {
            $uniqueRanks[] = ArmoryHtmlGuildVal($member, 'rank');
        }
    }
    usort($uniqueRanks, 'strcmp');
    foreach($uniqueRanks as $rank) {
        $html .= '<option value="' . ArmoryHtmlEsc($rank) . '">';
        if($rank !== '0') {
            $html .= ArmoryHtmlPrintf(
                ArmoryHtmlStrNode($lang, 'guild', 'guild-rank-strOrder'),
                array(1 => $rank));
        }
        else {
            $html .= ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guild',
                'guild-leader'));
        }
        $html .= '</option>' . "\n";
    }
    $html .= '</select>' . "\n"
        . '</div>' . "\n"
        . '<div class="clear"></div>' . "\n"
        . '<div id="filterButtonHolder">' . "\n"
        . '<a id="runFilterButton" href="javascript:void(0)" '
        . 'onclick="resetRosterFilters();" style="cursor: pointer;">' . "\n"
        . '<span class="btnRight">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'resetfilters'))
        . '</span>' . "\n"
        . '</a>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="bottomshadow"></div>' . "\n"
        . '<div class="filterTitle">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.members'))
        . '</div>' . "\n"
        . ArmoryHtmlGuildPager($lang, count($members))
        . '<div class="data">' . "\n"
        . '<table id="rosterTable" class="data-table sortTable" '
        . 'cellpadding="0" cellspacing="0" style="width: 100%">' . "\n"
        . '<thead>' . "\n"
        . '<tr class="masthead">' . "\n"
        . '<th style="width: 100%; text-align:left;"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.character-name'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '<th style="text-align:left;"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'login',
            'armory.login.achievements'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '<th style="text-align:left; width: 80px;"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.level'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '<th style="text-align:left;"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'general', 'race'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '<th style="text-align:left;"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'general', 'class'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '<th style="text-align:left; width: 200px; min-width: 150px;"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.guildrank'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '</tr>' . "\n"
        . '</thead>' . "\n"
        . '<tbody>' . "\n";
    // xsl:sort select="@rank" (text sort, stable for equal ranks).
    $sorted = $members;
    usort($sorted, function($a, $b) {
        return strcmp(ArmoryHtmlGuildVal($a, 'rank'),
            ArmoryHtmlGuildVal($b, 'rank'));
    });
    foreach($sorted as $member) {
        $classId = ArmoryHtmlGuildVal($member, 'classId');
        $raceId = ArmoryHtmlGuildVal($member, 'raceId');
        $genderId = ArmoryHtmlGuildVal($member, 'genderId');
        $rank = ArmoryHtmlGuildVal($member, 'rank');
        $classTxt = ArmoryHtmlStr($lang, 'classes',
            'armory.classes.class.' . $classId . '.' . $genderId);
        $raceTxt = ArmoryHtmlStr($lang, 'races',
            'armory.races.race.' . $raceId . '.' . $genderId);
        $html .= '<tr' . ($rank === '0' ? ' class="data3"' : '') . '>' . "\n"
            . '<td style="padding-left: 7px;"><a href="character-sheet.xml?'
            . ArmoryHtmlEsc(ArmoryHtmlGuildVal($member, 'url')) . '">'
            . ArmoryHtmlEsc(ArmoryHtmlGuildVal($member, 'name'))
            . '</a></td>' . "\n"
            . '<td class="rightNum"><span class="achievPtsSpan">'
            . ArmoryHtmlEsc(ArmoryHtmlGuildVal($member, 'achPoints'))
            . '</span></td>' . "\n"
            . '<td class="rightNum">'
            . ArmoryHtmlEsc(ArmoryHtmlGuildVal($member, 'level'))
            . '</td>' . "\n"
            . '<td style="text-align:right;">' . "\n"
            . '<span style="display: none;">' . ArmoryHtmlEsc($raceTxt)
            . '</span>' . "\n"
            . '<span style="display: none;">' . ArmoryHtmlEsc($raceId)
            . '</span>' . "\n"
            . '<img class="staticTip" onmouseover="setTipText(\''
            . ArmoryHtmlEsc($raceTxt) . '\');" src="images/icons/race/'
            . ArmoryHtmlEsc($raceId) . '-' . ArmoryHtmlEsc($genderId)
            . '.gif" />' . "\n"
            . '</td>' . "\n"
            . '<td>' . "\n"
            . '<span style="display: none;">' . ArmoryHtmlEsc($classTxt)
            . '</span>' . "\n"
            . '<span style="display: none;">' . ArmoryHtmlEsc($classId)
            . '</span>' . "\n"
            . '<span style="display: none;">' . ArmoryHtmlEsc($genderId)
            . '</span>' . "\n"
            . '<img class="staticTip" onmouseover="setTipText(\''
            . ArmoryHtmlEsc($classTxt) . '\');" src="images/icons/class/'
            . ArmoryHtmlEsc($classId) . '.gif" />' . "\n"
            . '</td>' . "\n"
            . '<td class="centNum" style="white-space:nowrap">' . "\n"
            . ArmoryHtmlGuildRankInner($lang, $rank)
            . '</td>' . "\n"
            . '</tr>' . "\n";
    }
    $html .= '</tbody>' . "\n"
        . '</table>' . "\n"
        . '</div>' . "\n"
        . '<div class="page-body">' . "\n"
        . '<div style="padding: 0 12px 0 0; text-align:right;line-height:22px;">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guild', 'noteten'))
        . '</div>' . "\n"
        . '</div>' . "\n"
        . ArmoryHtmlGuildContentClose();
    return $html;
}

/** Full guild roster page (guild-info.xml). */
function ArmoryHtmlGuildRosterPage($lang, $header, $emblem, $members) {
    return ArmoryHtmlGuildPage($lang, 'guildRoster', 'guild-info.xml',
        $header,
        ArmoryHtmlGuildRosterContent($lang, $header, $emblem, $members));
}

/** Send the guild roster page as HTML and stop. */
function ArmoryHtmlShowGuildRosterPage($header, $emblem, $members,
        $cacheId = null, $cacheData = null) {
    ArmoryHtmlShowGuildPage(
        ArmoryHtmlGuildRosterPage(Armory::GetLocale(), $header, $emblem,
            $members),
        $cacheId, $cacheData);
}

/** Guild stats body (stats.xsl guildContent). */
function ArmoryHtmlGuildStatsContent($lang, $header, $emblem, $members) {
    $lang = ArmoryHtmlValidLang($lang);
    $members = ArmoryHtmlGuildList($members);
    $colon = ArmoryHtmlStr($lang, 'general', 'colon');

    $html = ArmoryHtmlGuildContentOpen($lang, 'guildStats', $header)
        . ArmoryHtmlGuildHeader($lang, $header, $emblem)
        . '<script type="text/javascript">' . "\n"
        . 'var levelMax = 80;' . "\n"
        . 'var levelMin = 10;' . "\n"
        . '//static badness' . "\n"
        . 'var allianceRaceArray = new Array;' . "\n"
        . 'allianceRaceArray[0] = [text1race, 1];' . "\n"
        . 'allianceRaceArray[1] = [text3race, 3];' . "\n"
        . 'allianceRaceArray[2] = [text4race, 4];' . "\n"
        . 'allianceRaceArray[3] = [text7race, 7];' . "\n"
        . 'allianceRaceArray[4] = [text11race, 11];' . "\n"
        . 'var hordeRaceArray = new Array;' . "\n"
        . 'hordeRaceArray[0] = [text2race, 2];' . "\n"
        . 'hordeRaceArray[1] = [text5race, 5];' . "\n"
        . 'hordeRaceArray[2] = [text6race, 6];' . "\n"
        . 'hordeRaceArray[3] = [text8race, 8];' . "\n"
        . 'hordeRaceArray[4] = [text10race, 10];' . "\n"
        . 'var classStringArray = new Array;' . "\n";
    foreach(array(1, 2, 3, 4, 5, 7, 8, 9, 11, 6) as $i => $classId) {
        $html .= 'classStringArray[' . $i . '] = [text' . $classId
            . 'class, ' . $classId . '];' . "\n";
    }
    $html .= '//sort arrays' . "\n"
        . 'classStringArray.sort();' . "\n"
        . 'hordeRaceArray.sort();' . "\n"
        . 'allianceRaceArray.sort();' . "\n"
        . 'var availableArray = new Array;' . "\n"
        . 'availableArray[1] = [0, 1, 1, 0, 1, 1, 1, 0, 1, 1, 0, 0];' . "\n"
        . 'availableArray[2] = [0, 1, 0, 1, 1, 0, 1, 1, 0, 1, 0, 0];' . "\n"
        . 'availableArray[3] = [0, 1, 1, 1, 1, 1, 1, 0, 0, 0, 0, 0];' . "\n"
        . 'availableArray[4] = [0, 1, 0, 1, 1, 1, 1, 0, 0, 0, 0, 1];' . "\n"
        . 'availableArray[5] = [0, 1, 0, 0, 1, 1, 1, 0, 1, 1, 0, 0];' . "\n"
        . 'availableArray[6] = [0, 1, 0, 1, 0, 0, 1, 1, 0, 0, 0, 1];' . "\n"
        . 'availableArray[7] = [0, 1, 0, 0, 1, 0, 1, 0, 1, 1, 0, 0];' . "\n"
        . 'availableArray[8] = [0, 1, 0, 1, 1, 1, 1, 1, 1, 0, 0, 0];' . "\n"
        . 'availableArray[10] = [0, 0, 1, 1, 1, 1, 1, 0, 1, 1, 0, 0];' . "\n"
        . 'availableArray[11] = [0, 1, 1, 1, 0, 1, 1, 1, 1, 0, 0, 0];' . "\n"
        . 'var genderStringArray = new Array;' . "\n"
        // Localized strings inside the script, unescaped as in the XSLT.
        . 'genderStringArray[0]="'
        . ArmoryHtmlStr($lang, 'unsorted', 'armory.labels.gender.0')
        . '";' . "\n"
        . 'genderStringArray[1]="'
        . ArmoryHtmlStr($lang, 'unsorted', 'armory.labels.gender.1')
        . '";' . "\n"
        . 'var raceSelected =-1;' . "\n"
        . 'var classSelected =-1;' . "\n"
        . 'var genderSelected =-1;' . "\n"
        . '//find out how many classes there are' . "\n"
        . 'classMax = 0;' . "\n"
        . 'var csaLength=classStringArray.length;' . "\n"
        . 'for(i=0; i < csaLength; i++) {' . "\n"
        . 'newClassMax=classStringArray[i][1];' . "\n"
        . 'if (classMax < newClassMax)' . "\n"
        . 'classMax=newClassMax;' . "\n"
        . '}' . "\n"
        . 'var completeArray = new Array;  //array that holds all the info' . "\n"
        . 'var classArray = new Array;' . "\n"
        . 'var raceArray = new Array;' . "\n"
        . 'var levelArray = new Array;' . "\n"
        . 'var genderArray = new Array;' . "\n"
        . 'var totalMembers = 0;' . "\n"
        . 'var theFaction = 0;' . "\n"
        . 'var x = 0;' . "\n"
        . '</script>' . "\n";
    foreach($members as $member) {
        // One script block (and one guild-stats.js include) per
        // member, as the XSLT for-each produced. With no members
        // guild-stats.js never loads and the scripts below fail,
        // exactly as before.
        $html .= '<script type="text/javascript">' . "\n"
            . 'theRace = ' . (int)ArmoryHtmlGuildVal($member, 'raceId') . ';' . "\n"
            . 'theClass = ' . (int)ArmoryHtmlGuildVal($member, 'classId') . ';' . "\n"
            . 'theLevel = ' . (int)ArmoryHtmlGuildVal($member, 'level') . ';' . "\n"
            . 'theGender = ' . (int)ArmoryHtmlGuildVal($member, 'genderId') . ';' . "\n"
            . 'completeArray[x]=[theRace, theClass, theLevel, theGender];' . "\n"
            . 'x++;' . "\n"
            . 'if (theFaction == 0){' . "\n"
            . 'if (theRace== 1 || theRace== 3 || theRace== 4 || theRace== 7 || theRace== 11) {' . "\n"
            . 'thisRaceArray = allianceRaceArray;' . "\n"
            . 'theFaction = "a";' . "\n"
            . '}else {' . "\n"
            . 'thisRaceArray = hordeRaceArray;' . "\n"
            . 'theFaction = "h";' . "\n"
            . '}' . "\n"
            . 'raceMax = 0;' . "\n"
            . 'var raLength = thisRaceArray.length;' . "\n"
            . 'for(i = 0; i < raLength; i++) {' . "\n"
            . 'newRaceMax = thisRaceArray[i][1];' . "\n"
            . 'if (raceMax < newRaceMax){' . "\n"
            . 'raceMax=newRaceMax;' . "\n"
            . '}' . "\n"
            . '}' . "\n"
            . '}' . "\n"
            . '</script>' . "\n"
            . '<script type="text/javascript" src="_js/guild/guild-stats.js"></script>' . "\n";
    }
    $resetFilters = ArmoryHtmlStr($lang, 'guildBank', 'resetfilters');
    $html .= '<div class="guild-stats-container">' . "\n"
        . '<div class="filtercrest">' . "\n"
        . '<a id="loginreloadbutton" class="bluebutton" '
        . 'href="javascript: changeStats(-1, -1, levelMin, levelMax, -1, completeArray, 1);">'
        . '<div class="bluebutton-a"></div><div class="bluebutton-b">'
        . '<div class="reldiv"><div class="bluebutton-color">'
        . ArmoryHtmlEsc($resetFilters)
        . '</div></div>' . ArmoryHtmlEsc($resetFilters)
        . '</div><div class="bluebutton-reload"></div>'
        . '<div class="bluebutton-c"></div></a>' . "\n"
        . '<div class="filtertitle" style="float: left; position: relative;">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.header.guild-stats-filters'))
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="filtercontainer">' . "\n"
        . '<form name="guildStats">' . "\n"
        . '<div class="error-container1" id="errorMinLevel" style="visibility: hidden; ">'
        . '<div class="error-message"><p></p>'
        . '<span id="errorMessageMinLevel"></span></div></div>' . "\n"
        . '<div class="error-container2" id="errorMaxLevel" style="visibility: hidden; ">'
        . '<div class="error-message"><p></p>'
        . '<span id="errorMessageMaxLevel"></span></div></div>' . "\n"
        . '<div class="bankcontentsfiltercontainer" style="width: 200px;">' . "\n"
        . '<div class="bankcontentsfilter">' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'general', 'race') . $colon)
        . "\xC2\xA0" . "\n"
        . '<div id="divReplaceOptionRace"></div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="bankcontentsfiltercontainer" style="width: 200px;">' . "\n"
        . '<div class="bankcontentsfilter">' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'itemTooltip',
            'armory.item-tooltip.classes') . $colon)
        . "\xC2\xA0" . "\n"
        . '<div id="divReplaceOptionClass"></div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="bankcontentsfiltercontainer" style="width: 100px;">' . "\n"
        . '<div class="bankcontentsfilter">' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildStats',
            'armory.guild-stats.minlvl') . $colon)
        . '<br />' . "\n"
        . '<span><input onKeyUp="javascript: changeMinLevel();" type="text" '
        . 'name="inputMinLevel" size="2" maxlength="2" value="10" '
        . 'onClick="javascript:this.form.inputMinLevel.select()" '
        . 'class="guildbankitemname" /></span>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="bankcontentsfiltercontainer" style="width: 100px;">' . "\n"
        . '<div class="bankcontentsfilter">' . "\n"
        . '<div id="replaceMaxLevelInput"></div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="bankcontentsfiltercontainer" style="width: 200px;">' . "\n"
        . '<div class="bankcontentsfilter">' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.gender') . $colon) . "\n"
        . '<select class="guildbanksubtype" '
        . 'onChange="changeStats(raceSelected, classSelected, '
        . 'document.guildStats.inputMinLevel.value, '
        . 'document.guildStats.inputMaxLevel.value, '
        . 'this.options[this.selectedIndex].value, completeArray, 1);" '
        . 'name="optionGender">'
        . '<option value="-1">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', 'armory.labels.both'))
        . '</option>'
        . '<option value="0">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.gender.0'))
        . '</option>'
        . '<option value="1">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.gender.1'))
        . '</option></select>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="clearfilterboxsm"></div>' . "\n"
        . '</form>' . "\n"
        . '</div>' . "\n"
        . '<div class="bottomshadow"></div>' . "\n"
        . '</div>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . 'replaceString="";' . "\n"
        . 'replaceString=\'<select class="guildbanksubtype" '
        . 'onChange="changeStats(this.options[this.selectedIndex].value, '
        . 'classSelected, document.guildStats.inputMinLevel.value, '
        . 'document.guildStats.inputMaxLevel.value, genderSelected, '
        . 'completeArray, 1);" name="optionRace">\';' . "\n"
        . 'replaceString += \'<option value="-1">'
        . ArmoryHtmlStr($lang, 'unsorted', 'armory.labels.all')
        . '</option>\';' . "\n"
        . 'var raceArrayLength=thisRaceArray.length;' . "\n"
        . 'for (d=0; d < raceArrayLength; d++){' . "\n"
        . 'replaceString += \'<option value="\'+ d +\'">\'+ thisRaceArray[d][0] +\'</option>\';' . "\n"
        . '}' . "\n"
        . 'replaceString += \'</select>\';' . "\n"
        . 'document.getElementById(\'divReplaceOptionRace\').innerHTML=replaceString;' . "\n"
        . '</script>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . 'replaceString="";' . "\n"
        . 'replaceString=\'<select '
        . 'onChange="changeStats(raceSelected, '
        . 'this.options[this.selectedIndex].value, '
        . 'document.guildStats.inputMinLevel.value, '
        . 'document.guildStats.inputMaxLevel.value, genderSelected, '
        . 'completeArray, 1);" name="optionClass">'
        . '<option value="-1">'
        . ArmoryHtmlStr($lang, 'unsorted', 'armory.labels.all')
        . '</option>\';' . "\n"
        . 'for (d=0; d < classStringArray.length; d++){' . "\n"
        . 'replaceString +=\'<option value="\'+ d +\'">\'+ classStringArray[d][0] +\'</option>\';' . "\n"
        . '}' . "\n"
        . 'replaceString += \'</select>\';' . "\n"
        . 'document.getElementById(\'divReplaceOptionClass\').innerHTML=replaceString;' . "\n"
        . '</script>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . 'replaceString=\''
        . ArmoryHtmlStr($lang, 'guildStats', 'armory.guild-stats.maxlvl')
        . '<br/> <span><input onKeyUp="javascript: changeMaxLevel();" '
        . 'type="text" name="inputMaxLevel" size="2" class="guildbankitemname" '
        . 'maxlength="2" value="\'+ levelMax +\'" '
        . 'onClick="javascript:this.form.inputMaxLevel.select()"/></span>\';' . "\n"
        . 'document.getElementById(\'replaceMaxLevelInput\').innerHTML=replaceString;' . "\n"
        . '</script>' . "\n"
        . '<div class="stats-wrapper">' . "\n"
        . '<div class="racial-stats">' . "\n"
        . '<h2>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildStats',
            'armory.guild-stats.race.breakdown'))
        . '</h2>' . "\n"
        . '<div class="race-container">' . "\n"
        . '<table>' . "\n"
        . '<thead>' . "\n"
        . '<tr>';
    for($i = 0; $i < 5; $i++) {
        $html .= '<td><h3><span id="racePercentage' . $i . '">0</span>%</h3></td>' . "\n";
    }
    $html .= '<td rowspan="5" class="genders"><div class="g-pos">'
        . '<div class="gender-box"><div class="male">'
        . '<em><span id="genderNumber0">0</span></em>'
        . '<em><span id="genderPercentage0">0</span>%</em>'
        . '<a href="javascript: changeStats(raceSelected, classSelected, '
        . 'document.guildStats.inputMinLevel.value, '
        . 'document.guildStats.inputMaxLevel.value, 0, completeArray);"></a>'
        . '</div><div class="female">'
        . '<a href="#" onClick="changeStats(raceSelected, classSelected, '
        . 'document.guildStats.inputMinLevel.value, '
        . 'document.guildStats.inputMaxLevel.value, 1, completeArray); '
        . 'return false;"></a>'
        . '<em><span id="genderPercentage1">100</span>%</em>'
        . '<em><span id="genderNumber1">0</span></em>'
        . '</div></div></div></td>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . 'for (var i=0; i < 2; i++) {' . "\n"
        . 'if (!genderArray[i][0])' . "\n"
        . 'genderArray[i][0]=0;' . "\n"
        . '}' . "\n"
        . 'for (i=0; i < 2; i++) {' . "\n"
        . 'if (totalMembers== 0)' . "\n"
        . 'genderArray[i][1]=0;' . "\n"
        . 'else' . "\n"
        . 'genderArray[i][1]=Math.round(genderArray[i][0]/totalMembers * 100);' . "\n"
        . '}' . "\n"
        . '</script>' . "\n"
        . '</tr>' . "\n"
        . '</thead>' . "\n"
        . '<tbody>' . "\n"
        . '<tr class="graph-layout">' . "\n";
    for($i = 0; $i < 5; $i++) {
        $html .= '<td><div class="race-graph"><div class="racebar" '
            . 'id="raceBar' . $i . '"></div></div></td>' . "\n";
    }
    $html .= '</tr>' . "\n"
        . '</tbody>' . "\n"
        . '<tr>' . "\n";
    for($i = 0; $i < 5; $i++) {
        $html .= '<td><a onMouseOver="javascript: this.style.cursor=\'hand\';" '
            . 'href="javascript: changeStats(' . $i . ', classSelected, '
            . 'document.guildStats.inputMinLevel.value, '
            . 'document.guildStats.inputMaxLevel.value, -1, completeArray);">'
            . '<div id="raceShield' . $i . '" class="raceicon"></div></a></td>' . "\n";
    }
    $html .= '</tr>' . "\n"
        . '<tr>' . "\n";
    for($i = 0; $i < 5; $i++) {
        $html .= '<td class="nameplate" align="center">'
            . '<span id="raceName' . $i . '">a</span></td>' . "\n";
    }
    $html .= '</tr>' . "\n"
        . '<tr>' . "\n";
    for($i = 0; $i < 5; $i++) {
        $html .= '<td><div class="race-icons">'
            . '<a href="javascript: changeStats(' . $i . ', classSelected, '
            . 'document.guildStats.inputMinLevel.value, '
            . 'document.guildStats.inputMaxLevel.value, 0, completeArray);">'
            . '<img id="raceIconMale' . $i . '" class="p" border="0" /></a>'
            . '<a href="javascript: changeStats(' . $i . ', classSelected, '
            . 'document.guildStats.inputMinLevel.value, '
            . 'document.guildStats.inputMaxLevel.value, 1, completeArray);">'
            . '<img id="raceIconFemale' . $i . '" class="p" border="0" /></a>'
            . '</div><h4 id="raceNumber' . $i . '">0</h4></td>' . "\n";
    }
    $html .= '</tr>' . "\n"
        . '</table>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="class-stats">' . "\n"
        . '<h2>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildStats',
            'armory.guild-stats.class.breakdown'))
        . '</h2>' . "\n"
        . '<div class="class-container">' . "\n"
        . '<table>' . "\n"
        . '<thead>' . "\n"
        . '<tr>' . "\n";
    for($i = 0; $i < 10; $i++) {
        $html .= '<td><h3><span id="classPercentage' . $i . '">0</span>%</h3></td>' . "\n";
    }
    $html .= '</tr>' . "\n"
        . '</thead>' . "\n"
        . '<tbody>' . "\n"
        . '<tr class="graph-layout">' . "\n";
    for($i = 0; $i < 10; $i++) {
        $html .= '<td><div class="class-graph">'
            . '<div id="classBarStyle' . $i . '" class="classbar"></div>'
            . '</div></td>' . "\n";
    }
    $html .= '</tr>' . "\n"
        . '</tbody>' . "\n"
        . '<tr>' . "\n";
    for($i = 0; $i < 10; $i++) {
        $html .= '<td><div id="classIcon' . $i . '" class="classicon'
            . ($i === 7 ? ' staticTip' : '') . '">'
            . '<a class="staticTip" href="#" '
            . 'onClick="changeStats(raceSelected, ' . $i . ', '
            . 'document.guildStats.inputMinLevel.value, '
            . 'document.guildStats.inputMaxLevel.value, genderSelected, '
            . 'completeArray); return false;" '
            . 'onmouseover="setTipText(classStringArray[' . $i . '][0])"></a>'
            . '</div></td>' . "\n";
    }
    $html .= '</tr>' . "\n"
        . '<tr>' . "\n";
    for($i = 0; $i < 10; $i++) {
        $html .= '<td><h4><span id="classNumber' . $i . '">0</span></h4></td>' . "\n";
    }
    $html .= '</tr>' . "\n"
        . '</table>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="level-stats">' . "\n"
        . '<h2>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildStats',
            'armory.guild-stats.level.breakdown'))
        . '</h2>' . "\n"
        . '<div class="level-container">' . "\n"
        . '<table>' . "\n"
        . '<tbody>' . "\n"
        . '<tr class="graph-layout">' . "\n";
    for($level = 10; $level <= 80; $level++) {
        $html .= '<td onMouseOver="javascript: showTheLevel(' . $level . ');">'
            . '<div class="level-graph"><div id="levelBar' . $level . '" '
            . 'class="levelbar"><!--ie--></div></div></td>' . "\n";
    }
    $html .= '</tr>' . "\n"
        . '</tbody>' . "\n"
        . '<tr class="level-range">' . "\n";
    for($level = 10; $level <= 70; $level += 5) {
        $html .= '<td colspan="5"><div class="levelicon">' . $level
            . '</div></td>' . "\n";
    }
    $html .= '<td colspan="6"><div class="levelicon">75 <em>80</em></div></td>' . "\n"
        . '</tr>' . "\n"
        . '</table>' . "\n"
        . '<div class="stats-console">' . "\n"
        . '<div class="stat-padding">' . "\n"
        . '<p>' . "\n"
        . '<span class="tooltipGuild">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildStats',
            'armory.guild-stats.totalChars') . $colon)
        . '</span><strong>' . "\xC2\xA0" . count($members) . '</strong></p>' . "\n"
        . '<p>' . "\n"
        . '<span class="tooltipGuild">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildStats',
            'armory.guild-stats.matching') . $colon)
        . '</span>' . "\xC2\xA0"
        . '<strong id="numReturnedResults"></strong></p>' . "\n"
        . '<p>' . "\n"
        . '<span id="countSpecificLevel" class="tooltipGuild">';
    if($lang === 'ko_kr') {
        $html .= '<b id="replaceLevelNum"></b>'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildStats',
                'armory.guild-stats.number'));
    }
    else {
        $html .= ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildStats',
                'armory.guild-stats.number'))
            . '<b id="replaceLevelNum"></b>';
    }
    $html .= ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildStats',
            'armory.guild-stats.numberAfter') . ':')
        . '</span>' . "\xC2\xA0"
        . '<strong id="printNum80"></strong></p>' . "\n"
        . '<p>' . "\n"
        . '<span class="tooltipGuild">';
    if($lang === 'ko_kr') {
        $html .= '<b id="replaceLevelPercent"></b>'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildStats',
                'armory.guild-stats.percentage'));
    }
    else {
        $html .= ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildStats',
                'armory.guild-stats.percentage'))
            . '<b id="replaceLevelPercent"></b>';
    }
    $html .= '<b id="countSpecificLevel"></b>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildStats',
            'armory.guild-stats.percentageAfter') . ':')
        . '</span>' . "\xC2\xA0"
        . '<b id="printPercent80"></b>%</p>' . "\n"
        . '</div>' . "\n"
        . '</div></div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . 'document.getElementById(\'replaceLevelNum\').innerHTML=levelMax;' . "\n"
        . 'document.getElementById(\'replaceLevelPercent\').innerHTML=levelMax;' . "\n"
        . 'for (r=0; r < thisRaceArray.length; r++) {' . "\n"
        . 'theRaceId=thisRaceArray[r][1];' . "\n"
        . 'document.getElementById(\'raceName\'+ r).innerHTML=\'<a href="#" '
        . 'onClick="changeStats(\'+ r +\', classSelected, '
        . 'document.guildStats.inputMinLevel.value, '
        . 'document.guildStats.inputMaxLevel.value, -1, completeArray); '
        . 'return false;">\'+thisRaceArray[r][0] +\'</a>\';' . "\n"
        . 'document.getElementById(\'raceShield\'+ r).className += \' shield-\'+theRaceId;' . "\n"
        . '}' . "\n"
        . 'for (t=0; t < classStringArray.length; t++) {' . "\n"
        . 'theClassId=classStringArray[t][1];' . "\n"
        . 'if (!classArray[theClassId][0])' . "\n"
        . 'classArray[theClassId][0]=0;' . "\n"
        . 'document.getElementById(\'classIcon\'+t).className += " icon-"+theClassId;' . "\n"
        . 'document.getElementById(\'classBarStyle\'+t).className += " bar-"+theClassId;' . "\n"
        . '}' . "\n"
        . 'changeStatsWrapper();' . "\n"
        . 'document.getElementById(\'printNum80\').innerHTML=levelArray[levelMax][0];' . "\n"
        . 'document.getElementById(\'printPercent80\').innerHTML=levelArray[levelMax][1];' . "\n"
        . '</script>' . "\n"
        . ArmoryHtmlGuildContentClose();
    return $html;
}

/** Full guild stats page (guild-stats.xml). */
function ArmoryHtmlGuildStatsPage($lang, $header, $emblem, $members) {
    return ArmoryHtmlGuildPage($lang, 'guildStats', 'guild-stats.xml',
        $header,
        ArmoryHtmlGuildStatsContent($lang, $header, $emblem, $members));
}

/** Send the guild stats page as HTML and stop. */
function ArmoryHtmlShowGuildStatsPage($header, $emblem, $members,
        $cacheId = null, $cacheData = null) {
    ArmoryHtmlShowGuildPage(
        ArmoryHtmlGuildStatsPage(Armory::GetLocale(), $header, $emblem,
            $members),
        $cacheId, $cacheData);
}

/** Bank page init script (bank-contents.xsl / bank-log.xsl). */
function ArmoryHtmlGuildBankInitScript($lang, $jsFile, $initCall) {
    return '<script type="text/javascript" src="' . $jsFile . '"></script>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . '$(document).ready(function(){' . "\n"
        // Localized strings inside the script, unescaped as in the XSLT.
        . $initCall . '"'
        . ArmoryHtmlStr($lang, 'guildBank', 'showguildinfo') . '", "'
        . ArmoryHtmlStr($lang, 'guildBank', 'hideguildinfo') . '", "'
        . ArmoryHtmlStr($lang, 'unsorted',
            'armory.search.label.noSearchResults')
        . '");' . "\n"
        . '});' . "\n"
        . '</script>' . "\n";
}

/** Empty bank block (no items / no logs). */
function ArmoryHtmlGuildBankEmpty($lang, $stringId) {
    return '<br />' . "\n"
        . '<div class="filtercrest"></div>' . "\n"
        . '<div class="filtercontainer" style="margin: 0 10px;">' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', $stringId)) . "\n"
        . '</div>' . "\n"
        . '<div class="bottomshadow"></div>' . "\n"
        . '<br />' . "\n";
}

/** Item quality filter options shared by both bank pages. */
function ArmoryHtmlGuildQualityOptions($lang) {
    $html = '';
    $qualities = array('all', 'poor', 'common', 'uncommon', 'rare',
        'epic', 'legendary', 'heirloom');
    foreach($qualities as $i => $quality) {
        $html .= '<option value="' . ($i - 1) . '">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, array('items', 'rarity'),
                'armory.item-search.' . $quality))
            . '</option>' . "\n";
    }
    return $html;
}

/** Viewable named bag options (tab / origin / destination filters). */
function ArmoryHtmlGuildBagOptions($bags) {
    $html = '';
    foreach($bags as $bag) {
        if(ArmoryHtmlGuildVal($bag, 'viewable') === 'true'
            && ArmoryHtmlGuildVal($bag, 'name') !== '') {
            $html .= '<option value="'
                . ArmoryHtmlEsc(ArmoryHtmlGuildVal($bag, 'id')) . '">'
                . ArmoryHtmlEsc(ArmoryHtmlGuildVal($bag, 'name'))
                . '</option>' . "\n";
        }
    }
    return $html;
}

/** Guild bank contents body (bank-contents.xsl guildContent). */
function ArmoryHtmlGuildBankContentsContent($lang, $header, $emblem,
        $guildInfo, $bags, $items, $money) {
    $lang = ArmoryHtmlValidLang($lang);
    $bags = ArmoryHtmlGuildList($bags);
    $items = ArmoryHtmlGuildList($items);

    $html = ArmoryHtmlGuildContentOpen($lang, 'guildBankContents', $header)
        . ArmoryHtmlGuildBankInitScript($lang, '_js/guild/bank-contents.js',
            'initGuildBankContents(')
        . ArmoryHtmlGuildHeader($lang, $header, $emblem)
        . ArmoryHtmlGuildMessages($lang, $guildInfo);
    if(!count($items)) {
        // An empty bank is not an error: bank-contents.xsl showed
        // 'errortitle' (Information Temporarily Unavailable) here,
        // which reads as a broken page. Use the empty-bank string.
        $html .= ArmoryHtmlGuildBankEmpty($lang, 'empty.content')
            . ArmoryHtmlGuildContentClose();
        return $html;
    }

    $viewable = array();
    foreach($bags as $bag) {
        if(ArmoryHtmlGuildVal($bag, 'viewable') === 'true') {
            $viewable[] = $bag;
        }
    }
    $firstBag = count($viewable) ? $viewable[0] : null;
    $html .= '<div class="filterTitle">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'bankcontents'))
        . '</div>' . "\n"
        . '<div style="width: 819px; height: 519px; '
        . 'background: url(\'images/guildbanks-frame.jpg\') top left no-repeat; '
        . 'margin: 0 auto; position:relative; ">' . "\n"
        . '<div id="whichTabDisplay" class="filtertitle" '
        . 'style="background: url(\'wow-icons/_images/43x43/'
        . ArmoryHtmlEsc(ArmoryHtmlGuildVal($firstBag, 'icon'))
        . '.png\') no-repeat;">' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlGuildVal($firstBag, 'name')) . "\n"
        . '</div>' . "\n"
        . '<div id="tabContentHolder" style="width: 800px; height: 331px; '
        . 'top: 93px; left: 49px; position: absolute;">' . "\n";
    foreach($viewable as $position => $bag) {
        $tabId = ArmoryHtmlGuildVal($bag, 'id');
        $html .= '<div id="banktab' . ArmoryHtmlEsc($tabId)
            . '" class="oneBankTab" style="display: '
            . ($position === 0 ? 'block' : 'none;') . '">' . "\n";
        // 14 columns of 7 slots (oneBankColumn/oneBankItem).
        for($column = 0; $column <= 13; $column++) {
            $html .= '<div class="bankCol"'
                . ((($column + 1) % 2 === 0)
                    ? ' style="margin-right: 1px"' : '')
                . '>' . "\n";
            for($slot = $column * 7 + 1; $slot <= $column * 7 + 7; $slot++) {
                $item = null;
                foreach($items as $candidate) {
                    if(ArmoryHtmlGuildVal($candidate, 'bag') === $tabId
                        && (int)ArmoryHtmlGuildVal($candidate, 'slot')
                            === $slot) {
                        $item = $candidate;
                        break;
                    }
                }
                if($item === null) {
                    $html .= '<a href="javascript:void(0)" '
                        . 'class="singleBankItem ' . $slot . '" '
                        . 'style="cursor: default;"></a>' . "\n";
                }
                else {
                    $quantity = ArmoryHtmlGuildVal($item, 'quantity');
                    $html .= '<a href="javascript:void(0)" '
                        . 'class="singleBankItem staticTip itemToolTip" '
                        . 'id="i=' . ArmoryHtmlEsc(ArmoryHtmlGuildVal($item, 'id'))
                        . '" style="background:url(wow-icons/_images/43x43/'
                        . ArmoryHtmlEsc(ArmoryHtmlGuildVal($item, 'icon'))
                        . '.png) no-repeat 4px 1px;">' . "\n"
                        . '<div class="hoverBankItem">' . "\n"
                        . '<span>'
                        . (($quantity !== '' && (float)$quantity > 1)
                            ? ArmoryHtmlEsc($quantity) : '')
                        . '</span>' . "\n"
                        . '</div>' . "\n"
                        . '</a>' . "\n";
                }
            }
            $html .= '</div>' . "\n";
        }
        $html .= '</div>' . "\n";
    }
    $html .= '</div>' . "\n"
        . '<div id="banktabs" style="margin-top: 18px;">' . "\n";
    foreach($viewable as $position => $bag) {
        if(ArmoryHtmlGuildVal($bag, 'name') === '') {
            continue;
        }
        $tabId = ArmoryHtmlGuildVal($bag, 'id');
        $name = ArmoryHtmlGuildVal($bag, 'name');
        $icon = ArmoryHtmlGuildVal($bag, 'icon');
        $html .= '<a href="javascript:void(0)" class="staticTip bankTabIcon" '
            . 'onclick="toggleBankTab(this,\'' . ArmoryHtmlEsc($tabId)
            . '\',\'' . ArmoryHtmlEsc($name) . '\',\''
            . ArmoryHtmlEsc($icon) . '\');" '
            . 'onmouseover="setTipText(\'' . ArmoryHtmlEsc($name) . '\');" '
            . 'style="background:url(\'wow-icons/_images/43x43/'
            . ArmoryHtmlEsc($icon) . '.png\') no-repeat;">' . "\n"
            . '<div class="hoverBankTab">' . "\n"
            . '<img id="bankHighlight' . ArmoryHtmlEsc($tabId) . '" '
            . 'src="images/guildbank-tab-selected.gif"'
            . ($position === 0 ? ' style="display: block"' : '')
            . ' />' . "\n"
            . '</div>' . "\n"
            . '</a>' . "\n";
    }
    $html .= '</div>' . "\n"
        . '<div style="position:absolute; top: 463px; right: 65px; '
        . 'width: 215px; text-align:center; color: #FFFFFF;">' . "\n"
        . ArmoryHtmlGuildGold($money, '_d') . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="filtercrest"><div class="filterTitle">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank',
            'bankcontentsfilters'))
        . '</div></div>' . "\n"
        . '<div class="filtercontainer" style="margin: 0 10px;">' . "\n"
        . '<div class="filterBox">' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'itemname'))
        . '<br />' . "\n"
        . '<input id="filItemName" type="text" size="40" maxlength="40" '
        . 'value="" class="filterInput" style="width: 200px;" />' . "\n"
        . '</div>' . "\n"
        . '<div class="filterBox">' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'itemquality'))
        . '<br />' . "\n"
        . '<select id="filRarity" onchange="runBankContentFilters()">' . "\n"
        . ArmoryHtmlGuildQualityOptions($lang)
        . '</select>' . "\n"
        . '</div>' . "\n"
        . '<div class="filterBox">' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'itemtype'))
        . '<br />' . "\n"
        . '<select id="filItemType" onchange="runBankContentFilters()">' . "\n"
        . '<option value="-1">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, array('items', 'rarity'),
            'armory.item-search.all'))
        . '</option>' . "\n";
    foreach(array('weapons', 'armor', 'gems', 'containers', 'consumables',
            'tradegoods', 'projectiles', 'quivers', 'reagents',
            'miscellaneous', 'enchantments', 'mounts', 'smallpets',
            'glyphs', 'keys') as $type) {
        $html .= '<option>'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, array('items', 'types'),
                'armory.item-search.' . $type))
            . '</option>' . "\n";
    }
    $html .= '</select>' . "\n"
        . '</div>' . "\n"
        . '<div class="filterBox">' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'bag'))
        . '<br />' . "\n"
        . '<select id="filTab" style="width: 100px;" '
        . 'onchange="runBankContentFilters()">' . "\n"
        . '<option value="-1">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaReport', 'filter.all'))
        . '</option>' . "\n"
        . ArmoryHtmlGuildBagOptions($bags)
        . '</select>' . "\n"
        . '</div>' . "\n"
        . '<div class="clear"></div>' . "\n"
        . '<div id="filterButtonHolder">' . "\n"
        . '<a id="runFilterButton" href="javascript:void(0)" '
        . 'onclick="resetBankContentsFilters();" style="cursor: pointer;">' . "\n"
        . '<span class="btnRight">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'resetfilters'))
        . '</span>' . "\n"
        . '</a>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="bottomshadow"></div>' . "\n"
        . ArmoryHtmlGuildPager($lang, count($items))
        . '<div class="data">' . "\n"
        . '<table id="bankContentsTable" class="data-table sortTable" '
        . 'cellpadding="0" cellspacing="0" style="width: 100%">' . "\n"
        . '<thead>' . "\n"
        . '<tr class="masthead">' . "\n"
        . '<th style="width: 350px; text-align:left;"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.items'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '<th style="width: 200px; text-align:left;"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'type'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '<th style="width: 150px; text-align:left;"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'subtype'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '<th style="text-align:left; min-width: 100px;"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'bagnospaceone'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '</tr>' . "\n"
        . '</thead>' . "\n"
        . '<tbody>' . "\n";
    foreach($items as $item) {
        $bag = ArmoryHtmlGuildBagById($bags,
            ArmoryHtmlGuildVal($item, 'bag'));
        $html .= '<tr>' . "\n"
            . '<td>' . "\n"
            . '<a href="item-info.xml?i='
            . ArmoryHtmlEsc(ArmoryHtmlGuildVal($item, 'id'))
            . '" class="staticTip itemToolTip rarity'
            . ArmoryHtmlEsc(ArmoryHtmlGuildVal($item, 'qi'))
            . '" id="i=' . ArmoryHtmlEsc(ArmoryHtmlGuildVal($item, 'id'))
            . '" style="background: url(\'wow-icons/_images/21x21/'
            . ArmoryHtmlEsc(ArmoryHtmlGuildVal($item, 'icon'))
            . '.png\') no-repeat 0 50%; padding: 3px 0 3px 25px; '
            . 'line-height: 28px;">' . "\n"
            . ArmoryHtmlEsc(ArmoryHtmlGuildVal($item, 'name')) . "\n"
            . '</a> x '
            . ArmoryHtmlEsc(ArmoryHtmlGuildVal($item, 'quantity')) . "\n"
            . '</td>' . "\n"
            . '<td style="white-space:nowrap;">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, array('items', 'types'),
                'armory.item-search.' . ArmoryHtmlGuildVal($item, 'type')))
            . '</td>' . "\n"
            . '<td>' . "\n"
            . '<span style="display: none">'
            . ArmoryHtmlEsc(ArmoryHtmlGuildVal($item, 'qi')) . '</span>' . "\n"
            . ArmoryHtmlEsc(ArmoryHtmlGuildVal($item, 'subtypeLoc')) . "\n"
            . '</td>' . "\n"
            . '<td>' . "\n"
            . '<span style="display: none">'
            . ArmoryHtmlEsc(ArmoryHtmlGuildVal($item, 'bag')) . '</span>' . "\n"
            . ArmoryHtmlEsc(ArmoryHtmlGuildVal($bag, 'name')) . '</td>' . "\n"
            . '</tr>' . "\n";
    }
    $html .= '</tbody>' . "\n"
        . '</table>' . "\n"
        . '</div>' . "\n"
        . ArmoryHtmlGuildContentClose();
    return $html;
}

/** Full guild bank contents page (guild-bank-contents.xml). */
function ArmoryHtmlGuildBankContentsPage($lang, $header, $emblem,
        $guildInfo, $bags, $items, $money) {
    return ArmoryHtmlGuildPage($lang, 'guildBankContents',
        'guild-bank-contents.xml', $header,
        ArmoryHtmlGuildBankContentsContent($lang, $header, $emblem,
            $guildInfo, $bags, $items, $money));
}

/** Send the guild bank contents page as HTML and stop. */
function ArmoryHtmlShowGuildBankContentsPage($header, $emblem, $guildInfo,
        $bags, $items, $money, $cacheId = null, $cacheData = null) {
    ArmoryHtmlShowGuildPage(
        ArmoryHtmlGuildBankContentsPage(Armory::GetLocale(), $header,
            $emblem, $guildInfo, $bags, $items, $money),
        $cacheId, $cacheData);
}

/** Guild bank log body (bank-log.xsl guildContent). */
function ArmoryHtmlGuildBankLogContent($lang, $header, $emblem,
        $guildInfo, $ranks, $bags, $logs) {
    $lang = ArmoryHtmlValidLang($lang);
    $ranks = ArmoryHtmlGuildList($ranks);
    $bags = ArmoryHtmlGuildList($bags);
    $logs = ArmoryHtmlGuildList($logs);

    $html = ArmoryHtmlGuildContentOpen($lang, 'guildBankLog', $header)
        . ArmoryHtmlGuildBankInitScript($lang, '_js/guild/bank-log.js',
            'initGuildBankLog( ')
        . ArmoryHtmlGuildHeader($lang, $header, $emblem)
        . ArmoryHtmlGuildMessages($lang, $guildInfo);
    if(!count($logs)) {
        $html .= ArmoryHtmlGuildBankEmpty($lang, 'emptyLogs')
            . ArmoryHtmlGuildContentClose();
        return $html;
    }

    $all = ArmoryHtmlStr($lang, 'arenaReport', 'filter.all');
    $bagOptions = ArmoryHtmlGuildBagOptions($bags);
    $html .= '<div class="filtercrest"><div class="filterTitle">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'banklogresults'))
        . '</div></div>' . "\n"
        . '<div class="filtercontainer" style="margin: 0 10px;">' . "\n"
        . '<div class="outerfilterbox" style="float: left; margin: 0;">' . "\n"
        . '<div class="innerfilterbox">' . "\n"
        . '<div id="guildbanksfiltercharacter" class="contentsfilterbox">' . "\n"
        . '<div class="heightfilterbox">' . "\n"
        . '<div class="titlefilterbox">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank',
            'characterfilters'))
        . '</div>' . "\n"
        . '<div><input id="filCharName" type="text" maxlength="40" value="" '
        . 'class="filterInput banklogFilInput" />' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'charnamec'))
        . '</div>' . "\n"
        . '<div style="margin: 7px 0 0 0;">' . "\n"
        . '<select id="filCharRank" class="banklogFilSelect" '
        . 'onchange="runBankLogFilters();">' . "\n"
        . '<option value="-1">' . ArmoryHtmlEsc($all) . '</option>' . "\n";
    foreach($ranks as $rank) {
        // The log rows carry the rank id in their hidden span, so
        // the filter option value must be the id, not the name
        // (bank-log.xsl used the name and the filter never matched).
        $html .= '<option value="'
            . ArmoryHtmlEsc(ArmoryHtmlGuildVal($rank, 'id')) . '">'
            . ArmoryHtmlEsc(ArmoryHtmlGuildVal($rank, 'name'))
            . '</option>' . "\n";
    }
    $html .= '</select>' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'guildrankc'))
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="outerfilterbox" style="float: left; margin:0;">' . "\n"
        . '<div class="innerfilterbox">' . "\n"
        . '<div id="guildbanksfiltercharacter" class="contentsfilterbox">' . "\n"
        . '<div class="heightfilterbox">' . "\n"
        . '<div class="titlefilterbox" style="margin-bottom: 10px;">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank',
            'transactionfilters'))
        . '</div>' . "\n"
        . '<div>' . "\n"
        . '<select id="filTransOrigin" class="banklogFilSelect" '
        . 'onchange="runBankLogFilters();">' . "\n"
        . '<option value="-1">' . ArmoryHtmlEsc($all) . '</option>' . "\n"
        . $bagOptions
        . '</select>' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'origin'))
        . '</div>' . "\n"
        . '<div style="margin: 7px 0 0 0;">' . "\n"
        . '<select id="filTransType" class="banklogFilSelect" '
        . 'onchange="runBankLogFilters();">' . "\n"
        . '<option value="-1">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, array('items', 'rarity'),
            'armory.item-search.all'))
        . '</option>' . "\n";
    $transTypes = array(1 => 'deposititem', 2 => 'withdrawitem',
        3 => 'moveitem', 4 => 'depositmoney', 5 => 'withdrawmoney',
        6 => 'repair', 7 => 'moveitem');
    foreach($transTypes as $value => $stringId) {
        $html .= '<option value="' . $value . '">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', $stringId))
            . '</option>' . "\n";
    }
    $html .= '</select>' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'ttype'))
        . '</div>' . "\n"
        . '<div style="margin: 7px 0 0 0;">' . "\n"
        . '<select id="filTransDest" class="banklogFilSelect" '
        . 'onchange="runBankLogFilters();">' . "\n"
        . '<option value="-1">' . ArmoryHtmlEsc($all) . '</option>' . "\n"
        . $bagOptions
        . '</select>' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'destination'))
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="outerfilterbox" style="margin: 0; float: left;">' . "\n"
        . '<div class="innerfilterbox">' . "\n"
        . '<div id="guildbanksfiltercharacter" class="contentsfilterbox">' . "\n"
        . '<div class="heightfilterbox">' . "\n"
        . '<div class="titlefilterbox">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'itemfilters'))
        . '</div>' . "\n"
        . '<div>' . "\n"
        . '<input id="filItemName" type="text" maxlength="40" value="" '
        . 'class="filterInput banklogFilInput" />' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'itemname'))
        . '</div>' . "\n"
        . '<div style="margin: 7px 0 0 0;">' . "\n"
        . '<select id="filItemQuality" class="banklogFilSelect" '
        . 'onchange="runBankLogFilters();">' . "\n"
        . ArmoryHtmlGuildQualityOptions($lang)
        . '</select>' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'itemquality'))
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="clear"></div>' . "\n"
        . '<div id="filterButtonHolder">' . "\n"
        . '<a id="runFilterButton" href="javascript:void(0)" '
        . 'onclick="resetBankLogFilters();" style="cursor: pointer;">' . "\n"
        . '<span class="btnRight">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'resetfilters'))
        . '</span>' . "\n"
        . '</a>' . "\n"
        . '</div>' . "\n"
        . '<div class="clear"></div>' . "\n"
        . '</div>' . "\n"
        . '<div class="bottomshadow"></div>' . "\n";

    $visibleLogs = array();
    foreach($logs as $log) {
        $unknown = ArmoryHtmlGuildVal($log, 'unknown');
        if(!($unknown !== '' && is_numeric($unknown)
                && (float)$unknown == 1)) {
            $visibleLogs[] = $log;
        }
    }
    $html .= ArmoryHtmlGuildPager($lang, count($visibleLogs))
        . '<div class="data">' . "\n"
        . '<table id="bankLogTable" class="data-table sortTable" '
        . 'cellpadding="0" cellspacing="0" style="width: 100%">' . "\n"
        . '<thead>' . "\n"
        . '<tr class="masthead">' . "\n"
        . '<th style="width: 130px;"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.tabs.characterSheet'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '<th style="width: 130px;"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'general', 'rank'))
        . '<span class="sortArw"> </span></a></th>' . "\n";
    foreach(array('origin', 'action', 'destination') as $column) {
        $html .= '<th style="width: 50px;">' . "\n"
            . '<a class="staticTip" onmouseover="setTipText(\''
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank',
                'col.' . $column . '.tooltip'))
            . '\')">' . "\n"
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank',
                'col.' . $column))
            . '<span class="sortArw"> </span></a>' . "\n"
            . '</th>' . "\n";
    }
    $html .= '<th><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'col.item'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '<th style="width: 170px;"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'time'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '</tr>' . "\n"
        . '</thead>' . "\n"
        . '<tbody id="tableTbody">' . "\n";
    foreach($visibleLogs as $log) {
        $html .= '<tr>' . "\n"
            . '<td>' . "\n"
            . '<a href="character-sheet.xml?n='
            . ArmoryHtmlEsc(ArmoryHtmlGuildVal($log, 'player'))
            . '&amp;r='
            . ArmoryHtmlEsc(ArmoryHtmlGuildVal($header, 'realm')) . '">'
            . ArmoryHtmlEsc(ArmoryHtmlGuildVal($log, 'player'))
            . '</a>' . "\n"
            . '</td>' . "\n"
            . '<td>' . "\n"
            . ArmoryHtmlGuildRankInner($lang,
                ArmoryHtmlGuildVal($log, 'rank'))
            . '</td>' . "\n";
        foreach(array('obag', 'dbag') as $bagKey) {
            if($bagKey === 'dbag') {
                $type = ArmoryHtmlGuildVal($log, 'type');
                $html .= '<td>' . "\n"
                    . '<span style="display: none">'
                    . ArmoryHtmlEsc($type) . '</span>' . "\n"
                    . '<span onmouseover="setTipText(\''
                    . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank',
                        'transaction.' . $type))
                    . '\')" class="staticTip" '
                    . 'style="background: url(\'images/guildbank/transaction/type'
                    . ArmoryHtmlEsc($type) . '.gif\') no-repeat; '
                    . 'width: 30px; height: 21px; display: block;"></span>' . "\n"
                    . '</td>' . "\n";
            }
            $bagId = ArmoryHtmlGuildVal($log, $bagKey);
            $bag = ArmoryHtmlGuildBagById($bags, $bagId);
            $html .= '<td>' . "\n"
                . '<span style="display: none">'
                . ArmoryHtmlEsc($bagId) . '</span>' . "\n";
            if($bagId !== '') {
                $html .= '<span class="staticTip" onmouseover="setTipText(\''
                    . ArmoryHtmlEsc(ArmoryHtmlGuildVal($bag, 'name'))
                    . '\')" style="background: url(\'wow-icons/_images/21x21/'
                    . ArmoryHtmlEsc(ArmoryHtmlGuildVal($bag, 'icon'))
                    . '.png\') no-repeat; display: block; width: 21px; '
                    . 'height: 21px;"></span>' . "\n";
            }
            $html .= '</td>' . "\n";
        }
        $html .= '<td>' . "\n";
        if(ArmoryHtmlGuildVal($log, 'item') !== '0') {
            $html .= '<span style="display: none">'
                . ArmoryHtmlEsc(ArmoryHtmlGuildVal($log, 'qi'))
                . '</span>' . "\n"
                . '<a href="item-info.xml?i='
                . ArmoryHtmlEsc(ArmoryHtmlGuildVal($log, 'entry'))
                . '" class="staticTip itemToolTip rarity'
                . ArmoryHtmlEsc(ArmoryHtmlGuildVal($log, 'qi'))
                . '" id="i='
                . ArmoryHtmlEsc(ArmoryHtmlGuildVal($log, 'entry'))
                . '" style="background: url(\'wow-icons/_images/21x21/'
                . ArmoryHtmlEsc(ArmoryHtmlGuildVal($log, 'icon'))
                . '.png\') no-repeat; padding: 2px 0 5px 25px;">' . "\n"
                . ArmoryHtmlEsc(ArmoryHtmlGuildVal($log, 'name'))
                . '</a> x '
                . ArmoryHtmlEsc(ArmoryHtmlGuildVal($log, 'quantity')) . "\n";
        }
        else {
            $html .= '<span style="display: none"></span>' . "\n"
                . '<span style="display: none"></span>' . "\n"
                . ArmoryHtmlGuildGold(ArmoryHtmlGuildVal($log, 'money'), '')
                . "\n";
        }
        $html .= '</td>' . "\n"
            . '<td><span class="timeFormat">'
            . ArmoryHtmlEsc(ArmoryHtmlGuildVal($log, 'ts'))
            . '</span></td>' . "\n"
            . '</tr>' . "\n";
    }
    $html .= '</tbody>' . "\n"
        . '</table>' . "\n"
        . '</div>' . "\n"
        . ArmoryHtmlGuildContentClose();
    return $html;
}

/** Full guild bank log page (guild-bank-log.xml). */
function ArmoryHtmlGuildBankLogPage($lang, $header, $emblem, $guildInfo,
        $ranks, $bags, $logs) {
    return ArmoryHtmlGuildPage($lang, 'guildBankLog',
        'guild-bank-log.xml', $header,
        ArmoryHtmlGuildBankLogContent($lang, $header, $emblem, $guildInfo,
            $ranks, $bags, $logs));
}

/** Send the guild bank log page as HTML and stop. */
function ArmoryHtmlShowGuildBankLogPage($header, $emblem, $guildInfo,
        $ranks, $bags, $logs, $cacheId = null, $cacheData = null) {
    ArmoryHtmlShowGuildPage(
        ArmoryHtmlGuildBankLogPage(Armory::GetLocale(), $header, $emblem,
            $guildInfo, $ranks, $bags, $logs),
        $cacheId, $cacheData);
}
