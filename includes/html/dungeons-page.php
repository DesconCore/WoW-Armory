<?php

/**
 * HTML dungeons page.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/dungeons.xsl used to produce -- same tabs, dungeon
 * and boss lists from data/dungeonStrings-<lang>.xml joined with
 * _data/dungeons.xml (level range, party size, raid flag), same
 * search links, emblem footnotes and localized strings, inside the
 * same interior page shell -- but without building XML or running
 * an XSLT transform. Serves dungeons.php (classic), dungeons0.php
 * (bc) and dungeons1.php (wotlk).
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

/** "min - max" level text (dungeons.xsl dungeonLevel template). */
function ArmoryHtmlDungeonLevel($levelMin, $levelMax) {
    if((string)$levelMin === '-1' || (string)$levelMin === '') {
        return '';
    }
    $html = ArmoryHtmlEsc($levelMin);
    if((string)$levelMin !== (string)$levelMax) {
        $html .= ' - ' . ArmoryHtmlEsc($levelMax);
    }
    return $html;
}

/** Emblem footnote under the table, for the bc/wotlk releases. */
function ArmoryHtmlDungeonsFootnote($lang, $releaseId) {
    $seeAlso = ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
        'armory.dungeons.seealsocolon'));
    if((int)$releaseId === 1) {
        return '<div class="table-footnote">' . "\n"
            . '<span style="padding-left: 30px;">' . $seeAlso . '&nbsp;'
            . '<a href="search.xml?source=dungeon&amp;dungeon=badgeofjustice'
            . '&amp;boss=all&amp;difficulty=all&amp;searchType=items">'
            . '<img src="/wow-icons/_images/21x21/spell_holy_championsbond.png"'
            . ' class="boj" />'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'itemsOptions',
                'armory.item-search.select.bojr'))
            . '</a></span><br /><br />' . "\n"
            . '</div>' . "\n";
    }
    if((int)$releaseId !== 2) {
        return '';
    }
    $emblems = array(
        array('emblemofheroism', 'spell_holy_proclaimchampion.png',
            'armory.item-search.select.eohr'),
        array('emblemofvalor', 'spell_holy_proclaimchampion_02.png',
            'armory.item-search.select.eovr'),
        array('emblemofconquest', 'spell_holy_championsgrace.png',
            'armory.item-search.select.eocr'),
        array('emblemoftriumph', 'spell_holy_summonchampion.png',
            'armory.item-search.select.eotr'),
        array('emblemoffrost', 'inv_misc_frostemblem_01.png',
            'armory.item-search.select.eofr'),
    );
    $html = '<div class="table-footnote">' . "\n";
    foreach($emblems as $index => $emblem) {
        $link = '<a href="search.xml?source=dungeon&amp;dungeon='
            . $emblem[0]
            . '&amp;boss=all&amp;difficulty=all&amp;searchType=items">'
            . '<img src="wow-icons/_images/21x21/' . $emblem[1]
            . '" class="boj" />'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'itemsOptions', $emblem[2]))
            . '</a>';
        if($index === 0) {
            $html .= '<span style="padding-left: 30px;">' . $seeAlso
                . '&nbsp;' . $link . '</span>&nbsp;&nbsp;' . "\n";
        }
        else {
            $html .= '<span>' . $link . '</span>&nbsp;&nbsp;' . "\n";
        }
    }
    $html .= '<br/><br/>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** Dungeons body (dungeons.xsl) for one release. */
