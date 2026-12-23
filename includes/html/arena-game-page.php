<?php

/**
 * HTML arena match report page.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/arena/arena-game.xsl used to produce -- same
 * winner/loser header with emblems, match stats and player table
 * from the same game data arena-game.php emitted as XML, inside
 * the same interior page shell -- but without building XML or
 * running an XSLT transform.
 *
 * The "Match History" heading stays plain text: the XSLT linked
 * it through document('../../team-info-last.xml'), an endpoint
 * that does not exist in this codebase, so the old rendering had
 * no link there either.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/arena-shared-page.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/**
 * Match report body (arena-game.xsl). $gameData is the
 * GetGameInfo() array: 'gameData' plus one entry per team, each
 * with 'teamData' and 'members'.
 */
function ArmoryHtmlArenaGameContent($lang, $gameData) {
    $lang = ArmoryHtmlValidLang($lang);
    $game = isset($gameData['gameData']) ? $gameData['gameData'] : array();
    $teams = array();
    if(is_array($gameData)) {
        foreach($gameData as $chart) {
            if(isset($chart['teamData'])) {
                $teams[] = $chart;
            }
        }
    }
    if(!count($teams)) {
        return ArmoryHtmlArenaNoDataContent($lang);
    }
    $winner = array();
    $loser = array();
    foreach($teams as $chart) {
        if(ArmoryHtmlArenaVal($chart['teamData'], 'result') === 'win'
            && !count($winner)) {
            $winner = $chart['teamData'];
        }
        if(ArmoryHtmlArenaVal($chart['teamData'], 'result') === 'loss'
            && !count($loser)) {
            $loser = $chart['teamData'];
        }
    }

    $reportHeader = ArmoryHtmlPrintf(
        ArmoryHtmlStrNode($lang, 'arenaReport', 'reportHeader'),
        array(1 => ArmoryHtmlArenaVal($game, 'teamSize')));

    $html = '<link rel="stylesheet" href="_css/arena-report.css" />' . "\n"
        . '<script type="text/javascript" src="_js/arena-report/arena-game.js"></script>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . '$(document).ready(function(){' . "\n"
        . 'initializeArenaGame(' . "\n"
        . ArmoryHtmlArenaJsStr(ArmoryHtmlArenaVal($game, 'matchStartTime'))
        . ',' . "\n"
        . ArmoryHtmlArenaJsStr(ArmoryHtmlArenaVal($game, 'matchLength'))
        . ',' . "\n"
        . ArmoryHtmlArenaJsStr(ArmoryHtmlArenaVal($game, 'realmOffset'))
        . "\n"
        . ');' . "\n"
        . '});' . "\n"
        . '</script>' . "\n"
        . '<div id="dataElement">' . "\n"
        . '<div class="parchment-top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="list">' . "\n"
        . '<div class="full-list notab">' . "\n"
        . '<div class="info-pane">' . "\n"
        . '<div class="profile-wrapper">' . "\n"
        . '<blockquote>' . "\n"
        . '<b class="iarenateams">' . "\n"
        . '<h4>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'match-history'))
        . '</h4>' . "\n"
        . '<h3>' . $reportHeader . '</h3>' . "\n"
        . '</b>' . "\n"
        . '</blockquote>' . "\n"
        . '</div>' . "\n"
        . ArmoryHtmlArenaGameHeader($lang, $winner, $loser)
        . '<div class="matchstats">' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaReport', 'gameInfo.map'))
        . '&nbsp;<span>' . ArmoryHtmlArenaEscVal($game, 'map')
        . '</span>' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaReport',
            'gameInfo.startTime'))
        . '&nbsp;<span id="matchStartTime">'
        . ArmoryHtmlArenaEscVal($game, 'matchStartTime') . '</span>' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaReport',
            'gameInfo.matchLength'))
        . '&nbsp;<span id="matchLength">'
        . ArmoryHtmlArenaEscVal($game, 'matchLength') . '</span>' . "\n"
        . '</div>' . "\n"
        . ArmoryHtmlArenaGameTable($lang, $teams)
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** Winner/loser double header (arena-game.xsl arenaGameContent). */
function ArmoryHtmlArenaGameHeader($lang, $winner, $loser) {
    $defeats = ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaReport', 'defeats'));
    return '<div class="arenareport-header-double">' . "\n"
        . '<div class="arenareport-header-double-moldingleft">' . "\n"
        . '<div class="arenareport-header-double-flash-l" id="teamiconWinner">' . "\n"
        . ArmoryHtmlArenaGameEmblem($winner) . "\n"
        . '</div>' . "\n"
        . '<div class="arenareport-header-double-rating-l">+'
        . ArmoryHtmlArenaEscVal($winner, 'ratingDelta') . '</div>' . "\n"
        . '<div class="arenareport-header-double-ratingnew-l">'
        . ArmoryHtmlArenaEscVal($winner, 'ratingNew') . '</div>' . "\n"
        . '<div class="arenareport-header-double-txt-l">' . "\n"
        . '<div class="reldiv">' . "\n"
        . '<div class="arenareport-winner1-l">'
        . ArmoryHtmlArenaEscVal($winner, 'name') . '</div>' . "\n"
        . '<div class="arenareport-winner2-l">'
        . ArmoryHtmlArenaEscVal($winner, 'name') . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div style="position: absolute; color: white; margin: 125px 0 0 25px;">' . "\n"
        . '<div class="reldiv">' . "\n"
        . '<div class="arenareport-pathwinner1">'
        . ArmoryHtmlArenaEscVal($winner, 'realm') . '</div>' . "\n"
        . '<div class="arenareport-pathwinner2">'
        . ArmoryHtmlArenaEscVal($winner, 'realm') . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="arenareport-header-double-moldingright">' . "\n"
        . '<div class="reldiv">' . "\n"
        . '<div class="arenareport-header-double-flash-r" id="teamiconLoser">' . "\n"
        . ArmoryHtmlArenaGameEmblem($loser) . "\n"
        . '</div>' . "\n"
        . '<div class="arenareport-header-double-rating-r">'
        . ArmoryHtmlArenaEscVal($loser, 'ratingDelta') . '</div>' . "\n"
        . '<div class="arenareport-header-double-ratingnew-r">'
        . ArmoryHtmlArenaEscVal($loser, 'ratingNew') . '</div>' . "\n"
        . '<div class="arenareport-header-double-txt-r">' . "\n"
        . '<div class="reldiv">' . "\n"
        . '<div class="arenareport-loser1-r">'
        . ArmoryHtmlArenaEscVal($loser, 'name') . '</div>' . "\n"
        . '<div class="arenareport-loser2-r">'
        . ArmoryHtmlArenaEscVal($loser, 'name') . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div style="position: absolute;color: white; margin: 125px 0 0 -170px;">' . "\n"
        . '<div class="reldiv">' . "\n"
        . '<div class="arenareport-pathloser1">'
        . ArmoryHtmlArenaEscVal($loser, 'realm') . '</div>' . "\n"
        . '<div class="arenareport-pathloser2">'
        . ArmoryHtmlArenaEscVal($loser, 'realm') . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div style="width: 100%; clear: both; height: 1px;">' . "\n"
        . '<div class="reldiv">' . "\n"
        . '<div style="margin-top: -60px; width: 100%; position: absolute;">' . "\n"
        . '<table>' . "\n"
        . '<tr>' . "\n"
        . '<td class="halfwidth"></td>' . "\n"
        . '<td class="buttonside" valign="top"><div class="buttonleft"></div></td>' . "\n"
        . '<td class="buttonmid">' . "\n"
        . '<div class="buttonmidbg">' . "\n"
        . '<div class="reldiv">' . "\n"
        . '<div class="arenareport-defeats1">' . $defeats . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="arenareport-defeats2">' . $defeats . '</div>' . "\n"
        . '</div>' . "\n"
        . '</td>' . "\n"
        . '<td class="buttonside" valign="top">' . "\n"
        . '<div class="buttonright"></div>' . "\n"
        . '</td>' . "\n"
        . '<td class="halfwidth"></td>' . "\n"
        . '</tr>' . "\n"
        . '</table>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
}

