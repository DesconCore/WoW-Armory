<?php

/**
 * HTML character talents page.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/character/talents.xsl (with the talentCalc
 * template of _layout/tools/talent-page.xsl over
 * data/talent-tree-<class>-<lang>.xml) used to produce -- same
 * character tabs/header, glyph sets, spec switcher, talent trees
 * and localized strings, inside the same interior page shell --
 * but without building XML or running an XSLT transform. The entry
 * page keeps its data logic and hands the same talent groups it
 * used to emit as XML to the renderer below.
 *
 * The entry page never emitted pet talents, so the pet branch of
 * talents.xsl was dead and is not reproduced. talent-page.xsl also
 * tried to add _js/tools/talent-calc.js to the head through a
 * misspelled <xsl-template> element, which never took effect, so
 * TalentCalculator was undefined and the talent tooltips/points
 * never initialized; the script is loaded explicitly below, the
 * same way talent-calc-page.php does it.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__
        . '/includes/html/character-header.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** A numeric JS literal, 0 when the data value is not numeric. */
function ArmoryHtmlTalentsJsNum($value) {
    return is_numeric($value) ? (string)(0 + $value) : '0';
}

/** XPath number-to-string for the cooldown/cast-time divisions. */
function ArmoryHtmlTalentsXPathNum($value) {
    if(!is_numeric($value)) {
        return 'NaN';
    }
    $number = (float)$value;
    if($number == floor($number) && abs($number) < 1e15) {
        return (string)(int)$number;
    }
    return rtrim(rtrim(sprintf('%.10F', $number), '0'), '.');
}

