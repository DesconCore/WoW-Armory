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
 * calendar_events and calendar_invites. World events follow the
 * in-game calendar, marked only on the day each event begins and
 * the day it ends, with no decoration on the days in between, and
 * the weekly
 * fishing tournaments are shown on their day. Battleground
 * weekends are left out. The
 * recurrence (occurence/length in minutes) is expanded into the
 * requested month. Raid
 * lockouts/resets have no honest source here and return no events.
 * Event actions are read-only here: answering an invite stays an
 * in-game action, so actions report failure instead of writing.
 **/

define('__ARMORY__', true);
define('load_characters_class', true);
if(!@include('includes/armory_loader.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
header('Content-type: text/javascript; charset=UTF-8');
// Event data changes with the server tables and with site updates;
// never let the browser serve a stale month from its cache.
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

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

// Which calendar filter a game_event row belongs to, or null when
// the row is not shown. Matching is by the well-known description:
// battleground weekends also carry a holiday id in some databases,
// so the holiday column alone cannot tell them apart from the main
// holidays. Only the main holidays, the Darkmoon Faire and the
// weekly fishing tournaments are shown, like the in-game calendar.
function GameEventCalendarType($row) {
    $description = strtolower((string) $row['description']);
    if(strpos($description, 'darkmoon') !== false) {
        return 'darkmoon';
    }
    // Only the weekly tournaments, not the daily Nocturnal/Diurnal
    // fishing events some databases also carry.
    if(strpos($description, "kalu'ak") !== false
        || strpos($description, 'stranglethorn fishing') !== false) {
        // The table also carries announce, crew and turn-in rows
        // for the same tournament at other hours; only the
        // tournament itself is shown, once.
        if(strpos($description, 'announce') !== false
            || strpos($description, 'turn-in') !== false
            || strpos($description, 'crew') !== false) {
            return null;
        }
        return 'holidayWeekly';
    }
    $main_holidays = array(
        'winter veil', "hallow's end", 'hallows end', 'brewfest',
        'midsummer', 'lunar festival', 'love is in the air',
        'noblegarden', "children's week", 'childrens week',
        "pilgrim's bounty", 'pilgrims bounty', 'day of the dead',
        'harvest festival', "pirates' day", 'pirates day',
    );
    foreach($main_holidays as $holiday) {
        if(strpos($description, $holiday) !== false) {
            return 'holiday';
        }
    }
    return null;
}

// Icon for a main world event, using only images already shipped in
// the repository (the original calendar icon set is not included).
// Matched by the well-known game_event description; unknown events
// return an empty icon and the page shows no decoration for them.
function GameEventIcon($description) {
    $icons = array(
        'winter veil' => 'Achievement_WorldEvent_Merrymaker.jpg',
        "hallow's end" => 'Achievement_Halloween_Smiley_01.jpg',
        'hallows end' => 'Achievement_Halloween_Smiley_01.jpg',
        'brewfest' => 'Achievement_WorldEvent_Brewmaster.jpg',
        'midsummer' => 'INV_SummerFest_FireFlower.jpg',
        'lunar festival' => 'Achievement_WorldEvent_Lunar.jpg',
        'love is in the air' => 'Achievement_WorldEvent_Valentine.jpg',
        'noblegarden' => 'Achievement_Noblegarden_Chocolate_Egg.jpg',
        "children's week" => 'Achievement_WorldEvent_ChildrensWeek.jpg',
        'childrens week' => 'Achievement_WorldEvent_ChildrensWeek.jpg',
        "pilgrim's bounty" => 'Achievement_WorldEvent_Thanksgiving.jpg',
        'pilgrims bounty' => 'Achievement_WorldEvent_Thanksgiving.jpg',
        'darkmoon' => 'INV_Misc_Ticket_Darkmoon_01.jpg',
        'day of the dead' => 'INV_Misc_BreadoftheDead.jpg',
        'harvest festival' => 'INV_Holiday_Thanksgiving_Cornucopia.jpg',
        "pirates' day" => 'INV_Misc_Map_01.jpg',
        'pirates day' => 'INV_Misc_Map_01.jpg',
        'fishing' => 'Achievement_Profession_Fishing_FindFish.jpg',
    );
    $description = strtolower((string) $description);
    foreach($icons as $needle => $icon) {
        if(strpos($description, $needle) !== false) {
            return 'wow-icons/_images/64x64/' . $icon;
        }
    }
    return '';
}

// Expand game_event rows into the occurrences overlapping one month,
// in the shape the calendar script expects. Recurrence follows the
// core: occurrences start every "occurence" minutes from start_time,
// each lasting "length" minutes, bounded by end_time.
function GameEventsForMonth($realm_info, $type, $month_start, $month_end) {
    $events = array();
    if(empty($realm_info['name_world'])) {
        return $events;
    }
    $world_db = new Armory::$dbClass($realm_info['host_world'], $realm_info['user_world'], $realm_info['pass_world'], $realm_info['port_world'], $realm_info['name_world'], $realm_info['charset_world']);
    if(!$world_db || !$world_db->TestLink()) {
        return $events;
    }
    // game_event is a standard AzerothCore world table; if a server
    // does not have it, show no world events instead of a SQL error.
    $world_db->SkipNextError();
    $rows = $world_db->select("SELECT `eventEntry`, `start_time`, `end_time`, `occurence`, `length`, `holiday`, `description` FROM `game_event` LIMIT 1000");
    if(!is_array($rows)) {
        return $events;
    }
    $seen = array();
    foreach($rows as $row) {
        if(GameEventCalendarType($row) !== $type) {
            continue;
        }
        // Feast of Winter Veil follows the in-game calendar, as
        // Alan asked: it begins on December 15 and ends on
        // January 1 every year. The AzerothCore row carries no
        // start_time (the core computes the date at startup), and
        // older databases carry a start_time whose 365-day
        // recurrence drifts off December 15 in leap years, so the
        // date is anchored here instead of read from the row.
        $description = strtolower(trim((string) $row['description']));
        $is_winter_veil = strpos($description, 'winter veil') !== false
            && strpos($description, 'gifts') === false;
        // Darkmoon Faire also follows the in-game calendar: it
        // begins on the first Sunday of the month and ends on the
        // following Saturday, every month. The game_event rows
        // (one per location, plus building rows) carry no usable
        // start_time in current AzerothCore, so the date is
        // anchored here and the location rows dedupe into one.
        $is_darkmoon = $type === 'darkmoon';
        if($is_darkmoon) {
            $start = strtotime('first sunday of ' . date('Y-m', $month_start));
            $end_bound = false;
            $occurence = 28 * 24 * 60 * 60;
            $length = 7 * 24 * 60 * 60;
        }
        elseif($is_winter_veil) {
            $year = (int) date('Y', $month_start);
            if((int) date('n', $month_start) === 1) {
                $year--;
            }
            $start = mktime(0, 0, 0, 12, 15, $year);
            $end_bound = false;
            $occurence = 365 * 24 * 60 * 60;
            $length = 18 * 24 * 60 * 60;
        }
        else {
            $start = strtotime((string) $row['start_time']);
            if($start === false) {
                continue;
            }
            $end_bound = strtotime((string) $row['end_time']);
            $occurence = (int) $row['occurence'] * 60;
            $length = (int) $row['length'] * 60;
        }
        if($length <= 0) {
            // No duration recorded: a single occurrence runs to end_time.
            $length = ($end_bound !== false && $end_bound > $start) ? $end_bound - $start : 0;
        }
        // First occurrence that can overlap the month, computed
        // directly so events starting years ago stay cheap. Dates
        // are exactly the server's own: occurrences start every
        // "occurence" minutes from start_time and run "length"
        // minutes, with no calendar adjustment, so the site shows
        // the same dates the worldserver calculates from the
        // game_event table.
        $first = $start;
        if(!$is_winter_veil && !$is_darkmoon && $occurence > 0 && $first + $length <= $month_start) {
            $steps = (int) floor(($month_start - $length - $first) / $occurence) + 1;
            $first += $steps * $occurence;
        }
        for($t = $first; $t < $month_end && count($events) < 500; $t = $is_winter_veil ? strtotime('+1 year', $t) : ($is_darkmoon ? strtotime('first sunday of next month', $t) : $t + ($occurence > 0 ? $occurence : PHP_INT_MAX))) {
            if($end_bound !== false && $end_bound > $start && $t > $end_bound) {
                break;
            }
            if($t + $length <= $month_start) {
                continue;
            }
            $summary = trim((string) $row['description']);
            if($summary === '') {
                $summary = 'Game event';
            }
            if($is_winter_veil) {
                $summary = 'Feast of Winter Veil';
            }
            if($type === 'darkmoon') {
                // One faire, however many location rows the table has.
                $summary = 'Darkmoon Faire';
            }
            if($type === 'holidayWeekly') {
                // Canonical names, so duplicate tournament rows in
                // the table dedupe into a single marker.
                $summary = stripos($summary, "kalu'ak") !== false
                    ? "Kalu'ak Fishing Derby"
                    : 'Stranglethorn Fishing Extravaganza';
            }
            // Only the first and the last day are marked, never the
            // days in between: each marker is a single-day event, so
            // the calendar script does not span or decorate the
            // middle of the event. The end marker sits on the last
            // moment of the event, which is its final day even when
            // it ends at midnight. Markers are returned for the
            // month they fall in, so an event crossing into the
            // next month still gets its Ends marker there.
            $end_marker = $length > 0 ? $t + $length - 1 : $t;
            $multi_day = date('Y-m-d', $t) !== date('Y-m-d', $end_marker);
            $markers = array(array($t, $multi_day ? $summary . ' Begins' : $summary));
            if($multi_day) {
                $markers[] = array($end_marker, $summary . ' Ends');
            }
            foreach($markers as $marker) {
                if($marker[0] < $month_start || $marker[0] >= $month_end) {
                    continue;
                }
                // One marker per event name per day, however many
                // table rows or hours produce it.
                $key = $type . '|' . date('Y-m-d', $marker[0]) . '|' . strtolower($marker[1]);
                if(isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $events[] = array(
                    'id' => (int) $row['eventEntry'],
                    'calendarType' => $type,
                    'summary' => $marker[1],
                    'description' => $summary,
                    'start' => $marker[0] * 1000,
                    'end' => $marker[0] * 1000,
                    'icon' => GameEventIcon($summary),
                );
            }
            if($occurence <= 0) {
                break;
            }
        }
    }
    usort($events, function($a, $b) { return $a['start'] - $b['start']; });
    return $events;
}

if($callback === 'calendar.loadEvents') {
    $year = isset($_GET['year']) ? (int) $_GET['year'] : (int) date('Y');
    $month = isset($_GET['month']) ? (int) $_GET['month'] : (int) date('n');
    if($month < 1 || $month > 12) {
        $month = (int) date('n');
    }
    $type = isset($_GET['type']) ? $_GET['type'] : 'player';
    $events = array();
    $month_start = mktime(0, 0, 0, $month, 1, $year);
    $month_end = mktime(0, 0, 0, $month + 1, 1, $year);
    // 'bg' is still requested by the page, but battleground
    // weekends are not shown, so it answers with no events.
    if(in_array($type, array('holiday', 'darkmoon', 'holidayWeekly'), true) && $realmId !== null) {
        $events = GameEventsForMonth(Armory::$realmData[$realmId], $type, $month_start, $month_end);
    }
    if($type === 'player' && $db && $character) {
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