function ArmoryHtmlDungeonsContent($lang, $release, $releaseId) {
    $lang = ArmoryHtmlValidLang($lang);

    $locDoc = ArmoryHtmlLoadXml('data/dungeonStrings-' . $lang . '.xml');
    $dataDoc = ArmoryHtmlLoadXml('_data/dungeons.xml');
    $dataByKey = array();
    if($dataDoc) {
        foreach($dataDoc->getElementsByTagName('dungeon') as $dungeon) {
            $key = $dungeon->getAttribute('key');
            if(!isset($dataByKey[$key])) {
                $dataByKey[$key] = $dungeon;
            }
        }
    }

    $html = '<script type="text/javascript">' . "\n"
        . 'function toggleDungeon(dungeonId){' . "\n"
        . 'elementId = $blizz(\'showHideBosses\'+ dungeonId);' . "\n"
        . 'if (elementId.style.display == \'block\') {' . "\n"
        . '$blizz(\'toggleExpand\' + dungeonId).className = "expand-list";' . "\n"
        . 'elementId.style.display = \'none\';' . "\n"
        . '} else {' . "\n"
        . '$blizz(\'toggleExpand\' + dungeonId).className = "collapse-list";' . "\n"
        . 'elementId.style.display = \'block\';' . "\n"
        . '}' . "\n"
        . '}' . "\n"
        . '</script>' . "\n"
        . '<div id="dataElement">' . "\n"
        . '<div class="parchment-top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="list">' . "\n"
        . ArmoryHtmlTabs($lang, 'dungeons_and_factions', 'dungeons', $release)
        . '<div class="full-list">' . "\n"
        . '<div class="info-pane dungeon-container">' . "\n"
        . '<div class="info-header dhbg' . ArmoryHtmlEsc($release) . '">' . "\n"
        . '<h1>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', 'armory.dungeons'))
        . '</h1>' . "\n"
        // The XSLT looked the subtitle up by the numeric release id,
        // which has no string entry, so it rendered empty; keep that.
        . '<h2>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', (string)$releaseId))
        . '</h2>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="dungeon-header">' . "\n"
        . '<table>' . "\n"
        . '<tr>' . "\n"
        . '<td width="25"></td>' . "\n"
        . '<td width="250"><span>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.dungeons.dungeon'))
        . '</span></td>' . "\n"
        . '<td width="120"><span>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'dungeons', 'bosses'))
        . '</span></td>' . "\n"
        . '<td width="80"><span>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', 'armory.labels.level'))
        . '</span></td>' . "\n"
        . '<td width="150"><span>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', 'armory.labels.type'))
        . '</span></td>' . "\n"
        . '</tr>' . "\n"
        . '</table>' . "\n"
        . '</div>' . "\n"
        . '<div class="dungeon-content">' . "\n"
        . '<table>' . "\n";

    $position = 0;
    if($locDoc) {
        foreach($locDoc->getElementsByTagName('dungeon') as $dungeon) {
            if($dungeon->getAttribute('release') !== (string)$releaseId) {
                continue;
            }
            $position++;
            $key = $dungeon->getAttribute('key');
            $data = isset($dataByKey[$key]) ? $dataByKey[$key] : null;
            $altId = ($position % 2 !== 1) ? 'rc1' : 'rc0';
            $bosses = array();
            foreach($dungeon->childNodes as $child) {
                if($child->nodeType === XML_ELEMENT_NODE
                    && $child->nodeName === 'boss') {
                    $bosses[] = $child;
                }
            }
            $html .= '<tr id="toggleExpand' . ArmoryHtmlEsc($key)
                . '" class="expand-list">' . "\n"
                . '<td width="25" valign="top" class="' . $altId . '">'
                . '<a class="expandToggle" href="javascript: javascript: '
                . 'toggleDungeon(\'' . ArmoryHtmlEsc($key) . '\');"></a>'
                . '</td>' . "\n"
                . '<td width="250" valign="top" class="' . $altId . '">'
                . '<a href="search.xml?source=dungeon&amp;dungeon='
                . ArmoryHtmlEsc($key)
                . '&amp;boss=all&amp;difficulty=all&amp;searchType=items">'
                . ArmoryHtmlEsc($dungeon->getAttribute('name'))
                . '</a>' . "\n"
                . '<div class="d-bosses" id="showHideBosses'
                . ArmoryHtmlEsc($key) . '" style="display:none;">' . "\n";
            foreach($bosses as $boss) {
                $html .= '<em></em><a href="search.xml?source=dungeon'
                    . '&amp;dungeon=' . ArmoryHtmlEsc($key)
                    . '&amp;boss=' . ArmoryHtmlEsc($boss->getAttribute('id'))
                    . '&amp;difficulty=all&amp;searchType=items">'
                    . ArmoryHtmlEsc($boss->getAttribute('name'))
                    . '</a>' . "\n";
            }
            $html .= '</div>' . "\n"
                . '</td>' . "\n"
                . '<td width="120" valign="top" class="' . $altId . '">'
                . '<a href="javascript: toggleDungeon(\''
                . ArmoryHtmlEsc($key) . '\');">'
                . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
                    'armory.dungeons.viewbosses'))
                . '</a>'
                . '<span>(' . count($bosses) . ')</span>'
                . '</td>' . "\n"
                . '<td width="80" valign="top" class="' . $altId . '">'
                . ($data ? ArmoryHtmlDungeonLevel(
                    $data->getAttribute('levelMin'),
                    $data->getAttribute('levelMax')) : '')
                . '</td>' . "\n"
                . '<td width="150" valign="top" class="' . $altId . '">';
            if($data && $data->getAttribute('raid') === '1') {
                $html .= ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
                        'armory.dungeons.partysize.before'))
                    . ArmoryHtmlEsc($data->getAttribute('partySize'))
                    . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
                        'armory.dungeons.partysize.after'));
            }
            else {
                $html .= ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
                    'armory.dungeons.dungeon'));
            }
            $html .= '</td>' . "\n"
                . '</tr>' . "\n";
        }
    }

    $html .= '</table>' . "\n"
        . ArmoryHtmlDungeonsFootnote($lang, $releaseId)
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** Full dungeons page as HTML, same URL/visual as the XML/XSLT version. */
function ArmoryHtmlDungeonsPage($lang, $release, $releaseId) {
    return ArmoryHtmlInteriorPage(
        $lang,
        ArmoryHtmlDungeonsContent($lang, $release, $releaseId),
        array('globalSearch' => 1, 'requestUrl' => '',
            'relatedSrc' => 'ri-armory.xml'));
}

/** Send the dungeons page for one release as HTML and stop. */
function ArmoryHtmlShowDungeonsPage($release, $releaseId) {
    header('Content-Type: text/html; charset=UTF-8');
    echo ArmoryHtmlDungeonsPage(Armory::GetLocale(), $release, $releaseId);
    exit;
}