/** Empty glyph slots (talents.xsl emptyGlyph). */
function ArmoryHtmlTalentsEmptyGlyphs($lang, $count, $glyphType) {
    $html = '';
    for($i = 0; $i < $count; $i++) {
        $tip = 'makeGlyphTooltip('
            . json_encode(ArmoryHtmlStr($lang, 'unsorted', 'emptyGlyph'),
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ','
            . json_encode(ArmoryHtmlStr($lang, 'itemTooltip',
                    'armory.item-tooltip.' . $glyphType . 'glyph'),
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            . ",' ')";
        $html .= '<div class="glyph staticTip emptyGlyph' . $glyphType
            . '" onmouseover="' . ArmoryHtmlEsc($tip) . '">' . "\n"
            . '<span>'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', 'emptyGlyph'))
            . '</span>' . "\n" . '</div>' . "\n";
    }
    return $html;
}

/** Glyph sets of both talent groups (talents.xsl glyphHolder). */
function ArmoryHtmlTalentsGlyphs($lang, $groups) {
    $html = '<div id="glyphHolder">' . "\n";
    foreach($groups as $group) {
        $html .= '<div id="glyphSet_'
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($group, 'group')) . '"'
            . (ArmoryHtmlCharVal($group, 'active') === '1'
                ? '' : ' style="display: none"')
            . '>' . "\n";
        $glyphs = ArmoryHtmlCharList(
            isset($group['glyphs']) ? $group['glyphs'] : null);
        foreach(array('major', 'minor') as $glyphType) {
            $position = 0;
            foreach($glyphs as $glyph) {
                if(ArmoryHtmlCharVal($glyph, 'type') !== $glyphType) {
                    continue;
                }
                $position++;
                $tip = 'makeGlyphTooltip('
                    . json_encode(ArmoryHtmlCharVal($glyph, 'name'),
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    . ','
                    . json_encode(ArmoryHtmlStr($lang, 'itemTooltip',
                            'armory.item-tooltip.' . $glyphType . 'glyph'),
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    . ','
                    . json_encode(ArmoryHtmlCharVal($glyph, 'effect'),
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    . ')';
                $html .= '<div class="staticTip glyph ' . $glyphType
                    . '" onmouseover="' . ArmoryHtmlEsc($tip) . '">' . "\n"
                    . '<span>' . "\n"
                    . '<img class="' . $glyphType . 'GlyphIcon" '
                    . 'src="images/talents/glyph-small-' . $glyphType
                    . '-' . $position . '.gif"/>' . "\n"
                    . ArmoryHtmlEsc(ArmoryHtmlCharVal($glyph, 'name'))
                    . "\n" . '</span>' . "\n" . '</div>' . "\n";
            }
            if($position < 3) {
                $html .= ArmoryHtmlTalentsEmptyGlyphs($lang,
                    3 - $position, $glyphType);
            }
        }
        $html .= '</div>' . "\n";
    }
    $html .= '</div>' . "\n";
    return $html;
}

/** Spec switcher table (talents.xsl talentSpecSwitchHolder). */
function ArmoryHtmlTalentsSpecSwitch($lang, $groups) {
    if(count($groups) !== 2) {
        return '';
    }
    $sorted = $groups;
    usort($sorted, function($a, $b) {
        return strcmp(ArmoryHtmlCharVal($a, 'group'),
            ArmoryHtmlCharVal($b, 'group'));
    });
    $html = '<div class="talentSpecSwitchHolder">' . "\n"
        . '<table class="talentSpecSwitch">' . "\n" . '<tr>' . "\n";
    $position = 0;
    foreach($sorted as $group) {
        $position++;
        $active = ArmoryHtmlCharVal($group, 'active') === '1';
        $spec = isset($group['spec']) && is_array($group['spec'])
            ? $group['spec'] : array();
        $onclick = 'switchTalentSpec('
            . json_encode(ArmoryHtmlCharVal($group, 'active')) . ','
            . json_encode(ArmoryHtmlCharVal($group, 'group')) . ', '
            . json_encode(ArmoryHtmlCharVal($spec, 'value'),
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ')';
        $html .= '<td id="group_' . $position . '"'
            . ($active ? ' class="selectedSet"' : '') . '>' . "\n"
            . '<a class="' . ($active ? 'activeTalents' : 'inActiveTalents')
            . '" href="javascript:void(0)" id="group_' . $position
            . '_link" onclick="' . ArmoryHtmlEsc($onclick) . '">' . "\n"
            . '<div>' . "\n"
            . '<img src="wow-icons/_images/21x21/'
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($group, 'icon'))
            . '.png" />' . "\n"
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($group, 'prim')) . "\n"
            . '</div>' . "\n" . '</a>' . "\n"
            . '<div class="buildPointer"><!-- --></div>' . "\n"
            . '</td>' . "\n";
    }
    $html .= '</tr>' . "\n" . '</table>' . "\n" . '</div>' . "\n";
    return $html;
}

/** Spell info span inside one talent (talent-page.xsl oneTier). */
function ArmoryHtmlTalentsSpellInfo($lang, $talent) {
    $spell = null;
    foreach($talent->childNodes as $child) {
        if($child->nodeType === XML_ELEMENT_NODE
            && $child->nodeName === 'spell') {
            $spell = $child;
            break;
        }
    }
    if(!$spell) {
        return '';
    }
    $powers = array();
    foreach($spell->childNodes as $child) {
        if($child->nodeType === XML_ELEMENT_NODE
            && $child->nodeName === 'power') {
            $powers[] = $child;
        }
    }
    $html = '<span id="spellInfo_'
        . ArmoryHtmlEsc($talent->getAttribute('key'))
        . '" style="display: none;">' . "\n";
    if($spell->hasAttribute('maxRange')) {
        $html .= '<span style="float: '
            . (count($powers) ? 'right' : 'left') . ';">' . "\n";
        if($spell->hasAttribute('minRange')) {
            $html .= ArmoryHtmlEsc($spell->getAttribute('minRange'))
                . '&#160;-';
        }
        if($spell->getAttribute('maxRange') === '5') {
            $html .= ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
                'talents.meleeRange'));
        }
        else {
            $html .= ArmoryHtmlPrintf(
                ArmoryHtmlStrNode($lang, 'unsorted', 'talents.rangedSpell'),
                array(1 => $spell->getAttribute('maxRange')));
        }
        $html .= '</span>' . "\n";
        if(!count($powers)) {
            $html .= '<br />' . "\n";
        }
    }
    if(count($powers)) {
        $html .= '<span style="float: left;">' . "\n";
        $position = 0;
        foreach($powers as $power) {
            $position++;
            if($position > 1) {
                $html .= ',';
            }
            $type = $power->getAttribute('type');
            $ids = array(
                'mana' => 'talents.spelltype.mana-percent',
                'rage' => 'talents.spelltype.rage',
                'energy' => 'talents.spelltype.energy',
                'runic' => 'talents.spelltype.runic',
                'unholy' => 'talents.spelltype.unholy',
                'frost' => 'talents.spelltype.frost',
                'blood' => 'talents.spelltype.blood',
                'unknown' => 'talents.spelltype.mana',
            );
            if(isset($ids[$type])) {
                $html .= ArmoryHtmlPrintf(
                    ArmoryHtmlStrNode($lang, 'unsorted', $ids[$type]),
                    array(1 => $power->getAttribute('cost')));
            }
        }
        $html .= '</span><br />' . "\n";
    }
    if($spell->hasAttribute('cooldown')) {
        $cooldown = $spell->getAttribute('cooldown');
        $html .= '<span style="float: right;">' . "\n";
        if(is_numeric($cooldown) && $cooldown < 60000) {
            $html .= ArmoryHtmlPrintf(
                ArmoryHtmlStrNode($lang, 'unsorted',
                    'talents.cooldown.sec'),
                array(1 => ArmoryHtmlTalentsXPathNum($cooldown / 1000)));
        }
        else {
            $html .= ArmoryHtmlPrintf(
                ArmoryHtmlStrNode($lang, 'unsorted',
                    'talents.cooldown.min'),
                array(1 => is_numeric($cooldown)
                    ? ArmoryHtmlTalentsXPathNum($cooldown / 60000)
                    : 'NaN'));
        }
        $html .= '</span>' . "\n";
    }
    if($spell->hasAttribute('castTime')) {
        $castTime = $spell->getAttribute('castTime');
        $html .= '<span style="float: left;">' . "\n";
        if($castTime === '0') {
            if($spell->getAttribute('channeled') === '1') {
                $html .= ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
                    'talents.casttime.channeled'));
            }
            elseif(count($powers)
                && $powers[0]->getAttribute('type') === 'mana') {
                $html .= ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
                    'talents.casttime.instant-cast'));
            }
            else {
                $html .= ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
                    'talents.casttime.instant'));
            }
        }
        else {
            $html .= ArmoryHtmlPrintf(
                ArmoryHtmlStrNode($lang, 'unsorted',
                    'talents.casttime.non-instant'),
                array(1 => is_numeric($castTime)
                    ? ArmoryHtmlTalentsXPathNum($castTime / 1000)
                    : 'NaN'));
        }
        $html .= '</span>' . "\n";
    }
    $html .= '</span>' . "\n";
    return $html;
}

