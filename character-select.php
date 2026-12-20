<?php

/**
 * @package World of Warcraft Armory
 * @version Release 4.50
 * @revision 455
 * @copyright (c) 2009-2011 Shadez
 * @license http://opensource.org/licenses/gpl-license.php GNU Public License
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA
 **/

define('__ARMORY__', true);
define('load_characters_class', true);
define('load_achievements_class', true);
if(!@include('includes/armory_loader.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
if(!isset($_SESSION['username'])) {
    header('Location: login.xml?ref=character-select.xml');
    exit;
}
header('Content-type: text/xml');
// Load XSLT template
$xml->LoadXSLT('character-select.xsl');
/** Header **/
$xml->XMLWriter()->startElement('page');
$xml->XMLWriter()->writeAttribute('globalSearch', 1);
$xml->XMLWriter()->writeAttribute('lang', Armory::GetLocale());
$xml->XMLWriter()->writeAttribute('requestUrl', 'character-select.xml');
$my_characters = $utils->GetAllCharacters();
if(!is_array($my_characters)) {
    $my_characters = array();
}
// Count from the actual character list: stale rows in login_characters
// (e.g. for deleted characters) must not hide the table below.
$selected_count = 0;
foreach($my_characters as $my_character) {
    if(isset($my_character['selected'])) {
        $selected_count++;
    }
}
$xml->XMLWriter()->startElement('accounts');
$xml->XMLWriter()->startElement('account');
$xml->XMLWriter()->writeAttribute('active', 1);
$xml->XMLWriter()->writeAttribute('characters', count($my_characters));
$xml->XMLWriter()->writeAttribute('selected', $selected_count);
$xml->XMLWriter()->writeAttribute('username', strtoupper($_SESSION['username']));
$xml->XMLWriter()->endElement();  //account
$xml->XMLWriter()->endElement(); //accounts
$xml->XMLWriter()->startElement('characters');
if($my_characters) {
    foreach($my_characters as $vault_character) {
        $xml->XMLWriter()->startElement('character');
        foreach($vault_character as $vault_key => $vault_value) {
            $xml->XMLWriter()->writeAttribute($vault_key, $vault_value);
        }
        $xml->XMLWriter()->endElement(); //character
    }
}
$xml->XMLWriter()->endElement();  //characters
$xml->XMLWriter()->endElement(); //page
$xml_cache_data = $xml->StopXML();
echo $xml_cache_data;
exit;
?>