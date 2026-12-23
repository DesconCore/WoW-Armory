<?php

/**
 * HTML arena opponent-history page.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/arena/opposing-teams.xsl used to produce -- same
 * tabs, team header, pager and sortable opponent table from the
 * same report data arena-team-report-opposing-teams.php emitted as
 * XML, inside the same interior page shell -- but without
 * building XML or running an XSLT transform.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/arena-shared-page.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/**
 * Opponent-history body (opposing-teams.xsl). $teamInfo is the
 * GetArenaTeamInfo() array, $opposingTeams the
 * BuildOpposingTeamList() rows and $historyAvailable the
 * MatchHistoryAvailable() flag.
 */
function ArmoryHtmlArenaOpposingTeamsContent($lang, $teamInfo,
        $opposingTeams, $historyAvailable) {
    $lang = ArmoryHtmlValidLang($lang);
    $team = isset($teamInfo['data']) ? $teamInfo['data'] : array();
    $emblem = isset($teamInfo['emblem']) ? $teamInfo['emblem'] : array();
    if(!is_array($opposingTeams)) {
        $opposingTeams = array();
    }
    if(!count($team)) {
        return ArmoryHtmlArenaNoDataContent($lang);
    }

    $html = '<link rel="stylesheet" href="_css/arena-report.css" />' . "\n"
        . '<link rel="stylesheet" href="_css/datepicker.css" />' . "\n"
        . '<script type="text/javascript" src="_js/arena-report/opposing-teams.js"></script>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . '$(document).ready(function(){' . "\n"
        . 'initializeOpposingTeams();' . "\n"
        . '});' . "\n"
        . '</script>' . "\n"
        . '<div id="dataElement">' . "\n"
        . '<div class="parchment-top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="list">' . "\n"
        . ArmoryHtmlArenaTabs($lang, 'arenaTeam', 'opponentHistory',
            ArmoryHtmlArenaVal($team, 'teamUrl'))
        . '<div class="full-list">' . "\n"
        . '<div class="info-pane">' . "\n";

    if(!count($opposingTeams) && !$historyAvailable) {
        $html .= '<div id="graphNone" style="padding: 10px; text-align:center;">' . "\n"
            . 'Opponent-by-opponent history is recorded by the optional '
            . 'mod-armory module. No matches are recorded for this team '
            . 'yet, so the team\'s current rating and season/week '
            . 'record are shown instead.'
            . '<br /><br />' . "\n"
            . 'Current rating: '
            . ArmoryHtmlArenaEscVal($team, 'rating')
            . '<br />' . "\n"
            . 'Season: '
            . ArmoryHtmlArenaEscVal($team, 'seasonGamesWon')
            . ' wins / '
            . ArmoryHtmlArenaEscVal($team, 'seasonGamesPlayed')
            . ' games'
            . '<br />' . "\n"
            . 'This week: '
            . ArmoryHtmlArenaEscVal($team, 'gamesWon')
            . ' wins / '
            . ArmoryHtmlArenaEscVal($team, 'gamesPlayed')
            . ' games' . "\n"
            . '</div>' . "\n";
    }

    $html .= ArmoryHtmlArenaReportHeader($lang, $team, $emblem,
            ArmoryHtmlArenaVal($team, 'teamSize'))
        . ArmoryHtmlArenaReportPager($lang, count($opposingTeams))
        . '<div class="data">' . "\n"
        . '<table id="teamsTable" class="data-table sortTable" cellpadding="0" cellspacing="0" style="width: 100%">' . "\n"
        . '<thead>' . "\n"
        . '<tr class="masthead">' . "\n"
        . '<th style="text-align:left; width: 260px;"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'opponent'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '<th style="text-align:left; width: 200px;"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.realm'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . ArmoryHtmlArenaOpposingHeaderCell($lang, 'totalgames',
            'totalgames.short')
        . ArmoryHtmlArenaOpposingHeaderCell($lang, 'wins', 'wins.short')
        . ArmoryHtmlArenaOpposingHeaderCell($lang, 'losses',
            'losses.short')
        . '<th class="numericSort"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'winp'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '<th><a class="staticTip" onmouseover="setTipText(\''
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena',
            'overallchange.tooltip'))
        . '\')">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'overallchange'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '</tr>' . "\n"
        . '</thead>' . "\n"
        . '<tbody>' . "\n";
    foreach($opposingTeams as $opponent) {
        $html .= '<tr>' . "\n"
            . '<td valign="middle"><span style="display: none;">'
            . ArmoryHtmlArenaEscVal($opponent, 'teamName') . '</span>'
            . ArmoryHtmlArenaOpponentCell($lang, $opponent,
                ArmoryHtmlArenaVal($opponent, 'teamName'), false)
            . '</td>' . "\n"
            . '<td>' . ArmoryHtmlArenaEscVal($opponent, 'realm')
            . '</td>' . "\n"
            . '<td class="rightNum"><span style="display: none;">'
            . ArmoryHtmlArenaEscVal($opponent, 'games') . '</span>'
            . ArmoryHtmlArenaEscVal($opponent, 'games') . '</td>' . "\n"
            . '<td class="rightNum">'
            . ArmoryHtmlArenaEscVal($opponent, 'wins') . '</td>' . "\n"
            . '<td class="rightNum">'
            . ArmoryHtmlArenaEscVal($opponent, 'losses') . ' </td>' . "\n"
            . '<td class="rightNum">'
            . ArmoryHtmlArenaEscVal($opponent, 'winPer') . '%</td>' . "\n"
            . '<td class="rightNum"><span style="display: none;">'
            . ArmoryHtmlArenaEscVal($opponent, 'rd') . '</span>'
            . '<a href="arena-team-game-chart.xml?'
            . ArmoryHtmlArenaEscVal($team, 'teamUrl') . '&amp;_opp='
            // The XSLT HTML serializer percent-encoded spaces in
            // href attributes.
            . str_replace(' ', '%20',
                ArmoryHtmlArenaEscVal($opponent, 'teamName'))
            . '" class="matchReportDetails staticTip" '
            . 'onmouseover="setTipText(\''
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena',
                'viewmatchhistory'))
            . '\');"></a>'
            . ArmoryHtmlArenaRatingChange(
                ArmoryHtmlArenaVal($opponent, 'rd'), true)
            . '</td>' . "\n"
            . '</tr>' . "\n";
    }
    $html .= '</tbody>' . "\n"
        . '</table>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** One numeric tooltip column header of the opponent table. */
