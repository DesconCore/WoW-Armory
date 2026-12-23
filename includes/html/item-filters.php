<?php

/**
 * HTML advanced item search filter form.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/items/filters.xsl (plus subtype.xsl) used to
 * produce -- same form, phantom filter blocks, option values,
 * localized strings and the JavaScript that restores the submitted
 * filters -- from the same data files the XSLT loaded with
 * document() (_data/dungeons.xml, data/dungeonStrings-<lang>.xml,
 * _data/factions.xml, data/factionStrings-<lang>.xml,
 * _data/items/advoptions.xml and _data/items/pvp<a|h>.xml), but
 * without building XML or running an XSLT transform.
 *
 * A few quirks of the old markup are kept on purpose, because the
 * item filter JavaScript looks elements up by these ids/names:
 * duplicated ids (advOptOper, childEnchP, the predefined blocks),
 * the emblemoffrost option named dungeonemblemoftriumph and the
 * legendary rarity options named rrtec in some selects.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/page-shell.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** Localized string; $section may be nested, e.g. 'items/slots'. */
function ArmoryHtmlItemFilterStr($lang, $section, $id) {
    return ArmoryHtmlStr($lang, explode('/', $section), $id);
}

/** Escaped localized string. */
function ArmoryHtmlItemFilterEscStr($lang, $section, $id) {
    return ArmoryHtmlEsc(ArmoryHtmlItemFilterStr($lang, $section, $id));
}

/**
 * JavaScript string literal for values the XSLT interpolated into
 * <script> blocks unescaped (filter names/values, search text).
 * Same value for ordinary input, but a quote or </script> in the
 * query string can no longer break out of the script.
 */
function ArmoryHtmlItemFilterJsString($value) {
    $json = json_encode((string)$value,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        | JSON_INVALID_UTF8_SUBSTITUTE);
    return ($json === false) ? '""' : $json;
}

/** One <option> with the id/name/value/text the XSLT emitted. */
function ArmoryHtmlItemFilterOption($id, $name, $value, $text, $extra = '') {
    return '<option id="' . ArmoryHtmlEsc($id) . '" name="'
        . ArmoryHtmlEsc($name) . '" value="' . ArmoryHtmlEsc($value) . '"'
        . $extra . '>' . ArmoryHtmlEsc($text) . '</option>' . "\n";
}

/**
 * Options whose id and name are $prefix . value, as most filter
 * selects built them. Each entry is array(value, stringId) or
 * array(value, stringId, idNameSuffix) when the suffix differed
 * from the value.
 */
function ArmoryHtmlItemFilterOptions($lang, $section, $prefix, $options) {
    $html = '';
    foreach($options as $option) {
        $suffix = isset($option[2]) ? $option[2] : $option[0];
        $html .= ArmoryHtmlItemFilterOption(
            $prefix . $suffix, $prefix . $suffix, $option[0],
            ArmoryHtmlItemFilterStr($lang, $section, $option[1]));
    }
    return $html;
}

/** Rarity <option> set; $variant picks the set filters.xsl used. */
function ArmoryHtmlItemFilterRarityOptions($lang, $variant) {
    $all = array('all', 'armory.item-search.all');
    $poor = array('pr', 'armory.item-search.poor');
    $common = array('cn', 'armory.item-search.common');
    $uncommon = array('un', 'armory.item-search.uncommon');
    $rare = array('re', 'armory.item-search.rare');
    $epic = array('ec', 'armory.item-search.epic');
    // filters.xsl named the legendary option rrtec (like epic) in
    // the misc/projectile selects and rrtlg in the full select.
    $legendaryMisc = array('lg', 'armory.item-search.legendary', 'ec');
    $legendary = array('lg', 'armory.item-search.legendary');
    $heirloom = array('hm', 'armory.item-search.heirloom');
    if($variant === 'enchT') {
        $options = array($all, $common, $uncommon);
    }
    elseif($variant === 'misc') {
        $options = array($all, $common, $uncommon, $rare, $epic,
            $legendaryMisc, $heirloom);
    }
    elseif($variant === 'projectiles') {
        $options = array($all, $common, $uncommon, $rare, $epic,
            $legendaryMisc);
    }
    elseif($variant === 'full') {
        $options = array($all, $poor, $common, $uncommon, $rare, $epic,
            $legendary, $heirloom);
    }
    else { // gems, recipes, consumables, enchP
        $options = array($all, $common, $uncommon, $rare, $epic);
    }
    return ArmoryHtmlItemFilterOptions($lang, 'items/rarity', 'rrt', $options);
}

/** Weapon subtype options (subtype.xsl itemSubtypeWeapons). */
function ArmoryHtmlItemFilterWeaponSubtypes($lang) {
    return ArmoryHtmlItemFilterOptions($lang, 'items/weaponTypes', 'subTp', array(
        array('all', 'armory.item-search.allweapontypes'),
        array('1haxe', 'armory.item-search.oneaxes'),
        array('2haxe', 'armory.item-search.twoaxes'),
        array('bow', 'armory.item-search.bows'),
        array('gun', 'armory.item-search.guns'),
        array('1hmce', 'armory.item-search.onemaces'),
        array('2hmce', 'armory.item-search.twomaces'),
        array('plarm', 'armory.item-search.polearms'),
        array('1hswd', 'armory.item-search.oneswords'),
        array('2hswd', 'armory.item-search.twoswords'),
        array('stv', 'armory.item-search.staves'),
        array('fwpn', 'armory.item-search.fist'),
        array('misc', 'armory.item-search.misc'),
        array('dggr', 'armory.item-search.daggers'),
        array('thrwn', 'armory.item-search.thrown'),
        array('xbow', 'armory.item-search.crossbows'),
        array('wnd', 'armory.item-search.wands'),
        array('fshpl', 'armory.item-search.fishingpole'),
    ));
}

/** Armor subtype options (subtype.xsl itemSubtypeArmor). */
function ArmoryHtmlItemFilterArmorSubtypes($lang) {
    return ArmoryHtmlItemFilterOptions($lang, 'items/armorType', 'subTp', array(
        array('all', 'armory.item-search.armor.allarmortypes'),
        array('cloth', 'armory.item-search.armor.cloth'),
        array('leather', 'armory.item-search.armor.leather'),
        array('mail', 'armory.item-search.armor.mail'),
        array('plate', 'armory.item-search.armor.plate'),
        array('shield', 'armory.item-search.armor.shield'),
        array('idol', 'armory.item-search.armor.idol'),
        array('libram', 'armory.item-search.armor.libram'),
        array('totem', 'armory.item-search.armor.totem'),
        array('sigil', 'armory.item-search.armor.sigil'),
        array('miscellaneous', 'armory.item-search.armor.misc'),
    ));
}

/** Gem subtype options (subtype.xsl itemSubtypeGems). */
function ArmoryHtmlItemFilterGemSubtypes($lang) {
    return ArmoryHtmlItemFilterOptions($lang, 'items/gems', 'subTp', array(
        array('all', 'armory.item-search.allgemtypes'),
        array('blue', 'armory.item-search.blue'),
        array('red', 'armory.item-search.red'),
        array('yellow', 'armory.item-search.yellow'),
        array('meta', 'armory.item-search.meta'),
        array('green', 'armory.item-search.green'),
        array('orange', 'armory.item-search.orange'),
        array('purple', 'armory.item-search.purple'),
        array('prismatic', 'armory.item-search.prismatic'),
    ));
}

/** Recipe subtype options (subtype.xsl itemSubtypeRecipes). */
function ArmoryHtmlItemFilterRecipeSubtypes($lang) {
    $professions = array('leatherworking', 'tailoring', 'engineering',
        'blacksmithing', 'cooking', 'alchemy', 'firstaid', 'enchanting',
        'fishing', 'jewelcrafting');
    $html = ArmoryHtmlItemFilterOptions($lang, 'itemsOptions', 'subTp', array(
        array('all', 'armory.item-search.allrecipes'),
        array('books', 'armory.item-search.books'),
    ));
    foreach($professions as $profession) {
        $html .= ArmoryHtmlItemFilterOption(
            'subTp' . $profession, 'subTp' . $profession, $profession,
            ArmoryHtmlItemFilterStr($lang, 'professions',
                'armory.item-search.' . $profession));
    }
    return $html;
}

