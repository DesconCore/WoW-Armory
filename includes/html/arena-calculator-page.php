<?php

/**
 * HTML arena points calculator page.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/tools/arena-calculator.xsl used to produce --
 * same tools tabs, three calculators, pinned-profile sidebar,
 * season item-cost legends (from _data/arenacost.xml), formulae
 * and calculator JavaScript -- inside the same interior page
 * shell, but without building XML or running an XSLT transform.
 * The pinned profile still loads character-sheet.xml with
 * armory_raw=1, as the XSLT script did.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/arena-shared-page.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** One arenaCalc string, escaped. */
function ArmoryHtmlArenaCalcStr($lang, $id) {
    return ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arenaCalc', $id));
}

/**
 * Season item-cost data from _data/arenacost.xml, as a list of
 * array('key' => ..., 'defaultPoints' => ..., 'usesArenaPoints'
 * => bool, 'children' => list of array('tag' => ..., 'attrs' =>
 * array(...))) in document order.
 */
function ArmoryHtmlArenaCalcSeasons() {
    $seasons = array();
    $doc = ArmoryHtmlLoadXml('_data/arenacost.xml');
    if(!$doc) {
        return $seasons;
    }
    foreach($doc->getElementsByTagName('season') as $seasonNode) {
        $children = array();
        foreach($seasonNode->childNodes as $child) {
            if($child->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }
            $attrs = array();
            foreach($child->attributes as $attr) {
                $attrs[$attr->nodeName] = $attr->nodeValue;
            }
            $children[] = array('tag' => $child->nodeName,
                'attrs' => $attrs);
        }
        $seasons[] = array(
            'key' => $seasonNode->getAttribute('key'),
            'defaultPoints' => $seasonNode->getAttribute('defaultPoints'),
            'usesArenaPoints' =>
                $seasonNode->getAttribute('usesArenaPoints') === '1',
            'children' => $children,
        );
    }
    return $seasons;
}

