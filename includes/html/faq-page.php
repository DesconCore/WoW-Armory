<?php

/**
 * HTML FAQ pages.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/faq/faq-template.xsl used to produce -- same FAQ
 * navigation, title, questions and answers from
 * _content/<lang>/ri-*.xml, inside the same interior page shell --
 * but without building XML or running an XSLT transform.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/page-shell.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** FAQ body (faq-template.xsl faq-template) for one ri-*.xml file. */
function ArmoryHtmlFaqContent($lang, $faqFileName) {
    $lang = ArmoryHtmlValidLang($lang);
    $doc = ArmoryHtmlLoadXml('_content/' . $lang . '/' . $faqFileName);
    $title = '';
    $faqs = array();
    if($doc) {
        $xpath = new DOMXPath($doc);
        $roots = $xpath->query('/relatedinfo');
        if($roots && $roots->length) {
            $title = $roots->item(0)->getAttribute('topic');
        }
        foreach($xpath->query('/relatedinfo/faqlist/faq') as $faq) {
            $faqs[] = $faq;
        }
    }

    if($lang === 'en_us' || $lang === 'en_gb') {
        $breakAfter = 9;
    }
    elseif($lang === 'es_mx') {
        $breakAfter = 6;
    }
    elseif($lang === 'ru_ru') {
        $breakAfter = 7;
    }
    else {
        $breakAfter = 8;
    }

    $html = '<div id="dataElement">' . "\n"
        . '<div class="parchment-top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="list">' . "\n"
        . '<div class="full-list notab">' . "\n"
        . '<div class="info-pane">' . "\n"
        . '<div class="profile-wrapper">' . "\n"
        . '<div class="generic-wrapper">' . "\n"
        . '<div class="generic-right">' . "\n"
        . '<div class="genericHeader">' . "\n"
        . '<div class="faq-nav">' . "\n"
        . '<div class="nav-links">' . "\n";
    $navDoc = ArmoryHtmlLoadXml('_data/faqs.xml');
    if($navDoc) {
        $items = $navDoc->getElementsByTagName('faq');
        $count = $items->length;
        $position = 0;
        foreach($items as $item) {
            $position++;
            $html .= '<a href="' . ArmoryHtmlEsc($item->getAttribute('temp')) . '">'
                . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', $item->getAttribute('key')))
                . '</a>';
            if($position !== $count) {
                $html .= ' | ';
            }
            if($position === $breakAfter) {
                $html .= '<br/>';
            }
            $html .= "\n";
        }
    }
    $html .= '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="faq-content">' . "\n"
        . '<h2>' . ArmoryHtmlEsc($title) . '</h2>' . "\n";
    foreach($faqs as $faq) {
        $html .= '<div class="faq-body">' . "\n"
            . '<a name="anchor' . ArmoryHtmlEsc($faq->getAttribute('key')) . '"></a>' . "\n";
        $regOnly = $faq->getAttribute('regOnly');
        if(!$faq->hasAttribute('regOnly') || $regOnly === ARMORY_HTML_REGION) {
            $html .= '<p class="question">'
                . ArmoryHtmlEsc($faq->getAttribute('question')) . '</p>' . "\n"
                . '<div>' . ArmoryHtmlInnerHtml($faq) . '</div>' . "\n";
        }
        $html .= '</div>' . "\n";
    }
    $html .= '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** Full FAQ page as HTML, same URL/visual as the XML/XSLT version. */
function ArmoryHtmlFaqPage($faqFileName, $lang) {
    return ArmoryHtmlInteriorPage(
        $lang,
        ArmoryHtmlFaqContent($lang, $faqFileName),
        array('globalSearch' => 1, 'requestUrl' => '', 'relatedSrc' => 'ri-armory.xml'));
}

/** Send the FAQ page as HTML and stop. */
function ArmoryHtmlShowFaqPage($faqFileName) {
    header('Content-Type: text/html; charset=UTF-8');
    echo ArmoryHtmlFaqPage($faqFileName, Armory::GetLocale());
    exit;
}
