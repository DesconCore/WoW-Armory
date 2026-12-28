<?php

/**
 * Shared HTML character header, tabs and error blocks.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/character/header.xsl (newCharTabs/newCharHeader,
 * over the tabs template of template-common.xsl) and the
 * errorSection/noCharacter/unavailable templates of includes.xsl
 * used to produce -- same character tabs, header banner, bookmark
 * link, portrait and localized strings -- but without building XML
 * or running an XSLT transform. The character sub-pages (talents,
 * reputation, arena teams, achievements, statistics, calendar,
 * feed) share it; character-sheet.php can reuse it later.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/page-shell.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** One data value as a string, '' when absent (as an XML attribute). */
function ArmoryHtmlCharVal($data, $key) {
    return (is_array($data) && isset($data[$key]) && $data[$key] !== false)
        ? (string)$data[$key] : '';
}

/** A list data value, empty when the class returned false. */
function ArmoryHtmlCharList($data) {
    return is_array($data) ? array_values($data) : array();
}

/**
 * Character tabs (header.xsl newCharTabs over template-common.xsl
 * tabs, tabGroup "character", current tab "character"). $tabUrl is
 * the r=...&cn=... suffix the entry pages built for tabInfo/@tabUrl.
 * The guild tab only shows for guilded characters and the arena
 * sub-tab only when the page data carried arena teams, exactly as
 * the XSLT tested them.
 */
function ArmoryHtmlCharTabs($lang, $subTab, $tabUrl, $guildName,
        $numArenaTeams = 0) {
    $lang = ArmoryHtmlValidLang($lang);
    $html = '<link rel="stylesheet" href="_css/character/global.css" '
        . 'type="text/css" />' . "\n";
    $doc = ArmoryHtmlLoadXml('_layout/nav/tabs.xml');
    $group = null;
    if($doc) {
        $xpath = new DOMXPath($doc);
        $nodes = $xpath->query("/tabGroups/tabGroup[@id='character']");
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
        if($tab->getAttribute('id') === 'character') {
            $currTab = $tab;
        }
        if($tab->getAttribute('id') === 'guild' && $guildName === '') {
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
        if($excluded) {
            continue;
        }
        $href = $tab->getAttribute('href');
        if($tabUrl !== '') {
            $href .= '?' . $tabUrl;
        }
        $html .= '<div id="tab_' . ArmoryHtmlEsc($tab->getAttribute('id'))
            . '" class="'
            . ($tab->getAttribute('id') === 'character'
                ? 'selected-tab' : 'tab')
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
        $isArena = $tab->getAttribute('id') === 'arena';
        if($isArena && $numArenaTeams <= 0) {
            continue;
        }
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
            $class = 'selected-subTab'
                . ($locked ? ' selected-subTabLocked' : '');
        }
        elseif($locked) {
            $class = 'subTabLocked';
        }
        else {
            $class = '';
        }
        // The arena sub-tab anchor carried no id in the XSLT.
        $id = $isArena ? ''
            : ' id="' . ArmoryHtmlEsc($tab->getAttribute('id')) . '_subTab"';
        $html .= '<a' . $id . ' href="' . ArmoryHtmlEsc($href) . '"'
            . $onclick . ' class="' . $class . '"><span>'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
                $tab->getAttribute('key')))
            . '</span></a>' . "\n";
    }
    $html .= '</div>' . "\n";
    return $html;
}

/**
 * Character header (header.xsl newCharHeader). $header is the array
 * Characters::GetHeader() returns; an empty array renders the same
 * empty header the achievements/statistics XSLT showed for a
 * missing character.
 */
