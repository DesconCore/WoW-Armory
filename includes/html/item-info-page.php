<?php

/**
 * HTML item info page, including the item tooltip box.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/items/info.xsl (with items/tooltip.xsl and
 * items/utils.xsl) used to produce -- same fact box, tooltip,
 * related-information tables and localized strings, inside the
 * same interior page shell -- but without building page XML or
 * running an XSLT transform. The entry page keeps its data logic
 * and hands the same arrays it used to emit as XML to the renderer
 * below.
 *
 * The tooltip formerly came from an XSLT document() sub-request to
 * item-tooltip.xml; the entry page now generates that tooltip XML
 * directly with Items::ItemTooltip() (no character, as in the
 * sub-request) and passes the parsed itemTooltip node here. The
 * itemSource block stays suppressed, as it was on this page, and
 * the hidden XssName/XssIcon divs keep their empty contents: the
 * XSLT read them from the main page XML, which never had them.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__
        . '/includes/html/page-shell.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** One data value as a string, '' when absent. */
function ArmoryHtmlItemVal($data, $key) {
    return (is_array($data) && isset($data[$key])
        && $data[$key] !== false) ? (string)$data[$key] : '';
}

/** Whether a data key is present at all (XML attribute test). */
function ArmoryHtmlItemHas($data, $key) {
    return is_array($data) && array_key_exists($key, $data)
        && $data[$key] !== null;
}

/** A list data value, empty when absent. */
function ArmoryHtmlItemList($data) {
    return is_array($data) ? array_values($data) : array();
}

/** XPath number-to-string (integers without a decimal point). */
function ArmoryHtmlItemNum($value) {
    if(!is_numeric($value)) {
        return 'NaN';
    }
    $number = (float)$value;
    if($number == floor($number) && abs($number) < 1e15) {
        return (string)(int)$number;
    }
    return rtrim(rtrim(sprintf('%.10F', $number), '0'), '.');
}

/** Sort rows by a numeric key, descending (xsl:sort number). */
function ArmoryHtmlItemSortNumDesc($rows, $key) {
    $rows = ArmoryHtmlItemList($rows);
    usort($rows, function($a, $b) use ($key) {
        $av = is_array($a) && isset($a[$key]) ? $a[$key] : null;
        $bv = is_array($b) && isset($b[$key]) ? $b[$key] : null;
        if(!is_numeric($av) && !is_numeric($bv)) {
            return 0;
        }
        if(!is_numeric($av)) {
            return 1;
        }
        if(!is_numeric($bv)) {
            return -1;
        }
        return $av == $bv ? 0 : ($av < $bv ? 1 : -1);
    });
    return $rows;
}

/** Localized itemInfo string. */
function ArmoryHtmlItemStr($lang, $id) {
    return ArmoryHtmlStr($lang, 'itemInfo', $id);
}

/** Drop chance label (tooltip.xsl printItemDropChance). */
function ArmoryHtmlItemDropChance($lang, $dropRate) {
    if(is_numeric($dropRate) && $dropRate >= 0 && $dropRate <= 6
        && $dropRate == floor($dropRate)) {
        return ArmoryHtmlItemStr($lang,
            'armory.item-info.drop-rate.' . (int)$dropRate);
    }
    return '';
}

/** Creature classification label (info.xsl). */
function ArmoryHtmlItemClassification($lang, $classification) {
    if(is_numeric($classification) && $classification >= 1
        && $classification <= 4
        && $classification == floor($classification)) {
        return ArmoryHtmlStr($lang, 'unsorted',
            'armory.creature.classification.' . (int)$classification);
    }
    return '';
}

/** Money amount with coin icons (info.xsl cost blocks). */
function ArmoryHtmlItemMoney($amount, $ext) {
    if(!is_numeric($amount)) {
        return '';
    }
    $html = '';
    if($amount >= 10000) {
        $html .= ArmoryHtmlItemNum(floor($amount / 10000))
            . '<img src="images/icons/money-gold.' . $ext
            . '" class="pMoney" />';
    }
    if($amount >= 100
        && floor(fmod($amount / 100, 100)) != 0) {
        $html .= ArmoryHtmlItemNum(floor(fmod($amount / 100, 100)))
            . '<img src="images/icons/money-silver.' . $ext
            . '" class="pMoney" />';
    }
    if($amount >= 0 && fmod($amount, 100) != 0) {
        $html .= ArmoryHtmlItemNum(fmod($amount, 100))
            . '<img src="images/icons/money-copper.' . $ext
            . '" class="pMoney" />&#160;';
    }
    return $html;
}

