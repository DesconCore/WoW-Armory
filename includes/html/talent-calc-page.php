<?php

/**
 * HTML talent calculator page.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/tools/talent-calculator.xsl and talent-page.xsl
 * used to produce -- same tabs, talent trees from
 * data/talent-tree-<classId>-<lang>.xml (pet trees from
 * talent-tree-0-<lang>.xml plus the pet families
 * talent-calc.php queried from the armory database), same
 * talentData/petData JavaScript for _js/tools/talent-calc.js,
 * tooltips, reset/export buttons and localized strings, inside
 * the same interior page shell -- but without building XML or
 * running an XSLT transform.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/page-shell.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/tabs-shared-page.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** JSON literal for JavaScript data built from the data files. */
function ArmoryHtmlTalentJson($value) {
    return json_encode($value,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/** Talent trees of one class (or the pet trees), sorted by order. */
function ArmoryHtmlTalentTrees($lang, $importId) {
    $doc = ArmoryHtmlLoadXml('data/talent-tree-' . (int)$importId
        . '-' . ArmoryHtmlValidLang($lang) . '.xml');
    $trees = array();
    if($doc) {
        foreach($doc->getElementsByTagName('tree') as $tree) {
            $trees[] = $tree;
        }
    }
    usort($trees, function($a, $b) {
        return (int)$a->getAttribute('order')
            - (int)$b->getAttribute('order');
    });
    return $trees;
}

/** talentData JavaScript structure for the given trees. */
function ArmoryHtmlTalentData($trees) {
    $data = array();
    foreach($trees as $tree) {
        $talents = array();
        foreach($tree->childNodes as $child) {
            if($child->nodeType !== XML_ELEMENT_NODE
                || $child->nodeName !== 'talent') {
                continue;
            }
            $ranks = array();
            foreach($child->childNodes as $rank) {
                if($rank->nodeType === XML_ELEMENT_NODE
                    && $rank->nodeName === 'rank') {
                    $ranks[] = $rank;
                }
            }
            usort($ranks, function($a, $b) {
                return (int)$a->getAttribute('lvl')
                    - (int)$b->getAttribute('lvl');
            });
            $rankTexts = array();
            foreach($ranks as $rank) {
                $rankTexts[] = $rank->getAttribute('description');
            }
            $talent = array(
                'id' => (int)$child->getAttribute('key'),
                'tier' => (int)$child->getAttribute('tier'),
                'column' => (int)$child->getAttribute('column'),
                'name' => $child->getAttribute('name'),
                'icon' => $child->getAttribute('icon'),
            );
            if($child->hasAttribute('requires')) {
                $talent['requires'] = (int)$child->getAttribute('requires');
            }
            if($child->hasAttribute('categoryMask0')) {
                $talent['categoryMask0']
                    = (int)$child->getAttribute('categoryMask0');
            }
            if($child->hasAttribute('categoryMask1')) {
                $talent['categoryMask1']
                    = (int)$child->getAttribute('categoryMask1');
            }
            $talent['ranks'] = $rankTexts;
            $talents[] = $talent;
        }
        $data[] = array(
            'id' => $tree->getAttribute('key'),
            'name' => $tree->getAttribute('name'),
            'talents' => $talents,
        );
    }
    return $data;
}

/** Hidden spell info block of one talent (talent-page.xsl oneTier). */
function ArmoryHtmlTalentSpellInfo($lang, $talent) {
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
    $printf = function($id, $param) use ($lang) {
        return ArmoryHtmlPrintf(
            ArmoryHtmlStrNode($lang, 'unsorted', $id),
            array(1 => $param));
    };

    $html = '<span id="spellInfo_'
        . ArmoryHtmlEsc($talent->getAttribute('key'))
        . '" style="display: none;">' . "\n";
    if($spell->hasAttribute('maxRange')) {
        $html .= '<span style="'
            . (count($powers) ? 'float: right;' : 'float: left;') . '">';
        if($spell->hasAttribute('minRange')) {
            $html .= ArmoryHtmlEsc($spell->getAttribute('minRange'))
                . '&nbsp;-';
        }
        if($spell->getAttribute('maxRange') === '5') {
            $html .= ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
                'talents.meleeRange'));
        }
        else {
            $html .= $printf('talents.rangedSpell',
                $spell->getAttribute('maxRange'));
        }
        $html .= '</span>';
        if(!count($powers)) {
            $html .= '<br />';
        }
        $html .= "\n";
    }
    if(count($powers)) {
        $types = array(
            'mana' => 'talents.spelltype.mana-percent',
            'rage' => 'talents.spelltype.rage',
            'energy' => 'talents.spelltype.energy',
            'runic' => 'talents.spelltype.runic',
            'unholy' => 'talents.spelltype.unholy',
            'frost' => 'talents.spelltype.frost',
            'blood' => 'talents.spelltype.blood',
            'unknown' => 'talents.spelltype.mana',
        );
        $html .= '<span style="float: left;">';
        foreach($powers as $index => $power) {
            if($index > 0) {
                $html .= ',';
            }
            $type = $power->getAttribute('type');
            if(isset($types[$type])) {
                $html .= $printf($types[$type],
                    $power->getAttribute('cost'));
            }
        }
        $html .= '</span><br />' . "\n";
    }
    if($spell->hasAttribute('cooldown')) {
        $cooldown = (float)$spell->getAttribute('cooldown');
        $html .= '<span style="float: right;">';
        if($cooldown < 60000) {
            $html .= $printf('talents.cooldown.sec', $cooldown / 1000);
        }
        else {
            $html .= $printf('talents.cooldown.min', $cooldown / 60000);
        }
        $html .= '</span>' . "\n";
    }
    if($spell->hasAttribute('castTime')) {
        $html .= '<span style="float: left;">';
        if($spell->getAttribute('castTime') === '0') {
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
            $html .= $printf('talents.casttime.non-instant',
                (float)$spell->getAttribute('castTime') / 1000);
        }
        $html .= '</span>' . "\n";
    }
    $html .= '</span>' . "\n";
    return $html;
}

