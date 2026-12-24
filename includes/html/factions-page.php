<?php

/**
 * HTML factions page.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/factions.xsl used to produce -- same tabs, faction
 * list from data/factionStrings-<lang>.xml joined with
 * _data/factions.xml (friendlyTo side icons), same search links
 * and localized strings, inside the same interior page shell --
 * but without building XML or running an XSLT transform. Serves
 * factions.php (classic), factions0.php (bc) and factions1.php
 * (wotlk).
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/page-shell.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/tabs-shared-page.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** Factions body (factions.xsl) for one release. */
function ArmoryHtmlFactionsContent($lang, $release, $releaseId) {
    $lang = ArmoryHtmlValidLang($lang);

    $locDoc = ArmoryHtmlLoadXml('data/factionStrings-' . $lang . '.xml');
    $dataDoc = ArmoryHtmlLoadXml('_data/factions.xml');
    $dataById = array();
    if($dataDoc) {
        foreach($dataDoc->getElementsByTagName('faction') as $faction) {
            $id = $faction->getAttribute('id');
            if(!isset($dataById[$id])) {
                $dataById[$id] = $faction;
            }
        }
    }
    $alliance = ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'semicommon', 'alliance'));
    $horde = ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'semicommon', 'horde'));

    $html = '<div id="dataElement">' . "\n"
        . '<div class="parchment-top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="list">' . "\n"
        . ArmoryHtmlTabs($lang, 'dungeons_and_factions', 'factions', $release)
        . '<div class="full-list">' . "\n"
        . '<div class="info-pane dungeon-container">' . "\n"
        . '<div class="info-header dhbg' . ArmoryHtmlEsc($release) . '">' . "\n"
        . '<h1>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', 'armory.factions'))
        . '</h1>' . "\n"
        . '<h2>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', (string)$release))
        . '</h2>' . "\n"
        . '</div>' . "\n"
        . '<div class="dungeon-header">' . "\n"
        . '<table>' . "\n"
        . '<tr>' . "\n"
        . '<td style="width: 90%;"><span>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'factions', 'faction'))
        . '</span></td>' . "\n"
        . '<td><span>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'factions', 'side'))
        . '</span></td>' . "\n"
        . '</tr>' . "\n"
        . '</table>' . "\n"
        . '</div>' . "\n"
        . '<div class="dungeon-content">' . "\n"
        . '<table>' . "\n";

    $position = 0;
    if($locDoc) {
        foreach($locDoc->getElementsByTagName('faction') as $faction) {
            if($faction->getAttribute('release') !== (string)$releaseId) {
                continue;
            }
            $position++;
            $id = $faction->getAttribute('id');
            $data = isset($dataById[$id]) ? $dataById[$id] : null;
            $friendlyTo = $data ? $data->getAttribute('friendlyTo') : '';
            $altId = ($position % 2 !== 1) ? 'rc1' : 'rc0';
            $html .= '<tr class="expand-list">' . "\n"
                . '<td width="90%" class="' . $altId . '">'
                . '<a href="search.xml?source=reputation&amp;faction='
                . ArmoryHtmlEsc($id) . '&amp;searchType=items">'
                . ArmoryHtmlEsc($faction->getAttribute('name'))
                . '</a></td>' . "\n"
                . '<td class="' . $altId . '">'
                . '<q class="side-col">';
            if($friendlyTo === 'a') {
                $html .= '<img class="staticTip" onmouseover="setTipText(\''
                    . $alliance . '\');" src="images/icon-alliance.gif" />';
            }
            if($friendlyTo === 'h') {
                $html .= '<img class="staticTip" onmouseover="setTipText(\''
                    . $horde . '\');" src="images/icon-horde.gif"'
                    . ' style="margin-left: 25px" />';
            }
            if($friendlyTo === 'both') {
                $html .= '<img class="staticTip" onmouseover="setTipText(\''
                    . $alliance . '\');" src="images/icon-alliance.gif" /> '
                    . '<img class="staticTip" onmouseover="setTipText(\''
                    . $horde . '\');" src="images/icon-horde.gif"'
                    . ' style="margin-left: 5px;" />';
            }
            $html .= '</q></td>' . "\n"
                . '</tr>' . "\n";
        }
    }

    $html .= '</table>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** Full factions page as HTML, same URL/visual as the XML/XSLT version. */
function ArmoryHtmlFactionsPage($lang, $release, $releaseId) {
    return ArmoryHtmlInteriorPage(
        $lang,
        ArmoryHtmlFactionsContent($lang, $release, $releaseId),
        array('globalSearch' => 1, 'requestUrl' => '',
            'relatedSrc' => 'ri-armory.xml'));
}

/** Send the factions page for one release as HTML and stop. */
function ArmoryHtmlShowFactionsPage($release, $releaseId) {
    header('Content-Type: text/html; charset=UTF-8');
    echo ArmoryHtmlFactionsPage(Armory::GetLocale(), $release, $releaseId);
    exit;
}