/** One talent tree tier (talent-page.xsl oneTier, charPage mode). */
function ArmoryHtmlTalentsTier($lang, $tree, $currTier, $maxTier) {
    $html = '<div class="tier">' . "\n";
    foreach($tree->childNodes as $talent) {
        if($talent->nodeType !== XML_ELEMENT_NODE
            || $talent->nodeName !== 'talent'
            || $talent->getAttribute('tier') !== (string)$currTier) {
            continue;
        }
        $grey = $currTier !== 0;
        $ranks = 0;
        foreach($talent->childNodes as $child) {
            if($child->nodeType === XML_ELEMENT_NODE
                && $child->nodeName === 'rank') {
                $ranks++;
            }
        }
        $html .= '<div id="'
            . ArmoryHtmlEsc($talent->getAttribute('key'))
            . '_iconHolder_sdfkte75" class="talent staticTip col'
            . ArmoryHtmlEsc($talent->getAttribute('column'))
            . '" style="background-image:url(\'wow-icons/_images/'
            . '_talents31x31/' . ($grey ? 'grey/' : '')
            . ArmoryHtmlEsc($talent->getAttribute('icon'))
            . '.jpg\');">' . "\n"
            . '<div id="'
            . ArmoryHtmlEsc($talent->getAttribute('key'))
            . '_talentHolder_sdfkte75" class="talentHolder'
            . ($grey ? ' disabled' : '')
            . '" onmouseover="talentCalc.makeTalentTooltip('
            . ArmoryHtmlTalentsJsNum($talent->getAttribute('key'))
            . ');" onclick="return false">' . "\n"
            . ArmoryHtmlTalentsSpellInfo($lang, $talent)
            . '<div class="talentHover"></div>' . "\n"
            . '<div class="rankCtr">' . "\n"
            . '<span id="'
            . ArmoryHtmlEsc($talent->getAttribute('key'))
            . '_numPoints_sdfkte75">0</span>' . "\n"
            . '<span>/</span>' . "\n"
            . '<span>' . $ranks . '</span>' . "\n"
            . '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n";
    }
    $html .= '</div>' . "\n";
    if($currTier < $maxTier) {
        $html .= ArmoryHtmlTalentsTier($lang, $tree,
            $currTier + 1, $maxTier);
    }
    return $html;
}