/** One tier row of a talent tree, recursing to the next tier. */
function ArmoryHtmlTalentTier($lang, $tcVarName, $uniqueId, $currTier,
    $maxTier, $tree) {
    $html = '<div class="tier">' . "\n";
    foreach($tree->childNodes as $talent) {
        if($talent->nodeType !== XML_ELEMENT_NODE
            || $talent->nodeName !== 'talent'
            || (int)$talent->getAttribute('tier') !== $currTier) {
            continue;
        }
        $key = $talent->getAttribute('key');
        $icon = $talent->getAttribute('icon');
        $grey = ($currTier !== 0) ? 'grey/' : '';
        $rankCount = 0;
        foreach($talent->childNodes as $child) {
            if($child->nodeType === XML_ELEMENT_NODE
                && $child->nodeName === 'rank') {
                $rankCount++;
            }
        }
        $html .= '<div id="' . ArmoryHtmlEsc($key) . '_iconHolder_'
            . ArmoryHtmlEsc($uniqueId)
            . '" class="talent staticTip col'
            . ArmoryHtmlEsc($talent->getAttribute('column'))
            . '" style="background-image:url(wow-icons/_images/'
            . '_talents31x31/' . $grey . ArmoryHtmlEsc($icon)
            . '.jpg);">' . "\n"
            . '<div id="' . ArmoryHtmlEsc($key) . '_talentHolder_'
            . ArmoryHtmlEsc($uniqueId)
            . '" class="talentHolder'
            . ($currTier !== 0 ? ' disabled' : '')
            . '" onmouseover="' . ArmoryHtmlEsc($tcVarName)
            . '.makeTalentTooltip(' . (int)$key . ');"'
            . ' onclick="return false"'
            . ' onmousedown="' . ArmoryHtmlEsc($tcVarName)
            . '.addTalent(' . (int)$key . ', event); return false;">'
            . "\n"
            . ArmoryHtmlTalentSpellInfo($lang, $talent)
            . '<div class="talentHover"></div>' . "\n"
            . '<div class="rankCtr">' . "\n"
            . '<span id="' . ArmoryHtmlEsc($key) . '_numPoints_'
            . ArmoryHtmlEsc($uniqueId) . '">0</span>' . "\n"
            . '<span>/</span>' . "\n"
            . '<span>' . $rankCount . '</span>' . "\n"
            . '</div>' . "\n"
            . '</div>' . "\n"
            . '</div>' . "\n";
    }
    $html .= '</div>' . "\n";
    if($currTier < $maxTier) {
        $html .= ArmoryHtmlTalentTier($lang, $tcVarName, $uniqueId,
            $currTier + 1, $maxTier, $tree);
    }
    return $html;
}

