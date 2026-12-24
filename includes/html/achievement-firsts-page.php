<?php

/**
 * HTML achievement firsts page.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/serverfirsts.xsl used to produce -- same realm
 * navigation (including the logged-in "My Realms" list the XSLT
 * pulled from character-select.xml?sel=2, here from the same
 * Utils::GetAllCharacters() data), achievement entries from
 * Utils::GetRealmFirsts() grouped by guild the same way
 * achievement-firsts.php grouped them into XML, same links and
 * localized strings, inside the same interior page shell -- but
 * without building XML or running an XSLT transform. The page
 * cache keeps working the same way, now caching HTML.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/page-shell.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** Region display name (strings.xml region section, name attribute). */
function ArmoryHtmlFirstsRegionName($lang) {
    $node = ArmoryHtmlStrNode($lang, 'region', ARMORY_HTML_REGION);
    return $node ? $node->getAttribute('name') : '';
}

/**
 * Normalize one achievement's characters the way the old entry
 * script emitted them: either a plain character list (key 0) or
 * guild groups keyed by guild id ('' for guildless holders).
 * Returns array($characters, $guilds); one of them is empty.
 */
function ArmoryHtmlFirstsGroups($achievement) {
    $characters = array();
    $guilds = array();
    $value = isset($achievement['characters'])
        ? $achievement['characters'] : array();
    if(!is_array($value)) {
        return array($characters, $guilds);
    }
    if(isset($value[0])) {
        $characters = is_array($value[0]) ? $value[0] : array();
        return array($characters, $guilds);
    }
    foreach($value as $members) {
        if(!is_array($members) || !count($members)) {
            continue;
        }
        $first = $members[0];
        $guilds[] = array(
            'count' => count($members),
            'guildUrl' => isset($first['guildUrl']) ? $first['guildUrl'] : '',
            'name' => isset($first['guild']) ? $first['guild'] : '',
            'realm' => isset($first['realm']) ? $first['realm'] : '',
            'members' => $members,
        );
    }
    return array($characters, $guilds);
}

/** Brief "By <Guild>(n), Name, ..." line (serverfirsts.xsl). */
function ArmoryHtmlFirstsBrief($lang, $achievement, $characters, $guilds,
    $hasRealm) {
    $by = ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'achievements', 'achv.by'));
    $and = ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'achievements', 'achv.and'));
    $solo = ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'achievements', 'achv.solo'));
    $on = ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'achievements', 'achv.on'));

    $guildHtml = '';
    $guildCount = count($guilds);
    foreach($guilds as $index => $guild) {
        $position = $index + 1;
        if($position === $guildCount && $guildCount > 1) {
            $guildHtml .= ' ' . $and . ' ';
        }
        if($guild['name'] !== '') {
            $guildHtml .= '<a class="gld" href="guild-info.xml?'
                . ArmoryHtmlEsc($guild['guildUrl']) . '">&lt;'
                . ArmoryHtmlEsc($guild['name']) . '&gt;</a>('
                . (int)$guild['count'] . ')';
        }
        else {
            $guildHtml .= (int)$guild['count'] . '&nbsp;<strong>'
                . $solo . '</strong> ';
        }
        if($position !== $guildCount) {
            $guildHtml .= ', ';
        }
    }
    $charHtml = '';
    $charCount = count($characters);
    foreach($characters as $index => $character) {
        $charHtml .= '<a href="character-sheet.xml?'
            . ArmoryHtmlEsc(isset($character['url']) ? $character['url'] : '')
            . '">' . ArmoryHtmlEsc(isset($character['name'])
                ? $character['name'] : '') . '</a>';
        if($index + 1 !== $charCount) {
            $charHtml .= ', ';
        }
    }
    $realm = isset($achievement['realm']) ? $achievement['realm'] : '';
    if($lang === 'ko_kr') {
        $html = '';
        if(!$hasRealm) {
            $html .= ' ' . ArmoryHtmlEsc($realm) . ' ' . $on . ' ';
        }
        return $html . $guildHtml . $charHtml . $by;
    }
    $html = $by . $guildHtml . $charHtml;
    if(!$hasRealm) {
        $html .= ' ' . $on . ' ' . ArmoryHtmlEsc($realm) . ' ';
    }
    return $html;
}