function ArmoryHtmlCharHeader($lang, $header) {
    global $utils;
    $lang = ArmoryHtmlValidLang($lang);
    $charUrl = ArmoryHtmlCharVal($header, 'charUrl');
    $level = ArmoryHtmlCharVal($header, 'level');

    $html = '<script type="text/javascript">' . "\n"
        . 'var charUrl = '
        . json_encode($charUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        . ';' . "\n"
        . 'var bookmarkMaxedToolTip = '
        . json_encode(ArmoryHtmlStr($lang, 'common',
                'user.bookmark.maxedtooltip'),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ';' . "\n"
        . 'var bookmarkThisChar = '
        . json_encode(ArmoryHtmlStr($lang, 'common',
                'user.bookmark.character'),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ';' . "\n"
        . '<!--"-->' . "\n"
        . '</script>' . "\n";

    if(ArmoryHtmlCharVal($header, 'tournamentRealm') === '1') {
        $bannerClass = 'profile_header header_Propass';
    }
    elseif(ArmoryHtmlCharVal($header, 'factionId') === '0') {
        $bannerClass = 'profile_header header_Alliance';
    }
    else {
        $bannerClass = 'profile_header header_Horde';
    }
    $html .= '<div class="' . $bannerClass . '">' . "\n"
        . '<div class="points">' . "\n"
        . '<a href="character-achievements.xml?'
        . ArmoryHtmlEsc($charUrl) . '">'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'points'))
        . '</a>' . "\n"
        . '</div>' . "\n"
        . '<div id="forumLinks">' . "\n";
    $forumLinks = array(
        array('realm', 'armory.forum.link.realm'),
        array('battleGroup', 'armory.forum.link.battleGroup'),
    );
    $first = true;
    foreach($forumLinks as $link) {
        $value = ArmoryHtmlCharVal($header, $link[0]);
        if(ARMORY_HTML_REGION === 'US' || ARMORY_HTML_REGION === 'EU') {
            $html .= '<a class="staticTip" href="'
                . ArmoryHtmlEsc(ArmoryHtmlRegionLink('forums')
                    . 'board.html?sid=1&forumName=' . $value)
                . '" onmouseover="setTipText(\''
                . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', $link[1]))
                . '\');" onclick="window.open(this.href);return false;">'
                . "\n";
        }
        else {
            $html .= '<a class="" href="javascript:void(0)" '
                . 'onmouseover="" '
                . 'onclick="window.open(this.href);return false;">' . "\n";
        }
        $html .= ArmoryHtmlEsc($value) . "\n" . '</a>';
        $html .= $first ? ' /' . "\n" : "\n";
        $first = false;
    }
    $html .= '</div>' . "\n"
        . '<div id="profileRight" class="profile-right">' . "\n";

    // Bookmark link: login-status.xml + bookmarks.xml in the XSLT,
    // the session and Utils::GetBookmarks() here.
    $username = isset($_SESSION['username']) ? $_SESSION['username'] : '';
    if($username !== '') {
        $bookmarks = (isset($utils) && $utils instanceof Utils)
            ? $utils->GetBookmarks() : array();
        if(!is_array($bookmarks)) {
            $bookmarks = array();
        }
        $count = (isset($utils) && $utils instanceof Utils)
            ? (int)$utils->GetBookmarksCount() : count($bookmarks);
        $max = defined('MAX_BOOKMARKS_COUNT') ? MAX_BOOKMARKS_COUNT : 60;
        // XPath node-set equality: any bookmark name matching and
        // any (possibly different) bookmark realm matching.
        $nameSeen = false;
        $realmSeen = false;
        foreach($bookmarks as $bookmark) {
            if(ArmoryHtmlCharVal($bookmark, 'name')
                === ArmoryHtmlCharVal($header, 'name')) {
                $nameSeen = true;
            }
            if(ArmoryHtmlCharVal($bookmark, 'realm')
                === ArmoryHtmlCharVal($header, 'realm')) {
                $realmSeen = true;
            }
        }
        $html .= '<a id="bmcLink" class="staticTip" '
            . 'href="javascript:ajaxBookmarkChar()" '
            . 'onmouseover="setTipText(\''
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common',
                'user.bookmark.character'))
            . '\');"><!-- --></a>' . "\n";
        if($nameSeen && $realmSeen) {
            $html .= '<a href="javascript:;" class="bmcEnabled">'
                . '<!-- --></a>' . "\n";
        }
        elseif($count >= $max) {
            $html .= '<a class="bmcMaxed staticTip" href="javascript:;" '
                . 'onmouseover="setTipText(bookmarkMaxedToolTip)">'
                . '<!-- --></a>' . "\n";
        }
    }
    else {
        $html .= '<a id="bmcLink" class="bmcLink staticTip" '
            . 'onmouseover="setTipText(\''
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common',
                'user.bookmark.logintobookmark'))
            . '\');"><!-- --></a>' . "\n";
    }
    $html .= '</div>' . "\n";

    $desc = ArmoryHtmlPrintfText(
        ArmoryHtmlStrNode($lang, 'character', 'charLevelStr'),
        array(1 => $level,
              2 => ArmoryHtmlCharVal($header, 'race'),
              3 => ArmoryHtmlCharVal($header, 'class')));
    $desc = trim(preg_replace('/\s+/', ' ', $desc));
    if(is_numeric($level) && $level < 60) {
        $portraitDir = 'wow-default';
    }
    elseif(is_numeric($level) && $level < 70) {
        $portraitDir = 'wow';
    }
    elseif(is_numeric($level) && $level < 80) {
        $portraitDir = 'wow-70';
    }
    else {
        $portraitDir = 'wow-80';
    }
    $html .= '<div class="profile-achieve">' . "\n"
        . '<a href="character-sheet.xml?' . ArmoryHtmlEsc($charUrl)
        . '" class="staticTip" onmouseover="setTipText(\''
        . ArmoryHtmlEsc($desc) . '\')">' . "\n"
        . '<img src="images/portraits/' . $portraitDir . '/'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'genderId')) . '-'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'raceId')) . '-'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'classId'))
        . '.gif" />' . "\n"
        . '</a>' . "\n"
        . '<link href="atom/character.xml?' . ArmoryHtmlEsc($charUrl)
        . '" title="WoW Feed" rel="alternate" '
        . 'type="application/atom+xml"/>' . "\n"
        . '<div id="leveltext">' . ArmoryHtmlEsc($level) . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div id="charHeaderTxt_Light">' . "\n";
    if(ArmoryHtmlCharVal($header, 'guildName') !== '') {
        $html .= '<div class="charGuildName">'
            . '<a href="guild-info.xml?'
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'guildUrl')) . '">'
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'guildName'))
            . '</a></div>' . "\n";
    }
    $suffix = ArmoryHtmlCharVal($header, 'suffix');
    $html .= '<span class="prefix">'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'prefix'))
        . '&#160;' . "\n" . '</span>' . "\n"
        . '<div class="charNameHeader">'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'name'))
        . '<span class="suffix'
        . (substr($suffix, 0, 1) === ',' ? ' no-margin' : '') . '">'
        . ArmoryHtmlEsc($suffix) . '</span></div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="header_break"><!-- --></div>' . "\n";
    return $html;
}

