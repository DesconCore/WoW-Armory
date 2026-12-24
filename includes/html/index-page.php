<?php

/**
 * HTML home page.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/pageIndex.xsl inside the front-page branch of
 * _layout/includes.xsl used to produce -- same front-top logo and
 * login area, big search box with navigation menu, related-info
 * column with the news block the XSLT pulled from newsfeed.xml
 * (here from the same Utils::GetArmoryNews() data newsfeed.php
 * serves), same footer and localized strings -- but without
 * building XML or running an XSLT transform. The interior page
 * shell does not fit the front page (no int.css, isHomepage,
 * different containers), so the front shell lives here, reusing
 * the page-shell helpers for the menu, user menu, related info
 * and footer. The news feed itself stays XML.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/page-shell.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/**
 * Login/logout area on the front page (nav/user-menu.xsl
 * loginLogoutLink with its pageIndex branches).
 */
function ArmoryHtmlIndexLoginLink($lang) {
    $username = isset($_SESSION['username']) ? $_SESSION['username'] : '';
    if($username === '') {
        return '<div class="loginbg">' . "\n"
            . '<a id="loginLinkRedirect" class="loginLink"'
            . ' href="index.xml?login&amp;cr">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'login',
                'armory.login.login'))
            . '</a>' . "\n"
            . '</div>' . "\n";
    }
    list($characters, $bookmarks) = ArmoryHtmlUserData();
    $pinned = null;
    foreach($characters as $character) {
        if(isset($character['selected']) && $character['selected'] == 1) {
            $pinned = $character;
            break;
        }
    }
    $txtPinClass = $pinned ? ArmoryHtmlStr($lang, 'classes',
        'armory.classes.class.' . $pinned['classId'] . '.'
        . $pinned['genderId']) : '';

    $menu = ArmoryHtmlUserMenu($lang, $characters, $bookmarks);
    $menu = str_replace('<div id="menuHolder">',
        '<div id="menuHolder" style="top: 64px; right: 10px;">', $menu);
    $html = $menu
        . '<div class="user-mod loginbg" style="text-align: right; ">' . "\n"
        . '<a href="javascript:void(0)" id="bookmark-user"'
        . ' style="margin: 3px 6px 0 0;"></a>' . "\n";
    if($txtPinClass === '') {
        $html .= '<span class="loggedInAs">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'login',
                'armory.login.nochars'))
            . '</span>' . "\n"
            . '<br />' . "\n"
            . '<a id="logoutLink" href="index.xml?logout=1">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'login',
                'armory.login.logout'))
            . '</a>' . "\n";
    }
    else {
        $html .= '<span class="loggedInAs">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'login',
                'armory.login.logged'))
            . '</span>' . "\n"
            . '<br />' . "\n"
            . '<a href="character-sheet.xml?'
            . ArmoryHtmlEsc($pinned['url'])
            . '" class="userName iconClassId'
            . ArmoryHtmlEsc($pinned['classId'])
            . ' staticTip" onmouseover="setTipText(\''
            . ArmoryHtmlEsc($txtPinClass) . '\')">'
            . ArmoryHtmlEsc($pinned['name']) . '</a> |' . "\n"
            . '<a id="logoutLink" href="index.xml?logout=1">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'login',
                'armory.login.logout'))
            . '</a>' . "\n";
    }
    $html .= '</div>' . "\n";
    return $html;
}

/** Search box with navigation menu (includes.xsl searchInput). */
function ArmoryHtmlIndexSearchInput($lang) {
    return '<div class="search-module">' . "\n"
        . '<em class="search-icon"></em>' . "\n"
        . '<form name="formSearch" action="search.xml" method="get"'
        . ' onSubmit="return menuCheckLength(document.formSearch);">' . "\n"
        . '<input id="armorySearch" type="text" name="searchQuery" value=""'
        . ' size="16" maxlength="72"'
        . ' onkeypress="$(\'#formSearch_errorSearchLength\').html(\'\')" />'
        . "\n"
        . '<a href="#" class="submit"'
        . ' onclick="menuCheckLength(document.formSearch); return false;">'
        . "\n"
        . '<span>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.search'))
        . '</span>' . "\n"
        . '</a>' . "\n"
        . '<div id="errorSearchType"></div>' . "\n"
        . '<div id="formSearch_errorSearchLength"></div>' . "\n"
        . '<input type="hidden" name="searchType" value="all" />' . "\n"
        . '</form>' . "\n"
        . '<div class="navigation">' . "\n"
        . '<iframe id="iframeNav" src="javascript:\'\';" marginwidth="0"'
        . ' marginheight="0" align="bottom" scrolling="no" style=""'
        . ' frameborder="1">' . "\n"
        . '</iframe>' . "\n"
        . ArmoryHtmlNavMenu($lang)
        . '</div>' . "\n"
        . '</div>' . "\n";
}

