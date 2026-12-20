<?php

/**
 * @package World of Warcraft Armory
 * @license http://opensource.org/licenses/gpl-license.php GNU Public License
 *
 * Calendar data endpoint for the character calendar page.
 *
 * The original page asked Blizzard's "/vault/calendar/*.json" service,
 * which does not exist on a private server, so the calendar always
 * failed to load and showed a misleading error dialog. This endpoint
 * answers the same callbacks from the standard AzerothCore tables
 * calendar_events and calendar_invites. World events (holidays,
 * battleground weekends, raid resets) have no data source in the
 * standard databases, so those types honestly return no events.
 * Event actions are read-only here: answering an invite stays an
 * in-game action, so actions report failure instead of writing.
 **/

define('__ARMORY__', true);
define('load_characters_class', true);
if(!@include('includes/armory_loader.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
header('Content-type: text/javascript; charset=UTF-8');

$callback = isset($_GET['callback']) ? $_GET['callback'] : '';
// The page passes "calendar.loadEvents" and friends; only these three
// callbacks exist, anything else is not ours to answer.
$allowed_callbacks = array('calendar.loadEvents', 'calendar.loadEventDetail', 'calendar.eventActionCallback');
if(!in_array($callback, $allowed_callbacks, true)) {
    http_response_code(400);
    exit;
}

$name = isset($_GET['n']) ? $_GET['n'] : '';
$realm_name = isset($_GET['r']) ? $_GET['r'] : false;
$realmId = $utils->GetRealmIdByName($realm_name);
if(!$realmId || !isset(Armory::$realmData[$realmId])) {
    // Unknown realm: answer with an empty calendar instead of an error,
    // the page itself already reports a missing character.
    $realmId = null;
}

$db = null;
$character = null;
if($realmId !== null && is_string($name) && $name !== '') {
    $realm_info = Armory::$realmData[$realmId];
    $db = new Armory::$dbClass($realm_info['host_characters'], $realm_info['user_characters'], $realm_info['pass_characters'], $realm_info['port_characters'], $realm_info['name_characters'], $realm_info['charset_characters']);
    if($db && $db->TestLink()) {
        $character = $db->selectRow("
            SELECT `characters`.`guid`, `characters`.`name`, `guild_member`.`guildid` AS `guild_id`
            FROM `characters`
            LEFT JOIN `guild_member` ON `guild_member`.`guid` = `characters`.`guid`
            WHERE BINARY `characters`.`name` = '%s' LIMIT 1", ucfirst($name));
    }
}

// AzerothCore calendar event types: 0 raid, 1 dungeon, 2 pvp, 3 meeting, 4 other.
$event_types = array('raid', 'dungeon', 'pvp', 'meeting', 'other');
// AzerothCore invite statuses mapped to the names the calendar script uses.
$invite_statuses = array(
    0 => 'invited', 1 => 'available', 2 => 'declined', 3 => 'confirmed',
    4 => 'out', 5 => 'standby', 6 => 'signedUp', 7 => 'invited', 8 => 'tentative',
);

function CalendarEventToArray($row, $character, $event_types, $invite_statuses) {
    $is_guild = !empty($row['guildId']);
    $event = array(
        'id' => (int) $row['eventId'],
        'calendarType' => $is_guild ? 'guild' : 'player',
        'type' => isset($event_types[(int) $row['type']]) ? $event_types[(int) $row['type']] : 'other',
        'summary' => (string) $row['title'],
        'description' => (string) $row['description'],
        'start' => (int) $row['date'] * 1000,
        'end' => (int) $row['date'] * 1000,
        'icon' => '',
        'locked' => ((int) $row['flags'] & 0x2) ? true : false,
    );
    if(!empty($row['creator_name'])) {
        $event['owner'] = $row['creator_name'];
        if($character && (int) $row['creator'] !== (int) $character['guid']) {
            $event['inviter'] = $row['creator_name'];
        }
    }
    if(isset($row['invite_status']) && $row['invite_status'] !== null) {
        $status = (int) $row['invite_status'];
        $event['status'] = isset($invite_statuses[$status]) ? $invite_statuses[$status] : 'invited';
    }
    return $event;
}

if($callback === 'calendar.loadEvents') {
    $year = isset($_GET['year']) ? (int) $_GET['year'] : (int) date('Y');
    $month = isset($_GET['month']) ? (int) $_GET['month'] : (int) date('n');
    if($month < 1 || $month > 12) {
        $month = (int) date('n');
    }
    $type = isset($_GET['type']) ? $_GET['type'] : 'player';
    $events = array();
    if($type === 'player' && $db && $character) {
        $month_start = mktime(0, 0, 0, $month, 1, $year);
        $month_end = mktime(0, 0, 0, $month + 1, 1, $year);
        // calendar_events/calendar_invites are standard AzerothCore
        // tables; if a server does not have them, show an empty month
        // instead of logging a SQL error on every calendar visit.
        $db->SkipNextError();
        $rows = $db->select("
            SELECT `calendar_events`.*, `creator`.`name` AS `creator_name`, `calendar_invites`.`status` AS `invite_status`
            FROM `calendar_events`
            LEFT JOIN `characters` AS `creator` ON `creator`.`guid` = `calendar_events`.`creator`
            LEFT JOIN `calendar_invites` ON `calendar_invites`.`eventId` = `calendar_events`.`eventId`
                AND `calendar_invites`.`invitee` = %d
            WHERE `calendar_events`.`date` >= %d AND `calendar_events`.`date` < %d
                AND (`calendar_events`.`creator` = %d
                    OR `calendar_invites`.`invitee` = %d
                    OR (`calendar_events`.`guildId` > 0 AND `calendar_events`.`guildId` = %d))
            ORDER BY `calendar_events`.`date` ASC LIMIT 500",
            $character['guid'], $month_start, $month_end,
            $character['guid'], $character['guid'], (int) $character['guild_id']);
        if(is_array($rows)) {
            foreach($rows as $row) {
                $events[] = CalendarEventToArray($row, $character, $event_types, $invite_statuses);
            }
        }
    }
    $data = array(
        'year' => $year,
        'month' => $month,
        'calendarType' => $type,
        'tz' => (int) date('Z') * 1000,
        'events' => $events,
    );
    echo $callback . '(' . json_encode($data) . ');';
    exit;
}

if($callback === 'calendar.loadEventDetail') {
    $event_id = isset($_GET['e']) ? (int) $_GET['e'] : 0;
    $event = null;
    if($db && $character && $event_id > 0) {
        $db->SkipNextError();
        $row = $db->selectRow("
            SELECT `calendar_events`.*, `creator`.`name` AS `creator_name`, `calendar_invites`.`status` AS `invite_status`
            FROM `calendar_events`
            LEFT JOIN `characters` AS `creator` ON `creator`.`guid` = `calendar_events`.`creator`
            LEFT JOIN `calendar_invites` ON `calendar_invites`.`eventId` = `calendar_events`.`eventId`
                AND `calendar_invites`.`invitee` = %d
            WHERE `calendar_events`.`eventId` = %d
                AND (`calendar_events`.`creator` = %d
                    OR `calendar_invites`.`invitee` = %d
                    OR (`calendar_events`.`guildId` > 0 AND `calendar_events`.`guildId` = %d))
            LIMIT 1",
            $character['guid'], $event_id,
            $character['guid'], $character['guid'], (int) $character['guild_id']);
        if(is_array($row)) {
            $event = CalendarEventToArray($row, $character, $event_types, $invite_statuses);
            $event['invites'] = array();
            $db->SkipNextError();
            $invites = $db->select("
                SELECT `calendar_invites`.`status`, `characters`.`name`, `characters`.`class`, `characters`.`level`
                FROM `calendar_invites`
                LEFT JOIN `characters` ON `characters`.`guid` = `calendar_invites`.`invitee`
                WHERE `calendar_invites`.`eventId` = %d LIMIT 200", $event_id);
            if(is_array($invites)) {
                foreach($invites as $invite) {
                    if(empty($invite['name'])) {
                        continue;
                    }
                    $status = (int) $invite['status'];
                    $event['invites'][] = array(
                        'invitee' => $invite['name'],
                        'classId' => (int) $invite['class'],
                        'level' => (int) $invite['level'],
                        'status' => isset($invite_statuses[$status]) ? $invite_statuses[$status] : 'invited',
                        'owner' => ($invite['name'] === $row['creator_name']),
                    );
                }
            }
        }
    }
    if($event === null) {
        http_response_code(404);
        exit;
    }
    echo $callback . '(' . json_encode($event) . ');';
    exit;
}

// calendar.eventActionCallback: read-only, answering invites is in-game.
$data = array(
    'status' => false,
    'eventId' => isset($_GET['e']) ? (int) $_GET['e'] : 0,
    'action' => isset($_GET['a']) ? $_GET['a'] : '',
);
echo $callback . '(' . json_encode($data) . ');';
exit;
?>