/** Error block (includes.xsl errorSection for characterInfo). */
function ArmoryHtmlCharErrorSection($lang, $errCode) {
    $lang = ArmoryHtmlValidLang($lang);
    $html = '<div class="profile-wrapper">' . "\n"
        . '<blockquote><b class="iguilds"><h4><a href="index.xml">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.armory'))
        . '</a></h4><h3>' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            $errCode === 'forbidden'
                ? 'armory.labels.accessdenied'
                : 'armory.labels.errorencountered'))
        . "\n" . '</h3></b></blockquote>' . "\n";
    if($errCode === 'forbidden') {
        $html .= '<div class="filtercontainer" '
            . 'style="margin:50px auto 0;padding:6px; width:45%">' . "\n"
            . '<div class="bankcontentsfiltercontainer" '
            . 'style="width: 100%; text-align: center;">' . "\n"
            . '<div style="padding: 0pt 10px 10px;">' . "\n"
            . '<div class="guildloginmsg" style="padding-left:10px">' . "\n"
            . '<div class="guilderrortitle">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
                'armory.labels.accessdenied'))
            . '</div>' . "\n"
            . ArmoryHtmlInnerHtml(ArmoryHtmlStrNode($lang, 'unsorted',
                'armory.labels.protectedcontent'))
            . "\n" . '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n"
            . '<div class="clearfilterboxsm"></div>' . "\n" . '</div>' . "\n"
            . '<div class="bottomshadowsm" style="height:50px"></div>' . "\n";
    }
    elseif($errCode === 'belowMinLevel') {
        $html .= '<script type="text/javascript">'
            . 'document.getElementById(\'divCharTabs\').style.display="none"'
            . '</script>' . "\n"
            . '<div class="under10">' . "\n"
            . '<div class="bonus-stats">' . "\n"
            . '<table class="deco-frame">' . "\n"
            . '<thead>' . "\n"
            . '<tr><td class="sl"></td><td class="ct st"></td>'
            . '<td class="sr"></td></tr>' . "\n"
            . '</thead>' . "\n" . '<tbody>' . "\n"
            . '<tr><td class="sl"><b><em class="port"></em></b></td>'
            . '<td class="ct">' . "\n"
            . '<div class="kids">' . "\n"
            . '<h2><span>'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'characterSheet',
                'armory.character-sheet.prompt.levelTen'))
            . '</span></h2>' . "\n"
            . '<div class="levelBar-wrapper">' . "\n"
            . '<div></div>' . "\n" . '</div>' . "\n" . '</div>' . "\n"
            . '</td><td class="sr"><b><em class="star"></em></b></td></tr>'
            . "\n" . '</tbody>' . "\n" . '<tfoot>' . "\n"
            . '<tr><td class="sl"></td><td class="ct sb" align="center">'
            . '<b><em class="foot"></em></b></td><td class="sr"></td></tr>'
            . "\n" . '</tfoot>' . "\n" . '</table>' . "\n"
            . '</div>' . "\n" . '</div>' . "\n";
    }
    elseif($errCode === 'noCharacter') {
        $html .= '<div class="filtercontainer" '
            . 'style="margin:50px auto;padding:6px; width:80%">' . "\n"
            . '<div class="bankcontentsfiltercontainer" '
            . 'style="width:100%; text-align: center;">' . "\n"
            . '<div style="padding:10px;">' . "\n"
            . '<div class="guildloginmsg" style="padding-left:10px">' . "\n"
            . '<div class="guilderrortitle">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
                'armory.labels.error.filenotfound'))
            . '</div>' . "\n"
            . ArmoryHtmlInnerHtml(ArmoryHtmlStrNode($lang, 'unsorted',
                'armory.labels.nocharacter'))
            . "\n" . '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n"
            . '<div class="clearfilterboxsm"></div>' . "\n" . '</div>' . "\n";
    }
    else {
        $html .= '<div class="error-message">' . "\n"
            . '<h3>'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
                'armory.labels.erroroccured'))
            . '</h3>' . "\n" . '</div>' . "\n";
    }
    $html .= '</div>' . "\n";
    return $html;
}

