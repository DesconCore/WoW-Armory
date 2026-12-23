<?php

/**
 * HTML PvP rewards page.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/pvprewards.xsl used to produce -- same Alliance
 * and Horde vendor lists from _data/items/pvpa.xml and pvph.xml,
 * same search links and localized strings, inside the same
 * interior page shell -- but without building XML or running an
 * XSLT transform.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/page-shell.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** One faction vendor table (pvprewards.xsl pvpVendor loop). */
function ArmoryHtmlPvpRewardsTable($lang, $dataFile, $source) {
    $html = '<table>' . "\n";
    $doc = ArmoryHtmlLoadXml($dataFile);
    if($doc) {
        $position = 0;
        foreach($doc->getElementsByTagName('pvpVendor') as $vendor) {
            $position++;
            $altId = ($position % 2 !== 1) ? 'rc1' : 'rc0';
            $typeKey = $vendor->getAttribute('key');
            $html .= '<tr class="expand-list">' . "\n"
                . '<td valign="top" class="' . $altId . '">'
                . '<a href="search.xml?source=' . $source
                . '&amp;pvp=' . ArmoryHtmlEsc($typeKey)
                . '&amp;type=all&amp;searchType=items">'
                . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'pvpSource', 'armory.pvprewards.' . $typeKey))
                . '</a></td>' . "\n"
                . '</tr>' . "\n";
        }
    }
    $html .= '</table>' . "\n";
    return $html;
}

/** PvP rewards body (pvprewards.xsl). */
function ArmoryHtmlPvpRewardsContent($lang) {
    $lang = ArmoryHtmlValidLang($lang);

    $html = '<div id="dataElement">' . "\n"
        . '<div class="parchment-top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="list">' . "\n"
        . '<div class="full-list notab">' . "\n"
        . '<div class="info-pane">' . "\n"
        . '<div class="profile-wrapper">' . "\n"
        . '<div class="generic-wrapper">' . "\n"
        . '<div class="generic-right">' . "\n"
        . '<div class="genericHeader">' . "\n"
        . '<div class="pvprewards-header"></div>' . "\n"
        . '</div>' . "\n"
        . '<div class="dungeon-container">' . "\n"
        . '<div class="dungeon-header">' . "\n"
        . '<table>' . "\n"
        . '<tr>' . "\n"
        . '<td width="280"><span>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'semicommon', 'alliancerewards'))
        . '</span></td>' . "\n"
        . '<td width="5"></td>' . "\n"
        . '<td width="280"><span>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'semicommon', 'horderewards'))
        . '</span></td>' . "\n"
        . '</tr>' . "\n"
        . '</table>' . "\n"
        . '</div>' . "\n"
        . '<div class="dungeon-content">' . "\n"
        . '<div class="pvprewards">' . "\n"
        . ArmoryHtmlPvpRewardsTable($lang, '_data/items/pvpa.xml', 'pvpAlliance')
        . ArmoryHtmlPvpRewardsTable($lang, '_data/items/pvph.xml', 'pvpHorde')
        . '</div>' . "\n"
        . '<div class="clear"><!----></div>' . "\n"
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

/** Full PvP rewards page as HTML, same URL/visual as the XML/XSLT version. */
function ArmoryHtmlPvpRewardsPage($lang) {
    return ArmoryHtmlInteriorPage(
        $lang,
        ArmoryHtmlPvpRewardsContent($lang),
        array('globalSearch' => 1, 'requestUrl' => '', 'relatedSrc' => 'ri-armory.xml'));
}

/** Send the PvP rewards page as HTML and stop. */
function ArmoryHtmlShowPvpRewardsPage() {
    header('Content-Type: text/html; charset=UTF-8');
    echo ArmoryHtmlPvpRewardsPage(Armory::GetLocale());
    exit;
}
