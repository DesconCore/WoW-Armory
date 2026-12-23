<?php

/**
 * HTML arena team profile page.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/arena/team-info.xsl (with arena/header.xsl and
 * arena/team-statistics.xsl) used to produce -- same tabs, team
 * header, standing badge, statistics grid, member table and recent
 * matches from the same team data team-info.php emitted as XML,
 * inside the same interior page shell -- but without building XML
 * or running an XSLT transform.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/arena-shared-page.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/**
 * Team profile body (team-info.xsl). $teamInfo is the
 * GetArenaTeamInfo() array ('data', 'emblem', 'members') and
 * $recentGames the GetRecentArenaGames() rows.
 */
function ArmoryHtmlTeamInfoContent($lang, $teamInfo, $recentGames) {
    $lang = ArmoryHtmlValidLang($lang);
    $team = isset($teamInfo['data']) ? $teamInfo['data'] : array();
    if(ArmoryHtmlArenaVal($team, 'url') === ''
        || ArmoryHtmlArenaVal($team, 'url') === null) {
        return ArmoryHtmlArenaNoDataContent($lang);
    }
    $emblem = isset($teamInfo['emblem']) ? $teamInfo['emblem'] : array();
    $members = isset($teamInfo['members']) && is_array($teamInfo['members'])
        ? $teamInfo['members'] : array();
    if(!is_array($recentGames)) {
        $recentGames = array();
    }

    $html = '<link rel="stylesheet" href="_css/arena-report.css" />' . "\n"
        . '<script type="text/javascript" src="_js/arena-report/team-info.js"></script>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . '$(document).ready(function(){' . "\n"
        . 'initializeTeamInfo();' . "\n"
        . '});' . "\n"
        . '</script>' . "\n"
        . '<div id="dataElement">' . "\n"
        . '<div class="parchment-top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="list">' . "\n"
        . ArmoryHtmlArenaTabs($lang, 'arenaTeam', 'teamInfo',
            ArmoryHtmlArenaVal($team, 'teamUrl'))
        . '<div class="full-list">' . "\n"
        . '<div class="info-pane">' . "\n"
        . ArmoryHtmlArenaReportHeader($lang, $team, $emblem,
            ArmoryHtmlArenaVal($team, 'teamSize'))
        . ArmoryHtmlTeamStatistics($lang, $team)
        . ArmoryHtmlTeamMembersTable($lang, $members)
        . ArmoryHtmlTeamRecentGames($recentGames)
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/**
 * Standing badge and statistics grid (arena/team-statistics.xsl
 * "teamStatistics" with whichPage='team', plus "printBadge").
 */
function ArmoryHtmlTeamStatistics($lang, $team) {
    $ranking = ArmoryHtmlArenaVal($team, 'ranking');
    if((float)$ranking != 0 && (float)$ranking <= 1000) {
        $standingPrint = $ranking
            . ArmoryHtmlArenaPositionSuffix($lang, $ranking);
    }
    else {
        $standingPrint = ArmoryHtmlStr($lang, 'common', 'armory.none');
    }

    if((float)$ranking > 1000 || (float)$ranking == 0) {
        $badgeIcon = 'background-image:url(images/icons/badges/arena/arena-6.jpg);';
        $badgeBorder = 'images/badge-border-arena-parchment.gif';
    }
    elseif((float)$ranking > 500) {
        $badgeIcon = 'background-image:url(images/icons/badges/arena/arena-5.jpg);';
        $badgeBorder = 'images/badge-border-arena-bronze.gif';
    }
    elseif((float)$ranking > 100) {
        $badgeIcon = 'background-image:url(images/icons/badges/arena/arena-4.jpg);';
        $badgeBorder = 'images/badge-border-arena-bronze-large.gif';
    }
    elseif((float)$ranking > 10) {
        $badgeIcon = 'background-image:url(images/icons/badges/arena/arena-3.jpg);';
        $badgeBorder = 'images/badge-border-arena-silver.gif';
    }
    elseif((float)$ranking == 1) {
        $badgeIcon = 'background-image:url(images/icons/badges/arena/arena-2.jpg);';
        $badgeBorder = 'images/badge-border-arena-gold.gif';
    }
    else {
        $badgeIcon = 'background-image:url(images/icons/badges/arena/arena-6.jpg);';
        $badgeBorder = '/_images/badge-border-arena-parchment.gif';
    }

    $html = '<div class="arena-badge-container" style="float: right; margin-top: 20px;">' . "\n"
        . '<div class="arenaTeam-badge" style="margin: 0 auto; float: none; padding: 1px;">' . "\n"
        . '<div class="teamSide'
        . ArmoryHtmlArenaEscVal($team, 'factionId') . '"></div>' . "\n"
        . '<div class="teamRank">' . "\n"
        . '<span>' . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'lastweek'))
        . '</span>' . "\n"
        . '<p>' . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'general', 'rank'))
        . '</p>' . "\n"
        . '</div>' . "\n"
        . '<div class="rank-num" style="padding-top: 5px;" id="arenarank'
        . ArmoryHtmlArenaEscVal($team, 'size') . '">' . "\n"
        . '<div class="teamstanding-noflash" style="text-align:center;">'
        . ArmoryHtmlEsc($standingPrint) . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="arenaBadge-icon" style="' . $badgeIcon . '">' . "\n"
        . '<img class="p" src="' . $badgeBorder . '" />' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<a class="standing-link" href="arena-ladder.xml?'
        . ArmoryHtmlArenaEscVal($team, 'realmUrl')
        . '"><img src="images/pixel.gif" /></a>' . "\n"
        . '</div>' . "\n";

    $gamesPlayed = ArmoryHtmlArenaVal($team, 'gamesPlayed');
    $gamesWon = ArmoryHtmlArenaVal($team, 'gamesWon');
    $seasonGamesPlayed = ArmoryHtmlArenaVal($team, 'seasonGamesPlayed');
    $seasonGamesWon = ArmoryHtmlArenaVal($team, 'seasonGamesWon');
    $html .= '<div class="filterTitle">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.tabs.statistics'))
        . '</div>' . "\n"
        . '<div class="stats-container" style="margin-bottom: 10px;">' . "\n"
        . '<div class="arenaTeam-data">' . "\n"
        . '<div class="innerData">' . "\n"
        . '<table>' . "\n"
        . '<tr class="team-header">' . "\n"
        . '<td></td>'
        . '<td align="center"><strong>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.games')) . '</strong></td>'
        . '<td align="center"><strong>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.win-loss')) . '</strong></td>'
        . '<td align="center"><strong>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.winpercentage')) . '</strong></td>'
        . '<td align="center"><strong>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.teamrating')) . '</strong></td>' . "\n"
        . '</tr>' . "\n"
        . ArmoryHtmlTeamStatisticsRow($lang, 'armory.labels.thisweek',
            $gamesPlayed, $gamesWon, $team, true)
        . ArmoryHtmlTeamStatisticsRow($lang, 'armory.labels.season',
            $seasonGamesPlayed, $seasonGamesWon, $team, false)
        . '</table>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** One statistics grid row (this week / season). */