function ArmoryHtmlArenaOpposingHeaderCell($lang, $tipId, $labelId) {
    return '<th class="numericSort">'
        . '<a class="staticTip" onmouseover="setTipText(\''
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', $tipId)) . '\')">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', $labelId))
        . '<span class="sortArw"> </span></a></th>' . "\n";
}

/** Full opponent-history page as HTML, same URL/visual as the XML/XSLT version. */
function ArmoryHtmlArenaOpposingTeamsPage($lang, $teamInfo,
        $opposingTeams, $historyAvailable) {
    return ArmoryHtmlInteriorPage(
        $lang,
        ArmoryHtmlArenaOpposingTeamsContent($lang, $teamInfo,
            $opposingTeams, $historyAvailable),
        array('globalSearch' => 1,
            'requestUrl' => 'arena-team-report-opposing-teams.xml',
            'relatedSrc' => 'ri-opponent-history.xml'));
}

/** Send the opponent-history page as HTML; returns the HTML sent. */
function ArmoryHtmlShowArenaOpposingTeamsPage($teamInfo,
        $opposingTeams, $historyAvailable) {
    header('Content-Type: text/html; charset=UTF-8');
    $html = ArmoryHtmlArenaOpposingTeamsPage(Armory::GetLocale(),
        $teamInfo, $opposingTeams, $historyAvailable);
    echo $html;
    return $html;
}
