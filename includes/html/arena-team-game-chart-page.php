<?php

/**
 * HTML arena match-history page (rating graph and match table).
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/arena/arenareport-graph.xsl used to produce --
 * same tabs, team header, graph container/bubbles, filters and
 * sortable match table (the graph script draws the SVG rating
 * graph from that table) from the same chart data
 * arena-team-game-chart.php emitted as XML, inside the same
 * interior page shell -- but without building XML or running an
 * XSLT transform.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/arena-shared-page.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/**
 * Match-history body (arenareport-graph.xsl). $teamInfo is the
 * GetArenaTeamInfo() array, $games the BuildGameChart() rows,
 * $historyAvailable the MatchHistoryAvailable() flag and $season
 * array('id' => ..., 'start' => ..., 'end' => ...) as the entry
 * page used to emit it.
 */
function ArmoryHtmlArenaTeamGameChartContent($lang, $teamInfo, $games,
        $historyAvailable, $season) {
    $lang = ArmoryHtmlValidLang($lang);
    $team = isset($teamInfo['data']) ? $teamInfo['data'] : array();
    $emblem = isset($teamInfo['emblem']) ? $teamInfo['emblem'] : array();
    if(!is_array($games)) {
        $games = array();
    }

    $html = '<link rel="stylesheet" href="_css/arena-report.css" />'
        . '<link rel="stylesheet" href="_css/datepicker.css" />' . "\n"
        . '<div id="dataElement">' . "\n"
        . '<div class="parchment-top">' . "\n";
    if(!count($team)) {
        // arenareport-graph.xsl no-data holder (the stylesheet
        // links above are emitted either way).
        $html .= '<div class="parchment-content">' . "\n"
            . '<div class="list">' . "\n"
            . '<div class="full-list notab">' . "\n"
            . '<div class="info-pane" style="height: 300px;">' . "\n"
            . '<div style="height: 200px; padding: 10px; text-align:center;">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'error.nodata'))
            . '</div>' . "\n"
            . '</div>' . "\n"
            . '</div>' . "\n"
            . '</div>' . "\n"
            . '</div>' . "\n"
            . '</div>' . "\n"
            . '</div>' . "\n";
        return $html;
    }

    $html .= '<div class="parchment-content">' . "\n"
        . '<div class="list">' . "\n"
        . ArmoryHtmlArenaTabs($lang, 'arenaTeam', 'matchHistory',
            ArmoryHtmlArenaVal($team, 'teamUrl'))
        . '<div class="full-list">' . "\n"
        . '<div class="info-pane">' . "\n"
        . ArmoryHtmlArenaReportHeader($lang, $team, $emblem,
            ArmoryHtmlArenaVal($team, 'teamSize'))
        . '<div class="filterTitle">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaReport',
            'matchhistorygraphfor'))
        . ' <span class="detailsBlueItalicDates">'
        . '(<span id="blueStartDate"></span> - '
        . '<span id="blueEndDate"></span>)</span>'
        . '</div>' . "\n";
    if(!count($games)) {
        $html .= '<div id="graphNone">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaReport', 'nogames'));
        if(!$historyAvailable) {
            $html .= '<br /><br />' . "\n"
                . 'Match-by-match history is recorded by the optional '
                . 'mod-armory module. No matches are recorded for this '
                . 'team yet, so the team\'s current rating and '
                . 'season/week record are shown instead.'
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
                . ' games' . "\n";
        }
        $html .= '</div>' . "\n";
    }
    else {
        $html .= ArmoryHtmlArenaGameGraph($lang, $team, $games, $season);
    }
    $html .= '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** Rating graph, bubbles, filters and match table (gameGraph). */