/** Expanded character list (serverfirsts.xsl allchars block). */
function ArmoryHtmlFirstsAllChars($lang, $characters, $guilds) {
    // The XSLT added "single" unless the achievement had a g
    // attribute, which the entry script never emitted.
    $html = '<div class="allchars single">' . "\n";
    $named = array();
    $soloGroups = array();
    foreach($guilds as $guild) {
        if($guild['name'] !== '') {
            $named[] = $guild;
        }
        else {
            $soloGroups[] = $guild;
        }
    }
    foreach($named as $index => $guild) {
        $html .= '<div class="frst_guilds"';
        if(count($guilds) < 2) {
            $html .= ' style="width:auto"';
        }
        elseif(($index + 1) % 2 === 1) {
            $html .= ' style="clear:left"';
        }
        $html .= '>' . "\n"
            . '<div><a class="gld" href="guild-info.xml?'
            . ArmoryHtmlEsc($guild['guildUrl']) . '">&lt;'
            . ArmoryHtmlEsc($guild['name']) . '&gt;</a></div>' . "\n";
        $members = $guild['members'];
        foreach($members as $memberIndex => $member) {
            $race = ArmoryHtmlStr($lang, 'races',
                'armory.races.race.'
                . (isset($member['raceId']) ? $member['raceId'] : ''));
            $class = ArmoryHtmlStr($lang, 'classes',
                'armory.classes.class.'
                . (isset($member['classId']) ? $member['classId'] : ''));
            $tip = '<img src="images/icons/race/'
                . (isset($member['raceId']) ? $member['raceId'] : '') . '-'
                . (isset($member['genderId']) ? $member['genderId'] : '')
                . '.gif" align="absmiddle" />  ' . $race . '<br/> '
                . '<img src="../images/icons/class/'
                . (isset($member['classId']) ? $member['classId'] : '')
                . '.gif" align="absmiddle"/>  ' . $class;
            $html .= '<a class="chr staticTip" href="character-sheet.xml?'
                . ArmoryHtmlEsc(isset($member['url']) ? $member['url'] : '')
                . '" onmouseover="setTipText(\''
                . ArmoryHtmlEsc($tip) . '\')">'
                . ArmoryHtmlEsc(isset($member['name']) ? $member['name'] : '')
                . '</a>';
            if($memberIndex + 1 !== count($members)) {
                $html .= ', ';
            }
            $html .= "\n";
        }
        $html .= '</div>' . "\n";
    }
    foreach($soloGroups as $guild) {
        $html .= '<div class="frst_guilds">' . "\n"
            . '<div class="gld">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'achievements', 'achv.solo'))
            . '</div>' . "\n";
        $members = $guild['members'];
        foreach($members as $memberIndex => $member) {
            $tip = '<img src="images/icons/race/'
                . (isset($member['raceId']) ? $member['raceId'] : '') . '-'
                . (isset($member['genderId']) ? $member['genderId'] : '')
                . '.gif" align="absmiddle" />'
                . '<img src="images/icons/class/'
                . (isset($member['classId']) ? $member['classId'] : '')
                . '.gif" align="absmiddle"/>';
            $html .= '<a class="chr staticTip" href="character-sheet.xml?'
                . ArmoryHtmlEsc(isset($member['url']) ? $member['url'] : '')
                . '" onmouseover="setTipText(\''
                . ArmoryHtmlEsc($tip) . '\')">'
                . ArmoryHtmlEsc(isset($member['name']) ? $member['name'] : '')
                . '</a>';
            if($memberIndex + 1 !== count($members)) {
                $html .= ', ';
            }
            $html .= "\n";
        }
        $html .= '</div>' . "\n";
    }
    foreach($characters as $index => $character) {
        if(isset($character['guild']) && $character['guild'] !== '') {
            $html .= '<a class="gld" href="guild-info.xml?'
                . ArmoryHtmlEsc(isset($character['guildUrl'])
                    ? $character['guildUrl'] : '')
                . '">&lt;' . ArmoryHtmlEsc($character['guild'])
                . '&gt;</a>&nbsp;';
        }
        $html .= '<a href="character-sheet.xml?'
            . ArmoryHtmlEsc(isset($character['url']) ? $character['url'] : '')
            . '"> '
            . ArmoryHtmlEsc(isset($character['name']) ? $character['name'] : '')
            . '</a><img src="images/icons/race/'
            . ArmoryHtmlEsc(isset($character['raceId'])
                ? $character['raceId'] : '')
            . '-' . ArmoryHtmlEsc(isset($character['genderId'])
                ? $character['genderId'] : '')
            . '.gif"/><img src="images/icons/class/'
            . ArmoryHtmlEsc(isset($character['classId'])
                ? $character['classId'] : '')
            . '.gif" align="absmiddle"/>';
        if($index + 1 !== count($characters)) {
            $html .= ', ';
        }
        $html .= "\n";
    }
    $html .= '</div>' . "\n";
    return $html;
}