/** Refresh notice (includes.xsl unavailable). */
function ArmoryHtmlCharUnavailable($lang) {
    $lang = ArmoryHtmlValidLang($lang);
    return '<br /><br />' . "\n"
        . '<div class="generic-content">' . "\n"
        . '<div class="related-links">' . "\n"
        . '<table>' . "\n"
        . '<tr>' . "\n"
        . '<td class="s-top-left"></td>' . "\n"
        . '<td class="s-top"></td>' . "\n"
        . '<td class="s-top-right"></td>' . "\n"
        . '</tr>' . "\n" . '<tr>' . "\n"
        . '<td class="s-left"><div class="shim stable"></div></td>' . "\n"
        . '<td class="s-bg" style="padding: 20px;">' . "\n"
        . '<div style="width: 100%; text-align: left; font-size:12px;">'
        . "\n"
        . '<h5>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.character.refreshheader'))
        . '</h5>' . "\n" . '<br/>' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'characterSheet',
            'armory.character.refresh'))
        . "\n" . '</div>' . "\n"
        . '</td>' . "\n"
        . '<td class="s-right"><div class="shim stable"></div></td>' . "\n"
        . '</tr>' . "\n" . '<tr>' . "\n"
        . '<td class="s-bot-left"></td>' . "\n"
        . '<td class="s-bot"></td>' . "\n"
        . '<td class="s-bot-right"></td>' . "\n"
        . '</tr>' . "\n" . '</table>' . "\n"
        . '<strong><a style="width: 300px;" href = "index.xml">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.search.label.search.return'))
        . '</a></strong>' . "\n"
        . '</div>' . "\n" . '</div>' . "\n";
}