/**
 * News block above the related-info FAQ column (template-common.xsl
 * related-info front branch over newsfeed.xml story entries).
 */
function ArmoryHtmlIndexNews($lang, $news) {
    if(!is_array($news) || !count($news)) {
        return '';
    }
    $html = '<div class="armory-firsts">' . "\n"
        . '<div class="module">' . "\n"
        . '<h1>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common',
            'related-info.header.updates'))
        . '</h1>' . "\n"
        . '<div class="module-lite news_feed">' . "\n";
    foreach($news as $newsItem) {
        $html .= '<div class="news_upd">' . "\n"
            . '<img src="images/news_news.png" class="p news_icon"/>' . "\n"
            . '<div>' . "\n"
            . '<b style="color:white">'
            . ArmoryHtmlEsc(isset($newsItem['title'])
                ? $newsItem['title'] : '')
            . '</b> -' . "\n"
            . '<span class="timestamp-news" style="display:none">'
            . ArmoryHtmlEsc(isset($newsItem['posted'])
                ? $newsItem['posted'] : '')
            . '</span>' . "\n"
            . '</div>' . "\n";
        // News text is stored as HTML markup, exactly as
        // newsfeed.php writes it into the feed (with bare
        // ampersands escaped); keep that rendering here.
        $text = isset($newsItem['text']) ? (string)$newsItem['text'] : '';
        $html .= '<div>' . str_replace('&', '&amp;', $text) . '</div>'
            . "\n"
            . '</div>' . "\n";
    }
    $html .= '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . 'L10n.formatTimestamps("span.timestamp-news", '
        . ArmoryHtmlStr($lang, 'achievements', 'date.format')
        . ');' . "\n"
        . '</script>' . "\n";
    return $html;
}

/** Related-info column with the front-page news block inside it. */
function ArmoryHtmlIndexRelatedInfo($lang, $news) {
    $related = ArmoryHtmlRelatedInfo($lang, 'ri-armory.xml');
    $newsHtml = ArmoryHtmlIndexNews($lang, $news);
    if($newsHtml === '' || $related === '') {
        return $newsHtml . $related;
    }
    // The XSLT put the news inside module-block-left, before the
    // FAQ rinfo block; insert it at the same place.
    $marker = '<div class="module-block-left">' . "\n"
        . '<div class="rinfo">';
    $position = strpos($related, $marker);
    if($position === false) {
        return $newsHtml . $related;
    }
    return substr($related, 0, $position)
        . '<div class="module-block-left">' . "\n"
        . $newsHtml
        . '<div class="rinfo">'
        . substr($related, $position + strlen($marker));
}