/** One achievement entry (serverfirsts.xsl achievement template). */
function ArmoryHtmlFirstsAchievement($lang, $achievement, $hasRealm) {
    list($characters, $guilds) = ArmoryHtmlFirstsGroups($achievement);
    $firstRealm = '';
    if(count($guilds)) {
        $firstRealm = $guilds[0]['realm'];
    }
    elseif(count($characters) && isset($characters[0]['realm'])) {
        $firstRealm = $characters[0]['realm'];
    }
    $realmUrl = '';
    if(count($characters) && isset($characters[0]['realmUrl'])) {
        $realmUrl = $characters[0]['realmUrl'];
    }

    $html = '<div class="firsts_achievement firsts_closed"'
        . ' onclick="toggle_first(this)">' . "\n"
        . '<div class="expand_btn"><!-- --></div>' . "\n"
        . '<div class="firsts_icon" style="background-image:url(&quot;'
        . 'wow-icons/_images/51x51/'
        . ArmoryHtmlEsc(isset($achievement['icon'])
            ? $achievement['icon'] : '')
        . '.jpg&quot;)"><img class="p"'
        . ' src="images/achievements/fst_iconframe.png"/></div>' . "\n"
        . '<h3>'
        . ArmoryHtmlEsc(isset($achievement['title'])
            ? $achievement['title'] : '')
        . '</h3>' . "\n"
        . '<div class="firsts_tshadow">' . "\n"
        . '<div class="firsts_desc"> '
        . ArmoryHtmlEsc(isset($achievement['desc'])
            ? $achievement['desc'] : '')
        . '</div>' . "\n"
        . '<div class="briefchars">'
        . ArmoryHtmlFirstsBrief($lang, $achievement, $characters, $guilds,
            $hasRealm)
        . '</div>' . "\n"
        . ArmoryHtmlFirstsAllChars($lang, $characters, $guilds)
        . '<div class="firsts_timedate">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'achievements', 'achv.earned'))
        . ' '
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'achievements', 'achv.on'))
        . ' ';
    if(!$hasRealm) {
        $html .= '[<a href="achievement-firsts.xml?r='
            . ArmoryHtmlEsc($realmUrl) . '">'
            . ArmoryHtmlEsc($firstRealm) . '</a>] ';
    }
    $html .= '<b class="timestamp-firsts">'
        . ArmoryHtmlEsc(isset($achievement['dateCompleted'])
            ? $achievement['dateCompleted'] : '')
        . '</b></div>' . "\n"
        . '<br clear="all"/>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/**
 * Achievement firsts body (serverfirsts.xsl realmInfo template).
 * $realmName is null for the unknown-realm error rendering;
 * $achievements is the GetRealmFirsts() list; $myRealms lists the
 * logged-in account's realms, empty when logged out.
 */