/** Release <optgroup> list from _data/factions.xml, as filters.xsl. */
function ArmoryHtmlItemFilterReleases($lang) {
    $releases = array();
    $doc = ArmoryHtmlLoadXml('_data/factions.xml');
    if($doc) {
        $xpath = new DOMXPath($doc);
        foreach($xpath->query('/root/releases/release') as $release) {
            $releases[] = array('id' => $release->getAttribute('id'),
                'key' => $release->getAttribute('key'));
        }
    }
    return $releases;
}

/** Advanced filter blocks (filters.xsl advOptions). */
function ArmoryHtmlItemFilterAdvOptions($lang) {
    $textSelectFilter = ArmoryHtmlItemFilterStr(
        $lang, 'items', 'armory.item-search.selectfilter');
    $html = '';
    $doc = ArmoryHtmlLoadXml('_data/items/advoptions.xml');
    if(!$doc) {
        return '';
    }
    $xpath = new DOMXPath($doc);
    foreach($xpath->query('/advFilters/advFilter') as $advFilter) {
        $theKey = $advFilter->getAttribute('key');
        $key = ArmoryHtmlEsc($theKey);
        $html .= '<div id="childAdvOptions' . $key . '">' . "\n"
            . '<div id="wrapperOptions' . $key . '"></div>' . "\n"
            . '</div>' . "\n"
            . '<div id="optionAdvOptions' . $key
            . '" name="optionAdvOptions' . $key . '" style=" height: 25px; ">' . "\n"
            . '<select onChange="changeAdvOptions(this.parentNode, this.value)" '
            . 'name="advOptName" id="selectAdvOptions' . $key
            . '" style="float: left; ">' . "\n"
            . '<option id="advOptions' . $key . 'none" class="key" label="'
            . ArmoryHtmlEsc($textSelectFilter) . '" value="none">'
            . ArmoryHtmlEsc($textSelectFilter) . '</option>' . "\n";
        foreach($advFilter->childNodes as $category) {
            if($category->nodeType !== XML_ELEMENT_NODE
                || $category->nodeName !== 'category') {
                continue;
            }
            $html .= '<optgroup label="'
                . ArmoryHtmlEsc(ArmoryHtmlItemFilterStr($lang, 'itemsSearch',
                    'armory.search.' . $category->getAttribute('key')))
                . '">' . "\n";
            foreach($category->childNodes as $option) {
                if($option->nodeType !== XML_ELEMENT_NODE
                    || $option->nodeName !== 'option') {
                    continue;
                }
                $stringKey = $option->getAttribute('key');
                $html .= '<option id="advOptions' . $key
                    . ArmoryHtmlEsc($stringKey) . '" class="'
                    . ArmoryHtmlEsc($option->getAttribute('oper'))
                    . '" value="' . ArmoryHtmlEsc($stringKey)
                    . '" name="advOptions' . $key . ArmoryHtmlEsc($stringKey)
                    . '">'
                    . ArmoryHtmlEsc(ArmoryHtmlItemFilterStr($lang, 'itemsSearch',
                        'armory.search.' . $stringKey))
                    . '</option>' . "\n";
            }
            $html .= '</optgroup>' . "\n";
        }
        $html .= '</select>' . "\n"
            . '<div id="advOptWrapper' . $key . '" name="advOptWrapper'
            . $key . '"></div>' . "\n"
            . '<div style="float: left; height: 20px;" '
            . 'onClick="javascript: removeAdvOpt(this, \''
            . ArmoryHtmlEsc($theKey) . '\');" id="advOptions' . $key
            . 'Remove" name="advOptions' . $key
            . 'Remove"><a class="remove"><span></span></a></div>' . "\n"
            . '</div>' . "\n"
            . '<div id="wrappercompare' . $key . '" name="wrappercompare'
            . $key . '" style="float: left;">' . "\n"
            . '<select id="advOptOper" name="advOptOper">'
            . '<option value="gt">&gt;</option>'
            . '<option value="gteq">&gt;=</option>'
            . '<option value="eq">=</option>'
            . '<option value="lt">&lt;</option>'
            . '<option value="lteq">&lt;=</option></select>' . "\n"
            . '<input type="text" class="irange" name="advOptValue" value="0"></input>' . "\n"
            . '</div>' . "\n"
            . '<div id="wrapperspelleffect' . $key
            . '" name="wrapperspelleffect' . $key . '" style="float: left;">' . "\n"
            . '<select name="advOptOper" id="advOptOper">' . "\n";
        foreach(array('resist', 'interrupt', 'proc', 'dispel', 'cooldown',
            'casttime', 'spellcost', 'duration', 'range', 'threat', 'group',
            'summon') as $effect) {
            $html .= '<option name="advOptOper' . $effect
                . '" id="advOptOper' . $effect . '" value="' . $effect . '">'
                . ArmoryHtmlItemFilterEscStr($lang, 'itemsSpellEffect',
                    'armory.item-search.spelleffect.' . $effect)
                . '</option>' . "\n";
        }
        $html .= '</select>' . "\n"
            . '</div>' . "\n"
            . '<div id="wrapperprofession' . $key
            . '" name="wrapperprofession' . $key . '" style="float: left;">' . "\n"
            . '<select name="advOptOper">' . "\n";
        foreach(array('leatherworking', 'tailoring', 'engineering',
            'blacksmithing', 'cooking', 'alchemy', 'firstaid', 'enchanting',
            'fishing', 'jewelcrafting') as $profession) {
            $html .= '<option value="' . $profession . '">'
                . ArmoryHtmlItemFilterEscStr($lang, 'professions',
                    'armory.item-search.' . $profession)
                . '</option>' . "\n";
        }
        $html .= '</select>' . "\n"
            . '</div>' . "\n"
            . '<script type="text/javascript">' . "\n"
            . 'theClone=document.getElementsByName('
            . ArmoryHtmlItemFilterJsString('optionAdvOptions' . $theKey)
            . ')[0].cloneNode(true);' . "\n"
            . 'document.getElementById('
            . ArmoryHtmlItemFilterJsString('wrapperOptions' . $theKey)
            . ').appendChild(theClone);' . "\n"
            . '</script>' . "\n";
    }
    return $html;
}

