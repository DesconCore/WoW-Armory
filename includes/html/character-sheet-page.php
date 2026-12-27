<?php

/**
 * HTML character sheet page.
 *
 * Page-by-page migration away from XML/XSLT, last and largest page:
 * this first step renders only the no-character error, the same
 * markup _layout/character/sheet.xsl produced for
 * characterInfo/@errCode="noCharacter" (dataElement/parchment/list/
 * player-side notab/info-pane around the shared errorSection), inside
 * the same interior page shell and with the sheet stylesheet in the
 * head, but without building XML or running an XSLT transform.
 *
 * A found character still renders through character-sheet.php's
 * XML/XSLT path, unchanged; the sheet body moves here in later
 * steps, reusing ArmoryHtmlCharTabs()/ArmoryHtmlCharHeader() from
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