/** setTipText handler attribute with a safely quoted string. */
function ArmoryHtmlItemTipAttr($text) {
    return ' onMouseOver="setTipText('
        . ArmoryHtmlEsc(json_encode((string)$text,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
        . ')"';
}

/* ----------------------------------------------------------------
 * Tooltip rendering (items/tooltip.xsl over the itemTooltip node)
 * ---------------------------------------------------------------- */

/** Child elements of a tooltip node with the given name. */
function ArmoryHtmlItemTipChildren($node, $name) {
    $children = array();
    if($node) {
        foreach($node->childNodes as $child) {
            if($child->nodeType === XML_ELEMENT_NODE
                && $child->nodeName === $name) {
                $children[] = $child;
            }
        }
    }
    return $children;
}

/** First child element with the given name, or null. */
function ArmoryHtmlItemTipChild($node, $name) {
    $children = ArmoryHtmlItemTipChildren($node, $name);
    return count($children) ? $children[0] : null;
}

/** Text of the first child element with the given name. */
function ArmoryHtmlItemTipText($node, $name) {
    $child = ArmoryHtmlItemTipChild($node, $name);
    return $child ? $child->textContent : '';
}

/**
 * Localized word order (tooltip.xsl tooltip-stringorder): the
 * <order> parts of strings.xml, each in its own span.
 */
function ArmoryHtmlItemStringOrder($lang, $orderId, $inserts,
        $mode = '') {
    $doc = ArmoryHtmlLoadXml('_content/'
        . ArmoryHtmlValidLang($lang) . '/strings.xml');
    if(!$doc) {
        return '';
    }
    $xpath = new DOMXPath($doc);
    $parts = $xpath->query("/strs/order[@id='" . $orderId . "']/str");
    if(!$parts) {
        return '';
    }
    $html = '';
    $count = $parts->length;
    $position = 0;
    foreach($parts as $part) {
        $position++;
        $format = $part->getAttribute('format');
        $class = $format === 'italic' ? 'italic'
            : ($format === 'bold' ? 'bold' : '');
        $text = '';
        if($part->hasAttribute('id')) {
            $node = ArmoryHtmlStrNode($lang, null,
                $part->getAttribute('id'));
            $text = $node ? $node->textContent : '';
        }
        else {
            $select = $part->getAttribute('select');
            if(preg_match('/^datainsert([1-4])$/', $select, $m)) {
                $text = isset($inserts[(int)$m[1]])
                    ? $inserts[(int)$m[1]] : '';
            }
            elseif($select === 'itemTooltipMin-Max') {
                $text = isset($inserts[2]) ? $inserts[2] : '';
                if(isset($inserts[3], $inserts[2])
                    && is_numeric($inserts[3])
                    && is_numeric($inserts[2])
                    && $inserts[3] > $inserts[2]) {
                    $text .= '-' . $inserts[3];
                }
            }
            elseif($select === 'itemTooltipStatModifiers'
                || $select === 'itemTooltipResistancesValue') {
                $value = isset($inserts[2]) ? $inserts[2] : '';
                if(is_numeric($value) && $value < 0) {
                    $text = $value;
                }
                elseif(is_numeric($value) && $value > 0) {
                    $text = '+' . $value;
                }
            }
        }
        $html .= '<span class="' . $class . '">'
            . ArmoryHtmlEsc($text)
            . ($position < $count && $part->hasAttribute('space')
                ? '&#160;' : '')
            . '</span>';
    }
    return $html;
}

/** Inventory type label (items/utils.xsl printInventoryType). */
function ArmoryHtmlItemInventoryType($lang, $type, $subtype) {
    $map = array(
        0 => array('itemTooltip', 'armory.item-tooltip.non-equip'),
        1 => array('itemSlot', 'armory.itemslot.slot.head'),
        2 => array('itemSlot', 'armory.itemslot.slot.neck'),
        3 => array('itemSlot', 'armory.itemslot.slot.shoulders'),
        4 => array('itemSlot', 'armory.itemslot.slot.shirt'),
        5 => array('itemSlot', 'armory.itemslot.slot.chest'),
        6 => array('itemSlot', 'armory.itemslot.slot.waist'),
        7 => array('itemSlot', 'armory.itemslot.slot.legs'),
        8 => array('itemSlot', 'armory.itemslot.slot.feet'),
        9 => array('itemSlot', 'armory.itemslot.slot.wrist'),
        10 => array('itemSlot', 'armory.itemslot.slot.hand'),
        11 => array('itemSlot', 'armory.itemslot.slot.finger'),
        12 => array('itemSlot', 'armory.itemslot.slot.trinket'),
        13 => array('itemTooltip', 'armory.item-tooltip.one-hand'),
        14 => array('itemSlot', 'armory.itemslot.slot.offHand'),
        15 => array('itemSlot', 'armory.itemslot.slot.ranged'),
        16 => array('itemSlot', 'armory.itemslot.slot.back'),
        17 => array('itemTooltip', 'armory.item-tooltip.two-hand'),
        18 => array('itemTooltip', 'armory.item-tooltip.bag-type'),
        19 => array('itemSlot', 'armory.itemslot.slot.tabard'),
        20 => array('itemSlot', 'armory.itemslot.slot.chest'),
        21 => array('itemSlot', 'armory.itemslot.slot.mainHand'),
        22 => array('itemSlot', 'armory.itemslot.slot.offHand'),
        23 => array('itemTooltip',
            'armory.item-tooltip.held-off-hand'),
        24 => array('itemTooltip', 'armory.item-tooltip.projectile'),
        25 => array('itemTooltip', 'armory.item-tooltip.thrown'),
        26 => array('itemSlot', 'armory.itemslot.slot.ranged'),
        27 => array('itemTooltip', 'armory.item-tooltip.quiver-type'),
        28 => array('itemSlot', 'armory.itemslot.slot.relic'),
    );
    $html = '<span class="tooltipRight" style="display: inline;">'
        . ArmoryHtmlEsc($subtype) . '</span>';
    if(is_numeric($type) && isset($map[(int)$type])) {
        $html .= ArmoryHtmlEsc(ArmoryHtmlStr($lang,
            $map[(int)$type][0], $map[(int)$type][1]));
    }
    return $html;
}

/** Damage line (tooltip.xsl printDamageType). */
function ArmoryHtmlItemDamageType($lang, $min, $max, $type) {
    $labels = array(
        0 => 'armory.item-tooltip.damage',
        1 => 'armory.item-tooltip.holy-damage',
        2 => 'armory.item-tooltip.fire-damage',
        3 => 'armory.item-tooltip.nature-damage',
        4 => 'armory.item-tooltip.frost-damage',
        5 => 'armory.item-tooltip.shadow-damage',
        6 => 'armory.item-tooltip.arcane-damage',
    );
    if(!is_numeric($type) || !isset($labels[(int)$type])) {
        return '';
    }
    return ArmoryHtmlItemStringOrder($lang,
        'armory.order.item-tooltip-damage-string',
        array(1 => ArmoryHtmlStr($lang, 'itemTooltip',
                $labels[(int)$type]),
            2 => $min, 3 => $max));
}

/** Faction standing label (tooltip.xsl printFactionStanding). */
function ArmoryHtmlItemFactionStanding($lang, $standing) {
    $labels = array('hated', 'hostile', 'unfriendly', 'neutral',
        'friendly', 'honored', 'revered', 'exalted');
    if(is_numeric($standing) && isset($labels[(int)$standing])) {
        return ArmoryHtmlStr($lang, 'itemTooltip',
            'armory.item-tooltip.' . $labels[(int)$standing]);
    }
    return '';
}

/** Spell trigger label (tooltip.xsl printSpellTrigger). */
function ArmoryHtmlItemSpellTrigger($lang, $trigger) {
    $labels = array(
        0 => 'armory.item-tooltip.use',
        1 => 'armory.item-tooltip.equip',
        2 => 'armory.item-tooltip.chance-on-hit',
        6 => 'armory.item-tooltip.use',
    );
    if(is_numeric($trigger) && isset($labels[(int)$trigger])) {
        return ArmoryHtmlStr($lang, 'itemTooltip',
            $labels[(int)$trigger]);
    }
    return '';
}

/** One bonus rating line (tooltip.xsl bonus* templates). */
function ArmoryHtmlItemBonus($lang, $node, $name, $labelId,
        $orderId = 'armory.order.item-tooltip-ratingStats-string') {
    $html = '';
    foreach(ArmoryHtmlItemTipChildren($node, $name) as $child) {
        $html .= '<br /><span class="bonusGreen">'
            . ArmoryHtmlItemStringOrder($lang, $orderId,
                array(1 => ArmoryHtmlStr($lang, 'itemTooltip',
                        $labelId),
                    2 => $child->textContent))
            . '</span>';
    }
    return $html;
}

/**
 * Tooltip body (tooltip.xsl itemTooltipTemplate, item-info mode:
 * itemSource suppressed). Also used plain for spell sub-tooltips.
 */
function ArmoryHtmlItemTooltip($lang, $node) {
    if(!$node) {
        return '';
    }
    $lang = ArmoryHtmlValidLang($lang);
    $tip = function($id) use ($lang) {
        return ArmoryHtmlStr($lang, 'itemTooltip', $id);
    };
    $html = '';

    // Name, with the random suffix word order. The suffix string
    // always had a leading space, so that branch always won.
    foreach(ArmoryHtmlItemTipChildren($node, 'name') as $name) {
        $quality = ArmoryHtmlItemTipText($node, 'overallQualityId');
        $classes = array(
            7 => 'myGold', 6 => 'myOrange', 5 => 'myOrange',
            4 => 'myPurple', 3 => 'myBlue', 2 => 'myGreen',
            1 => 'myWhite', 0 => 'myGray',
        );
        if(!is_numeric($quality)
            || !isset($classes[(int)$quality])) {
            continue;
        }
        $suffix = ' ' . ArmoryHtmlItemTipText(
            ArmoryHtmlItemTipChild($node, 'randomEnchantData'),
            'suffix');
        $html .= '<span class="' . $classes[(int)$quality]
            . ' myBold myItemName">'
            . ArmoryHtmlItemStringOrder($lang,
                'armory.order.item-tooltip-random-suffix',
                array(1 => $name->textContent, 2 => $suffix))
            . '</span>';
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'glyphType') as $child) {
        $label = $child->textContent === 'MAJOR'
            ? $tip('armory.item-tooltip.majorglyph')
            : ($child->textContent === 'MINOR'
                ? $tip('armory.item-tooltip.minorglyph') : '');
        $html .= '<br /><span style="color: #5ea6e1">'
            . ArmoryHtmlEsc($label) . '</span>';
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'zoneBound') as $child) {
        $html .= '<br />' . ArmoryHtmlEsc($child->textContent);
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'heroic') as $child) {
        $html .= '<br /><span class="bonusGreen">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'dungeons',
                'difficulty.heroic'))
            . '</span>';
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'instanceBound')
            as $child) {
        $html .= '<br />' . ArmoryHtmlEsc($child->textContent);
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'conjured') as $child) {
        $html .= '<br />'
            . ArmoryHtmlEsc($tip('armory.item-tooltip.conjured'));
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'bonding') as $child) {
        $labels = array(
            1 => 'armory.item-tooltip.binds-pickup',
            2 => 'armory.item-tooltip.binds-equipped',
            3 => 'armory.item-tooltip.binds-used',
            4 => 'armory.item-tooltip.quest-item',
            5 => 'armory.item-tooltip.quest-item',
        );
        $value = $child->textContent;
        if(is_numeric($value) && isset($labels[(int)$value])) {
            $html .= '<br />'
                . ArmoryHtmlEsc($tip($labels[(int)$value]));
        }
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'maxCount') as $child) {
        if($child->hasAttribute('uniqueEquippable')) {
            $html .= '<br />' . ArmoryHtmlEsc(
                $tip('armory.item-tooltip.unique-equipped'));
        }
        elseif(is_numeric($child->textContent)
            && $child->textContent > 0) {
            $html .= '<br />'
                . ArmoryHtmlEsc($tip('armory.item-tooltip.unique'));
            if($child->textContent > 1) {
                $html .= '&#160;('
                    . ArmoryHtmlEsc($child->textContent) . ')';
            }
        }
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'startQuestId')
            as $child) {
        if(is_numeric($child->textContent)
            && $child->textContent > 0) {
            $html .= '<br />' . ArmoryHtmlEsc(
                $tip('armory.item-tooltip.begins-quest'));
        }
    }
    $classId = ArmoryHtmlItemTipText($node, 'classId');
    foreach(ArmoryHtmlItemTipChildren($node, 'equipData') as $equip) {
        $inventoryType = ArmoryHtmlItemTipText($equip,
            'inventoryType');
        if(is_numeric($inventoryType) && $inventoryType == 18) {
            $html .= '<br />'
                . ArmoryHtmlEsc(ArmoryHtmlItemTipText($equip,
                    'containerSlots'))
                . '&#160;'
                . ArmoryHtmlEsc($tip('armory.item-tooltip.slot'))
                . '&#160;'
                . ArmoryHtmlEsc(ArmoryHtmlItemTipText($equip,
                    'subclassName'));
        }
        elseif(is_numeric($inventoryType) && $inventoryType != 0) {
            $html .= '<br />';
            if(is_numeric($classId) && $classId == 6) {
                $html .= ArmoryHtmlEsc(
                        $tip('armory.item-tooltip.projectile'))
                    . '<br />';
            }
            else {
                $html .= ArmoryHtmlItemInventoryType($lang,
                    $inventoryType,
                    ArmoryHtmlItemTipText($equip, 'subclassName'));
            }
        }
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'damageData')
            as $damageData) {
        if(is_numeric($classId) && $classId == 6) {
            $damage = ArmoryHtmlItemTipChild($damageData, 'damage');
            $min = ArmoryHtmlItemTipText($damage, 'min');
            $max = ArmoryHtmlItemTipText($damage, 'max');
            $average = (is_numeric($min) && is_numeric($max))
                ? ArmoryHtmlItemNum(($min + $max) * 0.5) : 'NaN';
            $html .= ArmoryHtmlEsc($tip('armory.item-tooltip.adds'))
                . '&#160;' . $average . '&#160;'
                . ArmoryHtmlEsc($tip('armory.item-tooltip.dps'));
        }
        else {
            $position = 0;
            foreach(ArmoryHtmlItemTipChildren($damageData, 'damage')
                    as $damage) {
                $position++;
                $line = ArmoryHtmlItemDamageType($lang,
                    ArmoryHtmlItemTipText($damage, 'min'),
                    ArmoryHtmlItemTipText($damage, 'max'),
                    ArmoryHtmlItemTipText($damage, 'type'));
                if($position === 1) {
                    $html .= '<br />' . $line;
                    $speed = ArmoryHtmlItemTipChild($damageData,
                        'speed');
                    if($speed) {
                        $value = is_numeric($speed->textContent)
                            ? floor($speed->textContent * 10) / 10
                            : 0;
                        $html .= '<span class="tooltipRight">'
                            . ArmoryHtmlEsc(
                                $tip('armory.item-tooltip.speed'))
                            . '&#160;'
                            . number_format($value, 2, '.', '')
                            . '</span>';
                    }
                }
                else {
                    $html .= '<br /><span>+ ' . $line . '</span>';
                }
            }
            $dps = ArmoryHtmlItemTipChild($damageData, 'dps');
            if($dps) {
                $value = is_numeric($dps->textContent)
                    ? number_format($dps->textContent, 1, '.', '')
                    : 'NaN';
                $html .= '<br />('
                    . ArmoryHtmlItemStringOrder($lang,
                        'armory.order.item-tooltip-dps-string',
                        array(1 => $value))
                    . ')';
            }
        }
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'armor') as $child) {
        if(is_numeric($child->textContent)
            && $child->textContent > 0) {
            $html .= '<br /><span class="'
                . ($child->getAttribute('armorBonus') === '1'
                    ? 'myGreen' : '')
                . '">'
                . ArmoryHtmlItemStringOrder($lang,
                    'armory.order.item-tooltip-armor-string',
                    array(1 => $child->textContent))
                . '</span>';
        }
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'blockValue')
            as $child) {
        if(is_numeric($child->textContent)
            && $child->textContent > 0) {
            $html .= '<br />'
                . ArmoryHtmlItemStringOrder($lang,
                    'armory.order.item-tooltip-blockvalue-string',
                    array(1 => $child->textContent));
        }
    }
    $stats = array(
        'bonusStrength' => 'armory.item-tooltip.strength',
        'bonusAgility' => 'armory.item-tooltip.agility',
        'bonusStamina' => 'armory.item-tooltip.stamina',
        'bonusIntellect' => 'armory.item-tooltip.intellect',
        'bonusSpirit' => 'armory.item-tooltip.spirit',
    );
    foreach($stats as $name => $labelId) {
        foreach(ArmoryHtmlItemTipChildren($node, $name) as $child) {
            $html .= '<br />'
                . ArmoryHtmlItemStringOrder($lang,
                    'armory.order.item-tooltip-statmodifiers-string',
                    array(1 => $tip($labelId),
                        2 => $child->textContent));
        }
    }
    // No heirloomInfo template existed; the built-in XSLT template
    // output its descendant text.
    foreach(ArmoryHtmlItemTipChildren($node, 'heirloomInfo')
            as $child) {
        $html .= ArmoryHtmlEsc($child->textContent);
    }
    $resists = array(
        'fireResist' => 'armory.item-tooltip.fire-resistance',
        'natureResist' => 'armory.item-tooltip.nature-resistance',
        'frostResist' => 'armory.item-tooltip.frost-resistance',
        'shadowResist' => 'armory.item-tooltip.shadow-resistance',
        'arcaneResist' => 'armory.item-tooltip.arcane-resistance',
    );
    foreach($resists as $name => $labelId) {
        foreach(ArmoryHtmlItemTipChildren($node, $name) as $child) {
            $html .= '<br />'
                . ArmoryHtmlItemStringOrder($lang,
                    'armory.order.item-tooltip-resistances-string',
                    array(1 => $tip($labelId),
                        2 => $child->textContent));
        }
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'enchant') as $child) {
        $html .= '<br /><span class="bonusGreen">'
            . ArmoryHtmlEsc($child->textContent) . '</span>';
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'randomEnchantData')
            as $child) {
        if(ArmoryHtmlItemTipChild($child, 'suffix')) {
            foreach(ArmoryHtmlItemTipChildren($child, 'enchant')
                    as $enchant) {
                $html .= '<br />'
                    . ArmoryHtmlEsc($enchant->textContent);
            }
        }
        else {
            $html .= '<br /><span class="bonusGreen">&lt;'
                . ArmoryHtmlEsc(
                    $tip('armory.item-tooltip.random-enchant'))
                . '&gt;</span>';
        }
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'socketData')
            as $socketData) {
        $sockets = ArmoryHtmlItemTipChildren($socketData, 'socket');
        $matched = 0;
        foreach($sockets as $socket) {
            if($socket->hasAttribute('match')) {
                $matched++;
            }
            $enchant = $socket->getAttribute('enchant');
            $icon = $socket->getAttribute('icon');
            $color = $socket->getAttribute('color');
            if($enchant !== '') {
                $html .= '<br />';
                if($icon !== '') {
                    $html .= '<img src="wow-icons/_images/21x21/'
                        . ArmoryHtmlEsc($icon)
                        . '.png" class="socketImg p"/>';
                }
                $html .= ArmoryHtmlEsc($enchant);
            }
            elseif(in_array($color,
                    array('Meta', 'Red', 'Yellow', 'Blue'), true)) {
                $html .= '<br /><span class="setItemGray">'
                    . '<img src="shared/global/tooltip/images/icons/'
                    . 'Socket_' . $color . '.png" class="socketImg"/>'
                    . ArmoryHtmlEsc($tip('armory.item-tooltip.'
                        . strtolower($color) . '-socket'))
                    . '</span>';
            }
        }
        $matchEnchant = ArmoryHtmlItemTipChild($socketData,
            'socketMatchEnchant');
        if($matchEnchant) {
            $html .= '<br /><span class="'
                . ($matched === count($sockets)
                    ? 'bonusGreen' : 'setItemGray')
                . '">'
                . ArmoryHtmlEsc(
                    $tip('armory.item-tooltip.socket-bonus'))
                . '&#160;'
                . ArmoryHtmlEsc($matchEnchant->textContent)
                . '</span>';
        }
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'gemProperties')
            as $child) {
        $html .= '<br />' . ArmoryHtmlEsc($child->textContent);
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'durability')
            as $child) {
        $html .= '<br />'
            . ArmoryHtmlEsc($tip('armory.item-tooltip.durability'))
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'general', 'colon'))
            . '&#160;' . ArmoryHtmlEsc($child->getAttribute('current'))
            . ' / ' . ArmoryHtmlEsc($child->getAttribute('max'));
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'allowableRaces')
            as $child) {
        $races = array();
        foreach(ArmoryHtmlItemTipChildren($child, 'race') as $race) {
            $races[] = ArmoryHtmlEsc($race->textContent);
        }
        $html .= '<br />'
            . ArmoryHtmlEsc($tip('armory.item-tooltip.races'))
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'general', 'colon'))
            . '&#160;' . implode(', ', $races);
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'allowableClasses')
            as $child) {
        $classes = array();
        foreach(ArmoryHtmlItemTipChildren($child, 'class')
                as $class) {
            $classes[] = ArmoryHtmlEsc($class->textContent);
        }
        $html .= '<br />'
            . ArmoryHtmlEsc($tip('armory.item-tooltip.classes'))
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'general', 'colon'))
            . '&#160;' . implode(', ', $classes);
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'requiredLevel')
            as $child) {
        if(is_numeric($child->textContent)
            && $child->textContent > 1) {
            $html .= '<br />' . ArmoryHtmlEsc(
                    $tip('armory.item-tooltip.requires-level'))
                . '&#160;' . ArmoryHtmlEsc($child->textContent);
        }
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'requiredLevelMin')
            as $child) {
        $html .= '<br />' . ArmoryHtmlEsc(
                $tip('armory.item-tooltip.requiredLevelMin'))
            . '&#160;' . ArmoryHtmlEsc($child->textContent)
            . '&#160;';
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'requiredLevelMax')
            as $child) {
        $html .= ArmoryHtmlEsc(
                $tip('armory.item-tooltip.requiredLevelMax'))
            . '&#160;' . ArmoryHtmlEsc($child->textContent);
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'requiredLevelCurr')
            as $child) {
        $html .= '(' . ArmoryHtmlEsc($child->textContent) . ')';
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'requiredSkill')
            as $child) {
        $html .= '<br />'
            . ArmoryHtmlItemStringOrder($lang,
                'armory.order.item-tooltip-miniSkillRequired-string',
                array(1 => $child->getAttribute('name'),
                    2 => $child->getAttribute('rank')));
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'requiredAbility')
            as $child) {
        $html .= '<br />'
            . ArmoryHtmlItemStringOrder($lang,
                'armory.order.item-tooltip-requiredAbility-string',
                array(1 => $child->textContent));
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'itemLevel')
            as $child) {
        $html .= '<br />'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'itemsSearch',
                'armory.search.itemLevel'))
            . '&#160;' . ArmoryHtmlEsc($child->textContent)
            . '&#160;';
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'requiredFaction')
            as $child) {
        $html .= '<br />'
            . ArmoryHtmlEsc($tip('armory.item-tooltip.requires'))
            . '&#160;' . ArmoryHtmlEsc($child->getAttribute('name'))
            . ' - '
            . ArmoryHtmlEsc(ArmoryHtmlItemFactionStanding($lang,
                $child->getAttribute('rep')));
    }
    foreach(ArmoryHtmlItemTipChildren($node,
            'requiredPersonalArenaRating') as $child) {
        $html .= '<br />'
            . ArmoryHtmlItemStringOrder($lang,
                'armory.order.item-tooltip-requiredPersonalArenaRating',
                array(1 => $child->getAttribute(
                    'personalArenaRating')));
    }
    $ratings = array(
        'bonusDefenseSkillRating' =>
            'armory.item-tooltip.increase-defense',
        'bonusDodgeRating' => 'armory.item-tooltip.increase-dodge',
        'bonusParryRating' => 'armory.item-tooltip.bonusParryRating',
        'bonusBlockRating' => 'armory.item-tooltip.bonusBlockRating',
        'bonusHitMeleeRating' =>
            'armory.item-tooltip.bonusHitMeleeRating',
        'bonusHitRangedRating' =>
            'armory.item-tooltip.bonusHitRangedRating',
        'bonusHitSpellRating' => 'armory.item-tooltip.improve-spell',
        'bonusCritMeleeRating' =>
            'armory.item-tooltip.bonusCritMeleeRating',
        'bonusCritRangedRating' =>
            'armory.item-tooltip.bonusCritRangedRating',
        'bonusCritSpellRating' =>
            'armory.item-tooltip.improve-spell-crit',
        'bonusHitTakenMeleeRating' =>
            'armory.item-tooltip.bonusHitTakenMeleeRating',
        'bonusHitTakenRangedRating' =>
            'armory.item-tooltip.bonusHitTakenRangedRating',
        'bonusHitTakenSpellRating' =>
            'armory.item-tooltip.bonusHitTakenSpellRating',
        'bonusCritTakenMeleeRating' =>
            'armory.item-tooltip.bonusCritTakenMeleeRating',
        'bonusCritTakenRangedRating' =>
            'armory.item-tooltip.bonusCritTakenRangedRating',
        'bonusCritTakenSpellRating' =>
            'armory.item-tooltip.bonusCritTakenSpellRating',
        'bonusHasteMeleeRating' =>
            'armory.item-tooltip.bonusHasteMeleeRating',
        'bonusHasteRangedRating' =>
            'armory.item-tooltip.bonusHasteRangedRating',
        'bonusHasteSpellRating' =>
            'armory.item-tooltip.bonusHasteSpellRating',
        'bonusHitRating' => 'armory.item-tooltip.improve-hit-rating',
        'bonusCritRating' =>
            'armory.item-tooltip.improve-crit-strike',
        'bonusHitTakenRating' =>
            'armory.item-tooltip.bonusHitTakenRating',
        'bonusCritTakenRating' =>
            'armory.item-tooltip.bonusCritTakenRating',
        'bonusResilienceRating' =>
            'armory.item-tooltip.improve-resilience',
        'bonusHasteRating' => 'armory.item-tooltip.bonusHasteRating',
        'bonusSpellPower' => 'armory.item-tooltip.bonusSpellPower',
        'bonusAttackPower' => 'armory.item-tooltip.bonusAttackPower',
    );
    foreach($ratings as $name => $labelId) {
        $html .= ArmoryHtmlItemBonus($lang, $node, $name, $labelId);
    }
    // The XSLT applied bonusFeralAttackPower twice; keep that.
    $html .= ArmoryHtmlItemBonus($lang, $node,
        'bonusFeralAttackPower',
        'armory.item-tooltip.bonusFeralAttackPower');
    $html .= ArmoryHtmlItemBonus($lang, $node,
        'bonusFeralAttackPower',
        'armory.item-tooltip.bonusFeralAttackPower');
    foreach(ArmoryHtmlItemTipChildren($node, 'bonusManaRegen')
            as $child) {
        $html .= '<br /><span class="bonusGreen">'
            . ArmoryHtmlItemStringOrder($lang,
                'armory.order.item-tooltip-manaRegen-string',
                array(1 => $tip('armory.item-tooltip.bonusManaRegen'),
                    2 => $child->textContent,
                    3 => $tip(
                        'armory.item-tooltip.bonusManaRegenPer5')))
            . '</span>';
    }
    $moreRatings = array(
        'bonusArmorPenetration' =>
            'armory.item-tooltip.bonusArmorPenetration',
        'bonusBlockValue' => 'armory.item-tooltip.bonusBlockValue',
        'bonusHealthRegen' => 'armory.item-tooltip.bonusHealthRege',
        'bonusSpellPenetration' =>
            'armory.item-tooltip.bonusSpellPenetration',
        'bonusExpertiseRating' =>
            'armory.item-tooltip.bonusExpertiseRating',
    );
    foreach($moreRatings as $name => $labelId) {
        $html .= ArmoryHtmlItemBonus($lang, $node, $name, $labelId);
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'spellData')
            as $spellData) {
        foreach(ArmoryHtmlItemTipChildren($spellData, 'spell')
                as $spell) {
            $html .= '<br />';
            $subTooltip = ArmoryHtmlItemTipChild($spell,
                'itemTooltip');
            $trigger = ArmoryHtmlItemSpellTrigger($lang,
                ArmoryHtmlItemTipText($spell, 'trigger'));
            $desc = ArmoryHtmlItemTipText($spell, 'desc');
            $charges = ArmoryHtmlItemTipText($spell, 'charges');
            $html .= '<span class="bonusGreen">'
                . ArmoryHtmlEsc($trigger)
                . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'general',
                    'colon'))
                . '&#160;' . ArmoryHtmlEsc($desc) . '</span>';
            if($subTooltip) {
                $html .= '<br />';
                if(is_numeric($charges) && $charges > 1) {
                    $html .= ArmoryHtmlEsc($charges) . '&#160;'
                        . ArmoryHtmlEsc(
                            $tip('armory.item-tooltip.charges'))
                        . '<br />';
                }
                $html .= '<br />'
                    . ArmoryHtmlItemTooltip($lang, $subTooltip)
                    . '<br />';
                $position = 0;
                foreach(ArmoryHtmlItemTipChildren($spell, 'reagent')
                        as $reagent) {
                    $position++;
                    $html .= $position === 1
                        ? '<br />' . ArmoryHtmlEsc(
                            $tip('armory.item-tooltip.requires'))
                            . '&#160;'
                        : ', ';
                    $html .= ArmoryHtmlEsc(
                        $reagent->getAttribute('name'));
                    $count = $reagent->getAttribute('count');
                    if(is_numeric($count) && $count > 1) {
                        $html .= ' (' . ArmoryHtmlEsc($count) . ')';
                    }
                }
            }
            elseif(is_numeric($charges) && $charges > 1) {
                $html .= '<br />' . ArmoryHtmlEsc($charges)
                    . '&#160;'
                    . ArmoryHtmlEsc(
                        $tip('armory.item-tooltip.charges'));
            }
        }
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'setData')
            as $setData) {
        $items = ArmoryHtmlItemTipChildren($setData, 'item');
        $equipped = 0;
        foreach($items as $item) {
            if($item->hasAttribute('equipped')) {
                $equipped++;
            }
        }
        $requiredSkill = ArmoryHtmlItemTipChild($setData,
            'requiredSkill');
        $meetsSkill = !$requiredSkill
            || $requiredSkill->hasAttribute('hasSkill');
        $html .= '<br /><br /><span class="setNameYellow">'
            . ArmoryHtmlEsc(ArmoryHtmlItemTipText($setData, 'name'))
            . ' (' . $equipped . '/' . count($items) . ')</span>';
        if($requiredSkill) {
            $html .= '<br /><span class="'
                . ($requiredSkill->hasAttribute('hasSkill')
                    ? 'myWhite' : 'myRed')
                . '">'
                . ArmoryHtmlEsc($tip('armory.item-tooltip.requires'))
                . '&#160;'
                . ArmoryHtmlEsc($requiredSkill->getAttribute('name'))
                . ' ('
                . ArmoryHtmlEsc($requiredSkill->getAttribute('rank'))
                . ')</span>';
        }
        $html .= '<div class="setItemIndent">';
        foreach($items as $item) {
            $html .= '<br /><span class="'
                . ($item->hasAttribute('equipped')
                    ? 'setItemYellow' : 'setItemGray')
                . '">'
                . ArmoryHtmlEsc($item->getAttribute('name'))
                . '</span>';
        }
        $html .= '</div><br />';
        foreach(ArmoryHtmlItemTipChildren($setData, 'setBonus')
                as $bonus) {
            $threshold = $bonus->getAttribute('threshold');
            $active = is_numeric($threshold)
                && $equipped >= $threshold && $meetsSkill;
            $html .= '<br /><span class="'
                . ($active ? 'bonusGreen' : 'setItemGray') . '">'
                . ($active ? ''
                    : '(' . ArmoryHtmlEsc($threshold) . ') ')
                . ArmoryHtmlEsc($tip('armory.item-tooltip.set'))
                . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'general',
                    'colon'))
                . '&#160;'
                . ArmoryHtmlEsc($bonus->getAttribute('desc'))
                . '</span>';
        }
    }
    foreach(ArmoryHtmlItemTipChildren($node, 'desc') as $child) {
        $html .= '<br /><span class="myYellow">"'
            . ArmoryHtmlEsc($child->textContent) . '"</span>';
    }
    $html .= '<div id="XssName" style="display:none"></div>'
        . '<div id="XssIcon" style="display:none"></div>';
    return $html;
}