/** Player statistics table (arena-game.xsl). */
function ArmoryHtmlArenaGameTable($lang, $teams) {
    $html = '<div class="data">' . "\n"
        . '<table id="arenaGameTable" class="data-table sortTable" cellpadding="0" cellspacing="0" style="width: 100%">' . "\n"
        . '<thead>' . "\n"
        . '<tr class="masthead">' . "\n"
        . '<th style="text-align:left; width: 120px; min-width:120px;"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'itemInfo',
            'armory.item-info.label.name'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '<th style="text-align:left; width: 250px; white-space:nowrap"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'team-name'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '<th style="text-align:left; width: 120px;"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.race-class'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . ArmoryHtmlArenaGameHeaderCell($lang, 'killingblows',
            'killingblows.short')
        . ArmoryHtmlArenaGameHeaderCell($lang, 'dmgout', 'dmgout.short')
        . ArmoryHtmlArenaGameHeaderCell($lang, 'dmgin', 'dmgin.short')
        . ArmoryHtmlArenaGameHeaderCell($lang, 'healout', 'healout.short')
        . ArmoryHtmlArenaGameHeaderCell($lang, 'healin', 'healin.short')
        . '</tr>' . "\n"
        . '</thead>' . "\n"
        . '<tbody>' . "\n";
    foreach($teams as $chart) {
        $teamData = $chart['teamData'];
        $members = isset($chart['members']) && is_array($chart['members'])
            ? $chart['members'] : array();
        foreach($members as $member) {
            $classTxt = ArmoryHtmlStr($lang, 'classes',
                'armory.classes.class.'
                . ArmoryHtmlArenaVal($member, 'classId') . '.'
                . ArmoryHtmlArenaVal($member, 'genderId'));
            $raceTxt = ArmoryHtmlStr($lang, 'races',
                'armory.races.race.'
                . ArmoryHtmlArenaVal($member, 'raceId') . '.'
                . ArmoryHtmlArenaVal($member, 'genderId'));
            $html .= '<tr>' . "\n"
                . '<td><a href="character-sheet.xml?'
                . ArmoryHtmlArenaEscVal($member, 'url') . '">'
                . ArmoryHtmlArenaEscVal($member, 'characterName')
                . '</a></td>' . "\n"
                . '<td style="overflow:hidden;">'
                . ArmoryHtmlArenaOpponentCell($lang, $teamData,
                    ArmoryHtmlArenaVal($teamData, 'name'), true)
                . '</td>' . "\n"
                . '<td class="centNum">'
                . '<img class="staticTip" onmouseover="setTipText(\''
                . ArmoryHtmlEsc($raceTxt) . '\');" src="images/icons/race/'
                . ArmoryHtmlArenaEscVal($member, 'raceId') . '-'
                . ArmoryHtmlArenaEscVal($member, 'genderId')
                . '.gif" />&nbsp;'
                . '<img class="staticTip" onmouseover="setTipText(\''
                . ArmoryHtmlEsc($classTxt) . '\');" src="images/icons/class/'
                . ArmoryHtmlArenaEscVal($member, 'classId')
                . '.gif" /></td>' . "\n"
                . '<td class="rightNum">'
                . ArmoryHtmlArenaEscVal($member, 'killingBlows')
                . '</td>' . "\n"
                . '<td class="rightNum">'
                . ArmoryHtmlArenaEscVal($member, 'damageDone')
                . '</td>' . "\n"
                . '<td class="rightNum">'
                . ArmoryHtmlArenaEscVal($member, 'damageTaken')
                . '</td>' . "\n"
                . '<td class="rightNum"><span style="display:none">'
                . ArmoryHtmlArenaEscVal($member, 'healingDone')
                . '</span>'
                . ArmoryHtmlArenaEscVal($member, 'healingDone')
                . '</td>' . "\n"
                . '<td class="rightNum">'
                . ArmoryHtmlArenaEscVal($member, 'healingTaken')
                . '</td>' . "\n"
                . '</tr>' . "\n";
        }
    }
    $html .= '</tbody>' . "\n"
        . '</table>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** One numeric tooltip column header of the player table. */
function ArmoryHtmlArenaGameHeaderCell($lang, $tipId, $labelId) {
    return '<th class="numericSort" style="text-align:left;">'
        . '<a class="staticTip" onmouseover="setTipText(\''
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', $tipId)) . '\')">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', $labelId))
        . '<span class="sortArw"> </span></a></th>' . "\n";
}

/** Full match report page as HTML, same URL/visual as the XML/XSLT version. */
function ArmoryHtmlArenaGamePage($lang, $gameData) {
    return ArmoryHtmlInteriorPage(
        $lang,
        ArmoryHtmlArenaGameContent($lang, $gameData),
        array('globalSearch' => 1, 'requestUrl' => 'arena-game.xml',
            'relatedSrc' => 'ri-match-report.xml'));
}

/** Send the match report page as HTML; returns the HTML sent. */
function ArmoryHtmlShowArenaGamePage($gameData) {
    header('Content-Type: text/html; charset=UTF-8');
    $html = ArmoryHtmlArenaGamePage(Armory::GetLocale(), $gameData);
    echo $html;
    return $html;
}
