<?php

/**
 * HTML character arena teams page.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/character/arenateams.xsl (with arena/header.xsl
 * and arena/team-statistics.xsl) used to produce -- same character
 * tabs/header, team banner, badge, statistics tables and localized
 * strings, inside the same interior page shell -- but without
 * building XML or running an XSLT transform. The entry page keeps
 * its data logic and hands the same team arrays it used to emit as
 * XML to the renderer below.
 *
 * In write-raw locales the entry page emitted team members as
 * <member> while the XSLT read members/character, so the member
 * list and the character row came out empty there. That is kept.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__
        . '/includes/html/character-header.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** XPath arithmetic on a data value, 'NaN' when not numeric. */
function ArmoryHtmlArenaTeamsNum($value) {
    if(!is_numeric($value)) {
        return 'NaN';
    }
    $number = (float)$value;
    if($number == floor($number) && abs($number) < 1e15) {
        return (string)(int)$number;
    }
    return rtrim(rtrim(sprintf('%.10F', $number), '0'), '.');
}

/** Ordinal suffix (template-common.xsl positionSuffix). */
function ArmoryHtmlArenaTeamsSuffix($lang, $pos) {
    $pos = is_numeric($pos) ? (float)$pos : 0;
    if($pos == 1) {
        $id = 'armory.arena-ladder-data.1st';
    }
    elseif(fmod($pos, 10) > 3 || fmod($pos, 10) == 0
        || (fmod($pos, 100) >= 11 && fmod($pos, 100) <= 13)) {
        $id = 'armory.arena-ladder-data.th';
    }
    elseif(fmod($pos, 10) == 1) {
        $id = 'armory.arena-ladder-data.st';
    }
    elseif(fmod($pos, 10) == 2) {
        $id = 'armory.arena-ladder-data.nd';
    }
    elseif(fmod($pos, 10) == 3) {
        $id = 'armory.arena-ladder-data.rd';
    }
    else {
        $id = 'armory.arena-ladder-data.th';
    }
    return ArmoryHtmlStr($lang, array('arena', 'arenaLadderData'), $id);
}

/** Team banner (arena/header.xsl arenareport-header, char page). */
function ArmoryHtmlArenaTeamsBanner($lang, $team, $members) {
    $data = isset($team['data']) && is_array($team['data'])
        ? $team['data'] : array();
    $emblem = isset($team['emblem']) && is_array($team['emblem'])
        ? $team['emblem'] : array();
    $size = ArmoryHtmlCharVal($data, 'size');
    $sizeLabel = $size === '5' ? '&lt;5v5&gt;'
        : ($size === '3' ? '&lt;3v3&gt;' : '&lt;2v2&gt;');
    // XPath substring(value, 3) drops the leading 0x.
    $color = function($key) use ($emblem) {
        return ArmoryHtmlEsc(substr(ArmoryHtmlCharVal($emblem, $key), 2));
    };
    $html = '<div class="arenareport-header-single">' . "\n"
        . '<div class="arenareport-moldingleft-s">' . "\n"
        . '<div class="reldiv">' . "\n"
        . '<div class="arenareport-moldingleft-s-flash">' . "\n"
        . '<div style="width:72px;height:72px;margin:3px;'
        . 'box-sizing:border-box;background-color:#' . $color('background')
        . ';border:3px solid #' . $color('borderColor')
        . ';border-radius:6px;">'
        . '<div style="width:100%;height:100%;background-color:#'
        . $color('iconColor')
        . ';-webkit-mask-image:url(images/icons/team/'
        . 'pvp-banner-emblem-'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($emblem, 'iconStyle'))
        . '.png);-webkit-mask-size:contain;'
        . '-webkit-mask-repeat:no-repeat;'
        . '-webkit-mask-position:center;mask-image:'
        . 'url(images/icons/team/pvp-banner-emblem-'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($emblem, 'iconStyle'))
        . '.png);mask-size:contain;mask-repeat:no-repeat;'
        . 'mask-position:center;"></div></div>' . "\n"
        . '</div>' . "\n"
        . '<div class="arenareport-moldingleft-name">' . "\n"
        . '<div class="reldiv">' . "\n"
        . '<div class="teamnameshadow">'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($data, 'name'))
        . '<span style="font-family:Arial, Helvetica, sans-serif;">'
        . $sizeLabel . '</span>' . "\n" . '</div>' . "\n"
        . '<div class="teamnamehighlight">'
        . '<a class="teamnamehighlight" href="team-info.xml?'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($data, 'url')) . '">'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($data, 'name'))
        . '<span style="font-family:Arial, Helvetica, sans-serif; '
        . 'display: inline;">' . $sizeLabel . '</span>' . "\n"
        . '</a></div>' . "\n"
        . '</div>' . "\n" . '</div>' . "\n"
        . '<div class="arenareport-moldingleft-info">' . "\n"
        . '<div style="float: left;">' . "\n"
        . '<div class="reldiv">' . "\n"
        . '<div style="position: absolute; top:-1px;">' . "\n"
        . '<div class="team-members">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'team-members'));
    $last = count($members) - 1;
    foreach($members as $index => $member) {
        $html .= '<a href="character-sheet.xml?'
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($member, 'charUrl'))
            . '">' . ArmoryHtmlEsc(ArmoryHtmlCharVal($member, 'name'))
            . '</a>' . ($index !== $last ? ', ' : '');
    }
    $html .= '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n"
        . '</div>' . "\n" . '</div>' . "\n"
        . '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n";
    return $html;
}

