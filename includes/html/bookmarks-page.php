<?php

/**
 * HTML bookmarks fragment.
 *
 * bookmarks.php is not a full page: the AJAX caller in
 * _js/armory.js (buildBookmarkMenu) replaces the bookmark menu
 * contents with this response, and unmigrated XSLT pages still
 * read it as data through document('../../bookmarks.xml')
 * (nav/user-menu.xsl, character/header.xsl). So this renders the
 * same fragment _layout/nav/bookmarks.xsl used to produce -- same
 * script, bookmark list (ArmoryHtmlBookmarksList from the page
 * shell) and no-bookmarks text -- without building XML or running
 * an XSLT transform, while armory_raw=1 document() sub-requests
 * keep receiving the exact XML they received before.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/page-shell.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** Bookmarks fragment (nav/bookmarks.xsl) for the given list. */
function ArmoryHtmlBookmarksContent($lang, $bookmarks, $count, $max) {
    $lang = ArmoryHtmlValidLang($lang);
    if(!is_array($bookmarks)) {
        $bookmarks = array();
    }
    $bookmarkLink = '<a id="bmcLink" href="javascript:ajaxBookmarkChar()">'
        . '<span>'
        . ArmoryHtmlStr($lang, 'common', 'user.bookmark.character')
        . '</span><em></em></a>';

    $html = '<script type="text/javascript">' . "\n"
        . 'var currBookmarks = "' . (int)$count . '";' . "\n"
        . 'var maxBookmarks = "' . (int)$max . '";' . "\n"
        . '$("#bookmarksRemaining").html(currBookmarks);' . "\n"
        . 'if(currBookmarks < 1){' . "\n"
        . '$("#bmArrows").hide();' . "\n"
        . '}' . "\n"
        . '//if we arent at max bookmarks anymore, show link' . "\n"
        . 'if(currBookmarks < maxBookmarks){' . "\n"
        . '$(".bmcMaxed").replaceWith('
        . json_encode($bookmarkLink,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        . ');' . "\n"
        . '}' . "\n"
        . '</script>' . "\n";
    if((int)$count !== 0) {
        $html .= ArmoryHtmlBookmarksList($lang, $bookmarks);
    }
    else {
        $html .= '<div class="user-line-item nobookmark"'
            . ' style="height: auto;">' . "\n"
            . '<strong>'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'login',
                'armory.login.bookmark.nobookmark'))
            . '</strong>' . "\n"
            . '<p>'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'login',
                'armory.login.bookmark.nobookmark.desc'))
            . '</p>' . "\n"
            . '</div>' . "\n";
    }
    return $html;
}

/**
 * Handle bookmarks.php: login check, add/remove action, then the
 * updated list as an HTML fragment (or as raw XML for armory_raw
 * document() sub-requests from unmigrated XSLT pages).
 */
function ArmoryHtmlShowBookmarksPage() {
    global $utils, $xml;
    if(!isset($_SESSION['username'])) {
        header('Location: index.xml?login=1');
        exit;
    }
    if(isset($_GET['action']) && isset($_GET['r']) && isset($_GET['cn'])) {
        $name = $utils->escape($_GET['cn']);
        $realm = $utils->escape($_GET['r']);
        switch($_GET['action']) {
            case 1: //add bookmark
                $utils->AddBookmark($name, $realm);
                break;
            case 2: //delete bookmark
                $utils->DeleteBookmark($name, $realm);
                break;
        }
        // Fall through and render the updated bookmark list: the AJAX
        // caller replaces the menu contents with this response, so
        // exiting empty here left the menu blank after add/remove.
    }
    $bookmarks_count = $utils->GetBookmarksCount();
    $character_bookmarks = $utils->GetBookmarks();

    if(isset($_GET['armory_raw'])) {
        // Data for document() in unmigrated XSLT: same XML as before.
        header('Content-type: text/xml');
        $xml->LoadXSLT('nav/bookmarks.xsl');
        $xml->XMLWriter()->startElement('page');
        $xml->XMLWriter()->writeAttribute('globalSearch', 1);
        $xml->XMLWriter()->writeAttribute('lang', Armory::GetLocale());
        $xml->XMLWriter()->writeAttribute('requestUrl', 'bookmarks.xml');
        $xml->XMLWriter()->startElement('characters');
        $xml->XMLWriter()->writeAttribute('count', $bookmarks_count);
        $xml->XMLWriter()->writeAttribute('max', MAX_BOOKMARKS_COUNT);
        if(is_array($character_bookmarks)) {
            foreach($character_bookmarks as $bookmark) {
                $xml->XMLWriter()->startElement('character');
                foreach($bookmark as $b_key => $b_value) {
                    $xml->XMLWriter()->writeAttribute($b_key, $b_value);
                }
                $xml->XMLWriter()->endElement(); //character
            }
        }
        $xml->XMLWriter()->endElement();  //characters
        $xml->XMLWriter()->endElement(); //page
        echo $xml->StopXML();
        exit;
    }

    header('Content-Type: text/html; charset=UTF-8');
    echo ArmoryHtmlBookmarksContent(Armory::GetLocale(),
        $character_bookmarks, $bookmarks_count, MAX_BOOKMARKS_COUNT);
    exit;
}
