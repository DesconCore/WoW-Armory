<?php

/**
 * HTML character reputation page.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/character/reputation.xsl used to produce -- same
 * character tabs/header, grouped/ungrouped reputation tables,
 * standing bars and localized strings, inside the same interior
 * page shell -- but without building XML or running an XSLT
 * transform. The entry page keeps its data logic and hands the
 * same flat faction list it used to emit under the "World of
 * Warcraft" header faction to the renderer below.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__
        . '/includes/html/character-header.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/**
 * Standing band for a reputation value (reputation.xsl eachFaction):
 * array(class, text id suffix, cap, adjusted value). A missing
 * reputation compares as NaN in XPath, so every band test fails
 * and the exalted band wins; that is kept.
 */
function ArmoryHtmlReputationBand($reputation) {
    $rep = is_numeric($reputation) ? (float)$reputation : null;
    if($rep !== null && $rep < -6000) {
        return array('rep0', 'hated', 36000, 42000 + $rep);
    }
    if($rep !== null && $rep < -3000) {
        return array('rep1', 'hostile', 3000, 6000 + $rep);
    }
    if($rep !== null && $rep < 0) {
        return array('rep2', 'unfriendly', 3000, 3000 + $rep);
    }
    if($rep !== null && $rep < 3000) {
        return array('rep3', 'neutral', 3000, $rep);
    }
    if($rep !== null && $rep < 9000) {
        return array('rep4', 'friendly', 6000, $rep - 3000);
    }
    if($rep !== null && $rep < 21000) {
        return array('rep5', 'honored', 12000, $rep - 9000);
    }
    if($rep !== null && $rep < 42000) {
        return array('rep6', 'revered', 21000, $rep - 21000);
    }
    return array('rep7', 'exalted', 1000,
        $rep === null ? null : $rep - 42000);
}

/** XPath number-to-string (integers without a decimal point). */
function ArmoryHtmlReputationNum($value) {
    if($value === null) {
        return 'NaN';
    }
    if($value == floor($value) && abs($value) < 1e15) {
        return (string)(int)$value;
    }
    return rtrim(rtrim(sprintf('%.10F', $value), '0'), '.');
}

/** One faction row (reputation.xsl eachFaction). */
function ArmoryHtmlReputationRow($lang, $faction, $genderId,
        $header = '') {
    $name = ArmoryHtmlCharVal($faction, 'name');
    $html = '<td class="faction-name">' . "\n"
        . '<span style="display:none">' . ArmoryHtmlEsc($name)
        . '</span>' . "\n";
    $url = ArmoryHtmlStr($lang, 'factions',
        'armory.character-reputation.url.'
        . ArmoryHtmlCharVal($faction, 'key'));
    if($header !== '') {
        $html .= '<span>' . "\n"
            . '<a href="javascript:void(0)" class="tier_2_title" '
            . 'onclick="$(this).parents(\'.tier_2_a\')'
            . '.toggleClass(\'repCollapse\')" '
            . 'onmouseover="$(this).parents(\'.tier_2_a\')'
            . '.addClass(\'repSelect2\')" '
            . 'onmouseout="$(this).parents(\'.tier_2_a\')'
            . '.removeClass(\'repSelect2\')">' . "\n"
            . ArmoryHtmlEsc($name) . "\n" . '</a>' . "\n"
            . '</span>' . "\n";
    }
    elseif($url !== '') {
        $html .= '<span>' . "\n"
            . '<a class="staticTip" target="_blank" href="'
            . ArmoryHtmlEsc($url) . '" onmouseover="setTipText(\''
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'factions',
                'factions.learnmore'))
            . '\')">' . "\n"
            . ArmoryHtmlEsc($name) . "\n" . '</a>' . "\n"
            . '</span>' . "\n";
    }
    else {
        $html .= '<span>' . ArmoryHtmlEsc($name) . '</span>' . "\n";
    }
    $html .= '</td>' . "\n";
    if(isset($faction['reputation'])
        && $faction['reputation'] !== false
        && $faction['reputation'] !== null) {
        list($class, $textId, $cap, $adjusted)
            = ArmoryHtmlReputationBand($faction['reputation']);
        $bar = $adjusted === null ? 'NaN'
            : ArmoryHtmlReputationNum($adjusted * 100 / $cap);
        $html .= '<td class="' . $class . ' repBar">' . "\n"
            . '<span style="display:none">'
            . ArmoryHtmlEsc($faction['reputation']) . '</span>' . "\n"
            . '<div class="faction-bar">' . "\n"
            . '<a class="rep-data">'
            . ArmoryHtmlReputationNum($adjusted) . '/' . $cap . '</a>'
            . "\n"
            . '<div class="bar-color" style="width: ' . $bar . '%">'
            . '</div>' . "\n"
            . '</div>' . "\n" . '</td>' . "\n"
            . '<td class="faction-level">' . "\n" . '<div>' . "\n"
            . '<span>'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'itemTooltip',
                'armory.item-tooltip.' . $textId . '.' . $genderId))
            . '</span>' . "\n" . '</div>' . "\n" . '</td>' . "\n";
    }
    return $html;
}

