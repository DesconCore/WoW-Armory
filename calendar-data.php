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
 * the weekly fishing tournaments are shown on their day.
 * Battleground weekends are left out. Holiday dates follow the
 * worldserver's own calculation (automatically handled game_event
 * rows carry NULL start/end times), expanded into the requested
 * month. Raid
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

// Main world events, keyed by the client holiday id in game_event.
// The current AzerothCore core does not take these dates from
// game_event.start_time: automatically handled rows carry NULL
// start/end times there, and the worldserver calculates each
// holiday's date itself (HolidayDateCalculator in the core, applied
// by GameEventMgr::LoadHolidayDates and SetHolidayEventTime),
// unless a start_time in the current year or later overrides it.
// This endpoint mirrors that calculation, so the site shows the
// same Begins/Ends days as the in-game calendar. Only the main
// stage of each holiday is shown: building/prep stages (Darkmoon
// Faire Building, Brewfest Building) and side rows such as
// "Winter Veil: Gifts" are not calendar events in game.
function GameEventHolidayInfo($holiday_id) {
    $holidays = array(
        327 => array('name' => 'Lunar Festival', 'type' => 'holiday'),
        423 => array('name' => 'Love is in the Air', 'type' => 'holiday'),
        181 => array('name' => 'Noblegarden', 'type' => 'holiday'),
        201 => array('name' => "Children's Week", 'type' => 'holiday'),
        341 => array('name' => 'Midsummer Fire Festival', 'type' => 'holiday'),
        62  => array('name' => 'Fireworks Spectacular', 'type' => 'holiday'),
        398 => array('name' => "Pirates' Day", 'type' => 'holiday'),
        372 => array('name' => 'Brewfest', 'type' => 'holiday'),
        321 => array('name' => 'Harvest Festival', 'type' => 'holiday'),
        324 => array('name' => "Hallow's End", 'type' => 'holiday'),
        409 => array('name' => 'Day of the Dead', 'type' => 'holiday'),
        404 => array('name' => "Pilgrim's Bounty", 'type' => 'holiday'),
        141 => array('name' => 'Feast of Winter Veil', 'type' => 'holiday'),
        374 => array('name' => 'Darkmoon Faire', 'type' => 'darkmoon'),
        375 => array('name' => 'Darkmoon Faire', 'type' => 'darkmoon'),
        376 => array('name' => 'Darkmoon Faire', 'type' => 'darkmoon'),
    );
    return isset($holidays[$holiday_id]) ? $holidays[$holiday_id] : null;
}

// Which calendar filter a game_event row belongs to, or null when
// the row is not shown. Holidays match by holiday id, never by
// description alone: battleground weekends and side rows also
// carry holiday-like names. Only the weekly fishing tournaments
// match by description, not the daily fishing events.
function GameEventCalendarType($row) {
    $info = GameEventHolidayInfo((int) $row['holiday']);
    if($info !== null) {
        return $info['type'];
    }
    $description = strtolower((string) $row['description']);
    if(strpos($description, "kalu'ak") !== false
        || strpos($description, 'stranglethorn fishing') !== false) {
        return 'holidayWeekly';
    }
    return null;
}