/** Tree footer with reset button and spent-points counter. */
function ArmoryHtmlTalentTreeInfo($lang, $tcVarName, $uniqueId, $tree) {
    $order = $tree->getAttribute('order');
    return '<div class="talentTreeInfo" style="background: '
        . 'url(wow-icons/_images/21x21/'
        . ArmoryHtmlEsc($tree->getAttribute('icon'))
        . '.png) 0 0 no-repeat;">' . "\n"
        . '<a class="subtleResetButton" href="javascript:;" onclick="'
        . ArmoryHtmlEsc($tcVarName) . '.resetTalents('
        . (int)$order . ', true);">' . "\n"
        . '<span>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', 'talents.reset'))
        . '</span>' . "\n"
        . '</a>' . "\n"
        . '<span id="treeName_' . ArmoryHtmlEsc($order) . '_'
        . ArmoryHtmlEsc($uniqueId) . '" style="font-weight: bold;">'
        . ArmoryHtmlEsc($tree->getAttribute('name'))
        . '</span> &nbsp;<span id="treeSpent_'
        . ArmoryHtmlEsc($order) . '_' . ArmoryHtmlEsc($uniqueId)
        . '">0</span>' . "\n"
        . '</div>' . "\n";
}

/**
 * Talent calculator body (talent-calculator.xsl + talent-page.xsl
 * talentCalc in calc mode). $whichId is the class id, or the pet
 * family id in pet mode; $petTabs carries the pet family tabs
 * talent-calc.php queried (key, name, order, families).
 */