function ArmoryHtmlFirstsContent($lang, $realmName, $achievements,
    $myRealms) {
    $lang = ArmoryHtmlValidLang($lang);
    $regionName = ArmoryHtmlFirstsRegionName($lang);
    $hasRealm = ($realmName !== null && $realmName !== '');
    $viewing = $hasRealm ? $realmName : $regionName;

    $html = '<div id="dataElement">' . "\n"
        . '<div class="parchment-top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="server-firsts list">' . "\n"
        . '<div class="info-header hdr_achvfirsts">' . "\n"
        . '<h1>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'achievements',
            'achievementfirsts'))
        . '</h1>' . "\n"
        . '<h2>';
    if($hasRealm) {
        $html .= '<a href="achievement-firsts.xml">'
            . ArmoryHtmlEsc($regionName) . '</a> » '
            . ArmoryHtmlEsc($realmName);
    }
    else {
        $html .= ArmoryHtmlEsc($regionName);
    }
    $html .= '</h2>' . "\n"
        . '</div>' . "\n"
        . '<div class="achieve-firsts">' . "\n"
        . '<div class="firsts_top">' . "\n"
        . '<div class="closed" id="realmnav">' . "\n"
        . '<div class="f_nav_top">' . "\n"
        . '<div class="f_nav_title">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'achievements',
            'serverfirsts.realmnav.viewing'))
        . ':</div>' . "\n"
        . '<a href="javascript:;" onclick="rlmnv = '
        . 'document.getElementById(\'realmnav\'); '
        . 'rlmnv.className=(rlmnv.className==\'closed\')?\'\':\'closed\'">'
        . "\n"
        . '<div class="arrow"><!-- --></div>' . "\n"
        . ArmoryHtmlEsc($viewing) . "\n"
        . '</a>' . "\n"
        . '</div>' . "\n"
        . '<div class="f_nav_bgrpt">' . "\n"
        . '<div class="f_nav_bgtop">' . "\n"
        . '<div class="f_nav_bgbtm">' . "\n";
    if(is_array($myRealms) && count($myRealms)) {
        $html .= '<div class="f_nav_stitle">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'achievements',
                'serverfirsts.realmnav.myrealms'))
            . ':</div>' . "\n";
        foreach($myRealms as $myRealm) {
            $html .= '<a href="achievement-firsts.xml?r='
                . ArmoryHtmlEsc($myRealm) . '">'
                . ArmoryHtmlEsc($myRealm) . '</a>' . "\n";
        }
    }
    $html .= '<div class="f_nav_stitle">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'achievements',
            'serverfirsts.realmnav.otherrealms'))
        . ':</div>' . "\n"
        . '<form onsubmit="frst_valid(this,r); return false; ">' . "\n"
        . '<input name="r" id="r" type="text"/>' . "\n"
        . '<input class="frst_realm_submit" type="submit" value="'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.search'))
        . '"/>' . "\n"
        . '</form>' . "\n"
        . '<div id="rsearch_results" style="display:none">' . "\n"
        . '<div class="rsearch_top">' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<br clear="all" />' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="firsts_btm">' . "\n"
        . '<div class="firsts_l"><div class="firsts_r">' . "\n";
    if($hasRealm) {
        if(is_array($achievements)) {
            foreach($achievements as $achievement) {
                $html .= ArmoryHtmlFirstsAchievement($lang, $achievement,
                    true);
            }
        }
        if(!is_array($achievements) || !count($achievements)) {
            $html .= '<div style="text-align:center; padding:40px 0;'
                . ' font-size:16px;">'
                . 'No achievements have been earned on this realm yet.'
                . '</div>' . "\n";
        }
    }
    else {
        $html .= '<div style="text-align:center; padding:70px 0;'
            . ' background:url(images/tip-bg1.gif); font-size:21px;'
            . ' vertical-align:middle;">' . "\n"
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'achievements', 'error'))
            . "\n"
            . '<div class="error">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'achievements',
                'error.unknown'))
            . '</div>' . "\n"
            . '</div>' . "\n";
    }
    $html .= '</div></div>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . 'L10n.formatTimestamps("b.timestamp-firsts", '
        . ArmoryHtmlStr($lang, 'achievements', 'date.format')
        . ');' . "\n"
        . '</script>' . "\n"
        . '</div></div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** Full achievement firsts page as HTML, same URL/visual as before. */
function ArmoryHtmlFirstsPage($lang, $realmName, $achievements, $myRealms) {
    return ArmoryHtmlInteriorPage(
        $lang,
        ArmoryHtmlFirstsContent($lang, $realmName, $achievements, $myRealms),
        array('globalSearch' => 1, 'requestUrl' => 'achievement-firsts.xml',
            'relatedSrc' => 'ri-armory.xml',
            'headContent' => '<link href="_css/character/achievements.css"'
                . ' rel="stylesheet" type="text/css" />' . "\n"));
}

/** Distinct realms of the logged-in account, in character order. */
function ArmoryHtmlFirstsMyRealms() {
    global $utils;
    if(!isset($_SESSION['username']) || $_SESSION['username'] === '') {
        return array();
    }
    // GetAllCharacters() instantiates Achievements; load it the
    // same way the page shell does for the user menu.
    if(!class_exists('Achievements', false)) {
        include_once(__ARMORYDIRECTORY__
            . '/includes/classes/class.achievements.php');
    }
    $characters = $utils->GetAllCharacters();
    $realms = array();
    if(is_array($characters)) {
        foreach($characters as $character) {
            if(isset($character['realm'])
                && !in_array($character['realm'], $realms, true)) {
                $realms[] = $character['realm'];
            }
        }
    }
    return $realms;
}

/**
 * Send the achievement firsts page as HTML and stop, with the
 * same cache and realm handling achievement-firsts.php had.
 */
function ArmoryHtmlShowFirstsPage() {
    global $utils;
    $useCache = (Armory::$armoryconfig['useCache'] == true
        && !isset($_GET['skipCache']));
    $cache_id = null;
    if($useCache) {
        $cache_id = $utils->GenerateCacheId('achievement-firsts',
            Armory::$currentRealmInfo['name']);
        if($cache_data = $utils->GetCache($cache_id)) {
            echo $cache_data;
            echo sprintf('<!-- Restored from cache; id: %s -->', $cache_id);
            exit;
        }
    }
    $realmName = (isset($_GET['r']))
        ? urldecode($_GET['r']) : Armory::$currentRealmInfo['name'];
    $isRealm = $utils->IsRealm($realmName);
    $achievements = null;
    if($isRealm) {
        $achievements = $utils->GetRealmFirsts();
    }
    else {
        $realmName = null;
    }
    $html = ArmoryHtmlFirstsPage(Armory::GetLocale(), $realmName,
        $achievements, ArmoryHtmlFirstsMyRealms());
    header('Content-Type: text/html; charset=UTF-8');
    echo $html;
    if($useCache) {
        $cache_data = $utils->GenerateCacheData(0, 0, 'achievement-firsts');
        $utils->WriteCache($cache_id, $cache_data, $html);
    }
    exit;
}