/** Rank badge (arena/team-statistics.xsl printBadge). */
function ArmoryHtmlArenaTeamsBadge($lang, $data) {
    $ranking = ArmoryHtmlCharVal($data, 'ranking');
    $rank = is_numeric($ranking) ? (float)$ranking : null;
    if($rank !== null && $rank != 0 && $rank <= 1000) {
        $standing = $ranking
            . ArmoryHtmlArenaTeamsSuffix($lang, $ranking);
    }
    else {
        $standing = ArmoryHtmlStr($lang, 'common', 'armory.none');
    }
    if($rank === null || $rank > 1000 || $rank == 0) {
        $badge = 'arena-6.jpg';
        $border = 'images/badge-border-arena-parchment.gif';
    }
    elseif($rank > 500) {
        $badge = 'arena-5.jpg';
        $border = 'images/badge-border-arena-bronze.gif';
    }
    elseif($rank > 100) {
        $badge = 'arena-4.jpg';
        $border = 'images/badge-border-arena-bronze-large.gif';
    }
    elseif($rank > 10) {
        $badge = 'arena-3.jpg';
        $border = 'images/badge-border-arena-silver.gif';
    }
    elseif($rank == 1) {
        $badge = 'arena-2.jpg';
        $border = 'images/badge-border-arena-gold.gif';
    }
    else {
        $badge = 'arena-6.jpg';
        $border = '/_images/badge-border-arena-parchment.gif';
    }
    return '<div class="arena-badge-container" '
        . 'style="float: right; margin-top: 20px;">' . "\n"
        . '<div class="arenaTeam-badge" '
        . 'style="margin: 0 auto; float: none; padding: 1px;">' . "\n"
        . '<div class="teamSide'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($data, 'factionId'))
        . '"></div>' . "\n"
        . '<div class="teamRank">' . "\n"
        . '<span>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'lastweek'))
        . '</span>' . "\n"
        . '<p>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'general', 'rank'))
        . '</p>' . "\n" . '</div>' . "\n"
        . '<div class="rank-num" style="padding-top: 5px;" id="arenarank'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($data, 'size')) . '">' . "\n"
        . '<div class="teamstanding-noflash" style="text-align:center;">'
        . ArmoryHtmlEsc($standing) . '</div>' . "\n" . '</div>' . "\n"
        . '<div class="arenaBadge-icon" '
        . 'style="background-image:url(images/icons/badges/arena/'
        . $badge . ');">' . "\n"
        . '<img class="p" src="' . $border . '"></img>' . "\n"
        . '</div>' . "\n" . '</div>' . "\n"
        . '<a class="standing-link" href="arena-ladder.xml?'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($data, 'realmUrl'))
        . '"><img src="images/pixel.gif" /></a>' . "\n"
        . '</div>' . "\n";
}

/** Win percentage cell value (team-statistics.xsl). */
function ArmoryHtmlArenaTeamsWinPercent($won, $played) {
    if(!is_numeric($played) || $played == 0) {
        return '0%';
    }
    if(!is_numeric($won)) {
        return 'NaN%';
    }
    return ArmoryHtmlArenaTeamsNum(floor($won / $played * 100 + 0.5))
        . '%';
}