/** Calculator body (arena-calculator.xsl selectTeamTypeData). */
function ArmoryHtmlArenaCalculatorContent($lang, $seasons) {
    $lang = ArmoryHtmlValidLang($lang);
    if(!is_array($seasons)) {
        $seasons = array();
    }

    $html = '<div id="dataElement">' . "\n"
        . '<div class="parchment-top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="list">' . "\n"
        . ArmoryHtmlArenaTabs($lang, 'tools', 'arenaCalculator', '')
        . '<div class="full-list">' . "\n"
        . '<div class="info-pane">' . "\n"
        . '<div class="profile-wrapper">' . "\n"
        . '<blockquote><b class="iarenateams"><h4>'
        . '<a href="battlegroups.xml">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'arena'))
        . '</a></h4><h3>'
        . ArmoryHtmlArenaCalcStr($lang, 'title')
        . '</h3></b></blockquote>' . "\n"
        . '<div class="sidebarstretch">' . "\n"
        . '<div class="arenacalc">' . "\n"
        . '<div style="position:relative; z-index:9999;">' . "\n"
        . '<div class="crosshairsketch"></div>' . "\n"
        . '</div>' . "\n"
        . '<div class="maincontent">' . "\n"
        . ArmoryHtmlArenaCalcSelect($lang)
        . ArmoryHtmlArenaCalcCalculators($lang)
        . '</div>' . "\n"
        . ArmoryHtmlArenaCalcSidebar($lang, $seasons)
        . '<div class="clear"></div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . ArmoryHtmlArenaCalcFormulae($lang)
        . '<script type="text/javascript">' . "\n"
        . ArmoryHtmlArenaCalcScript($lang, $seasons)
        . '</script>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** Calculator category selector (Points / Rating / Time). */
function ArmoryHtmlArenaCalcSelect($lang) {
    $categories = array(
        array('id' => 'classPoints', 'class' => 'calculatorActive',
              'button' => 'button1bg',
              'onclick' => "javascript:showCat('Points'); return false;",
              'title' => 'calc.arenaPoints',
              'question' => 'calc.arenaPoints.question'),
        array('id' => 'classRating', 'class' => 'calculatorInactive',
              'button' => 'button2bg',
              'onclick' => "javascript:showCat('Rating'); "
                  . "calcRating(document.getElementById('inputRatingPointsNeeded').value);return false;",
              'title' => 'calc.rating',
              'question' => 'calc.rating.question'),
        array('id' => 'classTime', 'class' => 'calculatorInactive',
              'button' => 'button3bg',
              'onclick' => "javascript:showCat('Time'); "
                  . "calcGoal(document.getElementById('inputGoalPointsDesired').value, "
                  . "document.getElementById('inputAverageRatingGoal').value); return false;",
              'title' => 'calc.time',
              'question' => 'calc.time.question'),
    );
    $html = '<div class="calc-select">' . "\n"
        . '<h1>' . ArmoryHtmlArenaCalcStr($lang, 'selectCalc')
        . '</h1>' . "\n"
        . '<ul>' . "\n";
    foreach($categories as $category) {
        $html .= '<li class="' . $category['class'] . '" id="'
            . $category['id'] . '">'
            . '<a href="#" class="' . $category['button']
            . '" onClick="' . ArmoryHtmlEsc($category['onclick']) . '">'
            . '<div>'
            . '<h2>' . ArmoryHtmlArenaCalcStr($lang, $category['title'])
            . '</h2>'
            . '<h3>'
            . ArmoryHtmlArenaCalcStr($lang, $category['question'])
            . '</h3>'
            . '</div></a></li>' . "\n";
    }
    $html .= '</ul>' . "\n"
        . '<div class="clear"></div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** The three calculator panels. */
function ArmoryHtmlArenaCalcCalculators($lang) {
    $html = '<div class="calculator">' . "\n"
        . '<div class="calculator-botbg">' . "\n"
        . '<div class="calculator-topbg">' . "\n"
        . '<div style="height:600px">' . "\n";

    // Points from rating.
    $html .= '<div id="hidePoints">' . "\n"
        . '<h4>'
        . ArmoryHtmlArenaCalcStr($lang, 'calc.arenaPoints.question')
        . '</h4>' . "\n"
        . '<div class="redrow">'
        . '<span class="red-label">'
        . ArmoryHtmlArenaCalcStr($lang, 'ratingColon') . '</span>'
        . '<div><input onFocus="this.select()" value="0" id="inputRating" '
        . 'name="inputRating" type="text" size="4" '
        . 'onKeyUp="javascript: traverseNames(this.name, this.value); '
        . 'calcPoints(this.value);" /></div>'
        . '</div>' . "\n"
        . '<ul>' . "\n";
    foreach(array('Two' => 'twoVcolon', 'Three' => 'threeVcolon',
            'Five' => 'fiveVcolon') as $suffix => $labelId) {
        $html .= '<li><span>'
            . ArmoryHtmlArenaCalcStr($lang, 'arenapoints')
            . '</span><div><h5>'
            . ArmoryHtmlArenaCalcStr($lang, $labelId)
            . '</h5><h6 id="replace' . $suffix . '">0</h6></div></li>'
            . "\n";
    }
    $html .= '</ul>' . "\n"
        . '</div>' . "\n";

    // Rating needed for an item.
    $html .= '<div id="hideRating" style="display:none;">' . "\n"
        . '<h4>' . ArmoryHtmlArenaCalcStr($lang, 'calc.rating.question')
        . '</h4>' . "\n"
        . '<div id="hideRatingCalc" style="display:block;" class="equation">'
        . ArmoryHtmlArenaCalcEquation($lang, 'inputArmorCost',
            'inputCurrentPoints', 'inputRatingPointsNeeded',
            'calcDiffRating();', 'calcRating(this.value);')
        . '</div>' . "\n"
        . '<div class="ratingtable">' . "\n"
        . '<div class="ratingweeks">'
        . '<span>' . ArmoryHtmlArenaCalcStr($lang, 'numWeeks') . '</span>'
        . '<ul>' . "\n";
    for($week = 1; $week <= 12; $week++) {
        $html .= '<li>'
            . ArmoryHtmlArenaCalcStr($lang, 'week' . $week)
            . '</li>' . "\n";
    }
    $html .= '</ul></div>' . "\n";
    foreach(array('Two' => 'avgtwo', 'Three' => 'avgthree',
            'Five' => 'avgfive') as $suffix => $labelId) {
        $html .= '<div class="ratingbracket"'
            . ($suffix === 'Five' ? ' style="margin-right:0;"' : '')
            . '><span>' . ArmoryHtmlArenaCalcStr($lang, $labelId)
            . '</span><ul>' . "\n";
        for($week = 1; $week <= 12; $week++) {
            $html .= '<li><span id="replaceRating' . $suffix . $week
                . '">0</span></li>' . "\n";
        }
        $html .= '</ul></div>' . "\n";
    }
    $html .= '</div>' . "\n"
        . '<div class="clear"></div>' . "\n"
        . '</div>' . "\n";

    // Time to reach an item.
    $html .= '<div id="hideTime" style="display:none;">' . "\n"
        . '<h4>' . ArmoryHtmlArenaCalcStr($lang, 'calc.time.question')
        . '</h4>' . "\n"
        . '<div id="hideTimeCalc" style="display:block;" class="equation">'
        . ArmoryHtmlArenaCalcEquation($lang, 'inputArmorCostGoal',
            'inputCurrentPointsGoal', 'inputGoalPointsDesired',
            'calcDiffGoal();',
            'calcGoal(this.value, '
                . 'document.getElementById(\'inputAverageRatingGoal\').value); '
                . 'calcItemCost(eval(this.value));')
        . '</div>' . "\n"
        . '<div class="redrow">'
        . '<span class="red-label">'
        . ArmoryHtmlArenaCalcStr($lang, 'averageRatingColon') . '</span>'
        . '<div><input onFocus="this.select();" value="0" '
        . 'name="inputRating" id="inputAverageRatingGoal" type="text" '
        . 'size="4" onKeyUp="javascript: traverseNames(this.name, '
        . 'this.value); calcDiffGoal();" /></div>'
        . '</div>' . "\n"
        . '<ul>' . "\n";
    foreach(array('Two' => 'twoVcolon', 'Three' => 'threeVcolon',
            'Five' => 'fiveVcolon') as $suffix => $labelId) {
        $html .= '<li><div><h5>'
            . ArmoryHtmlArenaCalcStr($lang, $labelId)
            . '</h5><h6 id="replace' . $suffix
            . 'Goal">0</h6></div></li>' . "\n";
    }
    $html .= '</ul>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/**
 * Item cost / current points / points needed equation table,
 * shared by the Rating and Time panels.
 */
function ArmoryHtmlArenaCalcEquation($lang, $costId, $haveId, $neededId,
        $diffCall, $neededCall) {
    return '<table>' . "\n"
        . '<tr>'
        . '<td class="eqlabel"><span class="teal-label">'
        . ArmoryHtmlArenaCalcStr($lang, 'itemCostColon') . '</span></td>'
        . '<td rowspan="5" style="width:61px;"></td>'
        . '<td class="equation-input"><input value="0" '
        . 'name="inputItemCost" '
        . 'onFocus="this.select(); focusCalcPointsNeeded();" id="'
        . $costId . '" type="text" size="4" '
        . 'onKeyUp="javascript: traverseNames(this.name, this.value); '
        . $diffCall . '" /></td>'
        . '</tr>' . "\n"
        . '<tr><td colspan="3" class="eqspacer1"></td></tr>' . "\n"
        . '<tr>'
        . '<td class="eqlabel"><span class="green-label">'
        . ArmoryHtmlArenaCalcStr($lang, 'haveArenaPointsColon')
        . '</span></td>'
        . '<td class="equation-input"><input value="0" '
        . 'name="inputHavePoints" '
        . 'onFocus="this.select(); focusCalcPointsNeeded();" id="'
        . $haveId . '" type="text" size="4" '
        . 'onKeyUp="javascript: traverseNames(this.name, this.value); '
        . $diffCall . ' check5000error(this.value);" /></td>'
        . '</tr>' . "\n"
        . '<tr><td colspan="3" class="eqspacer2"></td></tr>' . "\n"
        . '<tr>'
        . '<td class="eqlabel"><span class="brown-label">'
        . ArmoryHtmlArenaCalcStr($lang, 'pointsNeededColon')
        . '</span></td>'
        . '<td class="equation-input"><input value="0" '
        . 'name="inputPointsNeeded" class="inputUnfocus" '
        . 'onFocus="this.select(); focusPointsNeeded();" id="'
        . $neededId . '" type="text" size="4" '
        . 'onKeyUp="javascript: traverseNames(this.name, this.value); '
        . $neededCall . '" /></td>'
        . '</tr>' . "\n"
        . '</table>' . "\n";
}

/** Reference-sheet sidebar: pinned profile and item costs. */
function ArmoryHtmlArenaCalcSidebar($lang, $seasons) {
    $html = '<div class="sidebar">' . "\n"
        . '<h1><div><span>'
        . ArmoryHtmlArenaCalcStr($lang, 'referenceSheet')
        . '</span></div></h1>' . "\n"
        . '<div class="sidebar-padding">' . "\n"
        . '<div class="sidebar-module pinned-player" id="hideOpera">' . "\n"
        . '<h2><span></span>'
        . '<a href="updates.xml#anchorpinprofile" id="hideWhatPin">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.whatsthis'))
        . '</a>'
        . ArmoryHtmlArenaCalcStr($lang, 'pinnedProfile')
        . '</h2>' . "\n"
        . '<div class="sidebar-module-bot">' . "\n"
        . '<div class="profile-name">'
        . '<span id="replacePinName" class="playername"><strong>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'login',
            'armory.login.mustlogin'))
        . '</strong></span>'
        . '<span id="replacePinGuild"></span>'
        . '</div>' . "\n"
        . '<table id="colorRating" class="ratings-on">' . "\n"
        . '<tr><td></td><td>'
        . ArmoryHtmlArenaCalcStr($lang, 'rating') . '</td><td>'
        . ArmoryHtmlArenaCalcStr($lang, 'points') . '</td></tr>' . "\n";
    foreach(array(2 => 'armory.labels.2v2', 3 => 'armory.labels.3v3',
            5 => 'armory.labels.5v5') as $size => $labelId) {
        $html .= '<tr>'
            . '<td><a id="href' . $size . '" class="arenalinkoff">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', $labelId))
            . '</a>' . ArmoryHtmlArenaCalcStr($lang, 'colon') . '</td>'
            . '<td name="colorRating" class="pinned-redbg">'
            . '<span id="replace' . $size . 'Rating">-</span></td>'
            . '<td><span id="replace' . $size . 'Points">-</span></td>'
            . '</tr>' . "\n";
    }
    $html .= '<tr><td colspan="3" class="table-seperator"></td></tr>' . "\n"
        . '<tr><td colspan="2">'
        . ArmoryHtmlArenaCalcStr($lang, 'haveArenaPointsColon')
        . '</td><td id="colorHavePoints">'
        . '<span id="replaceCurrentPoints">-</span></td></tr>' . "\n"
        . '</table>' . "\n"
        . '<p>' . ArmoryHtmlArenaStrHtml($lang, 'arenaCalc',
            'disclaimer.stats') . '</p>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";

    $html .= '<div class="sidebar-module legend">' . "\n"
        . '<h2><span></span>'
        . ArmoryHtmlArenaCalcStr($lang, 'title.itemCosts')
        . '</h2>' . "\n"
        . '<div id="divItemCosts" class="sidebar-module-bot">' . "\n"
        . '<select onChange="showHideLegend(this.value); return false">'
        . "\n";
    foreach($seasons as $season) {
        $html .= '<option value="' . ArmoryHtmlEsc($season['key']) . '">'
            . ArmoryHtmlArenaCalcStr($lang, 'items.' . $season['key'])
            . '</option>' . "\n";
    }
    $html .= '</select><br />' . "\n";
    foreach($seasons as $season) {
        $html .= ArmoryHtmlArenaCalcSeasonLegend($lang, $season);
    }
    $html .= '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** One season's item-cost legend (arenaItems/season template). */