/**
 * Talent calculator block (talent-page.xsl talentCalc, charPage
 * mode, character trees only).
 */
function ArmoryHtmlTalentsCalc($lang, $classId, $talStr) {
    $lang = ArmoryHtmlValidLang($lang);
    $doc = ArmoryHtmlLoadXml('data/talent-tree-' . (int)$classId
        . '-' . $lang . '.xml');
    $trees = array();
    if($doc) {
        $xpath = new DOMXPath($doc);
        $nodes = $xpath->query('/page/talentTrees/tree');
        if($nodes) {
            foreach($nodes as $tree) {
                $trees[] = $tree;
            }
        }
    }
    usort($trees, function($a, $b) {
        return strcmp($a->getAttribute('order'),
            $b->getAttribute('order'));
    });

    $html = '<script type="text/javascript" '
        . 'src="_js/tools/talent-calc.js"></script>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . 'var talentData_sdfkte75 = [' . "\n";
    $treeParts = array();
    foreach($trees as $tree) {
        $talentParts = array();
        foreach($tree->childNodes as $talent) {
            if($talent->nodeType !== XML_ELEMENT_NODE
                || $talent->nodeName !== 'talent') {
                continue;
            }
            $ranks = array();
            foreach($talent->childNodes as $child) {
                if($child->nodeType === XML_ELEMENT_NODE
                    && $child->nodeName === 'rank') {
                    $ranks[] = $child;
                }
            }
            usort($ranks, function($a, $b) {
                return strcmp($a->getAttribute('lvl'),
                    $b->getAttribute('lvl'));
            });
            $rankParts = array();
            foreach($ranks as $rank) {
                $rankParts[] = json_encode(
                    $rank->getAttribute('description'),
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            $part = '{' . "\n"
                . 'id: ' . ArmoryHtmlTalentsJsNum(
                    $talent->getAttribute('key')) . ',' . "\n"
                . 'tier: ' . ArmoryHtmlTalentsJsNum(
                    $talent->getAttribute('tier')) . ',' . "\n"
                . 'column: ' . ArmoryHtmlTalentsJsNum(
                    $talent->getAttribute('column')) . ',' . "\n"
                . 'name: ' . json_encode($talent->getAttribute('name'),
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                . ',' . "\n"
                . 'icon: ' . json_encode($talent->getAttribute('icon'),
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                . ',' . "\n";
            foreach(array('requires', 'categoryMask0', 'categoryMask1')
                    as $attr) {
                if($talent->hasAttribute($attr)) {
                    $part .= $attr . ': ' . ArmoryHtmlTalentsJsNum(
                        $talent->getAttribute($attr)) . ',' . "\n";
                }
            }
            $part .= 'ranks: [' . implode(',', $rankParts) . ']' . "\n"
                . '}';
            $talentParts[] = $part;
        }
        $treeParts[] = '{' . "\n"
            . 'id: ' . json_encode($tree->getAttribute('key'),
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ','
            . "\n"
            . 'name: ' . json_encode($tree->getAttribute('name'),
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ','
            . "\n"
            . 'talents: [' . implode(',', $talentParts) . ']' . "\n"
            . '}';
    }
    $html .= implode(',', $treeParts) . '];' . "\n"
        . 'var petData_sdfkte75 = null;' . "\n";
    $texts = array(
        'textTalentStrSingle' => 'talents.reqTalents.single',
        'textTalentStrPlural' => 'talents.reqTalents.plural',
        'textTalentRank' => 'talents.rankStrOrder',
        'textTalentNextRank' => 'talents.nextRank',
        'textTalentReqTreeTalents' => 'talents.reqTalentTree',
        'textPrintableClassTalents' => 'talents.printable.classTalents',
        'textPrintableMinReqLevel' => 'talents.printable.minReqLevel',
        'textPrintableReqTalentPts' => 'talents.printable.reqTalentPts',
        'textPrintableTreeTalents' => 'talents.printable.treeTalents',
        'textPrintablePtsPerTree' => 'talents.printable.ptsPerTree',
        'textPrintableDontWastePaper' => 'talents.printable.dontWastePaper',
    );
    foreach($texts as $var => $id) {
        $html .= 'var ' . $var . ' = '
            . json_encode(ArmoryHtmlStr($lang, 'unsorted', $id),
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            . ';' . "\n";
    }
    $html .= 'var talentCalc = new TalentCalculator();' . "\n"
        . '$(document).ready(function() {' . "\n"
        . 'talentCalc.initTalentCalc('
        . json_encode((string)$classId) . ', '
        . json_encode((string)$talStr,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        . ', "charPage", "false", "sdfkte75", '
        . 'talentData_sdfkte75, petData_sdfkte75);' . "\n"
        . '});' . "\n"
        . '</script>' . "\n";

    $html .= '<div id="talContainer_sdfkte75" class="talContainer">'
        . "\n" . '<div class="talentFrame">' . "\n";
    $last = count($trees) - 1;
    foreach($trees as $index => $tree) {
        $style = $index === $last
            ? 'background-image: url(\'images/talents/bg/small/'
                . ArmoryHtmlEsc($tree->getAttribute('bgImage')) . '.jpg\');'
            : 'margin-right: 3px; background-image: '
                . 'url(\'images/talents/bg/small/'
                . ArmoryHtmlEsc($tree->getAttribute('bgImage')) . '.jpg\')';
        $html .= '<div id="'
            . ArmoryHtmlEsc($tree->getAttribute('key'))
            . '_tree_sdfkte75" class="talentTree" style="' . $style
            . '">' . "\n"
            . ArmoryHtmlTalentsTier($lang, $tree, 0, 10)
            . '<div class="talentTreeInfo" style="background: '
            . 'url(wow-icons/_images/21x21/'
            . ArmoryHtmlEsc($tree->getAttribute('icon'))
            . '.png) 0 0 no-repeat;">' . "\n"
            . '<span id="treeName_'
            . ArmoryHtmlEsc($tree->getAttribute('order'))
            . '_sdfkte75" style="font-weight: bold;">'
            . ArmoryHtmlEsc($tree->getAttribute('name')) . '</span>'
            . ' &#160;<span id="treeSpent_'
            . ArmoryHtmlEsc($tree->getAttribute('order'))
            . '_sdfkte75">0</span>' . "\n"
            . '</div>' . "\n" . '</div>' . "\n";
    }
    $html .= '<table cellpadding="0" cellspacing="0" border="0" '
        . 'class="resetExportHolder">' . "\n" . '<tr>' . "\n" . '<td>'
        . "\n"
        . '<a id="linkToBuild_sdfkte75" '
        . 'class="awesomeButton awesomeButton-exportBuild" href="#" '
        . 'target="_blank">' . "\n" . '<span>' . "\n"
        . '<div class="staticTip" onmouseover="setTipText(\''
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.talents.export.click'))
        . '\')">' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.talents.export.exportbuild'))
        . "\n" . '</div>' . "\n" . '</span>' . "\n" . '</a>' . "\n"
        . '</td>' . "\n" . '</tr>' . "\n" . '</table>' . "\n"
        . '</div>' . "\n" . '</div>' . "\n";
    return $html;
}

/** Talents body (talents.xsl characterInfo). */
function ArmoryHtmlTalentsContent($lang, $tabUrl, $header, $groups) {
    $lang = ArmoryHtmlValidLang($lang);
    $html = '<link rel="stylesheet" type="text/css" '
        . 'href="_css/tools/talent-calc.css" />' . "\n";
    if(!is_array($header)) {
        return $html . ArmoryHtmlCharErrorContent($lang, 'noCharacter');
    }
    $groups = ArmoryHtmlCharList($groups);
    $activeValue = '';
    foreach($groups as $group) {
        if(ArmoryHtmlCharVal($group, 'active') === '1') {
            $spec = isset($group['spec']) && is_array($group['spec'])
                ? $group['spec'] : array();
            $activeValue = ArmoryHtmlCharVal($spec, 'value');
        }
    }
    $html .= ArmoryHtmlCharContentOpen($lang, 'talents', $tabUrl, $header)
        . ArmoryHtmlCharHeader($lang, $header)
        . '<script type="text/javascript" '
        . 'src="_js/character/talents.js"></script>' . "\n"
        . '<div class="talentGlyphBg">' . "\n"
        . '<div class="talentGlyphFooter">' . "\n"
        . '<div class="talentGlyphHeader">' . "\n"
        . ArmoryHtmlTalentsGlyphs($lang, $groups)
        . ArmoryHtmlTalentsSpecSwitch($lang, $groups)
        . ArmoryHtmlTalentsCalc($lang,
            ArmoryHtmlCharVal($header, 'classId'), $activeValue)
        . '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n"
        . '<div class="clear"></div>' . "\n"
        . ArmoryHtmlCharContentClose()
        . '<script type="text/javascript">' . "\n"
        . '$(document).ready(function(){' . "\n"
        . 'initCharTalents();' . "\n"
        . '});' . "\n" . '</script>' . "\n";
    return $html;
}

/** Full talents page as HTML, same URL/visual as the XSLT version. */
function ArmoryHtmlTalentsPage($lang, $tabUrl, $header, $groups) {
    return ArmoryHtmlCharPage($lang, 'talents',
        'character-talents.xml', is_array($header) ? $header : array(),
        ArmoryHtmlTalentsContent($lang, $tabUrl, $header, $groups),
        is_array($header)
            ? 'ri-character-talents.xml' : 'ri-armory.xml');
}

/** Send the talents page as HTML and stop. */
function ArmoryHtmlShowTalentsPage($tabUrl, $header, $groups,
        $cacheId = null, $cacheData = null) {
    ArmoryHtmlCharShow(
        ArmoryHtmlTalentsPage(Armory::GetLocale(), $tabUrl,
            $header, $groups),
        $cacheId, $cacheData);
}