function ArmoryHtmlArenaGameGraph($lang, $team, $games, $season) {
    $firstGame = isset($games[0]) ? $games[0] : array();
    $realmOffset = ArmoryHtmlArenaVal($firstGame, 'realmOffset');
    $averageChange = ArmoryHtmlPrintf(
        ArmoryHtmlStrNode($lang, 'arenaReport', 'averagechange'),
        array(1 => '<span id="textRatingChangeAverage" '
                   . 'style="white-space:nowrap;"></span>'));

    $html = '<script type="text/javascript" src="_js/arena-report/graph.js"></script>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . '$(document).ready(function(){' . "\n"
        . 'initializeArenaReportGraph(' . "\n"
        . ArmoryHtmlArenaJsStr(ArmoryHtmlStr($lang, 'unsorted',
            'armory.search.label.noSearchResults')) . ',' . "\n"
        . ArmoryHtmlArenaJsStr(ArmoryHtmlArenaVal($season, 'start'))
        . ',' . "\n"
        . ArmoryHtmlArenaJsStr(ArmoryHtmlArenaVal($season, 'end'))
        . ',' . "\n"
        . ArmoryHtmlArenaJsStr($realmOffset) . ',' . "\n"
        . ArmoryHtmlArenaJsStr(ArmoryHtmlArenaVal($team, 'highestRating'))
        . ',' . "\n"
        . ArmoryHtmlArenaJsStr(ArmoryHtmlArenaVal($team, 'lowestRating'))
        . ',' . "\n"
        . ArmoryHtmlArenaJsStr(ArmoryHtmlArenaVal($team, 'battleGroup'))
        . ',' . "\n"
        . ArmoryHtmlArenaJsStr(ArmoryHtmlStr($lang, 'arena', 'current'))
        . "\n"
        . ');' . "\n"
        . '});' . "\n"
        . '</script>' . "\n"
        . '<span id="gameStartVal" style="display:none; width: 0; height: 0;">'
        . ArmoryHtmlArenaEscVal($season, 'start') . '</span>' . "\n"
        . '<span id="serverOffset" style="display:none; width: 0; height: 0;">'
        . ArmoryHtmlEsc($realmOffset) . '</span>' . "\n";

    $html .= '<div id="graphContainer">' . "\n"
        . '<div id="infoBubbleHolder">' . "\n"
        . '<div id="rightBubble" style="white-space:nowrap">' . "\n"
        . '<div id="textEndDate" style="white-space:nowrap"></div>' . "\n"
        . '<span class="detailsBrownItalic" style="white-space:nowrap">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaReport', 'ratingcolon'))
        . '</span>'
        . '<span id="textRatingRight" class="detailsBrownItalicLarge" style="white-space:nowrap"></span>' . "\n"
        . '</div>' . "\n"
        . '<div style="width: 340px; height: 39px; left: 279px; position: absolute;">' . "\n"
        . '<div id="containerDetails">' . "\n"
        . '<div style="position: absolute; margin: 9px 0 0 8px;">' . "\n"
        . '<span class="detailsBrownItalic" style="padding-right: 5px; white-space:nowrap;">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaReport', 'datecolon'))
        . '</span>'
        . '<span id="textDate" class="bold detailsBlueItalic" style="white-space:nowrap;"></span>' . "\n"
        . '</div>' . "\n"
        . '<div style="position: absolute; margin: 27px 0 0 8px;">' . "\n"
        . '<span class="detailsBrownItalic" style="padding-right: 5px; white-space:nowrap;">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaReport',
            'opponentcolon'))
        . '</span>'
        . '<span id="textOpponent" class="bold detailsBlueItalic"></span>' . "\n"
        . '</div>' . "\n"
        . '<div style="position: absolute; margin: 15px 0 0 165px; width: 150px; text-align: right; height: 30px; line-height: 22px;">' . "\n"
        . '<span id="textRatingNew" style="white-space:nowrap"></span>' . "\n"
        . '</div>' . "\n"
        . '<div style="position: absolute; margin: 11px 0 0 290px; width: 50px; text-align: right; height: 30px;line-height: 22px;;">' . "\n"
        . '<span id="textRatingChange" class="detailsRatingChangeGreen" style="white-space:nowrap"></span>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div id="containerDelta" style="white-space:nowrap">' . "\n"
        . '<div style="position: absolute; margin: 9px 0 0 8px;">' . "\n"
        . '<span class="detailsBlueItalic" style="white-space:nowrap;">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaReport',
            'gamesdisplayed'))
        . '</span> '
        . '<span id="textGamesPlayed" class="bold detailsBrown" style="white-space:nowrap;"></span>&nbsp;'
        . '<span class="bold detailsBrown" style="white-space:nowrap;">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaReport', 'of'))
        . '</span>&nbsp;'
        . '<span id="textTotalGames" class="bold detailsBrown" style="white-space:nowrap;"></span>' . "\n"
        . '</div>' . "\n"
        . '<div style="position: absolute; margin: 26px 0 0 8px; white-space:nowrap;">' . "\n"
        . '<span class="detailsBlueItalic staticTip" '
        . 'onmouseover="setTipText(\''
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaReport',
            'netchange.selection'))
        . '\')" style="white-space:nowrap;">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaReport',
            'netchange.selection.short'))
        . '</span> '
        . '<span id="textRatingChangeInterval" class="bold" style="white-space:nowrap;"></span>' . "\n"
        . '<span class="limitAverageBrown" style="padding-left: 10px;">'
        . '( ' . $averageChange . ' )</span>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div id="leftBubble" style="white-space:nowrap">' . "\n"
        . '<div id="textStartDate" style="white-space:nowrap;"></div>' . "\n"
        . '<span class="detailsBrownItalic" style="white-space:nowrap;">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaReport', 'ratingcolon'))
        . '</span>'
        . '<span id="textRatingLeft" style="white-space:nowrap;" class="detailsBrownItalicLarge"></span>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div id="graphNone">Rating graph</div>' . "\n"
        . '</div>' . "\n"
        . '<div id="matchHolder">' . "\n"
        . ArmoryHtmlArenaMatchTable($lang, $team, $games)
        . '</div>' . "\n"
        . '<div id="errorLoadingArenaData" style="display: none;">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'errorcontent'))
        . '</div>' . "\n";
    return $html;
}