function ArmoryHtmlTalentCalcContent($lang, $petMode, $whichId, $talStr,
    $petTabs) {
    $lang = ArmoryHtmlValidLang($lang);
    $tcVarName = $petMode ? 'petTalentCalc' : 'talentCalc';
    $uniqueId = $petMode ? 'tkwen68' : 'wenld36';
    $trees = ArmoryHtmlTalentTrees($lang, $petMode ? 0 : $whichId);

    $petData = null;
    if($petMode) {
        $petData = array();
        foreach($petTabs as $tab) {
            foreach($tab['families'] as $family) {
                $petData[(int)$family['id']] = array(
                    'name' => isset($family['name']) ? $family['name'] : '',
                    'tree' => (string)$tab['order'],
                    'catId' => isset($family['catId'])
                        ? (int)$family['catId'] : 0,
                    'icon' => isset($family['icon']) ? $family['icon'] : '',
                );
            }
        }
    }
    $textVars = array(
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

    $html = '<link rel="stylesheet" type="text/css"'
        . ' href="_css/tools/talent-calc.css" />' . "\n"
        . '<div id="dataElement">' . "\n"
        . '<div class="parchment-top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="list">' . "\n"
        . ArmoryHtmlTabs($lang, 'tools',
            $petMode ? 'petTalentCalculator' : 'talentCalculator',
            $petMode ? '' : (string)$whichId)
        . '<div class="full-list">' . "\n"
        . '<div class="info-pane">' . "\n"
        . '<div class="'
        . ($petMode ? 'petTalentCalcBg' : 'talentCalcBg') . '">' . "\n"
        . '<div class="talentCalcFooter">' . "\n"
        . '<script type="text/javascript" src="_js/tools/talent-calc.js">'
        . '</script>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . 'var talentData_' . $uniqueId . ' = '
        . ArmoryHtmlTalentJson(ArmoryHtmlTalentData($trees)) . ';' . "\n"
        . 'var petData_' . $uniqueId . ' = '
        . ($petMode
            ? json_encode($petData, JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES | JSON_FORCE_OBJECT)
            : 'null')
        . ';' . "\n";
    if($petMode) {
        // The XSLT read these from a spells element the entry
        // script never emitted, so they were always empty.
        $html .= 'var textTalentBeastMasteryName = "";' . "\n"
            . 'var textTalentBeastMasteryDesc = "";' . "\n";
    }
    foreach($textVars as $varName => $stringId) {
        $html .= 'var ' . $varName . ' = '
            . ArmoryHtmlTalentJson(
                ArmoryHtmlStr($lang, 'unsorted', $stringId))
            . ';' . "\n";
    }
    $html .= 'var ' . $tcVarName . ' = new TalentCalculator();' . "\n"
        . '$(document).ready(function() {' . "\n"
        . $tcVarName . '.initTalentCalc('
        . ArmoryHtmlTalentJson((string)$whichId) . ', '
        . ArmoryHtmlTalentJson((string)$talStr) . ', '
        . ArmoryHtmlTalentJson('calc') . ', '
        . ArmoryHtmlTalentJson($petMode ? 'true' : 'false') . ', '
        . ArmoryHtmlTalentJson($uniqueId) . ', '
        . 'talentData_' . $uniqueId . ', '
        . 'petData_' . $uniqueId
        . ');' . "\n"
        . '});' . "\n"
        . '</script>' . "\n";

    // Top status bar.
    $html .= '<div class="calcInfo">' . "\n"
        . '<a id="linkToBuild_' . $uniqueId . '"'
        . ' class="awesomeButton awesomeButton-exportBuild" href="#">' . "\n"
        . '<span>' . "\n"
        . '<div class="staticTip" onmouseover="setTipText('
        . ArmoryHtmlEsc(ArmoryHtmlTalentJson(
            ArmoryHtmlStr($lang, 'unsorted', 'talents.linkToBuild.tooltip')))
        . ')">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'talents.linkToBuild'))
        . '</div>' . "\n"
        . '</span>' . "\n"
        . '</a>' . "\n"
        . '<a class="awesomeButton awesomeButton-printableVersion"'
        . ' href="javascript:;" onclick="' . $tcVarName
        . '.showPrintableVersion()"><span><div>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', 'talents.print'))
        . '</div></span></a>' . "\n"
        . '<span class="calcInfoLeft">' . "\n"
        . '<b>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', 'talents.reqLevel'))
        . '</b>&nbsp;<span class="ptsHolder" id="requiredLevel">10</span>'
        . "\n"
        . '<b>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'talents.pointsSpent'))
        . '</b>&nbsp;<span class="ptsHolder" id="pointsSpent">0</span>'
        . "\n"
        . '<b>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'talents.pointsLeft'))
        . '</b>&nbsp;<span class="ptsHolder" id="pointsLeft">0</span>'
        . "\n"
        . '</span>' . "\n";
    if($petMode) {
        $html .= '<a href="javascript:;" onclick="' . $tcVarName
            . '.toggleBeastMastery()" id="beastMasteryToggler"'
            . ' class="petBeastMastery staticTip" onmouseover="'
            . $tcVarName . '.displayBeastMasteryTooltip()">+4</a>' . "\n";
    }
    $html .= '</div>' . "\n";

    if($petMode) {
        $html .= '<div id="talContainer_' . $uniqueId . '"'
            . ' class="talContainer petTalCalcContainer">' . "\n"
            . '<div class="talentFrame">' . "\n";
        foreach($trees as $tree) {
            $html .= '<div id="' . ArmoryHtmlEsc($tree->getAttribute('key'))
                . '_treeContainer_' . $uniqueId . '"'
                . ' class="talentTreeContainer" style="display: none">'
                . "\n"
                . '<div id="' . ArmoryHtmlEsc($tree->getAttribute('key'))
                . '_tree_' . $uniqueId . '" class="talentTree"'
                . ' style="margin-right: 3px; background-image: '
                . 'url(images/talents/bg/small/'
                . ArmoryHtmlEsc($tree->getAttribute('bgImage'))
                . '.jpg)">' . "\n"
                . ArmoryHtmlTalentTier($lang, $tcVarName, $uniqueId, 0, 5,
                    $tree)
                . ArmoryHtmlTalentTreeInfo($lang, $tcVarName, $uniqueId,
                    $tree)
                . '</div>' . "\n"
                . '</div>' . "\n";
        }
        $html .= '</div>' . "\n"
            . '</div>' . "\n";

        // Pet family selector, tabs sorted by order.
        $sortedTabs = $petTabs;
        usort($sortedTabs, function($a, $b) {
            return (int)$a['order'] - (int)$b['order'];
        });
        $html .= '<div id="petFamilies" class="petFamilies">' . "\n";
        foreach($sortedTabs as $tab) {
            $html .= '<div class="petGroup" id="'
                . ArmoryHtmlEsc($tab['order']) . '_group">' . "\n"
                . '<div class="petGroup_b"'
                . ' onmouseover="$(this).parent()'
                . '.addClass(\'hoverPetGroup\')"'
                . ' onmouseout="$(this).parent()'
                . '.removeClass(\'hoverPetGroup\')"'
                . ' onclick="' . $tcVarName . '.changePetTree('
                . (int)$tab['order'] . ')">' . "\n"
                . '<h4>' . ArmoryHtmlEsc($tab['name']) . '</h4>' . "\n";
            foreach($tab['families'] as $family) {
                $html .= '<div id="' . ArmoryHtmlEsc($family['id'])
                    . '_family" class="petFamily staticTip"'
                    . ' style="background-image: '
                    . 'url(wow-icons/_images/43x43/'
                    . ArmoryHtmlEsc(isset($family['icon'])
                        ? $family['icon'] : '')
                    . '.png)" onmouseover="' . $tcVarName
                    . '.displayPetFamilyTooltip(' . (int)$family['id']
                    . ')" onclick="' . $tcVarName . '.changePetTree('
                    . (int)$tab['order'] . ', ' . (int)$family['id']
                    . ', event)">' . "\n"
                    . '<div class="petFrame">' . "\n"
                    . '</div>' . "\n"
                    . '</div>' . "\n";
            }
            $html .= '<div style="clear: both; overflow: hidden;'
                . ' height:1px"></div>' . "\n"
                . '</div>' . "\n"
                . '<div class="petListArrow"></div>' . "\n"
                . '</div>' . "\n";
        }
        $html .= '</div>' . "\n";
    }
    else {
        $html .= '<div id="talContainer_' . $uniqueId . '"'
            . ' class="talContainer talCalcContainer">' . "\n"
            . '<div class="talentFrame">' . "\n";
        $treeCount = count($trees);
        foreach($trees as $index => $tree) {
            $style = 'background-image: url(images/talents/bg/small/'
                . ArmoryHtmlEsc($tree->getAttribute('bgImage')) . '.jpg)';
            if($index + 1 !== $treeCount) {
                $style = 'margin-right: 3px; ' . $style;
            }
            $html .= '<div id="' . ArmoryHtmlEsc($tree->getAttribute('key'))
                . '_tree_' . $uniqueId . '" class="talentTree" style="'
                . $style . '">' . "\n"
                . ArmoryHtmlTalentTier($lang, $tcVarName, $uniqueId, 0, 10,
                    $tree)
                . ArmoryHtmlTalentTreeInfo($lang, $tcVarName, $uniqueId,
                    $tree)
                . '</div>' . "\n";
        }
        $html .= '<table cellpadding="0" cellspacing="0" border="0"'
            . ' class="resetExportHolder">' . "\n"
            . '<tr>' . "\n"
            . '<td>' . "\n"
            . '<a class="awesomeButton awesomeButton-resetTalents"'
            . ' href="javascript:;" onclick="' . $tcVarName
            . '.resetAllTalents()">' . "\n"
            . '<span>' . "\n"
            . '<div class="reload">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
                'talents.resetAll'))
            . '</div>' . "\n"
            . '</span>' . "\n"
            . '</a>' . "\n"
            . '</td>' . "\n"
            . '</tr>' . "\n"
            . '</table>' . "\n"
            . '</div>' . "\n"
            . '</div>' . "\n";
    }

    $html .= '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** Full talent calculator page as HTML, same URL/visual as before. */