/** Statistics table (arena/team-statistics.xsl, char page). */
function ArmoryHtmlArenaTeamsStats($lang, $data, $members, $charName) {
    $size = ArmoryHtmlCharVal($data, 'size');
    $teamLabelId = $size === '2' || $size === 2
        ? 'armory.labels.twoteamstats'
        : ($size === '3' || $size === 3
            ? 'armory.labels.threeteamstats'
            : 'armory.labels.fiveteamstats');
    $char = array();
    foreach($members as $member) {
        if(ArmoryHtmlCharVal($member, 'name') === $charName) {
            $char = $member;
            break;
        }
    }
    $lost = function($played, $won) {
        return (is_numeric($played) && is_numeric($won))
            ? ArmoryHtmlArenaTeamsNum($played - $won) : 'NaN';
    };
    $head = function($id) use ($lang) {
        return '<td width="25%" align="center"><span>'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', $id))
            . '</span></td>';
    };
    $cell = function($value) {
        return '<td align="center"><p>'
            . ArmoryHtmlEsc($value) . '</p></td>';
    };
    $rating = '<td align="center"><p class="rating">'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($data, 'rating'))
        . '</p></td>';
    return ArmoryHtmlArenaTeamsBadge($lang, $data)
        . '<div class="filterTitle">' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.tabs.statistics'))
        . "\n" . '</div>' . "\n"
        . '<div class="stats-container" style="margin-bottom: 10px;">'
        . "\n" . '<div class="arenaTeam-data">' . "\n"
        . '<div class="innerData">' . "\n"
        . '<table>' . "\n" . '<tr class="team-header">' . "\n"
        . '<td></td>'
        . $head('armory.labels.games')
        . $head('armory.labels.win-loss')
        . $head('armory.labels.winpercentage')
        . $head('armory.labels.rating')
        . "\n" . '</tr>' . "\n"
        . '<tr class="hl">' . "\n"
        . '<td><p>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', $teamLabelId))
        . '</p></td>'
        . $cell(ArmoryHtmlCharVal($data, 'seasonGamesPlayed'))
        . $cell(ArmoryHtmlCharVal($data, 'seasonGamesWon') . ' - '
            . $lost(ArmoryHtmlCharVal($data, 'seasonGamesPlayed'),
                ArmoryHtmlCharVal($data, 'seasonGamesWon')))
        . $cell(ArmoryHtmlArenaTeamsWinPercent(
            ArmoryHtmlCharVal($data, 'seasonGamesWon'),
            ArmoryHtmlCharVal($data, 'seasonGamesPlayed')))
        . $rating . "\n" . '</tr>' . "\n"
        . '<tr>' . "\n"
        . '<td><p>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.character-info.statsBefore'))
        . ArmoryHtmlEsc($charName)
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.character-info.characterPossessive'))
        . ' '
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.character-info.statsAfter'))
        . '</p></td>'
        . $cell(ArmoryHtmlCharVal($char, 'seasonGamesPlayed'))
        . $cell(ArmoryHtmlCharVal($char, 'seasonGamesWon') . ' - '
            . $lost(ArmoryHtmlCharVal($char, 'seasonGamesPlayed'),
                ArmoryHtmlCharVal($char, 'seasonGamesWon')))
        . $cell(ArmoryHtmlArenaTeamsWinPercent(
            ArmoryHtmlCharVal($char, 'seasonGamesWon'),
            ArmoryHtmlCharVal($char, 'seasonGamesPlayed')))
        . $rating . "\n" . '</tr>' . "\n"
        . '</table>' . "\n"
        . '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n";
}

/** Arena teams body (arenateams.xsl characterInfo). */
function ArmoryHtmlArenaTeamsContent($lang, $tabUrl, $header, $teams) {
    $lang = ArmoryHtmlValidLang($lang);
    $html = '<link rel="stylesheet" href="_css/arena-report.css" />'
        . "\n" . '<span style="display:none;">start</span>' . "\n";
    if(!is_array($header)) {
        return $html . ArmoryHtmlCharErrorContent($lang, 'noCharacter');
    }
    $teams = ArmoryHtmlCharList($teams);
    // Write-raw locales emitted <member>, which the XSLT never read.
    $hideMembers = class_exists('Utils', false)
        && Utils::IsWriteRaw();
    $html .= ArmoryHtmlCharContentOpen($lang, 'arena', $tabUrl, $header,
            count($teams))
        . ArmoryHtmlCharHeader($lang, $header);
    foreach($teams as $team) {
        if(!is_array($team)) {
            continue;
        }
        $data = isset($team['data']) && is_array($team['data'])
            ? $team['data'] : array();
        $members = $hideMembers ? array()
            : ArmoryHtmlCharList(
                isset($team['members']) ? $team['members'] : null);
        $size = ArmoryHtmlCharVal($data, 'size');
        $labelId = ($size === '2' || $size === 2)
            ? 'armory.character-info.label.2v2team'
            : (($size === '3' || $size === 3)
                ? 'armory.character-info.label.3v3team'
                : 'armory.character-info.label.5v5team');
        $html .= '<blockquote style="clear:both">' . "\n"
            . '<b class="iarenateams">' . "\n" . '<h2>' . "\n"
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', $labelId))
            . "\n" . '</h2>' . "\n" . '</b>' . "\n" . '</blockquote>'
            . "\n"
            . ArmoryHtmlArenaTeamsBanner($lang, $team, $members)
            . ArmoryHtmlArenaTeamsStats($lang, $data, $members,
                ArmoryHtmlCharVal($header, 'name'));
    }
    $html .= ArmoryHtmlCharContentClose();
    return $html;
}

/** Full arena teams page as HTML, same URL/visual as the XSLT one. */
function ArmoryHtmlArenaTeamsPage($lang, $tabUrl, $header, $teams) {
    return ArmoryHtmlCharPage($lang, 'arena',
        'character-arenateams.xml',
        is_array($header) ? $header : array(),
        ArmoryHtmlArenaTeamsContent($lang, $tabUrl, $header, $teams),
        'ri-armory.xml');
}

/** Send the arena teams page as HTML and stop. */
function ArmoryHtmlShowArenaTeamsPage($tabUrl, $header, $teams,
        $cacheId = null, $cacheData = null) {
    ArmoryHtmlCharShow(
        ArmoryHtmlArenaTeamsPage(Armory::GetLocale(), $tabUrl,
            $header, $teams),
        $cacheId, $cacheData);
}
