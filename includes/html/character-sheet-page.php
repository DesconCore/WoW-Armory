<?php

/**
 * HTML character sheet page.
 *
 * Page-by-page migration away from XML/XSLT, last and largest page:
 * step 1 renders the no-character error and step 2 the character
 * tabs/header (opt-in preview), the same
 * markup _layout/character/sheet.xsl produced for
 * characterInfo/@errCode="noCharacter" (dataElement/parchment/list/
 * player-side notab/info-pane around the shared errorSection), inside
 * the same interior page shell and with the sheet stylesheet in the
 * head, but without building XML or running an XSLT transform.
 *
 * A found character still renders through character-sheet.php's
 * XML/XSLT path, unchanged, unless the sheetHtml preview is asked
 * for; the sheet body moves here in later steps, reusing
 * ArmoryHtmlCharTabs()/ArmoryHtmlCharHeader() from
 * character-header.php like the migrated character sub-pages do.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__
        . '/includes/html/character-header.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** Sheet body for a missing character (sheet.xsl @errCode branch). */
function ArmoryHtmlSheetErrorContent($lang) {
    return ArmoryHtmlCharErrorContent($lang, 'noCharacter');
}

/** Full sheet error page as HTML, same URL/visual as the XSLT one. */
function ArmoryHtmlSheetErrorPage($lang) {
    $headContent = '<link rel="stylesheet" type="text/css" '
        . 'href="_css/character/sheet.css" />' . "\n";
    return ArmoryHtmlCharPage($lang, 'profile',
        'character-sheet.xml', array(),
        ArmoryHtmlSheetErrorContent($lang),
        'ri-armory.xml', $headContent);
}

/** Send the sheet error page as HTML and stop. */
function ArmoryHtmlShowSheetErrorPage() {
    ArmoryHtmlCharShow(
        ArmoryHtmlSheetErrorPage(Armory::GetLocale()));
}

/**
 * Opening markup of the sheet body with tabs (sheet.xsl otherwise
 * branch): same dataElement/parchment/list wrappers, character
 * tabs, full-list/info-pane and profile-wrapper char_sheet the
 * XSLT produced. The caller adds the character header and sheet
 * body, then ArmoryHtmlSheetContentClose(). The sheet script
 * variables (theClassId, talentsTreeArray, ...) stay with the
 * body migration step.
 */
function ArmoryHtmlSheetContentOpen($lang, $tabUrl, $header,
        $numArenaTeams = 0) {
    return '<div id="dataElement">' . "\n"
        . '<div class="parchment-top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="list">' . "\n"
        . ArmoryHtmlCharTabs($lang, 'profile', $tabUrl,
            ArmoryHtmlCharVal($header, 'guildName'), $numArenaTeams)
        . '<div class="full-list">' . "\n"
        . '<div class="info-pane">' . "\n"
        . '<div class="profile-wrapper char_sheet">' . "\n"
        . '<div class="profile type_'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'faction'))
        . '">' . "\n";
}

/** Closing markup matching ArmoryHtmlSheetContentOpen(). */
function ArmoryHtmlSheetContentClose() {
    return '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n"
        . '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n"
        . '</div>' . "\n" . '</div>' . "\n";
}

/**
 * Sheet header/tabs content (migration step 2): tabs plus the
 * shared character header, in the sheet wrappers. The sheet body
 * (paperdoll/3D, stats, items) still renders through XML/XSLT on
 * the normal path; this is shown only by the opt-in preview in
 * character-sheet.php until the body moves here.
 */
function ArmoryHtmlSheetHeaderContent($lang, $tabUrl, $header,
        $numArenaTeams = 0) {
    return ArmoryHtmlSheetContentOpen($lang, $tabUrl, $header,
            $numArenaTeams)
        . ArmoryHtmlCharHeader($lang, $header)
        . ArmoryHtmlSheetContentClose();
}

/** Full sheet header/tabs preview page in the interior shell. */
function ArmoryHtmlSheetHeaderPage($lang, $tabUrl, $header,
        $numArenaTeams = 0) {
    $lang = ArmoryHtmlValidLang($lang);
    $headContent = '<link rel="stylesheet" type="text/css" '
        . 'href="_css/character/sheet.css" />'
        . '<link rel="alternate" type="application/rss+xml" title="'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'name'))
        . ' - '
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'custom-rss', 'activity'))
        . '" href="character-feed.atom?'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'charUrl'))
        . '" />' . "\n";
    return ArmoryHtmlCharPage($lang, 'profile',
        'character-sheet.xml', $header,
        ArmoryHtmlSheetHeaderContent($lang, $tabUrl, $header,
            $numArenaTeams),
        'ri-character-sheet.xml', $headContent);
}

/** Send the sheet header/tabs preview as HTML and stop. */
function ArmoryHtmlShowSheetHeaderPage($tabUrl, $header,
        $numArenaTeams = 0) {
    ArmoryHtmlCharShow(ArmoryHtmlSheetHeaderPage(
        Armory::GetLocale(), $tabUrl, $header, $numArenaTeams));
}