/* ----------------------------------------------------------------
 * Related-information sections (items/info.xsl)
 * ---------------------------------------------------------------- */

/** Section heading block (rel-tab) shared by the tables below. */
function ArmoryHtmlItemSectionHead($iconClass, $title) {
    return '<div class="scroll-padding"></div>' . "\n"
        . '<div class="rel-tab"><p class="'
        . ArmoryHtmlEsc($iconClass) . '"></p>' . "\n"
        . '<h3>' . ArmoryHtmlEsc($title) . '</h3></div>' . "\n";
}

/** Masthead cell. */
function ArmoryHtmlItemHeadCell($label, $attrs = '') {
    return '<td' . $attrs . '><a class="noLink">'
        . ArmoryHtmlEsc($label) . '</a></td>';
}

/** Creature drop table (info.xsl creatureDropTemplate). */
function ArmoryHtmlItemCreatureDrops($lang, $creatures, $title) {
    if(!is_array($creatures)) {
        return '';
    }
    $html = ArmoryHtmlItemSectionHead('rel-drop', $title)
        . '<div class="rwd" style="display:none; clear: both;">'
        . ArmoryHtmlEsc(ArmoryHtmlItemStr($lang,
            'armory.item-info.randomwdrop'))
        . '</div>' . "\n"
        . '<div class="data" style="clear: both;">' . "\n"
        . '<table class="data-table">' . "\n"
        . '<tr class="masthead">'
        . ArmoryHtmlItemHeadCell(ArmoryHtmlItemStr($lang,
            'armory.item-info.label.name'))
        . ArmoryHtmlItemHeadCell(ArmoryHtmlItemStr($lang,
            'armory.item-info.label.level'), ' align="center"')
        . ArmoryHtmlItemHeadCell(ArmoryHtmlItemStr($lang,
            'armory.item-info.label.location'), ' align="center"');
    if(count($creatures)) {
        $html .= ArmoryHtmlItemHeadCell(ArmoryHtmlItemStr($lang,
            'armory.item-info.label.drop'), ' align="center"');
    }
    $html .= '</tr>' . "\n";
    foreach(ArmoryHtmlItemSortNumDesc($creatures, 'dropRate')
            as $creature) {
        $url = ArmoryHtmlItemVal($creature, 'url');
        $name = ArmoryHtmlEsc(ArmoryHtmlItemVal($creature, 'name'));
        if($url !== '') {
            $name = '<a href="search.xml?searchType=items&amp;'
                . ArmoryHtmlEsc($url) . '">' . $name . '</a>';
        }
        $area = ArmoryHtmlEsc(ArmoryHtmlItemVal($creature, 'area'));
        if(ArmoryHtmlItemHas($creature, 'heroic')) {
            $area .= ArmoryHtmlEsc(ArmoryHtmlItemStr($lang,
                'armory.item-info.heroic'));
        }
        $areaUrl = ArmoryHtmlItemVal($creature, 'areaUrl');
        if($areaUrl !== '') {
            $area = '<a href="search.xml?searchType=items&amp;'
                . ArmoryHtmlEsc($areaUrl) . '">' . $area . '</a>';
        }
        $minLevel = ArmoryHtmlItemVal($creature, 'minLevel');
        $maxLevel = ArmoryHtmlItemVal($creature, 'maxLevel');
        $level = ArmoryHtmlEsc($minLevel);
        if(is_numeric($maxLevel) && is_numeric($minLevel)
            && $maxLevel > $minLevel) {
            $level .= '-' . ArmoryHtmlEsc($maxLevel);
        }
        $classification = ArmoryHtmlItemVal($creature,
            'classification');
        if(is_numeric($classification) && $classification > 0) {
            $level .= '&#160;' . ArmoryHtmlEsc(
                ArmoryHtmlItemClassification($lang, $classification));
        }
        $html .= '<tr>' . "\n"
            . '<td><q><span><i class="mobName">' . $name
            . '</i></span></q></td>' . "\n"
            . '<td align="center"><q>' . $level . '</q></td>' . "\n"
            . '<td align="center"><q>' . $area . '</q></td>' . "\n"
            . '<td align="center"><q>'
            . ArmoryHtmlEsc(ArmoryHtmlItemDropChance($lang,
                ArmoryHtmlItemVal($creature, 'dropRate')))
            . '</q></td>' . "\n" . '</tr>' . "\n";
    }
    $html .= '</table>' . "\n" . '</div>' . "\n";
    return $html;
}

