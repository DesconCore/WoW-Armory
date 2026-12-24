<?php

/**
 * Shared HTML tabs (template-common.xsl "tabs" template).
 *
 * Renders the same top-level tabs and sub-tabs from
 * _layout/nav/tabs.xml, with the same ids, classes, hrefs, onclick
 * handlers and localized labels, for the migrated pages that used
 * the XSLT template (dungeons, factions, talent calculator).
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/page-shell.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/**
 * Tabs for one tab group. $options: tabUrlAppend and
 * subtabUrlAppend (query strings appended after "?", as in the
 * XSLT), guildName and numArenaTeams (character tab group only).
 */
function ArmoryHtmlTabs($lang, $tabGroup, $currTab, $subTab, $options = array()) {
    $lang = ArmoryHtmlValidLang($lang);
    $tabUrlAppend = isset($options['tabUrlAppend']) ? $options['tabUrlAppend'] : '';
    $subtabUrlAppend = isset($options['subtabUrlAppend'])
        ? $options['subtabUrlAppend'] : '';
    $guildName = isset($options['guildName']) ? $options['guildName'] : '';
    $numArenaTeams = isset($options['numArenaTeams'])
        ? (int)$options['numArenaTeams'] : 0;

    $doc = ArmoryHtmlLoadXml('_layout/nav/tabs.xml');
    $group = null;
    if($doc) {
        foreach($doc->getElementsByTagName('tabGroup') as $candidate) {
            if($candidate->getAttribute('id') === (string)$tabGroup) {
                $group = $candidate;
                break;
            }
        }
    }
    $tabs = array();
    if($group) {
        foreach($group->childNodes as $child) {
            if($child->nodeType === XML_ELEMENT_NODE
                && $child->nodeName === 'tab') {
                $tabs[] = $child;
            }
        }
    }

    $html = '<div class="tabs">' . "\n";
    foreach($tabs as $tab) {
        $tabId = $tab->getAttribute('id');
        if((string)$tabGroup === 'character' && $tabId === 'guild'
            && (string)$currTab === 'character') {
            $displayed = ($guildName !== '');
        }
        else {
            $displayed = true;
            foreach($tab->childNodes as $child) {
                if($child->nodeType === XML_ELEMENT_NODE
                    && $child->nodeName === 'exclude'
                    && $child->getAttribute('region') === ARMORY_HTML_REGION) {
                    $displayed = false;
                }
            }
        }
        if(!$displayed) {
            continue;
        }
        $href = $tab->getAttribute('href');
        if($tabUrlAppend !== '') {
            $href .= '?' . $tabUrlAppend;
        }
        $html .= '<div id="tab_' . ArmoryHtmlEsc($tabId) . '" class="'
            . ($tabId === (string)$currTab ? 'selected-tab' : 'tab') . '">' . "\n"
            . '<a href="' . ArmoryHtmlEsc($href) . '">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
                $tab->getAttribute('key')))
            . '</a>' . "\n"
            . '</div>' . "\n";
    }
    $html .= '<div class="clear"></div>' . "\n"
        . '</div>' . "\n";

    $subTabs = array();
    foreach($tabs as $tab) {
        if($tab->getAttribute('id') === (string)$currTab) {
            foreach($tab->childNodes as $child) {
                if($child->nodeType === XML_ELEMENT_NODE
                    && $child->nodeName === 'subTab') {
                    $subTabs[] = $child;
                }
            }
        }
    }
    if(!count($subTabs)) {
        $html .= '<div class="subTabs" style="height: 1px;">' . "\n"
            . '<div class="upperLeftCorner" style="height: 5px;"></div>' . "\n"
            . '<div class="upperRightCorner" style="height: 5px;"></div>' . "\n"
            . '</div>' . "\n";
        return $html;
    }

    $html .= '<div class="subTabs">' . "\n"
        . '<div class="upperLeftCorner"></div>' . "\n"
        . '<div class="upperRightCorner"></div>' . "\n";
    foreach($subTabs as $sub) {
        $subId = $sub->getAttribute('id');
        if($subId === 'arena' && $numArenaTeams <= 0) {
            continue;
        }
        $class = '';
        if($subId === (string)$subTab) {
            $class = 'selected-subTab'
                . ($sub->getAttribute('login') === 'true'
                    ? ' selected-subTabLocked' : '');
        }
        elseif($sub->getAttribute('login') === 'true') {
            $class = 'subTabLocked';
        }
        $href = $sub->getAttribute('href');
        if($subtabUrlAppend !== '') {
            $href .= '?' . $subtabUrlAppend;
        }
        $onclick = $sub->getAttribute('onclick');
        if($onclick !== '' && !$sub->hasAttribute('href')) {
            $href = 'javascript:;';
        }
        $html .= '<a';
        if($subId !== 'arena') {
            $html .= ' id="' . ArmoryHtmlEsc($subId) . '_subTab"';
        }
        $html .= ' href="' . ArmoryHtmlEsc($href) . '"';
        if($onclick !== '') {
            $html .= ' onclick="' . ArmoryHtmlEsc($onclick) . '"';
        }
        $html .= ' class="' . $class . '">'
            . '<span>'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
                $sub->getAttribute('key')))
            . '</span></a>' . "\n";
    }
    $html .= '</div>' . "\n";
    return $html;
}
