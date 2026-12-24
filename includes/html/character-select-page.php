<?php

/**
 * HTML character selection page.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/character-select.xsl used to produce -- same
 * primary/secondary character area, account tab and character
 * table from the same Utils::GetAllCharacters() data
 * character-select.php emitted as XML, inside the same interior
 * page shell -- but without building XML or running an XSLT
 * transform.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/page-shell.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** JS string literal for tooltip text. */
function ArmoryHtmlJsStr($text) {
    return json_encode((string)$text,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/** One unselected character table row (character-select.xsl printRow). */
function ArmoryHtmlCharacterSelectRow($lang, $character) {
    if(isset($character['selected'])) {
        return '';
    }
    $classTxt = ArmoryHtmlStr($lang, 'classes',
        'armory.classes.class.' . $character['classId'] . '.' . $character['genderId']);
    $raceTxt = ArmoryHtmlStr($lang, 'races',
        'armory.races.race.' . $character['raceId'] . '.' . $character['genderId']);
    $factionTxt = ArmoryHtmlStr($lang, 'unsorted',
        'armory.labels.faction.' . $character['factionId']);
    $guild = isset($character['guild']) ? $character['guild'] : '';

    return '<tr>' . "\n"
        . '<td style="text-align:left; padding-left: 3px;">' . "\n"
        . '<span style="display: none;">' . ArmoryHtmlEsc($character['name']) . '</span>' . "\n"
        . '<a href="javascript:void(0)" class="charListIcons add_on staticTip" onmouseover="setTipText('
        . ArmoryHtmlEsc(ArmoryHtmlJsStr(ArmoryHtmlStr($lang, 'character-select', 'makePrimary')))
        . ');"></a>' . "\n"
        . '<a href="character-sheet.xml?' . ArmoryHtmlEsc($character['url']) . '">'
        . ArmoryHtmlEsc($character['name']) . '</a>' . "\n"
        . '<input type="hidden" class="menu-char-name" value="'
        . ArmoryHtmlEsc($character['name']) . '" />' . "\n"
        . '<input type="hidden" class="menu-char-realm" value="'
        . ArmoryHtmlEsc($character['realm']) . '" />' . "\n"
        . '</td>' . "\n"
        . '<td style="text-align:right; padding-right:3px; font-weight: bold; width: 50px;">' . "\n"
        . '<span style="display: none;">' . ArmoryHtmlEsc($character['achPoints']) . '</span>' . "\n"
        . '<span class="achievPtsSpan">' . ArmoryHtmlEsc($character['achPoints']) . '</span>' . "\n"
        . '</td>' . "\n"
        . '<td class="rightNum"><strong>' . ArmoryHtmlEsc($character['level']) . '</strong></td>' . "\n"
        . '<td style="text-align:right; padding-right:3px;">' . "\n"
        . '<span style="display: none;">' . ArmoryHtmlEsc($raceTxt) . '</span>' . "\n"
        . '<img class="staticTip" onmouseover="setTipText('
        . ArmoryHtmlEsc(ArmoryHtmlJsStr($raceTxt))
        . ');" src="images/icons/race/' . ArmoryHtmlEsc($character['raceId'])
        . '-' . ArmoryHtmlEsc($character['genderId']) . '.gif" />' . "\n"
        . '</td>' . "\n"
        . '<td style="text-align:left; padding-left:3px;">' . "\n"
        . '<span style="display: none;">' . ArmoryHtmlEsc($classTxt) . '</span>' . "\n"
        . '<img class="staticTip" onmouseover="setTipText('
        . ArmoryHtmlEsc(ArmoryHtmlJsStr($classTxt))
        . ');" src="images/icons/class/' . ArmoryHtmlEsc($character['classId']) . '.gif" />' . "\n"
        . '</td>' . "\n"
        . '<td style="text-align:center;">' . "\n"
        . '<img class="staticTip" onmouseover="setTipText('
        . ArmoryHtmlEsc(ArmoryHtmlJsStr($factionTxt))
        . ');" src="images/icons/faction/icon-' . ArmoryHtmlEsc($character['factionId']) . '.gif" />' . "\n"
        . '</td>' . "\n"
        . '<td><a href="guild-info.xml?gn=' . ArmoryHtmlEsc(urlencode($guild))
        . '&amp;r=' . ArmoryHtmlEsc($character['realm']) . '">'
        . ArmoryHtmlEsc($guild) . '</a></td>' . "\n"
        . '<td style="text-align:left; padding-left:3px;">'
        . ArmoryHtmlEsc($character['realm']) . '</td>' . "\n"
        . '<td class="relevance">' . "\n"
        . '<span style="display: none;">' . ArmoryHtmlEsc($character['relevance']) . '%</span>' . "\n"
        . '<q class="staticTip" onmouseover="setTipText('
        . ArmoryHtmlEsc(ArmoryHtmlJsStr($character['relevance'] . '%')) . ');">'
        . '<del class="rel-container"><a><em style="width:'
        . ArmoryHtmlEsc($character['relevance']) . '%"></em></a></del></q>' . "\n"
        . '</td>' . "\n"
        . '</tr>' . "\n";
}

/** Character table column headers (character-select.xsl printColumnHeaders). */
function ArmoryHtmlCharacterSelectHeaders($lang) {
    $achievements = ArmoryHtmlStr($lang, 'login', 'armory.login.achievements');
    $period = ArmoryHtmlStr($lang, 'unsorted', 'armory.labels.period');
    $header = function($section, $id, $style = '') use ($lang) {
        return '<th' . ($style !== '' ? ' style="' . $style . '"' : '')
            . '><a>' . ArmoryHtmlEsc(ArmoryHtmlStr($lang, $section, $id))
            . "<span class='sortArw'> </span></a></th>" . "\n";
    };

    return '<thead>' . "\n"
        . '<tr class="masthead">' . "\n"
        . $header('character', 'character-name', 'text-align:left;')
        . '<th class="numericSort"><a class="staticTip" onmouseover="setTipText('
        . ArmoryHtmlEsc(ArmoryHtmlJsStr($achievements)) . ');">'
        . ArmoryHtmlEsc(mb_substr($achievements, 0, 4, 'UTF-8'))
        . ArmoryHtmlEsc($period . $period . $period)
        . "<span class='sortArw'> </span></a></th>" . "\n"
        . $header('character', 'character-level')
        . $header('general', 'race')
        . $header('general', 'class')
        . $header('semicommon', 'faction')
        . $header('guild', 'guild', 'text-align:left')
        . $header('semicommon', 'realm', 'text-align:left;')
        . '<th class="headerSortUp"><a>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'search.relevance'))
        . "<span class='sortArw'> </span></a></th>" . "\n"
        . '</tr>' . "\n"
        . '</thead>' . "\n";
}

/** Primary/secondary character area (character-select.xsl topCharList). */
function ArmoryHtmlCharacterSelectTop($lang, $characters, $selectedCount) {
    $primary = null;
    foreach($characters as $character) {
        if(isset($character['selected']) && $character['selected'] == 1) {
            $primary = $character;
            break;
        }
    }

    $html = '<div class="topcharlist">' . "\n"
        . '<h5>' . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'character-select', 'selectedCharacters')) . '</h5>' . "\n"
        . '<div class="select-charwrap">' . "\n";
    if(!$primary) {
        $html .= '<div class="select-char1"><div><h6>'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'character-select', 'noCharsAvailable'))
            . '</h6></div></div>' . "\n";
    }
    else {
        $level = (int)$primary['level'];
        if($level === 80) {
            $portraitDir = 'wow-80';
        }
        elseif($level >= 70) {
            $portraitDir = 'wow-70';
        }
        elseif($level >= 60) {
            $portraitDir = 'wow';
        }
        else {
            $portraitDir = 'wow-default';
        }
        $html .= '<div class="select-char1">' . "\n"
            . '<div>' . "\n"
            . '<img class="primchar-avatar" src="images/portraits/' . $portraitDir . '/'
            . ArmoryHtmlEsc($primary['genderId']) . '-' . ArmoryHtmlEsc($primary['raceId'])
            . '-' . ArmoryHtmlEsc($primary['classId']) . '.gif" />' . "\n"
            . '<h6><a id="' . ArmoryHtmlEsc($primary['url'])
            . '" class="selChar selPrimaryChar" href="character-sheet.xml?'
            . ArmoryHtmlEsc($primary['url']) . '">'
            . ArmoryHtmlEsc($primary['name']) . '</a></h6>' . "\n"
            . '<span>Level ' . ArmoryHtmlEsc($primary['level']) . '&#160;'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'races',
                'armory.races.race.' . $primary['raceId'] . '.' . $primary['genderId']))
            . '&#160;'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'classes',
                'armory.classes.class.' . $primary['classId']))
            . '</span>' . "\n"
            . '<span class="char-realm">' . ArmoryHtmlEsc($primary['realm']) . '</span>' . "\n"
            . '<q></q>' . "\n"
            . '</div>' . "\n"
            . '<em></em>' . "\n"
            . '<p class="staticTip" onmouseover="setTipText('
            . ArmoryHtmlEsc(ArmoryHtmlJsStr(ArmoryHtmlStr($lang, 'common', 'pin.dualdesc')))
            . ');"><label>'
            . '<input type="checkbox" id="checkboxDualTooltip" onClick="javascript:setDualTooltipCookie();" />'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'pin.enabledual'))
            . '</label></p>' . "\n"
            . '</div>' . "\n";
    }

    if($selectedCount > 1) {
        foreach($characters as $character) {
            if(!isset($character['selected']) || $character['selected'] != 2) {
                continue;
            }
            $html .= '<div class="select-char2">' . "\n"
                . '<a id="' . ArmoryHtmlEsc($character['url'])
                . '" class="selChar selSecondaryChar staticTip" onmouseover="setTipText('
                . ArmoryHtmlEsc(ArmoryHtmlJsStr(ArmoryHtmlStr($lang, 'character-select', 'makePrimary')))
                . ');" href="javascript:void(0)"></a>' . "\n"
                . '<img class="staticTip" onmouseover="setTipText('
                . ArmoryHtmlEsc(ArmoryHtmlJsStr(ArmoryHtmlStr($lang, 'races',
                    'armory.races.race.' . $character['raceId'])))
                . ');" src="images/icons/race/' . ArmoryHtmlEsc($character['raceId'])
                . '-' . ArmoryHtmlEsc($character['genderId']) . '.gif" />' . "\n"
                . '<img class="staticTip" onmouseover="setTipText('
                . ArmoryHtmlEsc(ArmoryHtmlJsStr(ArmoryHtmlStr($lang, 'classes',
                    'armory.classes.class.' . $character['classId'])))
                . ');" src="images/icons/class/' . ArmoryHtmlEsc($character['classId']) . '.gif" />' . "\n"
                . '<h6><a href="character-sheet.xml?' . ArmoryHtmlEsc($character['url']) . '">'
                . ArmoryHtmlEsc($character['name']) . '</a></h6>&#160;('
                . ArmoryHtmlEsc($character['level']) . ') -'
                . '<span class="char-realm">' . ArmoryHtmlEsc($character['realm']) . '</span>' . "\n"
                . '</div>' . "\n";
        }
    }
    $emptySlots = 0;
    if($selectedCount <= 1) {
        $emptySlots = 4;
    }
    elseif($selectedCount === 2) {
        $emptySlots = 3;
    }
    elseif($selectedCount === 3) {
        $emptySlots = 2;
    }
    elseif($selectedCount === 4) {
        $emptySlots = 1;
    }
    for($i = 0; $i < $emptySlots; $i++) {
        $html .= '<div class="select-char2"><h6>'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'character-select', 'availableSlot'))
            . '</h6></div>' . "\n";
    }
    $html .= '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/**
 * Character selection body (character-select.xsl charactersTable).
 * $characters is the Utils::GetAllCharacters() list and $username
 * the session username, as character-select.php emitted them.
 */