/** Quest table (info.xsl questTemplate). */
function ArmoryHtmlItemQuests($lang, $quests, $title, $iconClass) {
    if(!is_array($quests)) {
        return '';
    }
    $html = ArmoryHtmlItemSectionHead($iconClass, $title)
        . '<div class="data" style="clear: both;">' . "\n"
        . '<table class="data-table">' . "\n"
        . '<tr class="masthead">'
        . ArmoryHtmlItemHeadCell(ArmoryHtmlItemStr($lang,
            'armory.item-info.label.title'))
        . ArmoryHtmlItemHeadCell(ArmoryHtmlItemStr($lang,
            'armory.item-info.label.reqlevel'), ' align="center"')
        . ArmoryHtmlItemHeadCell(ArmoryHtmlItemStr($lang,
            'armory.item-info.label.location'))
        . '</tr>' . "\n";
    foreach(ArmoryHtmlItemSortNumDesc($quests, 'reqMinLevel')
            as $quest) {
        $html .= '<tr>' . "\n"
            . '<td><q><span><i>'
            . ArmoryHtmlEsc(ArmoryHtmlItemVal($quest, 'name'))
            . '</i></span></q></td>' . "\n"
            . '<td align="center"><q>'
            . ArmoryHtmlEsc(ArmoryHtmlItemVal($quest, 'reqMinLevel'))
            . '</q></td>' . "\n"
            . '<td><q>'
            . ArmoryHtmlEsc(ArmoryHtmlItemVal($quest, 'area'))
            . '</q></td>' . "\n" . '</tr>' . "\n";
    }
    $html .= '</table>' . "\n" . '</div>' . "\n";
    return $html;
}

