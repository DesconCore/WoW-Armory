<?php

/**
 * HTML battlegroups page.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/arena/battlegroups.xsl used to produce -- same
 * battlegroup list, realm selector and ladder links from the same
 * configuration/realm data battlegroups.php emitted as XML, inside
 * the same interior page shell -- but without building XML or
 * running an XSLT transform.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/page-shell.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** Extra <head> markup (battlegroups.xsl head-content template). */
function ArmoryHtmlBattlegroupsHeadContent() {
    return '<link rel="stylesheet" type="text/css" href="_css/battlegroups.css" />' . "\n"
        . '<script type="text/javascript">' . "\n"
        . '/* <![CDATA[ */' . "\n"
        . 'var canPop = true;' . "\n"
        . 'function goToArenaLadder(teamSize, bgUrl){' . "\n"
        . 'window.location = "arena-ladder.xml?ts=" + teamSize + "&" + bgUrl;' . "\n"
        . '}' . "\n"
        . 'function popSelected(div){' . "\n"
        . 'if((canPop == true) && !($.browser.msie && $.browser.version == "6.0"))' . "\n"
        . '$(div).find("a.selected").attr("style","text-decoration:none;color:#FFF!important;font-size:15px!important;font-weight:bold;");' . "\n"
        . '}' . "\n"
        . 'function hideSelected(div){' . "\n"
        . '$(div).find("a.selected").attr("style","");' . "\n"
        . '}' . "\n"
        . '$(document).ready(function(){' . "\n"
        . '$(".battlegroups .battlegroupList .battlegroup .ladderChoice a").hover(' . "\n"
        . 'function(){' . "\n"
        . 'canPop = false;' . "\n"
        . '$(this).attr("style","text-decoration:none;color:#FFF!important;font-size:15px!important;font-weight:bold;");' . "\n"
        . '},' . "\n"
        . 'function(){' . "\n"
        . 'canPop = true;' . "\n"
        . '$(this).attr("style","");' . "\n"
        . '}' . "\n"
        . ');' . "\n"
        . '});' . "\n"
        . '/* ]]>*/' . "\n"
        . '</script>' . "\n";
}

/**
 * Battlegroups body (battlegroups.xsl). $battlegroups is a list of
 * array('display' => ..., 'ladderUrl' => ..., 'realms' => names,
 * optional 'tournament' => true), as battlegroups.php built it.
 */