/** PvP reward source select (filters.xsl optionsPvPRewards). */
function ArmoryHtmlItemFilterPvPRewards($lang, $factionLower, $factionLetter) {
    $html = '<div class="filter-container" id="childPvP'
        . ArmoryHtmlEsc($factionLower) . '">' . "\n"
        . '<div name="divErrorPvP" id="divErrorPvP">' . "\n"
        . '<div class="option-cont">'
        . ArmoryHtmlItemFilterEscStr($lang, 'itemsOptions',
            'armory.item-search.pvpsource')
        . '</div>' . "\n"
        . '<div class="input-cont"><select id="pvp" name="pvp">' . "\n"
        . ArmoryHtmlItemFilterOption('pvpall', 'pvpall', 'all',
            ArmoryHtmlItemFilterStr($lang, 'itemsOptions',
                'armory.item-search.allpvpsources'));
    $doc = ArmoryHtmlLoadXml('_data/items/pvp' . $factionLetter . '.xml');
    if($doc) {
        $xpath = new DOMXPath($doc);
        foreach($xpath->query('/pvpVendors/pvpVendor') as $vendor) {
            $typeKey = $vendor->getAttribute('key');
            $html .= ArmoryHtmlItemFilterOption(
                'pvp' . $typeKey, 'pvp' . $typeKey, $typeKey,
                ArmoryHtmlItemFilterStr($lang, 'pvpSource',
                    'armory.pvprewards.' . $typeKey));
        }
    }
    $html .= '</select></div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** Reputation reward faction select (filters.xsl optionsReputationRewards). */
function ArmoryHtmlItemFilterReputationRewards($lang) {
    $html = '<div class="filter-container" id="childReputationRewards">' . "\n"
        . '<div id="divErrorFaction">' . "\n"
        . '<div class="option-cont">'
        . ArmoryHtmlItemFilterEscStr($lang, 'itemsOptions',
            'armory.item-search.faction')
        . '</div>' . "\n"
        . '<div class="input-cont"><select id="faction" name="faction">' . "\n"
        . ArmoryHtmlItemFilterOption('faction-1', 'faction-1', '-1',
            ArmoryHtmlItemFilterStr($lang, 'itemsOptions',
                'armory.item-search.select.allfactions'));
    $locFactions = ArmoryHtmlLoadXml(
        'data/factionStrings-' . ArmoryHtmlValidLang($lang) . '.xml');
    foreach(ArmoryHtmlItemFilterReleases($lang) as $release) {
        $html .= '<optgroup label="'
            . ArmoryHtmlEsc(ArmoryHtmlItemFilterStr($lang, 'releases',
                'armory.releases.' . $release['key'])) . '">' . "\n";
        if($locFactions) {
            $xpath = new DOMXPath($locFactions);
            $factions = $xpath->query("/page/factions/faction[@release='"
                . $release['id'] . "']");
            foreach($factions as $faction) {
                $html .= ArmoryHtmlItemFilterOption(
                    'faction' . $faction->getAttribute('id'),
                    'faction' . $faction->getAttribute('id'),
                    $faction->getAttribute('id'),
                    $faction->getAttribute('name'));
            }
        }
        $html .= '</optgroup>' . "\n";
    }
    $html .= '</select></div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** Dungeon select (filters.xsl optionsDungeons). */
function ArmoryHtmlItemFilterDungeons($lang) {
    $html = '<div class="filter-container" id="childDungeon">' . "\n"
        . '<div id="divErrorDungeon">' . "\n"
        . '<div class="option-cont">'
        . ArmoryHtmlItemFilterEscStr($lang, 'itemsOptions',
            'armory.item-search.dropsfrom')
        . '</div>' . "\n"
        . '<div class="input-cont"><select id="dungeon" '
        . 'onChange="changedungeon(this.value)" '
        . 'onKeyUp="changedungeon(this.value)" name="dungeon">' . "\n"
        . ArmoryHtmlItemFilterOptions($lang, 'items/sources/dungeons',
            'dungeon', array(
                array('all', 'armory.item-search.alldungeonraid'),
                array('dungeons', 'armory.item-search.dungeononly'),
                array('raids', 'armory.item-search.raidonly'),
            ));
    $locDungeons = ArmoryHtmlLoadXml(
        'data/dungeonStrings-' . ArmoryHtmlValidLang($lang) . '.xml');
    $dungeonsXml = ArmoryHtmlLoadXml('_data/dungeons.xml');
    $hasHeroic = array();
    if($dungeonsXml) {
        $xpath = new DOMXPath($dungeonsXml);
        foreach($xpath->query('/config/dungeons/dungeon') as $dungeon) {
            if(!isset($hasHeroic[$dungeon->getAttribute('key')])) {
                $hasHeroic[$dungeon->getAttribute('key')] =
                    $dungeon->getAttribute('hasHeroic');
            }
        }
    }
    foreach(ArmoryHtmlItemFilterReleases($lang) as $release) {
        $html .= '<optgroup label="'
            . ArmoryHtmlEsc(ArmoryHtmlItemFilterStr($lang, 'releases',
                'armory.releases.' . $release['key'])) . '">' . "\n";
        if($release['id'] === '1') {
            $html .= ArmoryHtmlItemFilterOption(
                'dungeonbadgeofjustice', 'dungeonbadgeofjustice',
                'badgeofjustice',
                ArmoryHtmlItemFilterStr($lang, 'itemsOptions',
                    'armory.item-search.select.bojr'));
        }
        elseif($release['id'] === '2') {
            foreach(array('emblemofheroism' => 'eohr',
                'emblemofvalor' => 'eovr', 'emblemofconquest' => 'eocr',
                'emblemoftriumph' => 'eotr') as $emblem => $stringKey) {
                $html .= ArmoryHtmlItemFilterOption(
                    'dungeon' . $emblem, 'dungeon' . $emblem, $emblem,
                    ArmoryHtmlItemFilterStr($lang, 'itemsOptions',
                        'armory.item-search.select.' . $stringKey));
            }
            // filters.xsl named this option dungeonemblemoftriumph.
            $html .= ArmoryHtmlItemFilterOption(
                'dungeonemblemoffrost', 'dungeonemblemoftriumph',
                'emblemoffrost',
                ArmoryHtmlItemFilterStr($lang, 'itemsOptions',
                    'armory.item-search.select.eofr'));
        }
        if($locDungeons) {
            $xpath = new DOMXPath($locDungeons);
            $dungeons = $xpath->query("/page/dungeons/dungeon[@release='"
                . $release['id'] . "']");
            foreach($dungeons as $dungeon) {
                $dungeonKey = $dungeon->getAttribute('key');
                $html .= '<option class="fake'
                    . ArmoryHtmlEsc(isset($hasHeroic[$dungeonKey])
                        ? $hasHeroic[$dungeonKey] : '')
                    . '" id="dungeon' . ArmoryHtmlEsc($dungeonKey)
                    . '" name="dungeon' . ArmoryHtmlEsc($dungeonKey)
                    . '" value="' . ArmoryHtmlEsc($dungeonKey) . '">'
                    . ArmoryHtmlEsc($dungeon->getAttribute('name'))
                    . ' </option>' . "\n";
            }
        }
        $html .= '</optgroup>' . "\n";
    }
    $html .= '</select></div></div>' . "\n"
        . '<div class="drop-source"></div>'
        . '<div class="drop-source2" id="dungeonParentBosses"></div>' . "\n"
        . '<div class="drop-source"></div>'
        . '<div class="drop-source2" id="dungeonParentHeroic"></div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** One boss select per dungeon (filters.xsl optionsBosses). */
function ArmoryHtmlItemFilterBosses($lang) {
    $textBoss = ArmoryHtmlItemFilterStr($lang, 'items',
        'armory.item-search.boss');
    $textBossOne = ArmoryHtmlItemFilterStr($lang, 'items',
        'armory.item-search.bossesone');
    $textBossTwo = ArmoryHtmlItemFilterStr($lang, 'items',
        'armory.item-search.bossestwo');
    $html = '';
    $locDungeons = ArmoryHtmlLoadXml(
        'data/dungeonStrings-' . ArmoryHtmlValidLang($lang) . '.xml');
    if(!$locDungeons) {
        return '';
    }
    $xpath = new DOMXPath($locDungeons);
    foreach($xpath->query('/page/dungeons/dungeon') as $dungeon) {
        $html .= '<div class="filter-container" id="child'
            . ArmoryHtmlEsc($dungeon->getAttribute('key')) . '">' . "\n"
            . '<div class="option-cont">' . ArmoryHtmlEsc($textBoss)
            . '</div>' . "\n"
            . '<div class="input-cont"><select id="boss" name="boss">' . "\n"
            . ArmoryHtmlItemFilterOption('bossall', 'bossall', 'all',
                $textBossOne . $dungeon->getAttribute('name') . $textBossTwo);
        foreach($dungeon->childNodes as $boss) {
            if($boss->nodeType !== XML_ELEMENT_NODE
                || $boss->nodeName !== 'boss') {
                continue;
            }
            $html .= ArmoryHtmlItemFilterOption(
                'boss' . $boss->getAttribute('id'),
                'boss' . $boss->getAttribute('id'),
                $boss->getAttribute('id'),
                $boss->getAttribute('name'));
        }
        $html .= '</select></div>' . "\n"
            . '</div>' . "\n";
    }
    return $html;
}

/**
 * Predefined-filter dropdown (the childPredefined* blocks).
 * $pve/$pvp are lists of array(javascriptFunction, section, stringId).
 * The generic block and the druid block wrapped the hover handlers
 * differently in filters.xsl; $wrapper keeps that shape.
 */
function ArmoryHtmlItemFilterPredefined($lang, $name, $pve, $pvp, $wrapper) {
    $textPredefined = ArmoryHtmlItemFilterEscStr($lang, 'itemsOptions',
        'armory.item-search.predefinedfilters');
    $hover = 'onMouseOver="document.getElementById(\'hiddenPredefined'
        . $name . '\').style.display=\'block\';" '
        . 'onMouseOut="document.getElementById(\'hiddenPredefined'
        . $name . '\').style.display=\'none\';"';
    $html = '';
    if($wrapper === 'generic') {
        $html .= '<div id="childPredefinedGeneric" ' . $hover . '>' . "\n"
            . '<a class="button-lite" href="javascript: ;">'
            . $textPredefined . '</a>' . "\n";
    }
    elseif($wrapper === 'druid') {
        $html .= '<div id="childPredefinedDruid">' . "\n"
            . '<div ' . $hover . '>' . "\n"
            . '<a class="button-lite" href="javascript: ;">'
            . $textPredefined . '</a>' . "\n";
    }
    else {
        $html .= '<div id="childPredefined' . $name . '" ' . $hover . '>' . "\n"
            . '<a class="button-lite" id="childPredefined' . $name
            . '" href="javascript: ;">' . $textPredefined . '</a>' . "\n";
    }
    $hiddenStyle = ($name === 'Mage' || $name === 'Priest'
        || $name === 'Rogue' || $name === 'Shaman' || $name === 'Warlock'
        || $name === 'Warrior') ? 'display: none;' : 'display: none; ';
    if($wrapper === 'generic') {
        $html .= '<div class="drop-lang" id="hiddenPredefined' . $name
            . '" style="' . $hiddenStyle . '">' . "\n";
    }
    else {
        $html .= '<div id="hiddenPredefined' . $name
            . '" style="' . $hiddenStyle . '" class="drop-lang">' . "\n";
    }
    $html .= '<div class="light-tip">' . "\n"
        . '<table>' . "\n"
        . '<tr>' . "\n"
        . '<td class="tl"></td><td class="t"></td><td class="tr"></td>' . "\n"
        . '</tr>' . "\n"
        . '<tr>' . "\n"
        . '<td class="l"><q></q></td><td class="bg">' . "\n";
    foreach(array(array('playervsenvironment', $pve),
        array('playervsplayer', $pvp)) as $group) {
        $html .= '<ul>' . "\n"
            . '<li><u>'
            . ArmoryHtmlItemFilterEscStr($lang, 'general', $group[0])
            . '</u></li>' . "\n";
        foreach($group[1] as $role) {
            $html .= '<li><a href="javascript: ' . $role[0] . '();">'
                . ArmoryHtmlItemFilterEscStr($lang, $role[1], $role[2])
                . '</a></li>' . "\n";
        }
        $html .= '</ul>' . "\n";
    }
    $html .= '</td><td class="r"><q></q></td>' . "\n"
        . '</tr>' . "\n"
        . '<tr>' . "\n"
        . '<td class="bl"></td><td class="b"></td><td class="br"></td>' . "\n"
        . '</tr>' . "\n"
        . '</table>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    if($wrapper === 'druid') {
        $html .= '</div>' . "\n";
    }
    $html .= '</div>' . "\n";
    return $html;
}

/** Generic predefined filters (inside childAdvancedOptions). */
function ArmoryHtmlItemFilterPredefinedGeneric($lang) {
    return ArmoryHtmlItemFilterPredefined($lang, 'Generic',
        array(
            array('roleTank', 'classes/role', 'armory.item-search.tank'),
            array('roleMeleeDps', 'classes/role',
                'armory.item-search.physicaldps'),
            array('roleCasterDps', 'classes/role',
                'armory.item-search.casterdps'),
            array('roleHealer', 'classes/role', 'armory.item-search.healer'),
        ),
        array(
            array('roleMeleeDpsPvP', 'classes/role',
                'armory.item-search.physicaldps'),
            array('roleCasterDpsPvP', 'classes/role',
                'armory.item-search.casterdps'),
            array('roleHealerPvP', 'classes/role',
                'armory.item-search.healer'),
        ),
        'generic');
}

/** Per-class predefined filter blocks, in filters.xsl order. */
function ArmoryHtmlItemFilterPredefinedClasses($lang) {
    // class => array(PvE roles, PvP roles); each role is the
    // JavaScript function suffix and the itemsPredefined string
    // suffix, which match except for the function name casing.
    $classes = array(
        'Druid' => array(
            array(array('roleTankDruid', 'tank'),
                array('roleMeleeDpsDruid', 'melee'),
                array('roleCasterDpsDruid', 'caster'),
                array('roleHealerDruid', 'healer')),
            array(array('roleMeleeDpsDruidPvP', 'melee'),
                array('roleCasterDpsDruidPvP', 'caster'),
                array('roleHealerDruidPvP', 'healer'))),
        'Hunter' => array(
            array(array('roleRangedDpsHunter', 'ranged')),
            array(array('roleRangedDpsHunterPvP', 'ranged'))),
        'Mage' => array(
            array(array('roleCasterDpsMage', 'caster')),
            array(array('roleCasterDpsMagePvP', 'caster'))),
        'Paladin' => array(
            array(array('roleTankPaladin', 'tank'),
                array('roleMeleeDpsPaladin', 'melee'),
                array('roleCasterDpsPaladin', 'caster'),
                array('roleHealerPaladin', 'healer')),
            array(array('roleMeleeDpsPaladinPvP', 'melee'),
                array('roleCasterDpsPaladinPvP', 'caster'),
                array('roleHealerPaladinPvP', 'healer'))),
        'Priest' => array(
            array(array('roleCasterDpsPriest', 'caster'),
                array('roleHealerPriest', 'healer')),
            array(array('roleCasterDpsPriestPvP', 'caster'),
                array('roleHealerPriestPvP', 'healer'))),
        'Rogue' => array(
            array(array('roleMeleeDpsRogue', 'melee')),
            array(array('roleMeleeDpsRoguePvP', 'melee'))),
        'Shaman' => array(
            array(array('roleMeleeDpsShaman', 'melee'),
                array('roleCasterDpsShaman', 'caster'),
                array('roleHealerShaman', 'healer')),
            array(array('roleMeleeDpsShamanPvP', 'melee'),
                array('roleCasterDpsShamanPvP', 'caster'),
                array('roleHealerShamanPvP', 'healer'))),
        'Warlock' => array(
            array(array('roleCasterDpsWarlock', 'caster')),
            array(array('roleCasterDpsWarlockPvP', 'caster'))),
        'Warrior' => array(
            array(array('roleTankWarrior', 'tank'),
                array('roleMeleeDpsWarrior', 'melee')),
            array(array('roleMeleeDpsWarriorPvP', 'melee'))),
    );
    $html = '';
    foreach($classes as $class => $groups) {
        $expand = function($roles) use ($class) {
            $expanded = array();
            foreach($roles as $role) {
                $expanded[] = array($role[0], 'itemsPredefined',
                    'armory.predefined.' . strtolower($class) . '.' . $role[1]);
            }
            return $expanded;
        };
        $html .= ArmoryHtmlItemFilterPredefined($lang, $class,
            $expand($groups[0]), $expand($groups[1]),
            ($class === 'Druid') ? 'druid' : 'class');
    }
    return $html;
}

/** "Usable by <class>" role select (childUsableBy<Class> blocks). */
function ArmoryHtmlItemFilterUsableByClass($lang, $class, $roles) {
    $html = '<div id="childUsableBy' . $class . '">' . "\n"
        . '<select name="classType" id="classType" >' . "\n";
    foreach($roles as $role) {
        if($role === 'dot' || $role === 'dd') {
            $text = ArmoryHtmlItemFilterStr($lang, 'classes',
                ($role === 'dot') ? 'items.warlocks.damage'
                    : 'items.warlocks.damagecrit');
        }
        else {
            $text = ArmoryHtmlItemFilterStr($lang, 'classes',
                'item-filter.' . (($role === 'all') ? 'anytype'
                    : (($role === 'melee') ? 'meleedps'
                    : (($role === 'caster') ? 'casterdps' : $role))));
        }
        $html .= ArmoryHtmlItemFilterOption(
            'classType' . $role, 'classType' . $role, $role, $text);
    }
    $html .= '</select>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** Slot <option> set for the armor/all/enchP slot selects. */
function ArmoryHtmlItemFilterSlotOptions($lang, $variant) {
    $slots = array('head', 'neck', 'shoulders', 'back', 'chest', 'shirt',
        'wrists', 'hands', 'waist', 'legs', 'feet', 'finger', 'trinket');
    $html = ArmoryHtmlItemFilterOption('slotall', 'slotall', 'all',
        ArmoryHtmlItemFilterStr($lang, 'items/slots', 'allslots'));
    if($variant === 'enchP') {
        foreach(array('head', 'shoulders', 'chest', 'hands', 'legs', 'feet',
            'weapon', 'shield') as $slot) {
            $html .= ArmoryHtmlItemFilterOption(
                'slot' . $slot, 'slot' . $slot, $slot,
                ArmoryHtmlItemFilterStr($lang, 'items/slots', $slot));
        }
        return $html;
    }
    if($variant === 'all') {
        $html .= '<optgroup label="'
            . ArmoryHtmlItemFilterEscStr($lang, 'items/slots', 'armor')
            . '">' . "\n";
    }
    foreach($slots as $slot) {
        $html .= ArmoryHtmlItemFilterOption(
            'slot' . $slot, 'slot' . $slot, $slot,
            ArmoryHtmlItemFilterStr($lang, 'items/slots', $slot));
    }
    $html .= ArmoryHtmlItemFilterOption('slotoffhand', 'slotoffhand',
        'offhand',
        ArmoryHtmlItemFilterStr($lang, 'items/slots', 'offhandfrill'));
    if($variant === 'all') {
        $html .= '</optgroup>' . "\n"
            . '<optgroup label="'
            . ArmoryHtmlItemFilterEscStr($lang, 'itemsOptions',
                'armory.item-search.complex.weapons') . '">' . "\n";
        foreach(array('main', 'off', 'one' => 'both', 'two', 'ranged')
            as $value => $stringId) {
            if(is_int($value)) {
                $value = $stringId;
            }
            $html .= ArmoryHtmlItemFilterOption(
                'slot' . $value, 'slot' . $value, $value,
                ArmoryHtmlItemFilterStr($lang, 'items/slots', $stringId));
        }
        $html .= '</optgroup>' . "\n";
    }
    return $html;
}

/** Rarity select wrapped as filters.xsl wrapped it in each block. */
function ArmoryHtmlItemFilterRaritySelect($lang, $variant) {
    return '<select id="rrt" name="rrt">' . "\n"
        . ArmoryHtmlItemFilterRarityOptions($lang, $variant)
        . '</select>' . "\n";
}

/**
 * The advanced item search form (filters.xsl templateFormItem).
 * $filters is the submitted filter list search.php used to emit as
 * searchResults/filters/filter (name/value, optionally count for
 * advanced options), or an empty array on item-search.xml.
 * $searchString is the raw search query restored into the item
 * name field by the trailing script.
 */
function ArmoryHtmlItemSearchFilterForm($lang, $templateClass, $filters,
    $searchString) {
    $lang = ArmoryHtmlValidLang($lang);
    $class = ArmoryHtmlEsc($templateClass);
    $textRarity = ArmoryHtmlItemFilterEscStr($lang, 'items/rarity',
        'armory.item-search.rarity');
    $textSlot = ArmoryHtmlItemFilterEscStr($lang, 'itemsOptions',
        'armory.item-search.slot');

    $html = '<form id="formItem" name="formItem" action="search.xml" '
        . 'method="get" onSubmit="javascript: return '
        . 'menuCheckLength(document.formItem);">' . "\n"
        . '<div class="' . $class . '">' . "\n"
        . '<div class="' . $class . '-top">' . "\n"
        . '<div id="parentItemName"></div>' . "\n"
        . '<div class="filter-left">' . "\n"
        . '<div id="parentSource"></div>' . "\n"
        . '<div id="parentSourceSub1"></div>' . "\n"
        . '</div>' . "\n"
        . '<div class="filter-right">' . "\n"
        . '<div id="parentItemType"></div>' . "\n"
        . '<div id="parentSingle"></div>' . "\n"
        . '</div>' . "\n"
        . '<div class="multi-filter"><div id="parentMultiple"></div>'
        . '<div id="parentComplex"></div></div>' . "\n"
        . '</div>' . "\n"
        . '<div class="clear"></div>' . "\n"
        . '</div>' . "\n"
        . '<div class="' . $class . '-bot">' . "\n"
        . '</div>' . "\n"
        . '<div class="button-row">' . "\n";
    foreach(array('newsearch' => 'submitForm', 'resetform' => 'resetForms')
        as $stringKey => $function) {
        $text = ArmoryHtmlItemFilterEscStr($lang, 'itemsOptions',
            'armory.item-search.' . $stringKey);
        $html .= '<a class="button-red" style="line-height: 17px;" '
            . 'href="javascript: ' . $function . '();"><p>' . $text
            . '</p>' . $text . '</a>' . "\n";
    }
    $html .= '<span class="shrb"></span>' . "\n"
        . '</div>' . "\n"
        . '<div class="item-errors" id="showHideError" style="display:none; ">'
        . '<div class="insert-error"><em></em>'
        . '<span id="replaceError"></span></div></div>' . "\n"
        . '<div class="item-errors" id="showHideError2" style="display:none; ">'
        . '<div class="insert-error"><em></em>'
        . '<span id="replaceError2"></span></div></div>' . "\n"
        . '<input type="hidden" name="searchType" value="items" />' . "\n"
        . '</form>' . "\n"
        . '<form id="formPhantom" style="display: none; ">' . "\n"
        . '<div id="divDelete"></div>' . "\n"
        . '<div class="showFilter" id="divMultiple">'
        . '<span class="shr"></span></div>' . "\n"
        . '<div class="filter-container" id="childItemName">'
        . '<div class="option-cont">'
        . ArmoryHtmlItemFilterEscStr($lang, 'itemsOptions',
            'armory.item-search.itemname')
        . '</div>' . "\n"
        . '<div class="input-cont" id="divSearchQuery">'
        . '<input id="searchQuery" type="text" name="searchQuery" /></div>' . "\n"
        . '<div class="see-also" id="divSeeAlso" style="display: none;">'
        . '<em class="a"></em><em class="b"></em><em class="c"></em>'
        . '<em class="d"></em><h2>'
        . ArmoryHtmlItemFilterEscStr($lang, 'itemsOptions',
            'armory.item-search.seealso')
        . '</h2><div id="replaceSeeAlso"></div></div>' . "\n"
        . '</div>' . "\n";

    $html .= ArmoryHtmlItemFilterBosses($lang);
    $html .= ArmoryHtmlItemFilterDungeons($lang);
    $html .= ArmoryHtmlItemFilterReputationRewards($lang);
    $html .= ArmoryHtmlItemFilterPvPRewards($lang, 'alliance', 'a');
    $html .= ArmoryHtmlItemFilterPvPRewards($lang, 'horde', 'h');
    $html .= ArmoryHtmlItemFilterAdvOptions($lang);

    // Item type select.
    $html .= '<div class="filter-container" id="childItemType">'
        . '<div class="option-cont">'
        . ArmoryHtmlItemFilterEscStr($lang, 'items/types',
            'armory.item-search.itemtype')
        . '</div>' . "\n"
        . '<div class="input-cont"><select id="type" '
        . 'onChange="changetype(this.value)" '
        . 'onKeyUp="changetype(this.value)" name="type">' . "\n";
    foreach(array('all' => 'allitems', 'weapons', 'armor', 'gems',
        'containers', 'consumables', 'tradegoods', 'projectiles', 'quivers',
        'recipes', 'reagents', 'misc' => 'miscellaneous',
        'enchP' => 'enchp', 'enchT' => 'encht',
        'mounts', 'smallpets', 'keys', 'glyphs') as $value => $stringKey) {
        if(is_int($value)) {
            $value = $stringKey;
        }
        $html .= ArmoryHtmlItemFilterOption(
            'type' . $value, 'type' . $value, $value,
            ArmoryHtmlItemFilterStr($lang, 'items/types',
                'armory.item-search.' . $stringKey));
    }
    $html .= '</select></div>' . "\n"
        . '</div>' . "\n";

    // Source select.
    $html .= '<div class="filter-container" id="childSource">'
        . '<div class="option-cont">'
        . ArmoryHtmlItemFilterEscStr($lang, 'items/sources/general',
            'armory.item-search.source')
        . '</div>' . "\n"
        . '<div class="input-cont"><select id="source" '
        . 'onChange="changesource(this.value)" '
        . 'onKeyUp="changesource(this.value)" name="source">' . "\n";
    foreach(array('all' => 'allsources', 'dungeon' => 'dungeonraiddrops',
        'reputation' => 'reputationrewards', 'quest' => 'questrewards',
        'pvpAlliance' => 'pvprewardsa', 'pvpHorde' => 'pvprewardsh')
        as $value => $stringKey) {
        $extra = ($value === 'all') ? ' selected="selected"' : '';
        $html .= ArmoryHtmlItemFilterOption(
            'source' . $value, 'source' . $value, $value,
            ArmoryHtmlItemFilterStr($lang, 'items/sources/general',
                'armory.item-search.' . $stringKey), $extra);
    }
    $html .= '</select></div>' . "\n"
        . '</div>' . "\n";

    $html .= ArmoryHtmlItemFilterUsableByClass($lang, 'Druid',
        array('all', 'tank', 'melee', 'caster', 'healer'));
    $html .= ArmoryHtmlItemFilterUsableByClass($lang, 'Paladin',
        array('all', 'tank', 'melee', 'caster', 'healer'));
    $html .= ArmoryHtmlItemFilterUsableByClass($lang, 'Shaman',
        array('all', 'melee', 'caster', 'healer'));
    $html .= ArmoryHtmlItemFilterUsableByClass($lang, 'Priest',
        array('all', 'caster', 'healer'));
    $html .= ArmoryHtmlItemFilterUsableByClass($lang, 'Warlock',
        array('all', 'dot', 'dd'));
    $html .= ArmoryHtmlItemFilterUsableByClass($lang, 'Warrior',
        array('all', 'tank', 'melee'));
    $html .= ArmoryHtmlItemFilterUsableByClass($lang, 'DeathKnight',
        array('all', 'tank', 'melee'));

    // All-types complex filters.
    $html .= '<div id="childAllComplex">' . "\n"
        . '<div class="ao-cont" id="showHideAllComplexButton">'
        . '<a class="ao-pop" href="javascript: toggleAllComplex();">'
        . '<div id="replaceAllComplex">'
        . ArmoryHtmlItemFilterEscStr($lang, 'itemsOptions',
            'armory.item-search.showadvanced')
        . '</div><em></em></a></div>' . "\n"
        . '<div id="showHideAllComplex" style="display: none; ">' . "\n"
        . '<div class="filter-left">' . "\n"
        . '<div class="sub-filters" id="allComplexParentUsableBy"></div>' . "\n"
        . '<div class="sub-filters" id="allComplexParentSlot"></div>' . "\n"
        . '<div class="sub-filters" id="allComplexParentRequiredLevel"></div>' . "\n"
        . '<div class="sub-filters" id="allComplexParentRarity"></div>' . "\n"
        . '</div>' . "\n"
        . '<div id="allComplexParentAdvancedOptions"></div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";

    // Weapons.
    $html .= '<div id="childWeapons">' . "\n"
        . '<div class="filter-left">' . "\n"
        . '<div class="sub-filters" id="weaponParentUsableBy"></div>' . "\n"
        . '<div class="sub-filters">' . "\n"
        . '<div class="sub-label">' . $textSlot . ' </div>' . "\n"
        . '<select id="slot" name="slot">' . "\n"
        . ArmoryHtmlItemFilterOption('slotall', 'slotall', 'all',
            ArmoryHtmlItemFilterStr($lang, 'items/slots', 'allslots'));
    foreach(array('main', 'off', 'one' => 'both', 'two', 'ranged')
        as $value => $stringKey) {
        if(is_int($value)) {
            $value = $stringKey;
        }
        $html .= ArmoryHtmlItemFilterOption(
            'slot' . $value, 'slot' . $value, $value,
            ArmoryHtmlItemFilterStr($lang, 'items/weaponSlots',
                'armory.item-search.weapons.' . $stringKey));
    }
    $html .= '</select>' . "\n"
        . '</div>' . "\n"
        . '<div class="sub-filters">' . "\n"
        . '<div class="sub-label">'
        . ArmoryHtmlItemFilterEscStr($lang, 'items/weaponTypes',
            'armory.item-search.weapontype')
        . '</div>' . "\n"
        . '<select id="subTp" name="subTp">' . "\n"
        . ArmoryHtmlItemFilterWeaponSubtypes($lang)
        . '</select>' . "\n"
        . '</div>' . "\n"
        . '<div class="sub-filters" id="weaponParentRequiredLevel"></div>' . "\n"
        . '<div class="sub-filters" id="weaponParentRarity"></div>' . "\n"
        . '</div>' . "\n"
        . '<div class="sub-filters" id="weaponParentAdvancedOptions"></div>' . "\n"
        . '</div>' . "\n";

    // Gems.
    $html .= '<div id="childGems">' . "\n"
        . '<div class="filter-left">' . "\n"
        . '<div class="sub-filters" id="gemParentUsableBy"></div>' . "\n"
        . '<div class="sub-filters">' . "\n"
        . '<div class="sub-label">'
        . ArmoryHtmlItemFilterEscStr($lang, 'items/gems',
            'armory.item-search.gemtype')
        . '</div>' . "\n"
        . '<select id="subTp" name="subTp">' . "\n"
        . ArmoryHtmlItemFilterGemSubtypes($lang)
        . '</select>' . "\n"
        . '</div>' . "\n"
        . '<div class="sub-filters">' . "\n"
        . '<div class="sub-label">' . $textRarity . '</div>' . "\n"
        . ArmoryHtmlItemFilterRaritySelect($lang, 'gems')
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div id="gemParentAdvancedOptions"></div>' . "\n"
        . '</div>' . "\n";

    // Recipes.
    $html .= '<div class="filter-container" id="childRecipes">' . "\n"
        . '<div class="option-cont">'
        . ArmoryHtmlItemFilterEscStr($lang, 'itemsOptions',
            'armory.item-search.recipes')
        . '</div>' . "\n"
        . '<div class="input-cont"><select id="subTp" name="subTp">' . "\n"
        . ArmoryHtmlItemFilterRecipeSubtypes($lang)
        . '</select> </div>' . "\n"
        . '<div class="option-cont">' . $textRarity . '</div>' . "\n"
        . '<div class="input-cont">'
        . ArmoryHtmlItemFilterRaritySelect($lang, 'recipes')
        . ' </div>' . "\n"
        . '<div name="divErrorLevel" id="divErrorLevel">' . "\n"
        . '<div class="option-cont">'
        . ArmoryHtmlItemFilterEscStr($lang, 'itemsOptions',
            'armory.item-search.requiredskilllevel')
        . '</div>' . "\n"
        . '<div class="input-cont">'
        . '<input type="text" name="minSkill" id="minSkill" class="irange"/>'
        . ' - <input type="text" name="maxSkill" id="maxSkill" '
        . 'class="irange"/></div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";

    // Consumables / misc rarity-only blocks.
    foreach(array('childConsumablesNoPoor' => 'consumables',
        'childMiscRarity' => 'misc') as $blockId => $variant) {
        $html .= '<div class="filter-container" id="' . $blockId . '">' . "\n"
            . '<div class="option-cont">' . $textRarity . '</div>' . "\n"
            . '<div class="input-cont">'
            . ArmoryHtmlItemFilterRaritySelect($lang, $variant)
            . ' </div>' . "\n"
            . '</div>' . "\n";
    }

    // Full rarity and required level.
    $html .= '<div id="childRarity">' . "\n"
        . '<div id="childRarityClass" class="sub-label-top">' . $textRarity
        . '</div>' . "\n"
        . ArmoryHtmlItemFilterRaritySelect($lang, 'full')
        . '</div>' . "\n"
        . '<div id="childRequiredLevel">' . "\n"
        . '<div name="divErrorLevel" id="divErrorLevel">' . "\n"
        . '<div class="sub-label" id="textLevelRange">'
        . ArmoryHtmlItemFilterEscStr($lang, 'itemsOptions',
            'armory.item-search.requiredlevel')
        . '</div>' . "\n"
        . '<input class="irange" name="rqrMin" id="rqrMin" type="text" '
        . 'value="" maxlength="2" size="10"/> - '
        . '<input name="rqrMax" class="irange" id="rqrMax" type="text" '
        . 'size="2" value="" maxlength="2"/>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";

    // Usable by class.
    $desiredBy = ArmoryHtmlItemFilterStr($lang, 'items',
        'armory.items.hover.desiredby');
    $html .= '<div id="childUsableBy">' . "\n"
        . '<div class="sub-label" style="font-size: 12px; color:#003333;"> '
        . '<img src="images/icons/icon-question.gif" border="0" '
        . 'onMouseOver="setTipText(\''
        . ArmoryHtmlEsc(str_replace(array('\\', "'", "\r", "\n"),
            array('\\\\', "\\'", '', ''), $desiredBy))
        . '\');" class="desiredHelp staticTip" /> '
        . ArmoryHtmlItemFilterEscStr($lang, 'itemsOptions',
            'armory.item-search.usableby')
        . '</div>' . "\n"
        . '<select id="usbleBy" name="usbleBy" '
        . 'onChange="javascript: changeusbleBy(this.value)" '
        . 'onKeyUp="javascript: changeusbleBy(this.value)">' . "\n"
        . ArmoryHtmlItemFilterOption('usbleByall', 'usbleByall', 'all',
            ArmoryHtmlItemFilterStr($lang, 'itemsOptions',
                'armory.item-search.allclasses'));
    foreach(array(1, 2, 3, 4, 5, 6, 7, 8, 9, 11) as $classId) {
        $html .= ArmoryHtmlItemFilterOption(
            'usbleBy' . $classId, 'usbleBy' . $classId, $classId,
            ArmoryHtmlItemFilterStr($lang, 'classes',
                'armory.classes.class.' . $classId));
    }
    $html .= '</select>' . "\n"
        . '<div id="parentUsableBySpecific"></div>' . "\n"
        . '</div>' . "\n";

    // Advanced options container with generic predefined filters.
    $matchAllTip = ArmoryHtmlItemFilterStr($lang, 'itemsOptions',
        'armory.item-search.matchalltip');
    $matchOneTip = ArmoryHtmlItemFilterStr($lang, 'itemsOptions',
        'armory.item-search.matchonetip');
    $escapeTip = function($text) {
        return ArmoryHtmlEsc(str_replace(array('\\', "'", "\r", "\n"),
            array('\\\\', "\\'", '', ''), $text));
    };
    $html .= '<div id="childAdvancedOptions">' . "\n"
        . '<div class="filter-right">' . "\n"
        . '<div class="a-option"><div id="replaceAdvancedOptions">'
        . ArmoryHtmlItemFilterEscStr($lang, 'itemsOptions',
            'armory.item-search.advancedfilters')
        . '</div></div>' . "\n"
        . '<div class="advanced-cont">' . "\n"
        . '<div id="parentAdvancedFilters"></div>' . "\n"
        . '<div id="idAndOr" style="display: none;">'
        . '<input class="irange" type="radio" id="andor" name="andor" '
        . 'value="and" checked="checked" style="float: left" />'
        . '<div style="float: left " onMouseOver="setTipText(\''
        . $escapeTip($matchAllTip) . '\')" class="staticTip">'
        . ArmoryHtmlItemFilterEscStr($lang, 'itemsOptions',
            'armory.item-search.matchall')
        . '</div>'
        . '<input class="irange" type="radio" id="andor" name="andor" '
        . 'value="or" style="float: left; margin-left: 20px;" />'
        . '<div style="float: left;" class="staticTip" '
        . 'onMouseOver="setTipText(\'' . $escapeTip($matchOneTip) . '\')">'
        . ArmoryHtmlItemFilterEscStr($lang, 'itemsOptions',
            'armory.item-search.matchone')
        . '</div><br /></div>' . "\n"
        . '</div>' . "\n"
        . '<div id="parentAdvancedButtons">' . "\n"
        . '<div id="idAddFilterWeapon">'
        . '<a class="add-filter" href="javascript: addAdvOpt();">'
        . ArmoryHtmlItemFilterEscStr($lang, 'itemsOptions',
            'armory.item-search.addfilter')
        . '</a></div>' . "\n"
        . '<div id="parentPredefinedFilter">' . "\n"
        . ArmoryHtmlItemFilterPredefinedGeneric($lang)
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";

    // Enchantment slot blocks.
    $html .= '<div id="childSlotEnchT">' . "\n"
        . '<div class="filter-left">' . "\n"
        . '<div class="sub-filters">' . "\n"
        . '<div class="sub-label">' . $textRarity . '</div>' . "\n"
        . ArmoryHtmlItemFilterRaritySelect($lang, 'enchT')
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div id="childSlotEnchP">' . "\n"
        . '<div class="filter-left">' . "\n"
        . '<div class="sub-filters">' . "\n"
        . '<div class="sub-label">' . $textSlot . '</div>' . "\n"
        . '<select id="slot" name="slot">' . "\n"
        . ArmoryHtmlItemFilterSlotOptions($lang, 'enchP')
        . '</select>' . "\n"
        . '<div class="sub-filters">' . "\n"
        . '<div class="sub-label">' . $textRarity . '</div>' . "\n"
        . ArmoryHtmlItemFilterRaritySelect($lang, 'enchP')
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";

    // Slot selects (all types and armor).
    foreach(array('childSlotAll' => 'all', 'childSlot' => 'armor')
        as $blockId => $variant) {
        $html .= '<div id="' . $blockId . '">' . "\n"
            . '<div class="sub-label">' . $textSlot . '</div>' . "\n"
            . '<select id="slot" name="slot">' . "\n"
            . ArmoryHtmlItemFilterSlotOptions($lang, $variant)
            . '</select>' . "\n"
            . '</div>' . "\n";
    }

    foreach(array('EnchP', 'EnchT') as $ench) {
        $lower = lcfirst($ench);
        $html .= '<div id="child' . $ench . '">' . "\n"
            . '<div id="child' . $ench . '">' . "\n"
            . '<div id="' . $lower . 'ParentSlot"></div>' . "\n"
            . '<div id="' . $lower . 'ParentAdvancedOptions"></div>' . "\n"
            . '</div>' . "\n"
            . '</div>' . "\n";
    }

    // Armor.
    $html .= '<div id="childArmor">' . "\n"
        . '<div class="filter-left">' . "\n"
        . '<div class="sub-filters" id="armorParentUsableBy"></div>' . "\n"
        . '<div class="sub-filters" id="armorParentSlot"></div>' . "\n"
        . '<div class="sub-filters">' . "\n"
        . '<div class="sub-label">'
        . ArmoryHtmlItemFilterEscStr($lang, 'items/armorType',
            'armory.item-search.armor.armortype')
        . '</div>' . "\n"
        . '<select id="subTp" name="subTp">' . "\n"
        . ArmoryHtmlItemFilterArmorSubtypes($lang)
        . '</select>' . "\n"
        . '</div>' . "\n"
        . '<div class="sub-filters" id="armorParentRequiredLevel"></div>' . "\n"
        . '<div class="sub-filters" id="armorParentRarity"></div>' . "\n"
        . '</div>' . "\n"
        . '<div class="sub-filters" id="armorParentAdvancedOptions"></div>' . "\n"
        . '</div>' . "\n";

    $html .= ArmoryHtmlItemFilterPredefinedClasses($lang);

    // Containers.
    $html .= '<div class="filter-container" id="childContainers">' . "\n"
        . '<div class="option-cont">'
        . ArmoryHtmlItemFilterEscStr($lang, 'items/bags',
            'armory.item-search.bags.bagtype')
        . '</div>' . "\n"
        . '<div class="input-cont"><select id="subTp" name="subTp">' . "\n";
    foreach(array('all' => 'allbags', 'bag', 'soul', 'herb', 'enchanting',
        'engineering', 'gem', 'inscription', 'leatherworking', 'mining')
        as $value => $stringKey) {
        if(is_int($value)) {
            $value = $stringKey;
        }
        $html .= ArmoryHtmlItemFilterOption(
            'subTp' . $value, 'subTp' . $value, $value,
            ArmoryHtmlItemFilterStr($lang, 'items/bags',
                'armory.item-search.bags.' . $stringKey));
    }
    $html .= '</select></div>' . "\n"
        . '</div>' . "\n";

    // Projectiles.
    $html .= '<div class="filter-container" id="childProjectiles">' . "\n"
        . '<div class="option-cont">'
        . ArmoryHtmlItemFilterEscStr($lang, 'items/projectileTypes',
            'armory.item-search.projectiles.type')
        . '</div>' . "\n"
        . '<div class="input-cont"><select id="projectiles" name="subTp">' . "\n"
        . ArmoryHtmlItemFilterOptions($lang, 'items/projectileTypes',
            'subTp', array(
                array('all', 'armory.item-search.projectiles.all'),
                array('arrow', 'armory.item-search.projectiles.arrow'),
                array('bullet', 'armory.item-search.projectiles.bullet'),
            ))
        . '</select></div>' . "\n"
        . '<div class="option-cont">' . $textRarity . '</div>' . "\n"
        . '<div class="input-cont">'
        . ArmoryHtmlItemFilterRaritySelect($lang, 'projectiles')
        . '</div>' . "\n"
        . '</div>' . "\n";

    // Quivers (option ids/names are subT<value> in filters.xsl).
    $html .= '<div class="filter-container" id="childQuivers">' . "\n"
        . '<div class="option-cont">'
        . ArmoryHtmlItemFilterEscStr($lang, 'items/quiverTypes',
            'armory.item-search.quiver.type')
        . '</div>' . "\n"
        . '<div class="input-cont"><select id="quivers" name="subTp">' . "\n"
        . ArmoryHtmlItemFilterOptions($lang, 'items/quiverTypes', 'subT',
            array(
                array('all', 'armory.item-search.quiver.all'),
                array('quiver', 'armory.item-search.quiver.quiver'),
                array('ammopouch', 'armory.item-search.quiver.ammo',
                    'ammopouch'),
            ))
        . '</select></div>' . "\n"
        . '</div>' . "\n";

    // Difficulty.
    $html .= '<div class="filter-container" id="childHeroic">' . "\n"
        . '<div class="option-cont">'
        . ArmoryHtmlItemFilterEscStr($lang, 'dungeons', 'difficulty.title')
        . '</div>' . "\n"
        . '<div class="input-cont"><select id="difficulty" '
        . 'name="difficulty">' . "\n"
        . ArmoryHtmlItemFilterOptions($lang, 'dungeons', 'difficulty',
            array(
                array('all', 'difficulty.all'),
                array('normal', 'difficulty.normalonly'),
                array('heroic', 'difficulty.heroiconly'),
            ))
        . '</select></div>' . "\n"
        . '</div>' . "\n"
        . '</form>' . "\n"
        . '<script type="text/javascript" src="_js/items/functions.js">'
        . '</script>' . "\n";

    // Restore submitted filters, as the trailing filters.xsl script.
    $html .= '<script type="text/javascript">' . "\n"
        . 'var theCounter = 0;' . "\n"
        . 'var currentAdvOpt = "";' . "\n"
        . '$(document).ready(function(){' . "\n"
        . 'theCurrentForm="default";' . "\n"
        . 'cloneDelete(\'childItemName\', \'parentItemName\');' . "\n"
        . 'cloneDelete(\'childItemType\', \'parentItemType\');' . "\n"
        . 'cloneDelete(\'childSource\', \'parentSource\');' . "\n"
        . 'document.getElementById(\'parentAdvancedFilters\')'
        . '.appendChild(document.getElementById(\'childAdvOptionsWeapon\'));'
        . "\n"
        . 'var advOptArray = new Array;' . "\n";
    if(is_array($filters)) {
        foreach($filters as $filter) {
            $filterName = isset($filter['name']) ? (string)$filter['name'] : '';
            $filterValue = isset($filter['value'])
                ? (string)$filter['value'] : '';
            $count = isset($filter['count']) ? (string)$filter['count'] : '';
            if($count === '') {
                $html .= 'var filterName='
                    . ArmoryHtmlItemFilterJsString($filterName) . ';' . "\n"
                    . 'var filterValue='
                    . ArmoryHtmlItemFilterJsString($filterValue) . ';' . "\n"
                    . 'if(!(filterName == "selSubTp") && '
                    . '!(filterName == "selSlot") && '
                    . '!(filterName == "selType")){' . "\n"
                    . 'var formElement=document.getElementsByName('
                    . 'filterName)[0];' . "\n"
                    // filters.xsl dereferenced formElement directly;
                    // a filter with no form element (e.g. recc)
                    // threw and stopped restoring the rest.
                    . 'if (formElement && formElement.nodeName == "INPUT" && '
                    . 'filterValue != "all") {' . "\n"
                    . 'if (filterValue == "and") '
                    . 'document.getElementsByName(\'andor\')[0].checked=1;' . "\n"
                    . 'else if (filterValue == "or") '
                    . 'document.getElementsByName(\'andor\')[1].checked=1;' . "\n"
                    . 'else formElement.value=filterValue;' . "\n"
                    . '}else if (formElement && '
                    . 'formElement.nodeName == "SELECT") {' . "\n";
                // filters.xsl generated change<name>(filterValue)
                // for every filter; only a valid identifier can be
                // a function name, anything else broke the script.
                if(preg_match('/^[A-Za-z_$][A-Za-z0-9_$]*$/', $filterName)) {
                    $html .= 'if (window.change' . $filterName . ') change'
                        . $filterName . '(filterValue);' . "\n";
                }
                $html .= 'var filterOption=document.getElementsByName('
                    . 'filterName + filterValue)[0];' . "\n"
                    . 'if (filterOption) filterOption.selected=1;' . "\n"
                    . '}' . "\n"
                    . '}' . "\n";
            }
            else {
                // advOptArray[<count> - 1]="<value>"; in filters.xsl.
                // Keep only a numeric index expression.
                if(is_numeric($count)) {
                    $html .= 'advOptArray[' . $count . ' - 1]='
                        . ArmoryHtmlItemFilterJsString($filterValue)
                        . ';' . "\n";
                }
            }
        }
    }
    $html .= 'for (y=0; y < advOptArray.length; y++) {' . "\n"
        . 'theString = advOptArray[y];' . "\n"
        . 'theString = theString.split("_");' . "\n"
        . 'addPredefinedAdvOpt(theString[0], theString);' . "\n"
        . '}' . "\n"
        . 'theCounter = 0;' . "\n"
        . 'searchText = "black"' . "\n"
        . 'document.getElementById(\'searchQuery\').value='
        . ArmoryHtmlItemFilterJsString($searchString) . ';' . "\n"
        . '$("#formItem").keypress(function(e){' . "\n"
        . 'if(e.which == 13){' . "\n"
        . '$("#formItem")[0].submit();' . "\n"
        . '}' . "\n"
        . '});' . "\n"
        . '});' . "\n"
        . '</script>' . "\n";
    return $html;
}