/** Reagent icon link used by the crafting tables. */
function ArmoryHtmlItemReagentLink($reagent, $alwaysBold = false) {
    $count = ArmoryHtmlItemVal($reagent, 'count');
    $bold = '';
    if($alwaysBold) {
        $bold = '<b>'
            . (is_numeric($count) && $count > 1
                ? ArmoryHtmlEsc($count) : '')
            . '</b>';
    }
    elseif(is_numeric($count) && $count > 1) {
        $bold = '<b>' . ArmoryHtmlEsc($count) . '</b>';
    }
    return '<a class="item-add staticTip itemToolTip" '
        . 'href="item-info.xml?i='
        . ArmoryHtmlEsc(ArmoryHtmlItemVal($reagent, 'id'))
        . '" id="i='
        . ArmoryHtmlEsc(ArmoryHtmlItemVal($reagent, 'id')) . '">'
        . '<img src="wow-icons/_images/21x21/'
        . ArmoryHtmlEsc(ArmoryHtmlItemVal($reagent, 'icon'))
        . '.png" class="p21" />' . $bold . '</a>';
}

/** Crafting table head (createdBy/plansFor/reagentFor). */
function ArmoryHtmlItemCraftHead($lang) {
    return '<table class="data-table"><tr class="masthead">'
        . ArmoryHtmlItemHeadCell(ArmoryHtmlItemStr($lang,
            'armory.item-info.label.name'), ' colspan="2"')
        . ArmoryHtmlItemHeadCell(ArmoryHtmlItemStr($lang,
            'armory.item-info.label.reagents'))
        . '</tr>' . "\n";
}

/** Fact box (alt-stats) of the item header. */
function ArmoryHtmlItemFactBox($lang, $item) {
    $data = isset($item['data']) ? $item['data'] : array();
    $html = '<div class="alt-stats">' . "\n"
        . '<div class="as-top">' . "\n"
        . '<div class="as-bot">' . "\n"
        . '<em>'
        . ArmoryHtmlEsc(ArmoryHtmlItemStr($lang, 'item.fact'))
        . '</em>' . "\n";
    $dropCreatures = isset($item['dropCreatures'])
        ? $item['dropCreatures'] : null;
    if(is_array($dropCreatures) && count($dropCreatures) === 1) {
        $creature = $dropCreatures[0];
        $url = ArmoryHtmlItemVal($creature, 'url');
        $name = ArmoryHtmlEsc(ArmoryHtmlItemVal($creature, 'name'));
        if($url !== '') {
            $name = '<a href="search.xml?searchType=items&amp;'
                . ArmoryHtmlEsc($url) . '">' . $name . '</a>';
        }
        $html .= '<p><span>'
            . ArmoryHtmlEsc(ArmoryHtmlItemStr($lang,
                'armory.item-info.dropsfrom'))
            . '</span><br /><strong>' . $name . '</strong></p>' . "\n";
    }
    // The XSLT tested dropCreatures here, not containerObjects;
    // that quirk is kept.
    $containerObjects = isset($item['containerObjects'])
        ? $item['containerObjects'] : null;
    if(is_array($dropCreatures) && is_array($containerObjects)
        && count($containerObjects) === 1) {
        $object = $containerObjects[0];
        $url = ArmoryHtmlItemVal($object, 'url');
        $name = ArmoryHtmlEsc(ArmoryHtmlItemVal($object, 'name'));
        if($url !== '') {
            $name = '<a href="search.xml?searchType=items&amp;'
                . ArmoryHtmlEsc($url) . '">' . $name . '</a>';
        }
        $html .= '<p><span>'
            . ArmoryHtmlEsc(ArmoryHtmlItemStr($lang,
                'armory.item-info.contained'))
            . '</span><br /><strong>' . $name . '</strong></p>' . "\n";
    }
    $html .= '<p><span>'
        . ArmoryHtmlEsc(ArmoryHtmlItemStr($lang,
            'armory.item-info.itemlevel'))
        . '</span><br /><strong>'
        . ArmoryHtmlEsc(ArmoryHtmlItemVal($data, 'level'))
        . '</strong></p>' . "\n";
    $cost = isset($item['cost']) && is_array($item['cost'])
        ? $item['cost'] : null;
    if($cost !== null) {
        $tokens = isset($cost['tokens'])
            ? ArmoryHtmlItemList($cost['tokens']) : array();
        if(ArmoryHtmlItemHas($cost, 'buyPrice')
            || ArmoryHtmlItemHas($cost, 'honor')
            || ArmoryHtmlItemHas($cost, 'arena')
            || count($tokens)) {
            $html .= '<p><span>'
                . ArmoryHtmlEsc(ArmoryHtmlItemStr($lang,
                    'armory.item-info.bought'))
                . '</span><br /><strong>'
                . (ArmoryHtmlItemHas($cost, 'buyPrice')
                    ? ArmoryHtmlItemMoney($cost['buyPrice'], 'gif')
                    : '')
                . '</strong>';
            if(ArmoryHtmlItemHas($cost, 'honor')) {
                $html .= '<p class="token"><span>'
                    . ArmoryHtmlEsc($cost['honor']) . '</span>'
                    . '<img src="images/icons/honor'
                    . ArmoryHtmlEsc(ArmoryHtmlItemVal($cost,
                        'factionId'))
                    . '.gif"'
                    . ArmoryHtmlItemTipAttr(ArmoryHtmlStr($lang,
                        'unsorted', 'armory.labels.honorpoints'))
                    . ' class="staticTip" /></p>';
            }
            if(ArmoryHtmlItemHas($cost, 'arena')) {
                $html .= '<p class="token"><span>'
                    . ArmoryHtmlEsc($cost['arena']) . '</span>'
                    . '<img src="images/icons/arena.gif"'
                    . ArmoryHtmlItemTipAttr(ArmoryHtmlStr($lang,
                        'unsorted', 'armory.labels.arenapoints'))
                    . ' class="staticTip" /></p>';
            }
            $html .= '<strong>';
            foreach($tokens as $token) {
                $html .= '<a class="item-count staticTip itemToolTip" '
                    . 'id="i='
                    . ArmoryHtmlEsc(ArmoryHtmlItemVal($token, 'id'))
                    . '" href="item-info.xml?i='
                    . ArmoryHtmlEsc(ArmoryHtmlItemVal($token, 'id'))
                    . '"><span><b>'
                    . ArmoryHtmlEsc(ArmoryHtmlItemVal($token,
                        'count'))
                    . '</b>'
                    . ArmoryHtmlEsc(ArmoryHtmlItemVal($token,
                        'count'))
                    . '</span> <img src="wow-icons/_images/21x21/'
                    . ArmoryHtmlEsc(ArmoryHtmlItemVal($token, 'icon'))
                    . '.png" class="p21" /></a>';
            }
            $html .= '</strong></p>' . "\n";
        }
        if(ArmoryHtmlItemHas($cost, 'sellPrice')) {
            $html .= '<p><span>'
                . ArmoryHtmlEsc(ArmoryHtmlItemStr($lang,
                    'armory.item-info.sells'))
                . '</span><br /><strong>'
                . ArmoryHtmlItemMoney($cost['sellPrice'], 'gif')
                . '</strong></p>' . "\n";
        }
    }
    $disenchant = isset($item['disenchantLoot'])
        && is_array($item['disenchantLoot'])
        ? $item['disenchantLoot'] : null;
    if($disenchant !== null) {
        $requiredSkill = ArmoryHtmlItemVal($disenchant,
            'requiredSkillRank');
        $width = is_numeric($requiredSkill)
            ? ArmoryHtmlItemNum($requiredSkill / 375 * 100) : 'NaN';
        $tip = ArmoryHtmlItemStr($lang,
                'armory.item-info.disenchant.tooltip.before')
            . $requiredSkill
            . ArmoryHtmlItemStr($lang,
                'armory.item-info.disenchant.tooltip.after');
        $html .= '<p><span>'
            . ArmoryHtmlEsc(ArmoryHtmlItemStr($lang,
                'armory.item-info.disenchantable'))
            . '</span><br />'
            . '<div class="skill-bar">'
            . '<b style="width:' . $width . '%"></b>'
            . '<img src="images/icons/icon-disenchant-sm.gif" '
            . 'class="staticTip"'
            . ArmoryHtmlItemTipAttr($tip) . ' />'
            . '<strong class="staticTip"'
            . ArmoryHtmlItemTipAttr($tip) . '>'
            . ArmoryHtmlEsc($requiredSkill)
            . '</strong></div></p>' . "\n";
    }
    $translation = isset($item['translationFor'])
        && is_array($item['translationFor'])
        ? $item['translationFor'] : null;
    if($translation !== null) {
        $factionEquiv = ArmoryHtmlItemVal($translation,
            'factionEquiv');
        $labelId = $factionEquiv === '0'
            ? 'armory.item-info.transinto.alliance'
            : ($factionEquiv === '1'
                ? 'armory.item-info.transinto.horde'
                : 'armory.item-info.transinto');
        $html .= '<p style="margin-top:5px"><span>'
            . ArmoryHtmlEsc(ArmoryHtmlItemStr($lang, $labelId))
            . '</span></p>' . "\n";
        $equivalent = isset($translation['item'])
            && is_array($translation['item'])
            ? $translation['item'] : null;
        if($equivalent !== null) {
            $logo = $factionEquiv === '0'
                ? 'transition-logo-alliance-small'
                : ($factionEquiv === '1'
                    ? 'transition-logo-horde-small' : '');
            $html .= '<div style="position:relative">'
                . '<table cellpadding="0" cellspacing="0" border="0" '
                . 'style="position:relative"><tr>'
                . '<td style="vertical-align:middle;'
                . 'line-height:1em">'
                . ($logo !== ''
                    ? '<div class="' . $logo . '"><!-- --></div>'
                    : '')
                . '<img src="wow-icons/_images/21x21/'
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($equivalent,
                    'icon'))
                . '.png" class="p21s staticTip itemToolTip" id="i='
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($equivalent, 'id'))
                . '" /></td>'
                . '<td style="vertical-align:middle; '
                . 'padding-left:7px">'
                . '<a class="rarity'
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($equivalent,
                    'quality'))
                . ' staticTip itemToolTip" href="item-info.xml?i='
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($equivalent, 'id'))
                . '" id="i='
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($equivalent, 'id'))
                . '">'
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($equivalent,
                    'name'))
                . '</a></td></tr></table></div>' . "\n";
        }
    }
    $html .= '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n";
    return $html;
}