/**
 * Opening markup of a character sub-page body with tabs. The
 * caller adds the character header and page content, then
 * ArmoryHtmlCharContentClose().
 */
function ArmoryHtmlCharContentOpen($lang, $subTab, $tabUrl, $header,
        $numArenaTeams = 0, $profileClass = 'profile') {
    return '<div id="dataElement">' . "\n"
        . '<div class="parchment-top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="list">' . "\n"
        . ArmoryHtmlCharTabs($lang, $subTab, $tabUrl,
            ArmoryHtmlCharVal($header, 'guildName'), $numArenaTeams)
        . '<div class="full-list">' . "\n"
        . '<div class="info-pane">' . "\n"
        . '<div class="profile-wrapper">' . "\n"
        . '<div class="' . ArmoryHtmlEsc($profileClass) . '">' . "\n";
}

/** Closing markup matching ArmoryHtmlCharContentOpen(). */
function ArmoryHtmlCharContentClose() {
    return '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n"
        . '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n"
        . '</div>' . "\n" . '</div>' . "\n";
}

/** Error body wrapper the sub-page XSLTs used for @errCode. */
function ArmoryHtmlCharErrorContent($lang, $errCode) {
    return '<div id="dataElement">' . "\n"
        . '<div class="parchment-top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="list">' . "\n"
        . '<div class="player-side notab">' . "\n"
        . '<div class="info-pane">' . "\n"
        . ArmoryHtmlCharErrorSection($lang, $errCode)
        . '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n"
        . '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n";
}

/**
 * Full character sub-page in the interior shell. The title keeps
 * the character suffix includes.xsl added for tab="character";
 * $relatedSrc follows its relatedContainer choices for the page.
 */
function ArmoryHtmlCharPage($lang, $subTab, $requestUrl, $header,
        $contentHtml, $relatedSrc, $headContent = '') {
    $lang = ArmoryHtmlValidLang($lang);
    $title = ArmoryHtmlStr($lang, 'common', 'the-wow-armory')
        . ' - ' . ArmoryHtmlCharVal($header, 'name')
        . ' @ ' . ArmoryHtmlCharVal($header, 'realm')
        . ' - ' . ArmoryHtmlStr($lang, 'unsorted',
            'armory.tabs.' . $subTab);
    return ArmoryHtmlInteriorPage($lang, $contentHtml,
        array('globalSearch' => 1, 'requestUrl' => $requestUrl,
            'relatedSrc' => $relatedSrc, 'title' => $title,
            'headContent' => $headContent));
}

/**
 * Send a rendered character page (or async fragment), writing the
 * page cache when asked. $contentType stays text/xml for the
 * achievements/statistics async fragments, whose JavaScript reads
 * responseXML.
 */
function ArmoryHtmlCharShow($html, $cacheId = null, $cacheData = null,
        $cacheDir = 'characters',
        $contentType = 'text/html; charset=UTF-8') {
    global $utils;
    header('Content-Type: ' . $contentType);
    echo $html;
    if($cacheId !== null && $cacheData !== null) {
        $utils->WriteCache($cacheId, $cacheData, $html, $cacheDir);
    }
    exit;
}
