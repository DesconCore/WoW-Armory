<?php

/**
 * HTML updates page.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/updates.xsl used to produce -- same news entries
 * (Utils::GetArmoryNews, the same data updates-feed.php serves as
 * XML), open/close toggles and localized strings, inside the same
 * interior page shell -- but without building XML or running an
 * XSLT transform. The updates feed itself stays XML.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/page-shell.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** Updates body (updates.xsl) for the given news items. */
function ArmoryHtmlUpdatesContent($lang, $news) {
    $lang = ArmoryHtmlValidLang($lang);
    $open = ArmoryHtmlStr($lang, 'unsorted', 'armory.labels.open');
    $close = ArmoryHtmlStr($lang, 'unsorted', 'armory.labels.close');

    $html = '<script type="text/javascript">' . "\n"
        . 'function toggleUpdate(theId) {' . "\n"
        . 'elementId = document.getElementById(\'showHideUpdate\'+theId);' . "\n"
        . 'if (elementId.style.display == "block") {' . "\n"
        . '$("#replaceToggle"+theId).html('
        . json_encode($open, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ');' . "\n"
        . 'elementId.style.display = "none";' . "\n"
        . '} else {' . "\n"
        . '$("#replaceToggle"+theId).html('
        . json_encode($close, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ');' . "\n"
        . 'elementId.style.display = "block";' . "\n"
        . '}' . "\n"
        . '}' . "\n"
        . '</script>' . "\n"
        . '<div id="dataElement">' . "\n"
        . '<div class="parchment-top" id="top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="list">' . "\n"
        . '<div class="full-list notab">' . "\n"
        . '<div class="info-pane">' . "\n"
        . '<div class="profile-wrapper">' . "\n"
        . '<div class="generic-wrapper">' . "\n"
        . '<div class="generic-right">' . "\n"
        . '<div class="genericHeader">' . "\n"
        . '<div class="update-content">' . "\n"
        . '<h1>' . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', 'armory.updates.armoryupdates'))
        . '</h1>' . "\n"
        . '<b><em>' . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', 'armory.updates.cache'))
        . '</em></b>' . "\n";

    if(is_array($news)) {
        $position = 0;
        foreach($news as $newsItem) {
            $position++;
            $key = isset($newsItem['key']) ? $newsItem['key'] : '';
            $html .= '<h2>' . "\n"
                . ArmoryHtmlEsc(isset($newsItem['date']) ? $newsItem['date'] : '') . "\n"
                . '<a href="#top" class="updateTop staticTip" onmouseover="setTipText(\''
                . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', 'armory.labels.top'))
                . '\');"></a>' . "\n"
                . '</h2>' . "\n"
                . '<a name="anchor' . ArmoryHtmlEsc($key) . '"></a>' . "\n"
                . '<div class="update-item">' . "\n"
                . '<div class="update-line-item" id="line' . ArmoryHtmlEsc($key) . '">' . "\n"
                . '<span>' . ArmoryHtmlEsc(isset($newsItem['title']) ? $newsItem['title'] : '')
                . '</span>' . "\n"
                . '<em class="toggleUpdate">[ <a href="javascript:%20toggleUpdate(\''
                . ArmoryHtmlEsc($key) . '\');" id="replaceToggle' . ArmoryHtmlEsc($key) . '">'
                . ArmoryHtmlEsc($position === 1 ? $close : $open)
                . '</a> ]</em>' . "\n"
                . '</div>' . "\n"
                . '<div class="update-body" id="showHideUpdate' . ArmoryHtmlEsc($key)
                . '" style="display: ' . ($position === 1 ? 'block' : 'none') . ';">' . "\n";
            // News text is stored as HTML markup, exactly as
            // updates-feed.php writes it into the feed (with bare
            // ampersands escaped); keep that rendering here.
            $text = isset($newsItem['text']) ? (string)$newsItem['text'] : '';
            $html .= '<p>' . str_replace('&', '&amp;', $text) . '</p>' . "\n"
                . '<div class="clear"></div>' . "\n"
                . '</div>' . "\n"
                . '</div>' . "\n"
                . '<div class="clear"></div>' . "\n";
        }
    }

    $html .= '<script type="text/javascript">' . "\n"
        . '$("#replaceTogglepinprofile").html('
        . json_encode($close, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ');' . "\n"
        . '$("#showHideUpdatepinprofile").attr("style","display:block");' . "\n"
        . '$("#replaceToggledesiredby").html('
        . json_encode($close, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ');' . "\n"
        . '$("#showHideUpdatedesiredby").attr("style","display:block");' . "\n"
        . '$("#replaceTogglefindupgrade").html('
        . json_encode($close, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ');' . "\n"
        . '$("#showHideUpdatefindupgrade").attr("style","display:block");' . "\n"
        . 'if(($.browser.msie) && ($.browser.version == "6.0")){' . "\n"
        . '$(".updateTop").hide();' . "\n"
        . '}' . "\n"
        . '</script>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** Full updates page as HTML, same URL/visual as the XML/XSLT version. */
function ArmoryHtmlUpdatesPage($lang, $news) {
    return ArmoryHtmlInteriorPage(
        $lang,
        ArmoryHtmlUpdatesContent($lang, $news),
        array('globalSearch' => 1, 'requestUrl' => '', 'relatedSrc' => 'ri-armory.xml'));
}

/** Send the updates page as HTML and stop. */
function ArmoryHtmlShowUpdatesPage() {
    global $utils;
    $news = $utils->GetArmoryNews(true);
    header('Content-Type: text/html; charset=UTF-8');
    echo ArmoryHtmlUpdatesPage(Armory::GetLocale(), $news);
    exit;
}