function ArmoryHtmlTeamStatisticsRow($lang, $labelId, $played, $won,
        $team, $highlight) {
    $lost = (float)$played - (float)$won;
    $winPercent = ((float)$played == 0)
        ? '0%' : round(((float)$won / (float)$played) * 100) . '%';
    return '<tr' . ($highlight ? ' class="hl"' : '') . '>' . "\n"
        . '<td><p>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', $labelId))
        . '</p></td>' . "\n"
        . '<td align="center"><p>' . ArmoryHtmlEsc($played) . '</p></td>' . "\n"
        . '<td align="center"><p>' . ArmoryHtmlEsc($won) . ' - '
        . ArmoryHtmlEsc($lost == (int)$lost ? (int)$lost : $lost)
        . '</p></td>' . "\n"
        . '<td align="center"><p>' . $winPercent . '</p></td>' . "\n"
        . '<td align="center"><p class="rating">'
        . ArmoryHtmlArenaEscVal($team, 'rating') . '</p></td>' . "\n"
        . '</tr>' . "\n";
}

/** Team member table (team-info.xsl). */
function ArmoryHtmlTeamMembersTable($lang, $members) {
    $html = '<div class="data">' . "\n"
        . '<table id="teamsTable" class="data-table sortTable" cellpadding="0" cellspacing="0" style="width: 100%">' . "\n"
        . '<thead>' . "\n"
        . '<tr class="masthead">' . "\n"
        . '<th style="text-align:left; width: 150px;"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'teammembers'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '<th style="text-align:left; width: 240px;"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.guild'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '<th style="text-align:left; width: 130px;"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.race-class'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . ArmoryHtmlTeamMemberHeader($lang, 'totalgames', 'totalgames.short')
        . ArmoryHtmlTeamMemberHeader($lang, 'wins', 'wins.short')
        . ArmoryHtmlTeamMemberHeader($lang, 'losses', 'losses.short')
        . '<th><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'winp'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '<th><a class="staticTip" onmouseover="setTipText(\''
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.personalrating'))
        . '\')">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.personalrating.short'))
        . '<span class="sortArw"> </span></a></th>' . "\n"
        . '</tr>' . "\n"
        . '</thead>' . "\n"
        . '<tbody>' . "\n";
    foreach($members as $member) {
        $classTxt = ArmoryHtmlStr($lang, 'classes',
            'armory.classes.class.' . ArmoryHtmlArenaVal($member, 'classId')
            . '.' . ArmoryHtmlArenaVal($member, 'genderId'));
        $raceTxt = ArmoryHtmlStr($lang, 'races',
            'armory.races.race.' . ArmoryHtmlArenaVal($member, 'raceId')
            . '.' . ArmoryHtmlArenaVal($member, 'genderId'));
        $played = ArmoryHtmlArenaVal($member, 'seasonGamesPlayed');
        $won = ArmoryHtmlArenaVal($member, 'seasonGamesWon');
        $lost = (float)$played - (float)$won;
        $winPercent = ((float)$played == 0)
            ? '0%' : round(((float)$won / (float)$played) * 100) . '%';
        $html .= '<tr'
            . ((string)ArmoryHtmlArenaVal($member, 'teamRank') === '0'
                ? ' class="data3"' : '')
            . '>' . "\n"
            . '<td><a href="character-sheet.xml?'
            . ArmoryHtmlArenaEscVal($member, 'charUrl') . '">'
            . ArmoryHtmlArenaEscVal($member, 'name') . '</a></td>' . "\n"
            . '<td><a href="guild-info.xml?'
            . ArmoryHtmlArenaEscVal($member, 'guildUrl') . '">'
            . ArmoryHtmlArenaEscVal($member, 'guild') . '</a></td>' . "\n"
            . '<td><img class="staticTip" onmouseover="setTipText(\''
            . ArmoryHtmlEsc($raceTxt) . '\');" src="images/icons/race/'
            . ArmoryHtmlArenaEscVal($member, 'raceId') . '-'
            . ArmoryHtmlArenaEscVal($member, 'genderId') . '.gif" />&nbsp;'
            . '<img class="staticTip" onmouseover="setTipText(\''
            . ArmoryHtmlEsc($classTxt) . '\');" src="images/icons/class/'
            . ArmoryHtmlArenaEscVal($member, 'classId') . '.gif" /></td>' . "\n"
            . '<td class="rightNum">' . ArmoryHtmlEsc($played) . '</td>' . "\n"
            . '<td class="rightNum" style="color: #678705;">'
            . ArmoryHtmlEsc($won) . ' </td>' . "\n"
            . '<td class="rightNum" style="color: #9A1401;">'
            . ArmoryHtmlEsc($lost == (int)$lost ? (int)$lost : $lost)
            . ' </td>' . "\n"
            . '<td class="rightNum">' . $winPercent . '</td>' . "\n"
            . '<td class="rightNum">'
            . ArmoryHtmlArenaEscVal($member, 'contribution') . '</td>' . "\n"
            . '</tr>' . "\n";
    }
    $html .= '</tbody>' . "\n"
        . '</table>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** One tooltip column header of the member table. */