function ArmoryHtmlCharacterSelectContent($lang, $characters, $username) {
    $lang = ArmoryHtmlValidLang($lang);
    if(!is_array($characters)) {
        $characters = array();
    }
    $selectedCount = 0;
    foreach($characters as $character) {
        if(isset($character['selected'])) {
            $selectedCount++;
        }
    }
    $accountName = strtoupper((string)$username);

    $html = '<div id="dataElement">' . "\n"
        . '<div class="parchment-top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="list">' . "\n"
        . '<div class="full-list notab">' . "\n"
        . '<div class="info-pane">' . "\n"
        . '<style type="text/css" media="screen, projection">' . "\n"
        . '@import "_css/character-select.css";' . "\n"
        . '</style>' . "\n"
        . '<script type="text/javascript" src="_js/character/character-select.js"></script>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . '$(document).ready(function(){' . "\n"
        . '//get how many characters are selected' . "\n"
        . 'var numCharsSelected = ' . $selectedCount . ';' . "\n"
        . 'initializeCharacterSelect(numCharsSelected);' . "\n"
        . '});' . "\n"
        . '//bind tooltips for primary/secondary characters' . "\n"
        . 'function setCharacterToolTips(){' . "\n"
        . '$(".secondaryChar").mouseover(function(){' . "\n"
        . 'setTipText(' . ArmoryHtmlJsStr(ArmoryHtmlStr($lang, 'character', 'character.tip.secondary')) . ');' . "\n"
        . '});' . "\n"
        . '$(".primaryChar").mouseover(function(){' . "\n"
        . 'setTipText(' . ArmoryHtmlJsStr(ArmoryHtmlStr($lang, 'character', 'character.tip.primary')) . ');' . "\n"
        . '});' . "\n"
        . '}' . "\n"
        . '$(function() {' . "\n"
        . "$('.selSecondaryChar').click(function() {" . "\n"
        . 'var that = $(this);' . "\n"
        . "var name = that.parent().find('h6 a').html();" . "\n"
        . "var realm = that.parent().find('.char-realm').html();" . "\n"
        . 'changeMainCharacter(name, realm);' . "\n"
        . '});' . "\n"
        . "$('.charListIcons').click(function() {" . "\n"
        . 'var that = $(this);' . "\n"
        . "var name = that.parent().find('.menu-char-name').val();" . "\n"
        . "var realm = that.parent().find('.menu-char-realm').val();" . "\n"
        . 'changeMainCharacter(name, realm);' . "\n"
        . '});' . "\n"
        . '});' . "\n"
        . '</script>' . "\n"
        . '<div class="sel-char">' . "\n"
        . '<div class="sel-intro"><h1>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'character-select', 'charSelection'))
        . '</h1></div>' . "\n";
    if(count($characters)) {
        $html .= '<div id="charList">' . "\n"
            . ArmoryHtmlCharacterSelectTop($lang, $characters, $selectedCount)
            . '</div>' . "\n"
            . '<div id="searchTable">' . "\n"
            . '<ul id="navTabs"><li><a href="#' . ArmoryHtmlEsc($accountName) . '">'
            . ArmoryHtmlEsc($accountName) . '</a></li></ul>' . "\n"
            . '<div id="' . ArmoryHtmlEsc($accountName)
            . '" class="charSelectTabDiv data" style="min-height: 100px;">' . "\n";
        if($selectedCount < count($characters)) {
            $html .= '<table class="data-table sortTable" width="100%" cellpadding="0" cellspacing="0">' . "\n"
                . ArmoryHtmlCharacterSelectHeaders($lang)
                . '<tbody>' . "\n";
            foreach($characters as $character) {
                if(isset($character['account'])
                    && $character['account'] === $accountName) {
                    $html .= ArmoryHtmlCharacterSelectRow($lang, $character);
                }
            }
            $html .= '</tbody>' . "\n"
                . '</table>' . "\n";
        }
        else {
            $html .= '<div class="page-body" style="padding-left: 20px;">'
                . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'character-select', 'noCharsAvailable'))
                . '<br /></div>' . "\n";
        }
        $html .= '</div>' . "\n"
            . '</div>' . "\n";
    }
    else {
        $html .= '<div class="page-body" style="padding-left: 20px;">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'login', 'armory.login.nochars'))
            . '<br /></div>' . "\n";
    }
    $html .= '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** Full character selection page as HTML, same URL/visual as the XML/XSLT version. */
function ArmoryHtmlCharacterSelectPage($lang, $characters, $username) {
    return ArmoryHtmlInteriorPage(
        $lang,
        ArmoryHtmlCharacterSelectContent($lang, $characters, $username),
        array('globalSearch' => 1, 'requestUrl' => 'character-select.xml',
            'relatedSrc' => 'ri-armory.xml'));
}

/** Send the character selection page as HTML and stop. */
function ArmoryHtmlShowCharacterSelectPage($characters, $username) {
    header('Content-Type: text/html; charset=UTF-8');
    echo ArmoryHtmlCharacterSelectPage(Armory::GetLocale(), $characters, $username);
    exit;
}