/** Reputation body (reputation.xsl characterInfo). */
function ArmoryHtmlReputationContent($lang, $tabUrl, $header,
        $factions) {
    $lang = ArmoryHtmlValidLang($lang);
    $html = '<link rel="stylesheet" href="_css/character/reputation.css" '
        . 'type="text/css" />' . "\n";
    if(!is_array($header)) {
        return $html . ArmoryHtmlCharErrorContent($lang, 'noCharacter');
    }
    $factions = ArmoryHtmlCharList($factions);
    $genderId = ArmoryHtmlCharVal($header, 'genderId');
    $html .= ArmoryHtmlCharContentOpen($lang, 'reputation',
            $tabUrl, $header)
        . '<script type="text/javascript">' . "\n"
        . '$(document).ready(function(){' . "\n"
        . '$(\'#repTableUngrouped\').tablesorter({sortList: [[0,0]]});'
        . "\n" . '});' . "\n" . '</script>' . "\n"
        . ArmoryHtmlCharHeader($lang, $header);
    if(count($factions)) {
        // Grouped view: the single header faction the entry page
        // built, with every faction as a direct child row.
        $html .= '<div class="reputation-cont">' . "\n"
            . '<div class="groupSwitches">' . "\n"
            . '<a class="selectedGroup" href="javascript:void(0)" '
            . 'onclick="$(\'#reputation-grouped\').css(\'display\','
            . '\'block\');$(\'#reputation-ungrouped\').css(\'display\','
            . '\'none\');$(this).parent().children()'
            . '.removeClass(\'selectedGroup\');'
            . '$(this).addClass(\'selectedGroup\')">' . "\n"
            . '<span>'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'factions',
                'armory.character-reputation.group.grouped'))
            . '</span>' . "\n" . '</a>' . "\n"
            . '<a href="javascript:void(0)" '
            . 'onclick="$(\'#reputation-grouped\').css(\'display\','
            . '\'none\');$(\'#reputation-ungrouped\').css(\'display\','
            . '\'block\');$(this).parent().children()'
            . '.removeClass(\'selectedGroup\');'
            . '$(this).addClass(\'selectedGroup\')">' . "\n"
            . '<span>'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'factions',
                'armory.character-reputation.group.ungrouped'))
            . '</span>' . "\n" . '</a>' . "\n" . '</div>' . "\n"
            . '<div id="reputation-grouped">' . "\n"
            . '<div class="tier_1">' . "\n"
            . '<div class="tier_1_a">' . "\n"
            . '<div class="tier_1_b">' . "\n"
            . '<div class="tier_1_c">' . "\n"
            . '<div class="tier_1_d">' . "\n"
            . '<a href="javascript:void(0)" class="tier_1_title" '
            . 'onclick="$(this).parents(\'.tier_1\')'
            . '.toggleClass(\'repCollapse\')" '
            . 'onmouseover="$(this).parents(\'.tier_1_a\')'
            . '.addClass(\'repSelect1\')" '
            . 'onmouseout="$(this).parents(\'.tier_1_a\')'
            . '.removeClass(\'repSelect1\')">' . "\n"
            . 'World of Warcraft' . "\n" . '</a>' . "\n"
            . '<div class="tier_2">' . "\n"
            . '<div class="tier_2_a">' . "\n"
            . '<div class="tier_2_b">' . "\n"
            . '<table class="rep-table" cellpadding="0" '
            . 'cellspacing="0" border="0">' . "\n" . '<tbody>' . "\n";
        foreach($factions as $faction) {
            if(isset($faction['header'])) {
                continue;
            }
            $html .= '<tr>' . "\n"
                . ArmoryHtmlReputationRow($lang, $faction, $genderId)
                . '</tr>' . "\n";
        }
        $html .= '</tbody>' . "\n" . '</table>' . "\n"
            . '</div>' . "\n" . '</div>' . "\n"
            . '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n"
            . '</div>' . "\n" . '</div>' . "\n"
            . '<div class="tier_1_shadow_end"><!-- --></div>' . "\n"
            . '</div>' . "\n" . '</div>' . "\n";

        // Ungrouped view: every faction with a reputation, by name.
        $ungrouped = array();
        foreach($factions as $faction) {
            if(isset($faction['reputation'])) {
                $ungrouped[] = $faction;
            }
        }
        usort($ungrouped, function($a, $b) {
            return strcmp(ArmoryHtmlCharVal($a, 'name'),
                ArmoryHtmlCharVal($b, 'name'));
        });
        $html .= '<div id="reputation-ungrouped" style="display:none">'
            . "\n"
            . '<div class="tier_1_a">' . "\n"
            . '<div class="tier_1_b">' . "\n"
            . '<div class="tier_1_c">' . "\n"
            . '<div class="tier_1_d">' . "\n"
            . '<div class="tier_2_a">' . "\n"
            . '<div class="tier_2_b">' . "\n"
            . '<table id="repTableUngrouped" class="rep-table" '
            . 'cellpadding="0" cellspacing="0" border="0">' . "\n"
            . '<thead>' . "\n" . '<tr>' . "\n"
            . '<th>' . "\n"
            . '<a class="selectedSorting" '
            . 'onclick="$(this).parent().parent().children().children()'
            . '.removeClass(\'selectedSorting\');'
            . '$(this).addClass(\'selectedSorting\')">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'factions',
                'armory.character-reputation.sort.faction'))
            . '</a>' . "\n" . '</th>' . "\n"
            . '<th>' . "\n"
            . '<a onclick="$(this).parent().parent().children()'
            . '.children().removeClass(\'selectedSorting\');'
            . '$(this).addClass(\'selectedSorting\')">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'factions',
                'armory.character-reputation.sort.reputation'))
            . '</a>' . "\n" . '</th>' . "\n"
            . '<th></th>' . "\n" . '</tr>' . "\n" . '</thead>' . "\n"
            . '<tbody>' . "\n";
        foreach($ungrouped as $faction) {
            $html .= '<tr>' . "\n"
                . ArmoryHtmlReputationRow($lang, $faction, $genderId)
                . '</tr>' . "\n";
        }
        $html .= '</tbody>' . "\n" . '</table>' . "\n"
            . '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n"
            . '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n"
            . '</div>' . "\n" . '</div>' . "\n"
            . '<div class="clear"><!-- --></div>' . "\n"
            . '<br />' . "\n";
    }
    else {
        $html .= '<div class="reputationNote">' . "\n"
            . '<h1>'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'factions',
                'armory.character-reputation.noreputation'))
            . '</h1>' . "\n" . '</div>' . "\n";
    }
    $html .= ArmoryHtmlCharContentClose();
    return $html;
}

/** Full reputation page as HTML, same URL/visual as the XSLT one. */
function ArmoryHtmlReputationPage($lang, $tabUrl, $header, $factions) {
    return ArmoryHtmlCharPage($lang, 'reputation',
        'character-reputation.xml',
        is_array($header) ? $header : array(),
        ArmoryHtmlReputationContent($lang, $tabUrl, $header, $factions),
        is_array($header)
            ? 'ri-character-reputation.xml' : 'ri-armory.xml');
}

/** Send the reputation page as HTML and stop. */
function ArmoryHtmlShowReputationPage($tabUrl, $header, $factions,
        $cacheId = null, $cacheData = null) {
    ArmoryHtmlCharShow(
        ArmoryHtmlReputationPage(Armory::GetLocale(), $tabUrl,
            $header, $factions),
        $cacheId, $cacheData);
}