/** Home page body (pageIndex.xsl). */
function ArmoryHtmlIndexContent($lang, $news) {
    $lang = ArmoryHtmlValidLang($lang);
    return '<div class="front-top">' . "\n"
        . ArmoryHtmlIndexLoginLink($lang)
        . '<div class="logo">' . "\n"
        // The XSLT href was the literal text armoryLink; keep it.
        . '<a href="armoryLink"><span>World of Warcraft Armory</span></a>'
        . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="data-container">' . "\n"
        . '<div class="data-shadow-top"><!-- --></div>' . "\n"
        . '<div class="data-shadow-sides">' . "\n"
        . '<div class="parch-front">' . "\n"
        . ArmoryHtmlIndexSearchInput($lang)
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="data-shadow-bot"><!-- --></div>' . "\n"
        . '</div>' . "\n"
        . '<div class="page-bot">' . "\n"
        . ArmoryHtmlIndexRelatedInfo($lang, $news)
        . '</div>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . 'function setArmorySearchFocus() {' . "\n"
        . 'document.formSearch.armorySearch.focus();' . "\n"
        . '}' . "\n"
        . 'window.onload = setArmorySearchFocus;' . "\n"
        . '</script>' . "\n";
}

/**
 * Full home page as HTML: the front-page branch of includes.xsl
 * around the body (same head without int.css, isHomepage true,
 * same footer and tooltip), same URL/visual as before.
 */
function ArmoryHtmlIndexPage($lang, $news) {
    $lang = ArmoryHtmlValidLang($lang);
    $username = isset($_SESSION['username']) ? $_SESSION['username'] : '';
    $title = ArmoryHtmlStr($lang, 'common', 'the-wow-armory');

    $html = '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" '
        . '"http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">'
        . "\n"
        . '<html>' . "\n"
        . '<head>' . "\n"
        . '<link rel="shortcut icon" href="favicon.ico" />' . "\n"
        . '<link rel="search" type="application/opensearchdescription+xml" '
        . 'href="search-plugin.xml?descriptor=1" title="'
        . ArmoryHtmlEsc($title) . '" />' . "\n"
        . '<title>' . ArmoryHtmlEsc($title) . '</title>' . "\n"
        . '<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />'
        . "\n"
        . '<meta name="description" content="'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'meta-description'))
        . '" />' . "\n"
        . '<style type="text/css" media="screen, projection">' . "\n"
        . '@import "_css/master.css";' . "\n"
        . '@import "shared/global/menu/topnav/topnav.css";' . "\n"
        . '@import "_css/_lang/' . ArmoryHtmlEsc($lang)
        . '/language.css";' . "\n"
        . '@import "_css/_region/' . strtolower(ARMORY_HTML_REGION)
        . '/region.css";' . "\n"
        . '</style>' . "\n"
        . '<script type="text/javascript"'
        . ' src="shared/global/third-party/jquery/jquery.js"></script>'
        . "\n"
        . '<script type="text/javascript"'
        . ' src="shared/global/third-party/jquery/datefunctions.js"></script>'
        . "\n"
        . '<script type="text/javascript"'
        . ' src="shared/global/third-party/jquery/jquery.datepicker.js">'
        . '</script>' . "\n"
        . '<script type="text/javascript"'
        . ' src="shared/global/third-party/jquery/jquery.tablesorter.min.js">'
        . '</script>' . "\n"
        . '<script type="text/javascript"'
        . ' src="shared/global/third-party/jquery/jquery.tablesorter.pager.js">'
        . '</script>' . "\n"
        . '<script type="text/javascript"'
        . ' src="shared/global/third-party/jquery/jquery.bgiframe.min.js">'
        . '</script>' . "\n"
        . '<script type="text/javascript"'
        . ' src="shared/global/third-party/jquery/jquery.color.js"></script>'
        . "\n"
        . '<script type="text/javascript"'
        . ' src="shared/global/third-party/sarissa/sarissa.js"></script>'
        . "\n"
        . '<script type="text/javascript" src="_js/common.js"></script>'
        . "\n"
        . '<script type="text/javascript" src="_js/armory.js"></script>'
        . "\n"
        . '<script type="text/javascript">' . "\n"
        . 'if(Browser.iphone && Number(getcookie2("mobIntPageVisits")) < 3'
        . ' && getcookie2("hasSeenMobInt") == ""){' . "\n"
        . 'setcookie("mobIntPageOrigin",window.location.href,"session");'
        . "\n"
        . 'window.location.href = "mobile-armory-splash.xml";' . "\n"
        . '}' . "\n"
        . '</script>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . 'if($.browser.msie){' . "\n"
        . 'if($.browser.version == "8.0") addStylesheet(\'_css/browser/ie8.css\');'
        . "\n"
        . 'if($.browser.version == "7.0") addStylesheet(\'_css/browser/ie7.css\');'
        . "\n"
        . 'if($.browser.version == "6.0") addStylesheet(\'_css/browser/ie.css\');'
        . "\n"
        . '}else if($.browser.mozilla){' . "\n"
        . 'if(parseFloat($.browser.version) <= 1.9)'
        . ' addStylesheet(\'_css/browser/firefox2.css\');' . "\n"
        . '}else if($.browser.opera) addStylesheet(\'_css/browser/opera.css\');'
        . "\n"
        . 'else if($.browser.safari) addStylesheet(\'_css/browser/safari.css\');'
        . "\n"
        . 'var isLoggedIn = ("' . ArmoryHtmlEsc($username) . '" != \'\');'
        . "\n"
        . 'var bookmarkToolTip = "'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common',
            'user.bookmark.tooltip'))
        . '";' . "\n"
        . 'var isHomepage = ("false" != "true");' . "\n"
        . 'var globalSearch = "1";' . "\n"
        . 'var theLang = "' . ArmoryHtmlEsc($lang) . '";' . "\n"
        . 'var region = "' . ARMORY_HTML_REGION . '";' . "\n"
        . 'var regionUrl = {' . "\n"
        . 'armory: "' . ArmoryHtmlEsc(ArmoryHtmlRegionLink('armory'))
        . '",' . "\n"
        . 'forums: "' . ArmoryHtmlEsc(ArmoryHtmlRegionLink('forums'))
        . '",' . "\n"
        . 'wow: "' . ArmoryHtmlEsc(ArmoryHtmlRegionLink('wow')) . '"'
        . "\n"
        . '}' . "\n"
        . '$(document).ready(function() {' . "\n"
        . 'initializeArmory();' . "\n"
        . '});' . "\n"
        . '</script>' . "\n"
        . '</head>' . "\n"
        . '<body>' . "\n"
        . '<form id="historyStorageForm" method="GET">' . "\n"
        . '<textarea id="historyStorageField" name="historyStorageField">'
        . '</textarea>' . "\n"
        . '</form>' . "\n"
        . '<script type="text/javascript" src="_js/_lang/'
        . ArmoryHtmlEsc($lang) . '/strings.js"></script>' . "\n"
        . '<script type="text/javascript">global_nav_lang = \''
        . ArmoryHtmlEsc($lang) . '\'</script>' . "\n"
        . '<div id="shared_topnav" class="tn_armory">'
        . '<script src="shared/global/menu/topnav/buildtopnav.js"></script>'
        . '</div>' . "\n"
        . '<div class="outer-container">' . "\n"
        . '<div class="inner-container">' . "\n"
        . '<div id="replaceMain">' . "\n"
        . ArmoryHtmlIndexContent($lang, $news)
        . '</div>' . "\n"
        . '</div>' . "\n"
        . ArmoryHtmlFooter($lang)
        . '</div>' . "\n"
        . '<div id="globalToolTip">' . "\n"
        . '<table>' . "\n"
        . '<tr>' . "\n"
        . '<td class="tl"><em></em></td><td class="tm"></td>'
        . '<td class="tr"><em></em></td>' . "\n"
        . '</tr>' . "\n"
        . '<tr>' . "\n"
        . '<td class="ml"></td><td class="mm" valign="top">'
        . '<div id="globalToolTip_text"></div></td>'
        . '<td class="mr"></td>' . "\n"
        . '</tr>' . "\n"
        . '<tr>' . "\n"
        . '<td class="bl"><em></em></td><td class="bm"></td>'
        . '<td class="br"><em></em></td>' . "\n"
        . '</tr>' . "\n"
        . '</table>' . "\n"
        . '</div>' . "\n"
        . '<div id="output"></div>' . "\n"
        . '<div id="blackout" style="display:none"></div>' . "\n"
        . '</body>' . "\n"
        . '</html>' . "\n";
    return $html;
}

/** Send the home page as HTML and stop. */
function ArmoryHtmlShowIndexPage() {
    global $utils;
    $news = $utils->GetArmoryNews();
    header('Content-Type: text/html; charset=UTF-8');
    echo ArmoryHtmlIndexPage(Armory::GetLocale(), $news);
    exit;
}
