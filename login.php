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
if(!@include('includes/armory_loader.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
$loginError = '';
$passwordError = '';
$logout = '';
// Sent here from a private guild bank page: show the login form
// even when already logged in (the account may have no character
// in that guild), so the player can log in with an account that
// does. Without this, the session check below would bounce
// straight back to the bank page and loop.
$guildBankLogin = isset($_GET['guildBank']);
if(isset($_POST['accountName']) && (!isset($_SESSION['accountId']) || $guildBankLogin)) {
    $utils->username = $_POST['accountName'];
    $utils->password = $_POST['password'];
    if(!$utils->username && !$utils->password) {
        $loginError = 1;
        $passwordError = 1;
    }
    elseif(!$utils->username) {
        $loginError = 1;
    }
    elseif(!$utils->password) {
        $passwordError = 1;
    }
    elseif(!$utils->AuthUser()) {
        $passwordError = 2;
    }
    else {
        if(!isset($_GET['ref'])) {
            header('Location: index.xml');
            exit;
        }
        else {
            header('Location: ' . $_GET['ref']);
            exit;
        }
    }
}
elseif(isset($_GET['logoff']) && isset($_SESSION['accountId'])) {
    $loginError = '';
    $passwordError = '';
    $utils->CloseSession();
    $logout = '1';
}
elseif(isset($_SESSION['accountId']) && !$guildBankLogin) {
    if(isset($_GET['ref'])) {
        header('Location: ' . $_GET['ref']);
        exit;
    }
    else {
        header('Location: index.xml');
        exit;
    }
}
// HTML page (migrated from XML/XSLT, same markup and CSS).
if(!@include('includes/html/login-page.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
ArmoryHtmlShowLoginPage($loginError, $passwordError, $utils->username, $logout);
?>