/** Match-history filters, pager and table (matchTable). */
function ArmoryHtmlArenaMatchTable($lang, $team, $games) {
    $html = '<div class="filterTitle">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaReport',
            'matchhistoryfilters'))
        . '</div>' . "\n"
        . '<div class="filtercontainer">' . "\n"
        . '<div id="opponentFilter" class="filterBox">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'opponent'))
        . '<br />'
        . '<input id="opponentVal" type="text" size="30" maxlength="30" value="" class="filterInput" style="width: 200px;" />'
        . '</div>' . "\n"
        . '<div id="dateRange" class="filterBox">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaReport',
            'filter.dateRange'))
        . '<br />'
        . '<span id="dateStart" class="filterInput"></span>'
        . '<a id="dateStartLink" class="calIcon" href="javascript:void(0)"> </a>'
        . '<span class="inlineTxt"> - </span>'
        . '<span id="dateEnd" class="filterInput"></span>'
        . '<a id="dateEndLink" class="calIcon" href="javascript:void(0)"> </a>'
        . '</div>' . "\n"
        . '<div id="rating" class="filterBox">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaReport',
            'filter.ratingBetween'))
        . '<br />'
        . '<input id="ratingMin" type="text" maxlength="4" value="'
        . ArmoryHtmlArenaEscVal($team, 'lowestRating')
        . '" class="filterInput" />'
        . '<span class="inlineTxt"> - </span>'
        . '<input id="ratingMax" type="text" maxlength="4" value="'
        . ArmoryHtmlArenaEscVal($team, 'highestRating')
        . '" class="filterInput" />'
        . '</div>' . "\n"
        . '<div id="ratingChangeBox" class="filterBox">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaReport',
            'filter.ratingChange'))
        . '<br />'
        . '<select id="ratingLogic" style="width: 60px; margin-right: 5px; float: left;">' . "\n"
        . '<option value="all">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaReport', 'filter.all'))
        . '</option>' . "\n"
        . '<option value="eq">=</option>' . "\n"
        . '<option value="gt">&gt;</option>' . "\n"
        . '<option value="gte">&gt;=</option>' . "\n"
        . '<option value="lt">&lt;</option>' . "\n"
        . '<option value="lte">&lt;=</option>' . "\n"
        . '</select>' . "\n"
        . '<input id="ratingChange" type="text" maxlength="4" value="" class="filterInput" />'
        . '</div>' . "\n"
        . '<div class="clear"></div>' . "\n"
        . '<div id="filterButtonHolder">' . "\n"
        . '<a id="runFilterButton" href="javascript:void(0)" onclick="runFilters();">'
        . '<span class="btnRight">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'runfilters'))
        . '</span></a>' . "\n"
        . '<a id="resetFilterButton" href="javascript:void(0)" onclick="resetFilters();">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'guildBank', 'resetfilters'))
        . '</a>' . "\n"
        . '</div>' . "\n"
        . '<div class="clear"></div>' . "\n"
        . '</div>' . "\n"
        . ArmoryHtmlArenaReportPager($lang, count($games));

    $html .= '<div class="data">' . "\n"
        . '<table id="matchTable" class="data-table sortTable" cellpadding="0" cellspacing="0" style="width: 100%">' . "\n"
        . '<thead>' . "\n"
        . '<tr class="masthead">' . "\n"
        . '<th style="text-align:left; width: 400px;"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'opponent'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '<th style="text-align:left; width: 120px;"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'newrating'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '<th style="text-align:left;">'
        . '<a class="staticTip" onmouseover="setTipText(\''
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena',
            'overallchange.tooltip'))
        . '\')">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'overallchange'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '<th style="text-align: left; width: 270px;">'
        . '<a style="padding-left: 10px;">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'date'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '</tr>' . "\n"
        . '</thead>' . "\n"
        . '<tbody>' . "\n";
    foreach($games as $game) {
        $html .= '<tr>' . "\n"
            . '<td><span style="display: none;">'
            . ArmoryHtmlArenaEscVal($game, 'ot') . '</span>'
            . ArmoryHtmlArenaOpponentCell($lang, $game,
                ArmoryHtmlArenaVal($game, 'ot'), false)
            . '</td>' . "\n"
            . '<td class="rightNum">'
            . ArmoryHtmlArenaEscVal($game, 'r') . '</td>' . "\n"
            . '<td class="rightNum">'
            . ArmoryHtmlArenaRatingChange(ArmoryHtmlArenaVal($game, 'rd'))
            . '</td>' . "\n"
            . '<td style="font-weight: normal;">'
            . '<span style="display: none;">'
            . ArmoryHtmlArenaEscVal($game, 'st') . '</span>'
            . '<span class="timeFormat">'
            . ArmoryHtmlArenaEscVal($game, 'st') . '</span>'
            . '<a class="staticTip goToMatchReport" '
            . 'onmouseover="setTipText(\''
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena',
                'goToMatchReport'))
            . '\')" href="arena-game.xml?gid='
            . ArmoryHtmlArenaEscVal($game, 'id') . '&amp;r='
            // The XSLT HTML serializer percent-encoded spaces in
            // href attributes.
            . str_replace(' ', '%20',
                ArmoryHtmlArenaEscVal($team, 'realmName')) . '"> </a>'
            . '</td>' . "\n"
            . '</tr>' . "\n";
    }
    $html .= '</tbody>' . "\n"
        . '</table>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** Full match-history page as HTML, same URL/visual as the XML/XSLT version. */
function ArmoryHtmlArenaTeamGameChartPage($lang, $teamInfo, $games,
        $historyAvailable, $season) {
    return ArmoryHtmlInteriorPage(
        $lang,
        ArmoryHtmlArenaTeamGameChartContent($lang, $teamInfo, $games,
            $historyAvailable, $season),
        array('globalSearch' => 1,
            'requestUrl' => 'arena-team-game-chart.xml',
            'relatedSrc' => 'ri-arena-reports.xml'));
}

/** Send the match-history page as HTML; returns the HTML sent. */
function ArmoryHtmlShowArenaTeamGameChartPage($teamInfo, $games,
        $historyAvailable, $season) {
    header('Content-Type: text/html; charset=UTF-8');
    $html = ArmoryHtmlArenaTeamGameChartPage(Armory::GetLocale(),
        $teamInfo, $games, $historyAvailable, $season);
    echo $html;
    return $html;
}