function ArmoryHtmlBattlegroupsContent($lang, $battlegroups) {
    $lang = ArmoryHtmlValidLang($lang);
    $teamSize = 2;

    $normal = array();
    $tournament = array();
    foreach($battlegroups as $battlegroup) {
        if(!empty($battlegroup['tournament'])) {
            $tournament[] = $battlegroup;
        }
        else {
            $normal[] = $battlegroup;
        }
    }
    // xsl:sort select="@display" on the normal list.
    usort($normal, function($a, $b) {
        return strcmp((string)$a['display'], (string)$b['display']);
    });

    $html = '<div id="dataElement">' . "\n"
        . '<div class="parchment-top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="list">' . "\n"
        . '<div class="team-side notab">' . "\n"
        . '<div class="info-pane">' . "\n"
        . '<div class="profile-wrapper">' . "\n"
        . '<blockquote>' . "\n"
        . '<b class="iarenateams">' . "\n"
        . '<h4><a href="javascript:void(0)">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'arena-ladders'))
        . '</a></h4>' . "\n"
        . '<h3>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'select-battlegroup'))
        . '</h3>' . "\n"
        . '</b>' . "\n"
        . '</blockquote>' . "\n"
        . '<div class="battlegroups">' . "\n"
        . '<div class="battlegroupList">' . "\n"
        . '<div class="selectTitle">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'select-battlegroup'))
        . '</div>' . "\n"
        . '<div class="realmSelect">' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', 'armory.select-battlegroup.label.select-realm'))
        . ' <select onchange="goToArenaLadder(\'' . $teamSize . '\',this.value);">' . "\n"
        . '<option value="-1">--</option>' . "\n";
    // Realm options across battlegroups, xsl:sort select="@name".
    $realmOptions = array();
    foreach($normal as $battlegroup) {
        foreach($battlegroup['realms'] as $realmName) {
            $realmOptions[] = array('name' => $realmName,
                'ladderUrl' => $battlegroup['ladderUrl']);
        }
    }
    usort($realmOptions, function($a, $b) {
        return strcmp((string)$a['name'], (string)$b['name']);
    });
    foreach($realmOptions as $option) {
        $html .= '<option value="' . ArmoryHtmlEsc($option['ladderUrl']) . '">'
            . ArmoryHtmlEsc($option['name']) . '</option>' . "\n";
    }
    $html .= '</select>' . "\n"
        . '</div>' . "\n"
        . '<div class="clear"></div>' . "\n";
    foreach($normal as $battlegroup) {
        if(!count($battlegroup['realms'])) {
            continue;
        }
        $ladderUrl = ArmoryHtmlEsc($battlegroup['ladderUrl']);
        $html .= '<div class="battlegroup" onmouseout="hideSelected(this)" onmouseover="popSelected(this);">' . "\n"
            . '<a href="arena-ladder.xml?ts=' . $teamSize . '&amp;' . $ladderUrl
            . '" class="title">' . ArmoryHtmlEsc($battlegroup['display']) . '</a>' . "\n"
            . '<div class="ladderChoice">' . "\n"
            . '<table>' . "\n"
            . '<tr>' . "\n";
        foreach(array(2, 3, 5) as $size) {
            $html .= '<td><a href="arena-ladder.xml?ts=' . $size . '&amp;' . $ladderUrl . '"'
                . ($teamSize === $size ? ' class="selected"' : '') . '>'
                . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', 'armory.team-info.' . $size . 'v' . $size))
                . '</a></td>' . "\n";
        }
        $html .= '</tr>' . "\n"
            . '</table>' . "\n"
            . '</div>' . "\n"
            . '</div>' . "\n";
    }
    $html .= '<div class="clear"></div>' . "\n"
        . '</div>' . "\n"
        . '<div class="battlegroupList tournamentRealms">' . "\n"
        . '<div class="selectTitle" style="padding-top: 5px">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', 'armory.arenatab.arenaTournament'))
        . '</div>' . "\n"
        . '<div class="clear"></div>' . "\n";
    foreach($tournament as $battlegroup) {
        $ladderUrl = ArmoryHtmlEsc($battlegroup['ladderUrl']);
        $html .= '<div class="battlegroup" onclick="goToArenaLadder(\'3\',\''
            . $ladderUrl . '\');">' . "\n"
            . '<a href="arena-ladder.xml?ts=' . $teamSize . '&amp;' . $ladderUrl
            . '" class="title tournamentRealm">'
            . ArmoryHtmlEsc($battlegroup['display']) . '</a>' . "\n"
            . '</div>' . "\n";
    }
    $html .= '<div class="clear"></div>' . "\n"
        . '</div>' . "\n"
        . '<div class="clear"></div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** Full battlegroups page as HTML, same URL/visual as the XML/XSLT version. */
function ArmoryHtmlBattlegroupsPage($lang) {
    $realms = array();
    if(is_array(Armory::$realmData)) {
        foreach(Armory::$realmData as $realm) {
            $realms[] = $realm['name'];
        }
    }
    $battlegroups = array(array(
        'display' => Armory::$armoryconfig['defaultBGName'],
        'ladderUrl' => sprintf('b=%s', urlencode(Armory::$armoryconfig['defaultBGName'])),
        'realms' => $realms,
    ));
    return ArmoryHtmlInteriorPage(
        $lang,
        ArmoryHtmlBattlegroupsContent($lang, $battlegroups),
        array('globalSearch' => 1, 'requestUrl' => 'battlegroups.xml',
            'relatedSrc' => 'ri-arena-ladder.xml',
            'headContent' => ArmoryHtmlBattlegroupsHeadContent()));
}

/** Send the battlegroups page as HTML and stop. */
function ArmoryHtmlShowBattlegroupsPage() {
    header('Content-Type: text/html; charset=UTF-8');
    echo ArmoryHtmlBattlegroupsPage(Armory::GetLocale());
    exit;
}