/** Item info body (info.xsl page/itemInfo + itemInfoContent). */
function ArmoryHtmlItemInfoContent($lang, $item, $tooltip) {
    $lang = ArmoryHtmlValidLang($lang);
    $html = '<span style="display:none;">start</span>' . "\n"
        . '<div id="dataElement">' . "\n"
        . '<div class="parchment-top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="results-side-expanded" '
        . 'id="results-side-switch">' . "\n"
        . '<div class="list">' . "\n"
        . '<div class="team-side notab" style="width: 100%;">' . "\n"
        . '<div class="info-pane">' . "\n"
        . '<div class="profile-wrapper">' . "\n";
    if(!is_array($item)) {
        $html .= '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n"
            . '</div>' . "\n" . '<div class="clear"></div>' . "\n"
            . '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n"
            . '</div>' . "\n";
        return $html;
    }
    $data = isset($item['data']) && is_array($item['data'])
        ? $item['data'] : array();
    $itemId = ArmoryHtmlItemVal($data, 'id');
    $html .= '<blockquote>' . "\n" . '<b class="iitems">' . "\n"
        . '<h4><a href="item-search.xml">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.items'))
        . '</a></h4>' . "\n"
        . '<h3>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.item-results'))
        . '</h3>' . "\n" . '</b>' . "\n" . '</blockquote>' . "\n"
        . '<div class="generic-wrapper">' . "\n"
        . '<div class="generic-right">' . "\n"
        . '<div class="genericHeader">' . "\n"
        . '<div class="item-padding">' . "\n"
        . '<div class="item-background">' . "\n"
        . '<div class="item-bottom">' . "\n"
        . '<div class="item-top">' . "\n";
    $translation = isset($item['translationFor'])
        && is_array($item['translationFor'])
        ? $item['translationFor'] : null;
    if($translation !== null) {
        $factionEquiv = ArmoryHtmlItemVal($translation,
            'factionEquiv');
        if($factionEquiv === '0') {
            $html .= '<div class="transition-logo-horde">'
                . '<!-- --></div>' . "\n";
        }
        elseif($factionEquiv === '1') {
            $html .= '<div class="transition-logo-alliance">'
                . '<!-- --></div>' . "\n";
        }
    }
    $icon = $tooltip
        ? ArmoryHtmlItemTipText($tooltip, 'icon') : '';
    $html .= '<img src="images/pixel.gif" height="250" width="1" '
        . 'style="float: left;" />' . "\n"
        . '<div class="icon-container">' . "\n" . '<p></p>' . "\n"
        . '<img src="wow-icons/_images/64x64/'
        . ArmoryHtmlEsc($icon) . '.jpg" class="p"/>' . "\n"
        . '</div>' . "\n"
        . ArmoryHtmlItemFactBox($lang, $item)
        . '<div class="item-info">' . "\n"
        . '<div class="item-bound">' . "\n"
        . '<div class="id">' . "\n"
        . '<table cellspacing="0" cellpadding="0" border="0">'
        . '<tbody><tr><td valign="top">' . "\n"
        . '<div class="myTable">' . "\n"
        . ArmoryHtmlItemTooltip($lang, $tooltip)
        . '</div>' . "\n"
        . '</td></tr></tbody></table>' . "\n"
        . '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n"
        . '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n"
        . '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n"
        . '</div>' . "\n";

    // Related information. The item-related div closes after the
    // container objects, as in the XSLT.
    $html .= '<div class="item-related">' . "\n";
    $randomProperties = isset($item['randomProperties'])
        ? $item['randomProperties'] : null;
    if(is_array($randomProperties)) {
        $html .= ArmoryHtmlItemSectionHead('rel-randomchant',
                ArmoryHtmlItemStr($lang,
                    'armory.item-info.randomenchants'))
            . '<div class="data" style="clear: both;">' . "\n"
            . '<table class="data-table">' . "\n"
            . '<tr class="masthead">'
            . ArmoryHtmlItemHeadCell(ArmoryHtmlItemStr($lang,
                'armory.item-info.label.enchantment'),
                ' width="25%"')
            . ArmoryHtmlItemHeadCell(ArmoryHtmlItemStr($lang,
                'armory.item-info.label.effects'), ' width="75%"')
            . '</tr>' . "\n";
        foreach($randomProperties as $property) {
            $suffix = ArmoryHtmlEsc(ArmoryHtmlItemVal($property,
                'suffix'));
            $enchants = array();
            foreach(ArmoryHtmlItemList(
                    isset($property['enchants'])
                        ? $property['enchants'] : null)
                    as $enchant) {
                $enchants[] = ArmoryHtmlEsc(is_array($enchant)
                    ? ArmoryHtmlItemVal($enchant, 'name')
                    : $enchant);
            }
            $html .= '<tr>' . "\n"
                . '<td valign="top"><q>'
                . '<div class="enchantName">...' . $suffix
                . '<div class="enchantNameClone">...' . $suffix
                . '</div></div></q></td>' . "\n"
                . '<td valign="top"><q>'
                . implode(', ', $enchants)
                . '</q></td>' . "\n" . '</tr>' . "\n";
        }
        $html .= '</table>' . "\n" . '</div>' . "\n";
    }
    $dropSections = array(
        'dropCreatures' => 'armory.item-info.title.dropped',
        'pickPocketCreatures' =>
            'armory.item-info.title.pickpocketed',
        'skinCreatures' => 'armory.item-info.title.skinned',
        'herbCreatures' => 'armory.item-info.title.gathered',
        'mineCreatures' => 'armory.item-info.title.mined',
    );
    foreach($dropSections as $key => $labelId) {
        if(!isset($item[$key]) || !is_array($item[$key])) {
            continue;
        }
        if($key === 'dropCreatures' && $itemId === '29434') {
            continue;
        }
        $html .= ArmoryHtmlItemCreatureDrops($lang, $item[$key],
            ArmoryHtmlItemStr($lang, $labelId));
    }
    $containerObjects = isset($item['containerObjects'])
        ? $item['containerObjects'] : null;
    if(is_array($containerObjects) && count($containerObjects)) {
        $html .= ArmoryHtmlItemSectionHead('rel-drop',
                ArmoryHtmlItemStr($lang,
                    'armory.item-info.contained'))
            . '<div class="data" style="clear: both;">' . "\n"
            . '<table class="data-table">' . "\n"
            . '<tr class="masthead">'
            . ArmoryHtmlItemHeadCell(ArmoryHtmlItemStr($lang,
                'armory.item-info.label.name'))
            . ArmoryHtmlItemHeadCell(ArmoryHtmlItemStr($lang,
                'armory.item-info.label.location'))
            . ArmoryHtmlItemHeadCell(ArmoryHtmlItemStr($lang,
                'armory.item-info.label.drop'), ' align="center"')
            . '</tr>' . "\n";
        foreach(ArmoryHtmlItemSortNumDesc($containerObjects,
                'dropRate') as $object) {
            $url = ArmoryHtmlItemVal($object, 'url');
            $name = ArmoryHtmlEsc(ArmoryHtmlItemVal($object,
                'name'));
            if($url !== '') {
                $name = '<a href="search.xml?searchType=items&amp;'
                    . ArmoryHtmlEsc($url) . '">' . $name . '</a>';
            }
            $areaUrl = ArmoryHtmlItemVal($object, 'areaUrl');
            $area = ArmoryHtmlEsc(ArmoryHtmlItemVal($object,
                'area'));
            if($areaUrl !== '') {
                if(ArmoryHtmlItemHas($object, 'heroic')) {
                    $area .= ArmoryHtmlEsc(ArmoryHtmlItemStr($lang,
                        'armory.item-info.heroic'));
                }
                $area = '<a href="search.xml?searchType=items&amp;'
                    . ArmoryHtmlEsc($areaUrl) . '">' . $area
                    . '</a>';
            }
            $html .= '<tr>' . "\n"
                . '<td><q><span><i>' . $name
                . '</i></span></q></td>' . "\n"
                . '<td><q>' . $area . '</q></td>' . "\n"
                . '<td align="center"><q>'
                . ArmoryHtmlEsc(ArmoryHtmlItemDropChance($lang,
                    ArmoryHtmlItemVal($object, 'dropRate')))
                . '</q></td>' . "\n" . '</tr>' . "\n";
        }
        $html .= '</table>' . "\n" . '</div>' . "\n";
    }
    $html .= '</div>' . "\n";

    $questSections = array(
        'startsQuest' => array('armory.item-info.title.starts',
            'rel-queststart'),
        'providedForQuests' => array(
            'armory.item-info.title.provided', 'rel-provided'),
        'objectiveOfQuests' => array(
            'armory.item-info.title.objective', 'rel-objective'),
        'rewardFromQuests' => array(
            'armory.item-info.title.reward', 'rel-reward'),
    );
    foreach($questSections as $key => $section) {
        if(!isset($item[$key]) || !is_array($item[$key])) {
            continue;
        }
        if($key === 'rewardFromQuests' && $itemId === '29434') {
            continue;
        }
        // startsQuest carries a single quest array.
        $quests = isset($item[$key]['name'])
            ? array($item[$key]) : $item[$key];
        $html .= ArmoryHtmlItemQuests($lang, $quests,
            ArmoryHtmlItemStr($lang, $section[0]), $section[1]);
    }

    $vendors = isset($item['vendors']) ? $item['vendors'] : null;
    if(is_array($vendors)) {
        $html .= ArmoryHtmlItemSectionHead('rel-drop',
                ArmoryHtmlItemStr($lang, 'armory.item-info.soldby'))
            . '<div class="data" style="clear: both;">' . "\n"
            . '<table class="data-table"><tr class="masthead">'
            . ArmoryHtmlItemHeadCell(ArmoryHtmlItemStr($lang,
                'armory.item-info.label.name'))
            . ArmoryHtmlItemHeadCell(ArmoryHtmlItemStr($lang,
                'armory.item-info.label.level'), ' align="center"')
            . ArmoryHtmlItemHeadCell(ArmoryHtmlItemStr($lang,
                'armory.item-info.label.location'))
            . '</tr>' . "\n";
        foreach(ArmoryHtmlItemSortNumDesc($vendors, 'dropRate')
                as $vendor) {
            $minLevel = ArmoryHtmlItemVal($vendor, 'minLevel');
            $maxLevel = ArmoryHtmlItemVal($vendor, 'maxLevel');
            $level = ArmoryHtmlEsc($minLevel);
            if(is_numeric($maxLevel) && is_numeric($minLevel)
                && $maxLevel > $minLevel) {
                $level .= '-' . ArmoryHtmlEsc($maxLevel);
            }
            $classification = ArmoryHtmlItemVal($vendor,
                'classification');
            if(is_numeric($classification)
                && $classification > 0) {
                $level .= '&#160;' . ArmoryHtmlEsc(
                    ArmoryHtmlItemClassification($lang,
                        $classification));
            }
            $html .= '<tr>' . "\n"
                . '<td><q><span><i>'
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($vendor, 'name'))
                . '</i></span></q></td>' . "\n"
                . '<td align="center"><q>' . $level
                . '</q></td>' . "\n"
                . '<td><q>'
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($vendor, 'area'))
                . '</q></td>' . "\n" . '</tr>' . "\n";
        }
        $html .= '</table>' . "\n" . '</div>' . "\n";
    }

    $createdBy = isset($item['createdBy'])
        ? ArmoryHtmlItemList($item['createdBy']) : array();
    $createdReagents = array();
    foreach($createdBy as $spell) {
        foreach(ArmoryHtmlItemList(
                isset($spell['reagent']) ? $spell['reagent'] : null)
                as $reagent) {
            $createdReagents[] = $reagent;
        }
    }
    if(isset($item['createdBy']) && count($createdReagents)) {
        $firstItems = isset($createdBy[0]['item'])
            ? ArmoryHtmlItemList($createdBy[0]['item']) : array();
        $crafted = count($firstItems) ? $firstItems[0] : $data;
        $html .= ArmoryHtmlItemSectionHead('rel-reagentreq',
                ArmoryHtmlItemStr($lang,
                    'armory.item-info.reqregeants'))
            . '<div id="big-results" style="clear: both;">' . "\n"
            . '<div class="data">' . "\n"
            . ArmoryHtmlItemCraftHead($lang)
            . '<tr>' . "\n"
            . '<td width="55">'
            . '<img src="wow-icons/_images/43x43/'
            . ArmoryHtmlEsc(ArmoryHtmlItemVal($crafted, 'icon'))
            . '.png" class="p43" /></td>' . "\n"
            . '<td><q>'
            . '<a class="rarity'
            . ArmoryHtmlEsc(ArmoryHtmlItemVal($crafted, 'quality'))
            . ' staticTip itemToolTip" href="item-info.xml?i='
            . ArmoryHtmlEsc(ArmoryHtmlItemVal($crafted, 'id'))
            . '" id="i='
            . ArmoryHtmlEsc(ArmoryHtmlItemVal($crafted, 'id'))
            . '">'
            . ArmoryHtmlEsc(ArmoryHtmlItemVal($crafted, 'name'))
            . '</a></q></td>' . "\n"
            . '<td style="white-space: nowrap;"><q>';
        foreach($createdReagents as $reagent) {
            $html .= ArmoryHtmlItemReagentLink($reagent);
        }
        $html .= '</q></td></tr></table>' . "\n"
            . '</div>' . "\n" . '</div>' . "\n";
    }

    $plansFor = isset($item['plansFor'])
        ? ArmoryHtmlItemList($item['plansFor']) : array();
    if(isset($item['plansFor'])) {
        $firstItems = isset($plansFor[0]['item'])
            ? ArmoryHtmlItemList($plansFor[0]['item']) : array();
        $planned = count($firstItems) ? $firstItems[0] : array();
        $html .= ArmoryHtmlItemSectionHead('rel-plans',
                ArmoryHtmlItemStr($lang,
                    'armory.item-info.plans'))
            . '<div id="big-results" style="clear: both;">' . "\n"
            . '<div class="data">' . "\n"
            . ArmoryHtmlItemCraftHead($lang)
            . '<tr>' . "\n"
            . '<td width="55"><img id="'
            . ArmoryHtmlEsc(ArmoryHtmlItemVal($planned, 'id'))
            . '" src="wow-icons/_images/43x43/'
            . ArmoryHtmlEsc(ArmoryHtmlItemVal($planned, 'icon'))
            . '.png" class="p43 staticTip itemToolTip" /></td>'
            . "\n"
            . '<td class="item-icon" width="50%"><q>'
            . '<a class="rarity'
            . ArmoryHtmlEsc(ArmoryHtmlItemVal($planned, 'quality'))
            . ' staticTip itemToolTip" href="item-info.xml?i='
            . ArmoryHtmlEsc(ArmoryHtmlItemVal($planned, 'id'))
            . '" id="i='
            . ArmoryHtmlEsc(ArmoryHtmlItemVal($planned, 'id'))
            . '">'
            . ArmoryHtmlEsc(ArmoryHtmlItemVal($planned, 'name'))
            . '</a></q></td>' . "\n"
            . '<td style="white-space:nowrap;"><q>';
        foreach($plansFor as $spell) {
            foreach(ArmoryHtmlItemList(
                    isset($spell['reagent'])
                        ? $spell['reagent'] : null) as $reagent) {
                $html .= ArmoryHtmlItemReagentLink($reagent);
            }
        }
        $html .= '</q></td></tr></table>' . "\n"
            . '</div>' . "\n" . '</div>' . "\n";
    }

    $reagentFor = isset($item['reagentFor'])
        ? $item['reagentFor'] : null;
    if(is_array($reagentFor)) {
        $spells = ArmoryHtmlItemList($reagentFor);
        // xsl:sort on item/@level without data-type: text order.
        usort($spells, function($a, $b) {
            $aItems = isset($a['item'])
                ? ArmoryHtmlItemList($a['item']) : array();
            $bItems = isset($b['item'])
                ? ArmoryHtmlItemList($b['item']) : array();
            $aLevel = count($aItems)
                ? ArmoryHtmlItemVal($aItems[0], 'level') : '';
            $bLevel = count($bItems)
                ? ArmoryHtmlItemVal($bItems[0], 'level') : '';
            return strcmp($bLevel, $aLevel);
        });
        $html .= ArmoryHtmlItemSectionHead('rel-reagentfor',
                ArmoryHtmlItemStr($lang,
                    'armory.item-info.regeantsfor'))
            . '<div id="big-results" style="clear: both;">' . "\n"
            . '<div class="reagentTable">' . "\n"
            . '<div class="data">' . "\n"
            . ArmoryHtmlItemCraftHead($lang);
        foreach($spells as $spell) {
            $items = isset($spell['item'])
                ? ArmoryHtmlItemList($spell['item']) : array();
            $crafted = count($items) ? $items[0] : array();
            $html .= '<tr>' . "\n"
                . '<td width="55"><img id="'
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($crafted, 'id'))
                . '" src="wow-icons/_images/43x43/'
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($crafted, 'icon'))
                . '.png" class="p43 staticTip itemToolTip" /></td>'
                . "\n"
                . '<td class="item-icon" width="50%"><q>'
                . '<a class="rarity'
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($crafted,
                    'quality'))
                . ' staticTip itemToolTip" href="item-info.xml?i='
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($crafted, 'id'))
                . '" id="i='
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($crafted, 'id'))
                . '">'
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($crafted, 'name'))
                . '</a></q></td>' . "\n"
                . '<td style="white-space:nowrap;"><q>';
            foreach(ArmoryHtmlItemList(
                    isset($spell['reagent'])
                        ? $spell['reagent'] : null) as $reagent) {
                $html .= ArmoryHtmlItemReagentLink($reagent, true);
            }
            $html .= '</q></td></tr>' . "\n";
        }
        $html .= '</table>' . "\n" . '</div>' . "\n"
            . '</div>' . "\n" . '</div>' . "\n";
    }

    $currencyFor = isset($item['currencyFor'])
        ? $item['currencyFor'] : null;
    if(is_array($currencyFor)) {
        $rows = ArmoryHtmlItemList($currencyFor);
        usort($rows, function($a, $b) {
            $aData = isset($a['data']) ? $a['data'] : $a;
            $bData = isset($b['data']) ? $b['data'] : $b;
            $av = ArmoryHtmlItemVal($aData, 'dropRate');
            $bv = ArmoryHtmlItemVal($bData, 'dropRate');
            if(!is_numeric($av) && !is_numeric($bv)) {
                return 0;
            }
            if(!is_numeric($av)) {
                return 1;
            }
            if(!is_numeric($bv)) {
                return -1;
            }
            return $av == $bv ? 0 : ($av < $bv ? 1 : -1);
        });
        $html .= ArmoryHtmlItemSectionHead('rel-currency',
                ArmoryHtmlItemStr($lang,
                    'armory.item-info.currency'))
            . '<div id="big-results" style="clear:both;">' . "\n"
            . '<div class="data">' . "\n"
            . '<table class="data-table"><tr class="masthead">'
            . ArmoryHtmlItemHeadCell(ArmoryHtmlItemStr($lang,
                'armory.item-info.label.name'), ' colspan="2"')
            . ArmoryHtmlItemHeadCell(ArmoryHtmlItemStr($lang,
                'armory.item-info.label.cost'), ' align="center"')
            . '</tr>' . "\n";
        foreach($rows as $row) {
            $rowData = isset($row['data']) && is_array($row['data'])
                ? $row['data'] : $row;
            $cost = isset($row['cost']) && is_array($row['cost'])
                ? $row['cost'] : array();
            $tokens = isset($row['tokens'])
                ? ArmoryHtmlItemList($row['tokens'])
                : (isset($cost['tokens'])
                    ? ArmoryHtmlItemList($cost['tokens'])
                    : array());
            $html .= '<tr>' . "\n"
                . '<td width="55"><img id="'
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($rowData, 'id'))
                . '" src="wow-icons/_images/43x43/'
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($rowData, 'icon'))
                . '.png" class="p43 staticTip itemToolTip" /></td>'
                . "\n"
                . '<td class="item-icon"><q>'
                . '<a class="rarity'
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($rowData,
                    'quality'))
                . ' staticTip itemToolTip" href="item-info.xml?i='
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($rowData, 'id'))
                . '" id="i='
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($rowData, 'id'))
                . '">'
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($rowData, 'name'))
                . '</a></q></td>' . "\n"
                . '<td align="center" '
                . 'style="white-space:nowrap;"><q>'
                . (ArmoryHtmlItemHas($cost, 'buyPrice')
                    ? ArmoryHtmlItemMoney($cost['buyPrice'], 'png')
                    : '');
            if(ArmoryHtmlItemHas($cost, 'arena')) {
                $html .= '<span>'
                    . ArmoryHtmlEsc($cost['arena']) . '</span>'
                    . '&#160;'
                    . '<img src="images/icons/arena.gif"'
                    . ArmoryHtmlItemTipAttr(ArmoryHtmlStr($lang,
                        'unsorted', 'armory.labels.arenapoints'))
                    . ' class="staticTip" />';
            }
            $position = 0;
            foreach($tokens as $token) {
                $position++;
                if($position > 1) {
                    $html .= '&#160;';
                }
                if(ArmoryHtmlItemVal($token, 'id') === '29434') {
                    $html .= '<a class="item-count staticTip" '
                        . 'href="item-info.xml?i='
                        . ArmoryHtmlEsc(ArmoryHtmlItemVal($token,
                            'id'))
                        . '" id="'
                        . ArmoryHtmlEsc(ArmoryHtmlItemVal($token,
                            'id'))
                        . '"><span><b>'
                        . ArmoryHtmlEsc(ArmoryHtmlItemVal($token,
                            'count'))
                        . '</b>'
                        . ArmoryHtmlEsc(ArmoryHtmlItemVal($token,
                            'count'))
                        . '</span> '
                        . '<img src="wow-icons/_images/21x21/'
                        . ArmoryHtmlEsc(ArmoryHtmlItemVal($token,
                            'icon'))
                        . '.png" class="p21" /></a>';
                }
                else {
                    $html .= ArmoryHtmlItemReagentLink($token);
                }
            }
            if(ArmoryHtmlItemHas($cost, 'honor')) {
                $html .= '<span style="margin-left:10px;">'
                    . ArmoryHtmlEsc($cost['honor']) . '</span>'
                    . '&#160;'
                    . '<img src="_images/icons/honor'
                    . ArmoryHtmlEsc(ArmoryHtmlItemVal($cost,
                        'factionId'))
                    . '.gif"'
                    . ArmoryHtmlItemTipAttr(ArmoryHtmlStr($lang,
                        'unsorted', 'armory.labels.honorpoints'))
                    . ' class="staticTip" />';
            }
            $html .= '</q></td></tr>' . "\n";
        }
        $html .= '</table>' . "\n" . '</div>' . "\n"
            . '</div>' . "\n";
    }

    $disenchant = isset($item['disenchantLoot'])
        && is_array($item['disenchantLoot'])
        ? $item['disenchantLoot'] : null;
    if($disenchant !== null) {
        $html .= ArmoryHtmlItemSectionHead('rel-de',
                ArmoryHtmlItemStr($lang,
                    'armory.item-info.disinto'))
            . '<div id="big-results" style="clear: both;">' . "\n"
            . '<div class="data">' . "\n"
            . '<table class="data-table">' . "\n"
            . '<tr class="masthead">'
            . ArmoryHtmlItemHeadCell(ArmoryHtmlItemStr($lang,
                'armory.item-info.label.name'),
                ' colspan="2" style="width: 50%;"')
            . ArmoryHtmlItemHeadCell(ArmoryHtmlItemStr($lang,
                'armory.item-info.label.drop'), ' align="center"')
            . ArmoryHtmlItemHeadCell(ArmoryHtmlItemStr($lang,
                'armory.item-info.label.count'), ' align="center"')
            . '</tr>' . "\n";
        $lootItems = isset($disenchant['items'])
            ? $disenchant['items'] : array();
        foreach(ArmoryHtmlItemSortNumDesc($lootItems, 'dropRate')
                as $lootItem) {
            $minCount = ArmoryHtmlItemVal($lootItem, 'minCount');
            $maxCount = ArmoryHtmlItemVal($lootItem, 'maxCount');
            $count = ArmoryHtmlEsc($minCount);
            if(is_numeric($maxCount) && is_numeric($minCount)
                && $maxCount > $minCount) {
                $count .= ' - ' . ArmoryHtmlEsc($maxCount);
            }
            $html .= '<tr>' . "\n"
                . '<td width="55">'
                . '<img src="wow-icons/_images/43x43/'
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($lootItem,
                    'icon'))
                . '.png" class="p43 staticTip itemToolTip" id="'
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($lootItem, 'id'))
                . '" /></td>' . "\n"
                . '<td class="item-icon" width="50%"><q>'
                . '<a class="rarity'
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($lootItem,
                    'quality'))
                . ' staticTip itemToolTip" href="item-info.xml?i='
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($lootItem, 'id'))
                . '" id="i='
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($lootItem, 'id'))
                . '">'
                . ArmoryHtmlEsc(ArmoryHtmlItemVal($lootItem,
                    'name'))
                . '</a></q></td>' . "\n"
                . '<td align="center"><q>'
                . ArmoryHtmlEsc(ArmoryHtmlItemDropChance($lang,
                    ArmoryHtmlItemVal($lootItem, 'dropRate')))
                . '</q></td>' . "\n"
                . '<td align="center"><q>' . $count
                . '</q></td></tr>' . "\n";
        }
        $html .= '</table>' . "\n" . '</div>' . "\n"
            . '</div>' . "\n";
    }
    $html .= '<div class="clear"><!-- --></div>' . "\n"
        . '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n"
        . '</div>' . "\n" . '<div class="clear"></div>' . "\n"
        . '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** Full item info page as HTML, same URL/visual as the XSLT one. */
function ArmoryHtmlItemInfoPage($lang, $item, $tooltip) {
    return ArmoryHtmlInteriorPage($lang,
        ArmoryHtmlItemInfoContent($lang, $item, $tooltip),
        array('globalSearch' => 1,
            'requestUrl' => 'item-info.xml',
            'relatedSrc' => 'ri-armory.xml'));
}

/** Send the item info page as HTML and stop. */
function ArmoryHtmlShowItemInfoPage($item, $tooltip,
        $cacheId = null, $cacheData = null) {
    global $utils;
    $html = ArmoryHtmlItemInfoPage(Armory::GetLocale(), $item,
        $tooltip);
    header('Content-Type: text/html; charset=UTF-8');
    echo $html;
    if($cacheId !== null && $cacheData !== null) {
        $utils->WriteCache($cacheId, $cacheData, $html, 'items');
    }
    exit;
}