function ArmoryHtmlTalentCalcPage($lang, $petMode, $whichId, $talStr,
    $petTabs) {
    return ArmoryHtmlInteriorPage(
        $lang,
        ArmoryHtmlTalentCalcContent($lang, $petMode, $whichId, $talStr,
            $petTabs),
        array('globalSearch' => 1, 'requestUrl' => 'talent-calc.xml',
            'relatedSrc' => 'ri-armory.xml'));
}

/**
 * Send the talent calculator page as HTML and stop, with the
 * same cid/c/pid/tal parameter handling talent-calc.php had.
 */
function ArmoryHtmlShowTalentCalcPage() {
    global $utils;
    if(isset($_GET['cid'])) {
        $class_id = (int)$_GET['cid'];
    }
    elseif(isset($_GET['c'])) {
        $class_id = $utils->GetClassId($_GET['c']);
    }
    else {
        $class_id = 6;
    }
    $petMode = isset($_GET['pid']);
    $pet_id = $petMode ? (int)$_GET['pid'] : null;
    $talStr = isset($_GET['tal']) ? $_GET['tal'] : '';

    $petTabs = array();
    if($petMode) {
        // Same queries, in the same order, as the XML version.
        foreach(array(
            array('Cunning', 'cunning', 2),
            array('Tenacity', 'tenacity', 1),
            array('Ferocity', 'ferocity', 0),
        ) as $tab) {
            $name = Armory::$aDB->selectCell(
                "SELECT `name_" . Armory::GetLocale()
                . "` FROM `ARMORYDBPREFIX_petcalc`"
                . " WHERE `id` < 0 AND `key`='" . $tab[1] . "'");
            $families = $utils->GetPetTalentCalculatorData($tab[1]);
            $petTabs[] = array(
                'key' => $tab[0],
                'name' => $name,
                'order' => $tab[2],
                'families' => is_array($families) ? $families : array(),
            );
        }
    }

    header('Content-Type: text/html; charset=UTF-8');
    echo ArmoryHtmlTalentCalcPage(Armory::GetLocale(), $petMode,
        $petMode ? $pet_id : $class_id, $talStr, $petTabs);
    exit;
}