// Icon for a main world event, using only images already shipped in
// the repository (the original calendar icon set is not included).
function GameEventIcon($description) {
    $icons = array(
        'winter veil' => 'Achievement_WorldEvent_Merrymaker.jpg',
        "hallow's end" => 'Achievement_Halloween_Smiley_01.jpg',
        'brewfest' => 'Achievement_WorldEvent_Brewmaster.jpg',
        'midsummer' => 'INV_SummerFest_FireFlower.jpg',
        'fireworks' => 'INV_SummerFest_FireFlower.jpg',
        'lunar festival' => 'Achievement_WorldEvent_Lunar.jpg',
        'love is in the air' => 'Achievement_WorldEvent_Valentine.jpg',
        'noblegarden' => 'Achievement_Noblegarden_Chocolate_Egg.jpg',
        "children's week" => 'Achievement_WorldEvent_ChildrensWeek.jpg',
        "pilgrim's bounty" => 'Achievement_WorldEvent_Thanksgiving.jpg',
        'darkmoon' => 'INV_Misc_Ticket_Darkmoon_01.jpg',
        'day of the dead' => 'INV_Misc_BreadoftheDead.jpg',
        'harvest festival' => 'INV_Holiday_Thanksgiving_Cornucopia.jpg',
        "pirates' day" => 'INV_Misc_Map_01.jpg',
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

// Holiday start dates, mirroring the core's HolidayDateCalculator
// rules. Each returns the first day (local midnight) of the
// holiday's first stage for the given year; the main stage of
// Brewfest and the Darkmoon Faire starts after its building
// stage, which GameEventOccurrences() adds.
function HolidayWeekdayOnOrAfter($year, $month, $day, $weekday) {
    $date = mktime(0, 0, 0, $month, $day, $year);
    $shift = ($weekday - (int) date('w', $date) + 7) % 7;
    return mktime(0, 0, 0, $month, $day + $shift, $year);
}

function HolidayNthWeekday($year, $month, $weekday, $n) {
    return HolidayWeekdayOnOrAfter($year, $month, 1, $weekday) + ($n - 1) * 7 * 86400;
}

function HolidayEasterSunday($year) {
    $a = $year % 19;
    $b = (int) floor($year / 100);
    $c = $year % 100;
    $d = (int) floor($b / 4);
    $e = $b % 4;
    $f = (int) floor(($b + 8) / 25);
    $g = (int) floor(($b - $f + 1) / 3);
    $h = (19 * $a + $b - $d - $g + 15) % 30;
    $i = (int) floor($c / 4);
    $k = $c % 4;
    $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
    $m = (int) floor(($a + 11 * $h + 22 * $l) / 451);
    $month = (int) floor(($h + $l - 7 * $m + 114) / 31);
    $day = (($h + $l - 7 * $m + 114) % 31) + 1;
    return mktime(0, 0, 0, $month, $day, $year);
}

// Meeus, "Astronomical Algorithms", chapter 27: mean equinox and
// solstice, with the simplified periodic correction the core uses.
function HolidaySeasonPoint($year, $jde0_base, $jde0_rate, $jde0_quad, $jde0_cube, $jde0_quartic) {
    $y = ($year - 2000.0) / 1000.0;
    $jde0 = $jde0_base + $jde0_rate * $y + $jde0_quad * $y * $y
        + $jde0_cube * $y * $y * $y + $jde0_quartic * $y * $y * $y * $y;
    $t = ($jde0 - 2451545.0) / 36525.0;
    $w = 35999.373 * $t - 2.47;
    $delta_lambda = 1.0 + 0.0334 * cos(deg2rad($w)) + 0.0007 * cos(deg2rad(2.0 * $w));
    $s = 485 * cos(deg2rad(324.96 + 1934.136 * $t))
        + 203 * cos(deg2rad(337.23 + 32964.467 * $t))
        + 199 * cos(deg2rad(342.08 + 20.186 * $t))
        + 182 * cos(deg2rad(27.85 + 445267.112 * $t))
        + 156 * cos(deg2rad(73.14 + 45036.886 * $t))
        + 136 * cos(deg2rad(171.52 + 22518.443 * $t))
        + 77 * cos(deg2rad(222.54 + 65928.934 * $t))
        + 74 * cos(deg2rad(296.72 + 3034.906 * $t))
        + 70 * cos(deg2rad(243.58 + 9037.513 * $t))
        + 58 * cos(deg2rad(119.81 + 33718.147 * $t))
        + 52 * cos(deg2rad(297.17 + 150.678 * $t))
        + 50 * cos(deg2rad(21.02 + 2281.226 * $t));
    $jde = $jde0 + (0.00001 * $s) / $delta_lambda;
    // Julian day to calendar date (Meeus).
    $z = (int) floor($jde + 0.5);
    $a = $z;
    if($z >= 2299161) {
        $alpha = (int) floor(($z - 1867216.25) / 36524.25);
        $a = $z + 1 + $alpha - (int) floor($alpha / 4);
    }
    $b = $a + 1524;
    $c = (int) floor(($b - 122.1) / 365.25);
    $d = (int) floor(365.25 * $c);
    $e = (int) floor(($b - $d) / 30.6001);
    $day = $b - $d - (int) floor(30.6001 * $e);
    $month = ($e < 14) ? $e - 1 : $e - 13;
    $result_year = ($month > 2) ? $c - 4716 : $c - 4715;
    return mktime(0, 0, 0, $month, $day, $result_year);
}

function HolidayAutumnEquinox($year) {
    return HolidaySeasonPoint($year, 2451810.21715, 365242.01767, -0.11575, 0.00337, 0.00078);
}

function HolidayWinterSolstice($year) {
    return HolidaySeasonPoint($year, 2451900.05952, 365242.74049, -0.06223, -0.00823, 0.00032);
}

// Chinese New Year: the new moon between January 21 and
// February 20 (Meeus, chapter 49, as in the core).
function HolidayLunarNewYear($year) {
    $sind = function($deg) { return sin(deg2rad($deg)); };
    $new_moon = function($k) use ($sind) {
        $t = $k / 1236.85;
        $t2 = $t * $t;
        $jde = 2451550.09766 + 29.530588861 * $k + 0.00015437 * $t2
            - 0.000000150 * $t2 * $t + 0.00000000073 * $t2 * $t2;
        $e = 1.0 - 0.002516 * $t - 0.0000074 * $t2;
        $m = 2.5534 + 29.10535670 * $k - 0.0000014 * $t2 - 0.00000011 * $t2 * $t;
        $m_prime = 201.5643 + 385.81693528 * $k + 0.0107582 * $t2
            + 0.00001238 * $t2 * $t - 0.000000058 * $t2 * $t2;
        $f = 160.7108 + 390.67050284 * $k - 0.0016118 * $t2
            - 0.00000227 * $t2 * $t + 0.000000011 * $t2 * $t2;
        $omega = 124.7746 - 1.56375588 * $k + 0.0020672 * $t2 + 0.00000215 * $t2 * $t;
        $correction = -0.40720 * $sind($m_prime)
            + 0.17241 * $e * $sind($m)
            + 0.01608 * $sind(2 * $m_prime)
            + 0.01039 * $sind(2 * $f)
            + 0.00739 * $e * $sind($m_prime - $m)
            - 0.00514 * $e * $sind($m_prime + $m)
            + 0.00208 * $e * $e * $sind(2 * $m)
            - 0.00111 * $sind($m_prime - 2 * $f)
            - 0.00057 * $sind($m_prime + 2 * $f)
            + 0.00056 * $e * $sind(2 * $m_prime + $m)
            - 0.00042 * $sind(3 * $m_prime)
            + 0.00042 * $e * $sind($m + 2 * $f)
            + 0.00038 * $e * $sind($m - 2 * $f)
            - 0.00024 * $e * $sind(2 * $m_prime - $m)
            - 0.00017 * $sind($omega);
        $planetary = array(
            array(299.77, 0.107408, -0.009173, 0.000325),
            array(251.88, 0.016321, 0.0, 0.000165),
            array(251.83, 26.651886, 0.0, 0.000164),
            array(349.42, 36.412478, 0.0, 0.000126),
            array(84.66, 18.206239, 0.0, 0.000110),
            array(141.74, 53.303771, 0.0, 0.000062),
            array(207.14, 2.453732, 0.0, 0.000060),
            array(154.84, 7.306860, 0.0, 0.000056),
            array(34.52, 27.261239, 0.0, 0.000047),
            array(207.19, 0.121824, 0.0, 0.000042),
            array(291.34, 1.844379, 0.0, 0.000040),
            array(161.72, 24.198154, 0.0, 0.000037),
            array(239.56, 25.513099, 0.0, 0.000035),
            array(331.55, 3.592518, 0.0, 0.000023),
        );
        foreach($planetary as $term) {
            $correction += $term[3] * $sind($term[0] + $term[1] * $k + $term[2] * $t2);
        }
        return $jde + $correction;
    };
    $jan21 = mktime(12, 0, 0, 1, 21, $year);
    $feb21 = mktime(12, 0, 0, 2, 21, $year);
    // Julian day of a Unix timestamp, and back.
    $to_jd = function($timestamp) { return $timestamp / 86400.0 + 2440587.5; };
    $k = floor(($year - 2000.0) * 12.3685);
    for($i = 0; $i < 4; $i++) {
        $jd = $new_moon($k + $i);
        if($jd >= $to_jd($jan21) && $jd < $to_jd($feb21)) {
            $timestamp = (int) round(($jd - 2440587.5) * 86400);
            return mktime(0, 0, 0, (int) date('n', $timestamp), (int) date('j', $timestamp), (int) date('Y', $timestamp));
        }
    }
    return mktime(0, 0, 0, 2, 1, $year);
}

// First-stage start day of a holiday in a year, by holiday id,
// following the core's rules. Darkmoon Faire is handled by month
// in GameEventOccurrences() and returns null here.
function HolidayStartDay($holiday_id, $year) {
    switch($holiday_id) {
        case 327: // Lunar Festival: day before Chinese New Year
            return HolidayLunarNewYear($year) - 86400;
        case 423: // Love is in the Air: first Monday on/after Feb 3
            return HolidayWeekdayOnOrAfter($year, 2, 3, 1);
        case 181: // Noblegarden: day after Easter Sunday
            return HolidayEasterSunday($year) + 86400;
        case 201: // Children's Week: first Monday on/after Apr 25
            return HolidayWeekdayOnOrAfter($year, 4, 25, 1);
        case 341: // Midsummer Fire Festival: Jun 21
            return mktime(0, 0, 0, 6, 21, $year);
        case 62: // Fireworks Spectacular: Jul 4
            return mktime(0, 0, 0, 7, 4, $year);
        case 398: // Pirates' Day: Sep 19
            return mktime(0, 0, 0, 9, 19, $year);
        case 372: // Brewfest: building starts Sep 13
            return mktime(0, 0, 0, 9, 13, $year);
        case 321: // Harvest Festival: 2 days before autumn equinox
            return HolidayAutumnEquinox($year) - 2 * 86400;
        case 324: // Hallow's End: Oct 18
            return mktime(0, 0, 0, 10, 18, $year);
        case 409: // Day of the Dead: Nov 1
            return mktime(0, 0, 0, 11, 1, $year);
        case 404: // Pilgrim's Bounty: Sunday before Thanksgiving
            return HolidayNthWeekday($year, 11, 4, 4) - 4 * 86400;
        case 141: // Feast of Winter Veil: 6 days before solstice
            return HolidayWinterSolstice($year) - 6 * 86400;
    }
    return null;
}

// Occurrences of one game_event row that can touch a month, as
// (start, length_seconds) pairs. Holidays follow the core's
// calculated dates (a current-or-future start_time overrides the
// calculated day for its year, as in LoadHolidayDates); the
// fishing tournaments follow their start_time/occurence rows.
function GameEventOccurrences($row, $month_start, $month_end) {
    $length = (int) $row['length'] * 60;
    if($length <= 0) {
        return array();
    }
    $holiday_id = (int) $row['holiday'];
    $info = GameEventHolidayInfo($holiday_id);
    $occurrences = array();
    if($info === null) {
        // Fishing tournament rows: plain recurrence from the table.
        $start = !empty($row['start_time']) ? strtotime($row['start_time']) : false;
        if($start === false) {
            return array();
        }
        $end_bound = !empty($row['end_time']) ? strtotime($row['end_time']) : false;
        $occurence = (int) $row['occurence'] * 60;
        $first = $start;
        if($occurence > 0 && $first + $length <= $month_start) {
            $steps = (int) floor(($month_start - $length - $first) / $occurence) + 1;
            $first += $steps * $occurence;
        }
        for($t = $first; $t < $month_end; $t += ($occurence > 0 ? $occurence : PHP_INT_MAX)) {
            if($end_bound !== false && $t > $end_bound) {
                break;
            }
            // Only the tournament day itself: Kalu'ak on Saturday,
            // Stranglethorn on Sunday. Announce/prep rows for the
            // same tournament fall on other days and are not
            // separate calendar events in game.
            $target_weekday = stripos((string) $row['description'], "kalu'ak") !== false ? 6 : 0;
            if($t + $length > $month_start && (int) date('w', $t) === $target_weekday) {
                $occurrences[] = array($t, $length);
            }
            if($occurence <= 0) {
                break;
            }
        }
        return $occurrences;
    }
    // Main-stage offset from the holiday's first day: Brewfest
    // building runs a week before the festival, Darkmoon Faire
    // building starts the Friday before the faire opens Sunday.
    $stage = isset($row['holidayStage']) ? (int) $row['holidayStage'] : 0;
    $stage_offset = 0;
    if($stage >= 2 && $holiday_id === 372) {
        $stage_offset = 7 * 86400;
    } else if($stage >= 2 && $info['type'] === 'darkmoon') {
        $stage_offset = 2 * 86400;
    }
    // A start_time in the current year or later overrides the
    // calculated date for that year, like the core; older static
    // dates and NULLs (automatically handled rows) do not.
    $override = null;
    if(!empty($row['start_time'])) {
        $override_time = strtotime($row['start_time']);
        if($override_time !== false) {
            $override_year = (int) date('Y', $override_time);
            if($override_year >= (int) date('Y') && $override_year <= 2030) {
                $override = mktime(0, 0, 0, (int) date('n', $override_time), (int) date('j', $override_time), $override_year);
            }
        }
    }
    $end_bound = !empty($row['end_time']) ? strtotime($row['end_time']) : false;
    if($info['type'] === 'darkmoon') {
        // One faire a month, rotating by location: Elwynn in
        // months divisible by 3, Mulgore the next, Terokkar after.
        $location_offset = $holiday_id === 374 ? 0 : ($holiday_id === 375 ? 1 : 2);
        $cursor = mktime(0, 0, 0, (int) date('n', $month_start) - 1, 1, (int) date('Y', $month_start));
        while($cursor < $month_end) {
            $month = (int) date('n', $cursor);
            $year = (int) date('Y', $cursor);
            if($month % 3 === $location_offset) {
                $first_sunday = HolidayNthWeekday($year, $month, 0, 1);
                $start = ($override !== null && (int) date('Y', $override) === $year
                    && (int) date('n', $override) === $month)
                    ? $override + $stage_offset
                    : $first_sunday - 2 * 86400 + $stage_offset;
                if($start + $length > $month_start && $start < $month_end
                    && ($end_bound === false || $start <= $end_bound)) {
                    $occurrences[] = array($start, $length);
                }
            }
            $cursor = mktime(0, 0, 0, $month + 1, 1, $year);
        }
        return $occurrences;
    }
    $first_year = (int) date('Y', $month_start) - 1;
    $last_year = (int) date('Y', $month_end - 1);
    for($year = $first_year; $year <= $last_year; $year++) {
        $start_day = ($override !== null && (int) date('Y', $override) === $year)
            ? $override
            : HolidayStartDay($holiday_id, $year);
        if($start_day === null) {
            continue;
        }
        $start = $start_day + $stage_offset;
        if($start + $length > $month_start && $start < $month_end
            && ($end_bound === false || $start <= $end_bound)) {
            $occurrences[] = array($start, $length);
        }
    }
    return $occurrences;
}

// Expand game_event rows into the markers overlapping one month,
// in the shape the calendar script expects. Only the first and
// the last day are marked, never the days in between, and only
// the main stage of each holiday is shown.
function GameEventsFromRows($rows, $type, $month_start, $month_end) {
    $events = array();
    if(!is_array($rows)) {
        return $events;
    }
    $main_stage = array();
    foreach($rows as $row) {
        $holiday_id = (int) $row['holiday'];
        $stage = isset($row['holidayStage']) ? (int) $row['holidayStage'] : 0;
        if(!isset($main_stage[$holiday_id]) || $stage > $main_stage[$holiday_id]) {
            $main_stage[$holiday_id] = $stage;
        }
    }
    $seen = array();
    foreach($rows as $row) {
        if(GameEventCalendarType($row) !== $type) {
            continue;
        }
        $holiday_id = (int) $row['holiday'];
        $info = GameEventHolidayInfo($holiday_id);
        $stage = isset($row['holidayStage']) ? (int) $row['holidayStage'] : 0;
        if($info !== null && $stage < $main_stage[$holiday_id]) {
            continue;
        }
        if($info !== null) {
            $summary = $info['name'];
        } else {
            $summary = stripos((string) $row['description'], "kalu'ak") !== false
                ? "Kalu'ak Fishing Derby"
                : 'Stranglethorn Fishing Extravaganza';
        }
        foreach(GameEventOccurrences($row, $month_start, $month_end) as $occurrence) {
            list($t, $length) = $occurrence;
            // The end marker sits on the last moment of the event,
            // which is its final day even when it ends at midnight.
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
                // One marker per event per day: duplicate rows for
                // the same tournament or faire collapse into one.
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
        }
    }
    usort($events, function($a, $b) { return $a['start'] - $b['start']; });
    return $events;
}

function GameEventsForMonth($realm_info, $type, $month_start, $month_end) {
    if(empty($realm_info['name_world'])) {
        return array();
    }
    $world_db = new Armory::$dbClass($realm_info['host_world'], $realm_info['user_world'], $realm_info['pass_world'], $realm_info['port_world'], $realm_info['name_world'], $realm_info['charset_world']);
    if(!$world_db || !$world_db->TestLink()) {
        return array();
    }
    // game_event is a standard AzerothCore world table; if a server
    // does not have it, show no world events instead of a SQL error.
    // Older tables may lack holidayStage, so fall back without it.
    $world_db->SkipNextError();
    $rows = $world_db->select("SELECT `eventEntry`, `start_time`, `end_time`, `occurence`, `length`, `holiday`, `holidayStage`, `description` FROM `game_event` LIMIT 1000");
    if(!is_array($rows)) {
        $world_db->SkipNextError();
        $rows = $world_db->select("SELECT `eventEntry`, `start_time`, `end_time`, `occurence`, `length`, `holiday`, `description` FROM `game_event` LIMIT 1000");
    }
    return GameEventsFromRows($rows, $type, $month_start, $month_end);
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