function ArmoryHtmlTeamMemberHeader($lang, $tipId, $labelId) {
    return '<th><a class="staticTip" onmouseover="setTipText(\''
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', $tipId)) . '\')">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', $labelId))
        . '<span class="sortArw"> </span></a></th>' . "\n";
}

/** Recent matches table (team-info.xsl), when history exists. */
function ArmoryHtmlTeamRecentGames($recentGames) {
    if(!count($recentGames)) {
        return '';
    }
    $html = '<div class="filterTitle">Recent Matches</div>' . "\n"
        . '<div class="data">' . "\n"
        . '<table class="data-table" cellpadding="0" cellspacing="0" style="width: 100%">' . "\n"
        . '<thead>' . "\n"
        . '<tr class="masthead">' . "\n"
        . '<th style="text-align:left;">Opponent</th>' . "\n"
        . '<th style="text-align:left;">Result</th>' . "\n"
        . '<th style="text-align:left;">Rating</th>' . "\n"
        . '<th style="text-align:left;">Change</th>' . "\n"
        . '<th style="text-align:left;">Date</th>' . "\n"
        . '</tr>' . "\n"
        . '</thead>' . "\n"
        . '<tbody>' . "\n";
    foreach($recentGames as $game) {
        $result = ArmoryHtmlArenaVal($game, 'result');
        if($result === 'win') {
            $resultHtml = '<span style="color: #336600; font-weight: bold;">Win</span>';
        }
        elseif($result === 'loss') {
            $resultHtml = '<span style="color: #CC0000; font-weight: bold;">Loss</span>';
        }
        else {
            $resultHtml = 'Draw';
        }
        $ratingChange = ArmoryHtmlArenaVal($game, 'ratingChange');
        if((float)$ratingChange > 0) {
            $changeHtml = '<span style="color: #336600; font-weight: bold;">+'
                . ArmoryHtmlEsc($ratingChange) . '</span>';
        }
        elseif((float)$ratingChange < 0) {
            $changeHtml = '<span style="color: #CC0000; font-weight: bold;">'
                . ArmoryHtmlEsc($ratingChange) . '</span>';
        }
        else {
            $changeHtml = '0';
        }
        $html .= '<tr>' . "\n"
            . '<td><a href="team-info.xml?'
            . ArmoryHtmlArenaEscVal($game, 'teamUrl') . '">'
            . ArmoryHtmlArenaEscVal($game, 'opponentName') . '</a></td>' . "\n"
            . '<td>' . $resultHtml . '</td>' . "\n"
            . '<td class="rightNum">'
            . ArmoryHtmlArenaEscVal($game, 'ratingAfter') . '</td>' . "\n"
            . '<td class="rightNum">' . $changeHtml . '</td>' . "\n"
            . '<td><a href="arena-game.xml?gid='
            . ArmoryHtmlArenaEscVal($game, 'id') . '">'
            . ArmoryHtmlArenaEscVal($game, 'matchTime') . '</a></td>' . "\n"
            . '</tr>' . "\n";
    }
    $html .= '</tbody>' . "\n"
        . '</table>' . "\n"
        . '</div>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . '// matchTime is a unix timestamp; show it as a local date.' . "\n"
        . '(function() {' . "\n"
        . '    var cells = document.querySelectorAll(\'a[href^="arena-game.xml?gid="]\');' . "\n"
        . '    for (var i = 0; i < cells.length; i++) {' . "\n"
        . '        var ts = parseInt(cells[i].textContent, 10);' . "\n"
        . '        if (!isNaN(ts)) {' . "\n"
        . '            cells[i].textContent = new Date(ts * 1000).toLocaleString();' . "\n"
        . '        }' . "\n"
        . '    }' . "\n"
        . '})();' . "\n"
        . '</script>' . "\n";
    return $html;
}

/** Full team profile page as HTML, same URL/visual as the XML/XSLT version. */
function ArmoryHtmlTeamInfoPage($lang, $teamInfo, $recentGames) {
    return ArmoryHtmlInteriorPage(
        $lang,
        ArmoryHtmlTeamInfoContent($lang, $teamInfo, $recentGames),
        array('globalSearch' => 1, 'requestUrl' => 'team-info.xml',
            'relatedSrc' => 'ri-team-info.xml'));
}

/** Send the team profile page as HTML; returns the HTML sent. */
function ArmoryHtmlShowTeamInfoPage($teamInfo, $recentGames) {
    header('Content-Type: text/html; charset=UTF-8');
    $html = ArmoryHtmlTeamInfoPage(Armory::GetLocale(),
        $teamInfo, $recentGames);
    echo $html;
    return $html;
}
