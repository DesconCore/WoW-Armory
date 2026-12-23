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
// HTML page (migrated from XML/XSLT, same markup and CSS).
if(!@include('includes/html/character-select-page.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
$my_characters = $utils->GetAllCharacters();
if(!is_array($my_characters)) {
    $my_characters = array();
}
ArmoryHtmlShowCharacterSelectPage($my_characters, $_SESSION['username']);
?>