function ArmoryHtmlArenaCalcSeasonLegend($lang, $season) {
    $html = '<div id="hideLegend' . ArmoryHtmlEsc($season['key'])
        . '" class="hideLegend" style="display: none;">' . "\n"
        . '<table>' . "\n";
    foreach($season['children'] as $child) {
        $attrs = $child['attrs'];
        switch($child['tag']) {
            case 'honor':
                $honorOne = ArmoryHtmlPrintf(
                    ArmoryHtmlStrNode($lang, 'arenaCalc', 'honorone'),
                    array(1 => $season['key']));
                $honorTwo = ArmoryHtmlPrintf(
                    ArmoryHtmlStrNode($lang, 'arenaCalc', 'honortwo'),
                    array(1 => $season['key']));
                $seasonLink = ArmoryHtmlPrintf(
                    ArmoryHtmlStrNode($lang, 'arenaCalc', 'seasononelink'),
                    array(1 => $season['key']));
                $html .= '<tr><td colspan="2"><span>'
                    . $honorOne . '<p></p>' . $honorTwo . '<p></p>'
                    . '<a href="search.xml?fl%5Bsource%5D=pvpAlliance'
                    . '&amp;fl%5Bpvp%5D=arena'
                    . ArmoryHtmlEsc($season['key'])
                    . '&amp;fl%5Btype%5D=all&amp;searchType=items">'
                    . $seasonLink . '</a>'
                    . '</span><p></p></td></tr>' . "\n";
                break;
            case 'weapon':
                $html .= '<tr>'
                    . '<td class="itemtype-label"><span>'
                    . ArmoryHtmlArenaCalcStr($lang, 'weapons')
                    . '</span></td>'
                    . '<td class="itemcost-label"><span>'
                    . ArmoryHtmlArenaCalcStr($lang, 'itemCost')
                    . '</span></td></tr>' . "\n";
                break;
            case 'armor':
                $html .= '<tr><td colspan="2" class="itemcost-bot"></td></tr>'
                    . "\n"
                    . '<tr>'
                    . '<td class="itemtype-label"><span>'
                    . ArmoryHtmlArenaCalcStr($lang, 'armor')
                    . '</span></td>'
                    . '<td class="itemcost-label"><span>'
                    . ArmoryHtmlArenaCalcStr($lang, 'itemCost')
                    . '</span></td></tr>' . "\n";
                break;
            case 'end':
                $html .= '<tr><td colspan="2" class="itemcost-bot"></td></tr>'
                    . "\n";
                break;
            case 'item':
                $cost = str_replace('or',
                    ArmoryHtmlStr($lang, 'arenaCalc', 'or'),
                    isset($attrs['cost']) ? $attrs['cost'] : '');
                $html .= '<tr>'
                    . '<td class="itemcost-type"><a href="'
                    . ArmoryHtmlEsc(isset($attrs['url']) ? $attrs['url'] : '')
                    . '">'
                    . ArmoryHtmlArenaCalcStr($lang,
                        isset($attrs['key']) ? $attrs['key'] : '')
                    . '</a></td>'
                    . '<td class="itemcost-cost">'
                    . ArmoryHtmlEsc($cost) . '</td></tr>' . "\n";
                break;
            default:
                // No template matched other arenacost children;
                // they have no text content to show.
                break;
        }
    }
    $html .= '</table>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** Arena point formulae box. */
function ArmoryHtmlArenaCalcFormulae($lang) {
    $decimal = ArmoryHtmlArenaCalcStr($lang, 'decimal');
    $points = '<span class="pointscolor">'
        . ArmoryHtmlArenaCalcStr($lang, 'points') . '</span>';
    $rating = '<span class="ratingcolor">'
        . ArmoryHtmlArenaCalcStr($lang, 'rating') . '</span>';
    return '<div class="rlbox2 aboutarena">' . "\n"
        . '<div>' . "\n"
        . '<h1>' . ArmoryHtmlArenaCalcStr($lang, 'title.formulae')
        . '</h1>' . "\n"
        . '<div class="formulae">' . "\n"
        . '<table>' . "\n"
        . '<tr>'
        . '<td class="formula-label1">'
        . ArmoryHtmlArenaStrHtml($lang, 'arenaCalc', 'formula.ifrating')
        . ' &#8804; 1500</td>'
        . '<td>&#8594;</td>'
        . '<td class="formula-label2">' . $points . ' &#61;</td>'
        . '<td colspan="3" style="padding-left:0;">[ '
        . $decimal . '22 &#215; ' . $rating . ' + 14 ]</td>'
        . '</tr>' . "\n"
        . '<tr>'
        . '<td colspan="3" class="formula-label2 formula-spacer">'
        . ArmoryHtmlArenaStrHtml($lang, 'arenaCalc', 'ninerepeating1')
        . '</td>'
        . '<td colspan="3" class="formula-spacer" style="padding-left:0;">'
        . ArmoryHtmlArenaStrHtml($lang, 'arenaCalc', 'ninerepeating2')
        . '</td>'
        . '</tr>' . "\n"
        . '<tr>'
        . '<td class="formula-label1">'
        . ArmoryHtmlArenaStrHtml($lang, 'arenaCalc', 'formula.ifrating')
        . ' &#62; 1500</td>'
        . '<td>&#8594;</td>'
        . '<td class="formula-label2">' . $points . ' &#61;</td>'
        . '<td class="lfloor"></td>'
        . '<td class="formula-division">'
        . '<div>1511' . $decimal . '26</div>'
        . '<div class="hr"><hr /></div>'
        . '<div>1 + 1639' . $decimal . '28 &#215; 2' . $decimal
        . '71828 <sup>-0' . $decimal . '00412 &#215; ' . $rating
        . '</sup></div></td>'
        . '<td class="rfloor"></td>'
        . '</tr>' . "\n"
        . '</table>' . "\n"
        . '</div>' . "\n"
        . '<div class="penalty">' . "\n"
        . '<table>' . "\n"
        . '<tr><td class="penalty-title">'
        . ArmoryHtmlArenaStrHtml($lang, 'arenaCalc', 'penalty.title')
        . '</td><td>'
        . ArmoryHtmlArenaStrHtml($lang, 'arenaCalc', 'penalty.two')
        . '</td></tr>' . "\n"
        . '<tr><td></td><td>'
        . ArmoryHtmlArenaStrHtml($lang, 'arenaCalc', 'penalty.three')
        . '</td></tr>' . "\n"
        . '</table>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
}

/**
 * Calculator JavaScript from arena-calculator.xsl, with the
 * localized "impossible"/week strings and the season values the
 * XSLT inserted.
 */
function ArmoryHtmlArenaCalcScript($lang, $seasons) {
    $removeLines = '';
    $addLines = '';
    foreach($seasons as $season) {
        if($season['usesArenaPoints']) {
            $removeLines .= "$('#hideLegend" . $season['key']
                . "').removeClass('itemson');\n";
            $addLines .= "$('#hideLegend" . $season['key']
                . "').addClass('itemson');\n";
        }
    }
    $firstSeason = isset($seasons[0]) ? $seasons[0] : array(
        'key' => '', 'defaultPoints' => '');
    $script = <<<'JS'
function calcItemCost(thePointsNeeded){
	if (thePointsNeeded == '' || thePointsNeeded == 0 || !thePointsNeeded) {
		document.getElementById('inputArmorCostGoal').value = 0;
		document.getElementById('inputArmorCost').value = 0;	
	} else {
		document.getElementById('inputArmorCostGoal').value = eval(document.getElementById('inputCurrentPointsGoal').value) + eval(thePointsNeeded);
		document.getElementById('inputArmorCost').value = eval(document.getElementById('inputCurrentPointsGoal').value) + eval(thePointsNeeded);
	}

}

function traverseNames(elemName, theValue){
	var tempArray = document.getElementsByName(elemName);
	for (var i = 0; i < tempArray.length; i++) {
		tempArray[i].value = theValue;
	}
}

function calcDiffRating() {
	var armorCost = document.getElementById('inputArmorCost').value;
	var currentPoints = document.getElementById('inputCurrentPoints').value;
	if (armorCost) {
		if (!currentPoints)
			currentPoints = 0;
		var diff = armorCost - currentPoints;
		if (diff >= 0) {
			calcRating(diff);
			document.getElementById('inputRatingPointsNeeded').value = diff;
			document.getElementById('inputGoalPointsDesired').value = diff;
		} else {
			calcRating(diff);		
			document.getElementById('inputRatingPointsNeeded').value = 0;	
			document.getElementById('inputGoalPointsDesired').value = 0;			
		}
	} else {
			calcRating(0);
			document.getElementById('inputRatingPointsNeeded').value = 0;	
			document.getElementById('inputGoalPointsDesired').value = 0;			
	}
}

function focusPointsNeeded() {
	document.getElementById('inputArmorCost').className = 'inputUnfocus';
	document.getElementById('inputCurrentPoints').className = 'inputUnfocus';
	document.getElementById('inputRatingPointsNeeded').className = 'inputFocus';
	
	document.getElementById('inputArmorCostGoal').className = 'inputUnfocus';
	document.getElementById('inputCurrentPointsGoal').className = 'inputUnfocus';
	document.getElementById('inputGoalPointsDesired').className = 'inputFocus';

}

function focusCalcPointsNeeded() {
	document.getElementById('inputArmorCost').className = 'inputFocus';
	document.getElementById('inputCurrentPoints').className = 'inputFocus';
	document.getElementById('inputRatingPointsNeeded').className = 'inputUnfocus';
	
	document.getElementById('inputArmorCostGoal').className = 'inputFocus';
	document.getElementById('inputCurrentPointsGoal').className = 'inputFocus';
	document.getElementById('inputGoalPointsDesired').className = 'inputUnfocus';
}

function pointCalculator(theRating, theSize) {
	var thePenalty;
	var theRatingUsed = theRating;
	if (theSize == 2)
		thePenalty = .24;
	else if (theSize == 3)
		thePenalty = .12;
	else
		thePenalty = 0;
	
	if (isNaN(theRatingUsed) || theRatingUsed < 1500) 
		theRatingUsed = 1500;
		
	if (theRatingUsed <= 0) {
		return 0;
	} else if (theRatingUsed <= 1500) {
		temp = 0.22 * eval(theRatingUsed) + 14;
    	return Math.round(temp * (1 - thePenalty));
	} else {
		temp = 1511.26 / (1 + 1639.28 * Math.pow(2.71828, (-0.00412 * eval(theRatingUsed))));
    	return Math.floor(temp * (1 - thePenalty));
	}

}

function check5000error(havePoints) {

	var nameArray = document.getElementsByName('error5000');
/*	
	if (havePoints > 5000) {
		nameArray[0].style.display = "block";
		nameArray[1].style.display = "block";		
	} else {
		nameArray[0].style.display = "none";
		nameArray[1].style.display = "none";		
	}*/
}

function calcPoints(rating) {
	var pointsArray = new Array();
	var temp;
	
   	pointsArray[0] = pointCalculator(rating, 2);
   	pointsArray[1] = pointCalculator(rating, 3);
   	pointsArray[2] = pointCalculator(rating, 5);
	
	document.getElementById("replaceTwo").innerHTML = pointsArray[0];
	document.getElementById("replaceThree").innerHTML = pointsArray[1];
	document.getElementById("replaceFive").innerHTML = pointsArray[2];
	
	return pointsArray;	
}

function calcRating(points) {
	var tempArray = new Array();
	var displayNumWeeks = 12;
	var armorCost = eval(document.getElementById('inputCurrentPoints').value) + eval(points);
	var inputArmorCost = document.getElementById('inputArmorCost').value;
	
	if (inputArmorCost == "") {
	} else if (inputArmorCost == 0 && document.getElementById('inputRatingPointsNeeded').value == 0){
	} else if (isNaN(armorCost)) {
		document.getElementById('inputArmorCost').value = points;
		document.getElementById('inputArmorCostGoal').value = points;
	} else {
		document.getElementById('inputArmorCost').value = armorCost;
		document.getElementById('inputArmorCostGoal').value = armorCost;
	}
		
	for (var i = 1; i <= displayNumWeeks; i++) {
		tempArray = calcRatingFunc(Math.ceil(points/i));
		document.getElementById("replaceRatingTwo"+i).innerHTML = tempArray[0];
		document.getElementById("replaceRatingThree"+i).innerHTML = tempArray[1];
		document.getElementById("replaceRatingFive"+i).innerHTML = tempArray[2];
	}
}

function calcRatingFunc(points) {
/* used by calcRating */
	var pointsArray = new Array();
	
	if (!points)
		points = 0;
	
//2v2	
	if (points <= 261) {
    	pointsArray[0] = Math.floor(((eval(points) / (1 - .24) - 14)/0.22)) - 2;
	} else {
    	pointsArray[0] = Math.ceil((Math.log((1511.26/(points / (1 - .24)) - 1)/1639.28))/(Math.log(2.71828))/-0.00412);
	}

//3v3
	if (points <= 303) {
    	pointsArray[1] = Math.floor(((eval(points) / (1 - .12) - 14)/0.22)) - 2;	
	} else {
    	pointsArray[1] = Math.ceil((Math.log((1511.26/(points / (1 - .12)) - 1)/1639.28))/(Math.log(2.71828))/-0.00412);	
	}
	
	
//5v5	
	if (points <= 344) {
    	pointsArray[2] = Math.floor((eval(points) - 14)/0.22) - 2;
	} else {
    	pointsArray[2] = Math.ceil((Math.log((1511.26/points - 1)/1639.28))/(Math.log(2.71828))/-0.00412);
	}
	
	if (pointsArray[0] < 0)
		pointsArray[0] = 0;
	if (pointsArray[1] < 0)
		pointsArray[1] = 0;
	if (pointsArray[2] < 0)
		pointsArray[2] = 0;				

	if (isNaN(pointsArray[0]))
		pointsArray[0] = "__IMPOSSIBLE__";
	if (isNaN(pointsArray[1]))
		pointsArray[1] = "__IMPOSSIBLE__";
	if (isNaN(pointsArray[2]))
		pointsArray[2] = "__IMPOSSIBLE__";
	
	return pointsArray;
}

function calcGoal(pointsDesired, averageRating) {
	var pointsRecieved = new Array();
	
	if (averageRating) {
		pointsReceived = calcPoints(averageRating);
		if (pointsReceived[0] != 0) {
			document.getElementById('replaceTwoGoal').innerHTML = printWeeks(Math.ceil(pointsDesired/pointsReceived[0]));
			document.getElementById('replaceThreeGoal').innerHTML = printWeeks(Math.ceil(pointsDesired/pointsReceived[1]));
			document.getElementById('replaceFiveGoal').innerHTML = printWeeks(Math.ceil(pointsDesired/pointsReceived[2]));
		} else {
			document.getElementById('replaceTwoGoal').innerHTML = "__WEEK0__";
			document.getElementById('replaceThreeGoal').innerHTML = "__WEEK0__";
			document.getElementById('replaceFiveGoal').innerHTML = "__WEEK0__";
		}		
	}
}

function calcDiffGoal() {
	var armorCost = document.getElementById('inputArmorCostGoal').value;
	var currentPoints = document.getElementById('inputCurrentPointsGoal').value;
	var averageRating = document.getElementById('inputAverageRatingGoal').value;	
	
	var diff = armorCost - currentPoints;	
	
	if (diff <= 0)
		diff = 0;
	
	if (diff >= 0) {
		document.getElementById('inputRatingPointsNeeded').value = diff;
		document.getElementById('inputGoalPointsDesired').value = diff;		
	} else {
		return false;
	}
	
	if (averageRating) {
		calcGoal(diff, averageRating);
	}
}



function showCat(whichDiv){

	document.getElementById('colorRating').className = "";
	
	document.getElementById('colorHavePoints').className = "";	

	__SEASON_REMOVE__

	document.getElementById('hidePoints').style.display = "none";
	document.getElementById('hideRating').style.display = "none";
	document.getElementById('hideTime').style.display = "none";		
	
	document.getElementById('classPoints').className = "calculatorInactive";
	document.getElementById('classRating').className = "calculatorInactive";
	document.getElementById('classTime').className = "calculatorInactive";
	
	document.getElementById('hide'+whichDiv).style.display = "";	
	document.getElementById('class'+whichDiv).className = "calculatorActive";
	
	if (whichDiv == "Points" || whichDiv == "Time") {
		document.getElementById('colorRating').className = "ratings-on";
	}
	
	if (whichDiv == "Rating" || whichDiv == "Time") {
		document.getElementById('colorHavePoints').className = "pinned-greenbg";
	__SEASON_ADD__
	}
	
}


function showHideLegend(whichSeason) {
	$('#divItemCosts .hideLegend').css('display', 'none');
	$('#hideLegend' + whichSeason).css('display', '');
}



   var http_request = false;
   function makeRequest(url, parameters) {
      http_request = false;
      if (window.XMLHttpRequest) { // Mozilla, Safari,...
         http_request = new XMLHttpRequest();
         if (http_request.overrideMimeType) {
            http_request.overrideMimeType('text/xml');
         }
      } else if (window.ActiveXObject) { // IE
         try {
            http_request = new ActiveXObject("Msxml2.XMLHTTP");
         } catch (e) {
            try {
               http_request = new ActiveXObject("Microsoft.XMLHTTP");
            } catch (e) {}
         }
      }
      if (!http_request) {
         alert('Cannot create XMLHTTP instance');
         return false;
      }
      http_request.onreadystatechange = alertContents;
      http_request.open('GET', url + parameters, true);
      http_request.send(null);
   }
//<![CDATA[
   function alertContents() {
      if (http_request.readyState == 4) {
         if (http_request.status == 200) {

            var xmldoc = http_request.responseXML;
            if(!xmldoc || !xmldoc.getElementsByTagName('character')[0])
                return;
			
			var arenaPointsTest = xmldoc.getElementsByTagName('arenacurrency')[0];
			
			if (arenaPointsTest)
            	arenaPoints = arenaPointsTest.getAttribute("value");
			else
				arenaPoints = 0;
			
            var guildName = xmldoc.getElementsByTagName('character')[0].getAttribute("guildName");
            var guildUrl = xmldoc.getElementsByTagName('character')[0].getAttribute("guildUrl");

			if (guildName)
				document.getElementById('replacePinGuild').innerHTML = '<<a href = "guild-info.xml?'+ guildUrl +'">'+ guildName +'</a>>';
			
            var ratingsArrayTemp = new Array();
			ratingsArrayTemp = xmldoc.getElementsByTagName('arenaTeam');
			
			var ratingsArray = new Array();
			
			var pointMaker = new Array();
			pointMaker[0] = [0, 0];
			for (var i = 0; i < ratingsArrayTemp.length; i++) {
				ratingsArray[i] = [ratingsArrayTemp[i].getAttribute("size"), ratingsArrayTemp[i].getAttribute("rating"), pointCalculator(ratingsArrayTemp[i].getAttribute("rating"), ratingsArrayTemp[i].getAttribute("size"))]
				if (ratingsArray[i][2] > pointMaker[0][1])
					pointMaker[0] = [ratingsArray[i][0], ratingsArray[i][2]]
				document.getElementById('replace'+ ratingsArray[i][0] +'Rating').innerHTML = ratingsArray[i][1];
				document.getElementById('replace'+ ratingsArray[i][0] +'Points').innerHTML = ratingsArray[i][2]; 
				document.getElementById('href'+ratingsArray[i][0]).href = "team-info.xml?"+ ratingsArrayTemp[i].getAttribute("url");
				document.getElementById('href'+ratingsArray[i][0]).className = "jeffon";
			}

			if (pointMaker[0][0])
				document.getElementById('replace'+ pointMaker[0][0] +'Points').innerHTML = "<strong>"+pointMaker[0][1] +"</strong>";

			document.getElementById('inputCurrentPoints').value = arenaPoints;
			document.getElementById('inputCurrentPointsGoal').value = arenaPoints;
			document.getElementById('replaceCurrentPoints').innerHTML = arenaPoints;			
         } else {
            alert('There was a problem with the request.');
         }
      }
   }
   
//add primary profile
if(isLoggedIn){
	var loggedInCharUrl = $(".userName").attr("href");
	var loggedInCharName = $(".userName").html();
	
	try{
		loggedInCharUrl = loggedInCharUrl.substr(loggedInCharUrl.indexOf(".xml")+4);	
	
		// armory_raw: this loader parses the raw XML itself; without
		// it the server now returns the rendered HTML page instead.
		makeRequest('character-sheet.xml', loggedInCharUrl + '&armory_raw=1');
	
		document.getElementById('replacePinName').innerHTML = '<a href="character-sheet.xml'+ loggedInCharUrl +'">'+ loggedInCharName + '</a>';
		document.getElementById('hideWhatPin').style.display = "none";
	}catch(e){}
}else{

	document.getElementById('hideWhatPin').style.display = "none";
}

   


//]]>

var gTotalSeasons = __TOTAL_SEASONS__;
document.getElementById('hideLegend'+gTotalSeasons).style.display = "block";

var gBaseArenaPoints = __BASE_ARENA_POINTS__;
document.getElementById("inputRating").value = gBaseArenaPoints;
document.getElementById("inputAverageRatingGoal").value = gBaseArenaPoints;

calcPoints(gBaseArenaPoints);

if (Browser.opera || Browser.safari)
	document.getElementById('hideOpera').style.display = "none";
JS;
    return str_replace(
        array('__IMPOSSIBLE__', '__WEEK0__', '__SEASON_REMOVE__',
              '__SEASON_ADD__', '__TOTAL_SEASONS__',
              '__BASE_ARENA_POINTS__'),
        array(substr(ArmoryHtmlArenaJsStr(
                  ArmoryHtmlStr($lang, 'arenaCalc', 'impossible')), 1, -1),
              substr(ArmoryHtmlArenaJsStr(
                  ArmoryHtmlStr($lang, 'arenaCalc', 'week0')), 1, -1),
              $removeLines, $addLines,
              $firstSeason['key'], $firstSeason['defaultPoints']),
        $script);
}

/** Full calculator page as HTML, same URL/visual as the XML/XSLT version. */
function ArmoryHtmlArenaCalculatorPage($lang) {
    return ArmoryHtmlInteriorPage(
        $lang,
        ArmoryHtmlArenaCalculatorContent($lang,
            ArmoryHtmlArenaCalcSeasons()),
        array('globalSearch' => 1, 'requestUrl' => 'arena-calculator.xml',
            'relatedSrc' => 'ri-arena-calculator.xml'));
}

/** Send the calculator page as HTML and stop. */
function ArmoryHtmlShowArenaCalculatorPage() {
    header('Content-Type: text/html; charset=UTF-8');
    echo ArmoryHtmlArenaCalculatorPage(Armory::GetLocale());
    exit;
}
