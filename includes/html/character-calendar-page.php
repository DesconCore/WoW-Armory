<?php

/**
 * HTML character calendar page.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/character/calendar.xsl used to produce -- same
 * character tabs/header, calendar dialogs and JavaScript
 * configuration with the same localized strings, inside the same
 * interior page shell -- but without building XML or running an
 * XSLT transform. The calendar itself is driven by
 * calendar/js/calendar.js against calendar-data.php, unchanged.
 *
 * Localized date/time format strings are JavaScript code in the
 * shipped strings.xml and are emitted raw, exactly as the XSLT
 * did; other localized strings are JSON-encoded for the script
 * block (the XSLT dropped them into single quotes unescaped).
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__
        . '/includes/html/character-header.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/**
 * All <str> children of a strings.xml section, in document order,
 * as id => text (the XSLT for-each over a section).
 */
function ArmoryHtmlCalendarStrList($lang, $section) {
    $doc = ArmoryHtmlLoadXml('_content/'
        . ArmoryHtmlValidLang($lang) . '/strings.xml');
    $list = array();
    if(!$doc) {
        return $list;
    }
    $path = '/strs';
    foreach((array)$section as $part) {
        $path .= '/' . $part;
    }
    $xpath = new DOMXPath($doc);
    $nodes = $xpath->query($path . '/str');
    if($nodes) {
        foreach($nodes as $node) {
            $list[] = array('id' => $node->getAttribute('id'),
                'text' => $node->textContent);
        }
    }
    return $list;
}

/** JSON string for the calendar script block. */
function ArmoryHtmlCalendarJs($value) {
    return json_encode((string)$value,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/** JSON array of a section texts, in document order. */
function ArmoryHtmlCalendarJsList($lang, $section) {
    $texts = array();
    foreach(ArmoryHtmlCalendarStrList($lang, $section) as $str) {
        $texts[] = ArmoryHtmlCalendarJs($str['text']);
    }
    return '[' . implode(',', $texts) . ']';
}

/** Calendar script block (calendar.xsl calendar-content script). */
function ArmoryHtmlCalendarScript($lang, $name, $realm) {
    $dynamic = '';
    foreach(ArmoryHtmlCalendarStrList($lang,
            array('calendar', 'dynamic')) as $str) {
        // Property names come from the shipped strings.xml ids.
        if(preg_match('/^[A-Za-z_$][A-Za-z0-9_$]*$/', $str['id'])) {
            $dynamic .= $str['id'] . ': '
                . ArmoryHtmlCalendarJs($str['text']) . ',' . "\n";
        }
    }
    $classes = array();
    foreach(array(1, 6, 2, 5, 7, 11, 4, 8, 9, 3) as $classId) {
        $classes[] = ArmoryHtmlCalendarJs(ArmoryHtmlStr($lang,
            'classes', 'armory.classes.class.' . $classId));
    }
    $links = array();
    $doc = ArmoryHtmlLoadXml('_content/'
        . ArmoryHtmlValidLang($lang) . '/strings.xml');
    $linksBase = '';
    if($doc) {
        $xpath = new DOMXPath($doc);
        $base = $xpath->query('/strs/calendar/links/@base');
        if($base && $base->length) {
            $linksBase = $base->item(0)->nodeValue;
        }
        $events = $xpath->query('/strs/calendar/links/event');
        if($events) {
            foreach($events as $event) {
                $links[] = 'Calendar_' . $event->getAttribute('id')
                    . ': ' . ArmoryHtmlCalendarJs($event->textContent);
            }
        }
    }
    $html = '<script type="text/javascript">' . "\n"
        . 'var CHARACTER = ' . ArmoryHtmlCalendarJs($name) . ';' . "\n"
        . 'var REALM = ' . ArmoryHtmlCalendarJs($realm) . ';' . "\n"
        . 'var ADDITIONALERROR = ' . ArmoryHtmlCalendarJs(
            ArmoryHtmlStr($lang, array('calendar', 'dynamic'),
                'errorDescription'))
        . ';' . "\n"
        . 'var CALENDAR_STRINGS = {' . "\n" . $dynamic
        . 'days: ' . ArmoryHtmlCalendarJsList($lang, 'weekdays')
        . ',' . "\n"
        . 'months: ' . ArmoryHtmlCalendarJsList($lang, 'months')
        . ',' . "\n"
        . 'classes: [' . implode(',', $classes) . '],' . "\n"
        . 'eventTypes: ' . ArmoryHtmlCalendarJsList($lang,
            array('calendar', 'event-type')) . ',' . "\n"
        . 'eventUserTypes: ' . ArmoryHtmlCalendarJsList($lang,
            array('calendar', 'player-event-type')) . ',' . "\n"
        . 'eventStatuses: ' . ArmoryHtmlCalendarJsList($lang,
            array('calendar', 'event-status')) . "\n"
        . '}' . "\n"
        . 'var CALENDAR_L10N = {' . "\n"
        . 'locale: ' . ArmoryHtmlCalendarJs($lang) . ',' . "\n"
        . 'firstDayOfWeek: 0,' . "\n"
        . 'dateFunc: function(date) {' . "\n"
        . ArmoryHtmlStr($lang, array('calendar', 'format'),
            'dateFormat') . "\n"
        . '},' . "\n"
        . 'timeFormat24: ' . ArmoryHtmlStr($lang,
            array('calendar', 'format'), 'use24HourFormat') . ','
        . "\n"
        . 'time24Func: function(date) {' . "\n"
        . "return padLeft(date.getHours().toString(), 2, '0') + ':'"
        . " + padLeft(date.getMinutes().toString(), 2, '0');" . "\n"
        . '},' . "\n"
        . 'time12Func: function(date) {' . "\n"
        . 'var hours = date.getHours();' . "\n"
        . 'var displayHour = hours % 12;' . "\n"
        . 'if(displayHour == 0)' . "\n"
        . 'displayHour = 12;' . "\n"
        . ArmoryHtmlStr($lang, array('calendar', 'format'),
            'time12HourFormat') . "\n"
        . '}' . "\n"
        . '}' . "\n"
        . 'Calendar.eventLinksBase = ' . ArmoryHtmlCalendarJs(
            ArmoryHtmlStr($lang, 'common', 'url.wow') . $linksBase)
        . ';' . "\n"
        . 'Calendar.eventLinks = {' . "\n"
        . implode(",\n", $links) . "\n"
        . '}' . "\n"
        . 'var eventOverflowString = ' . ArmoryHtmlCalendarJs(
            ArmoryHtmlStr($lang, 'calendar', 'eventoverflow'))
        . ';' . "\n";

    $html .= <<<'JS'


		var CALENDAR_CONFIG = {
			events: {
				types: ['player','holiday','bg','darkmoon','raidLockout','raidReset','holidayWeekly'], // 'guild' included with player data
				userTypes: ['raid','dungeon','pvp','meeting','other'],
				statuses: ['invited', 'tentative', 'available','declined','confirmed','out','standby', 'signedUp'],
				filter: {
					order: ['bg','darkmoon','raidLockout','raidReset','holidayWeekly'],
					state: [false, true, false, false, true]
				}
			},
			classes: {
				ids: {
					1: 'warrior',
					2: 'paladin',
					3: 'hunter',
					4: 'rogue',
					5: 'priest',
					6: 'deathknight',
					7: 'shaman',
					8: 'mage',
					9: 'warlock',
					11: 'druid'
				},
				order: ['warrior','deathknight','paladin','priest','shaman','druid','rogue','mage','warlock','hunter']
			}
		}




		var CTX = 'calendar-data.php';
		var CALENDAR_DATA = {
			common: function(callback) { return '?callback=calendar.' + callback + '&r=' +encodeURIComponent(REALM) + '&n=' + encodeURIComponent(CHARACTER); },
			monthURIFunc: function(callback, year, month, type) {
				// loc currently used only to prevent cross-language caching
				var common = CALENDAR_DATA.common(callback) + '&year=' + year + '&month=' + (month+1) + '&loc=' + CALENDAR_L10N.locale;
				switch(type) {
					case 'player':
						return CTX + common + '&type=player';
					default:
						return CTX + common + '&type=' + type;
						
				}
			},
			detailURIFunc: function(callback, id) {
				return CTX + CALENDAR_DATA.common(callback) + '&e=' + id;
			},
			actionURIFunc: function(callback, id, action) {
				return CTX + CALENDAR_DATA.common(callback) + '&e=' + id + '&a=' + action;
			}
		}

		CALENDAR_DATA.iconURIFunc = function(event, ongoing, detail) {
			var size = detail ? 75 : 121;
			if(event.icon.length == 0) {
				return null;
			}
			// Icons shipped in this repository are given as a path.
			if(event.icon.indexOf('/') != -1) {
				return event.icon;
			}
			if(ongoing)
			
				return 'wow-icons/_images/calendar/' + size + '/' + event.icon.toLowerCase() + 'ongoing.png';
			if(!event.isEnd && !calendar._showEndDate(event))
				return 'wow-icons/_images/calendar/' + size + '/' + event.icon.toLowerCase() + '.png';

			return 'wow-icons/_images/calendar/' + size + '/' + event.icon.toLowerCase() + (event.isEnd ? 'end' : 'start') + '.png';
		}

		Calendar.addDropShadows = function(parent) {
			duplicateNodes(parent, 'hasshadow', 'shadow');
		}

		var calendar = new Calendar('calendar', 'calendar-detail', 'calendar-detail-simple', 'calendar-day-events',
				'calendar-day-events-select', 'calendar-title-year', 'calendar-title-month', 'calendar-filter',
				'calendar-confirmation-dialog', 'calendar-timezone', 'calendar-loading-target', 'blackout',
				CALENDAR_CONFIG.classes.ids,
				CALENDAR_CONFIG.classes.order,
				CALENDAR_CONFIG.events.types,
				CALENDAR_CONFIG.events.userTypes,
				CALENDAR_CONFIG.events.statuses,
				CALENDAR_CONFIG.events.filter.order,
				CALENDAR_CONFIG.events.filter.state,
				CALENDAR_DATA.monthURIFunc,
				CALENDAR_DATA.detailURIFunc,
				CALENDAR_DATA.actionURIFunc,
				CALENDAR_DATA.iconURIFunc,
				CALENDAR_L10N.firstDayOfWeek,
				CALENDAR_L10N.dateFunc,
				CALENDAR_L10N.time24Func,
				CALENDAR_L10N.time12Func,
				CALENDAR_L10N.timeFormat24,
				CALENDAR_STRINGS.days,
				CALENDAR_STRINGS.months,
				CALENDAR_STRINGS.eventOwner,
				CALENDAR_STRINGS.invitedBy,
				CALENDAR_STRINGS.announcementOwner,
				CALENDAR_STRINGS.createdBy,
				CALENDAR_STRINGS.attendees,
				CALENDAR_STRINGS.eventStarts,
				CALENDAR_STRINGS.eventEnds,
				CALENDAR_STRINGS.eventResets,
				CALENDAR_STRINGS.eventResetsDescription,
				CALENDAR_STRINGS.eventUnlocks,
				CALENDAR_STRINGS.eventUnlocksDescription,
				CALENDAR_STRINGS.error,
				CALENDAR_STRINGS.errorDescription,
				CALENDAR_STRINGS.classes,
				CALENDAR_STRINGS.eventTypes,
				CALENDAR_STRINGS.eventUserTypes,
				CALENDAR_STRINGS.eventStatuses,
				CHARACTER,
				false,
				Calendar.addDropShadows,

				eventOverflowString);

			CustomSelect.init([
				['calendarFilterHandle','calendarFilterOptions','active','active',true],
				['calendarTimeSetHandle','calendarTimeSetOptions','active','active',true]
			]);

			//hide blackout when they click on the filters
			$("#calendarFilterHandle").click(function(){
				calendar.hideAll();
			});

			//hide blackout when they click on the filters
			$("#calendarTimeSetHandle").click(function(){
				calendar.hideAll();
			});

JS;
    $html .= '</script>' . "\n";
    return $html;
}

/** Calendar body (calendar.xsl characterInfo). */
function ArmoryHtmlCalendarContent($lang, $tabUrl, $header) {
    $lang = ArmoryHtmlValidLang($lang);
    if(!is_array($header)) {
        return ArmoryHtmlCharErrorContent($lang, 'noCharacter');
    }
    $name = ArmoryHtmlCharVal($header, 'name');
    $realm = ArmoryHtmlCharVal($header, 'realm');
    ob_start();
?>

	<noscript><?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'calendar', 'noscript')); ?></noscript>

	
	<div style="width:895px; height: 100px; position: absolute; z-index: 0;">
	</div>
    
    <div id="calendar-loading-target">
			
			<a class="staticTip" id="calendar-feed-container" style="text-decoration:none;" href="calendar-feed.xml?cn=<?php echo ArmoryHtmlEsc($name); ?>&amp;r=<?php echo ArmoryHtmlEsc($realm); ?>" onmouseover="setTipText('<?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, array('calendar', 'feed'), 'subscribeMessage')); ?>');">
				<div class="calendar-button"><div>
					
				</div></div>
			</a>
			<div class="calendar-time-container">
            <div class="calendar-drop" id="calendarTimeSetHandle"><div><?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'calendar', 'timesettings')); ?></div></div>
            <div id="calendarTimeSetOptions" class="light-tip select-custom" style="z-index: 9999999; position: absolute;">
                <div class="calendar-time-contents">
                    <table class="calendar-tiptable">
                        <tr>
                            <td class="tl"></td><td class="t"></td><td class="tr"></td>
                        </tr>
                        <tr>
                            <td class="l"><q></q></td>
                            <td class="bg">
                                <div id="calendar-timezone" class="calendar-timezone">
                                    <div><?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, array('calendar', 'time'), 'realm')); ?> <span class="game"></span></div>
                                    <div><?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, array('calendar', 'time'), 'local')); ?> <span class="local"></span></div>
                                    <ul style="padding: 0; margin: 10px 0 0 0;position:relative;z-index:5">
                                        <li onclick="calendar.toggleTimeFormat()"><?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, array('calendar', 'time'), 'hour24')); ?></li>
                                        <li onclick="calendar.toggleUseLocalTime()"><?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, array('calendar', 'time'), 'useLocal')); ?></li>
                                    </ul>
                                </div>
                           </td><td class="r"><q></q></td>
                        </tr>
                        <tr>
                            <td class="bl"></td><td class="b"></td><td class="br"></td>
                        </tr>
                    </table>
                </div>
            </div>
			</div>
			<div class="calendar-filter-container">
            <div class="calendar-drop" id="calendarFilterHandle"><div><?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'calendar', 'filters')); ?></div></div>
            <div id="calendarFilterOptions" class="light-tip select-custom" style="z-index:12345;">
                <div class="calendar-filter-contents">
                    <table class="calendar-tiptable">
                        <tr>
                            <td class="tl"></td><td class="t"></td><td class="tr"></td>
                        </tr>
                        <tr>
                            <td class="l"><q></q></td><td class="bg">
                            <div class="calendar-inner-filters">
                                <ul id="calendar-filter" style="padding: 0; margin: 10px 0 0 0;position:relative;z-index:5">
                                    <li></li>
                                </ul>
                            </div>
                        </td><td class="r"><q></q></td>
                        </tr>
                        <tr>
                            <td class="bl"></td><td class="b"></td><td class="br"></td>
                        </tr>
                    </table>
                </div>
            </div>
			</div>
			
			
		
		<div class="loading-msg" style="float:right;">
			<img src="images/hourglass.gif" class="hourglass" alt="<?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'calendar', 'loading')); ?>" style="display:none;"/>
		</div>
        
		<a class="calendar-prev-month" href="javascript:void(0);" onclick="calendar.changeMonth(-1, true);"></a>
		<a class="calendar-next-month" href="javascript:void(0);" onclick="calendar.changeMonth(1, true);"></a>
		<span class="calendar-titleholder">
			<span id="calendar-title-month" class="calendar-monthtitle"></span>
			<span id="calendar-title-year" class="calendar-yeartitle"></span>
		</span>
		
    </div>
	
    
	<div class="calendar-holder" >
		<div class="calendar-container">
			<div id="calendar" class="calendar" style="display:none">
				<div id="blackout" style="display:none"></div>
				<div id="calendar-day-events" class="calendar-day-events" style="display:none">
					<div class="tooltip">
						<table class="calendar-tiptable">
							<tr>
								<td class="tl"></td><td class="t"></td><td class="tr"></td>
							</tr>
							<tr>
								<td class="l"><q></q></td><td class="bg">
									<div class="date"></div>
									<ol class="events">
									<li></li>
									</ol>
								</td><td class="r"><q></q></td>
							</tr>
							<tr>
								<td class="bl"></td><td class="b"></td><td class="br"></td>
							</tr>
						</table>
					</div>
				</div>
				<div>
					<div id="calendar-detail" class="calendar-detail" style="display:none">
						<div class="reldiv">
							<div class="calendar-detail-bg"></div>
							<div class="calendar-detail-head">
								<a class="calendar-report" href="javascript:void(0)" onclick="calendar.eventAction('spam')">title="<?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'calendar', 'spam')); ?>" </a>
								<div class="close">
									<table>
										<tr>
											<td>
												<a class="bluebutton" href="javascript:void(0)" onclick="calendar.hideDetail()"><div class="bluebutton-a"></div><div class="bluebutton-x"></div><div class="bluebutton-c"></div></a>
											</td>
										</tr>
									</table>
								</div>
								<div class="title-container">
									<span class="title event"><?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'calendar', 'viewEvent')); ?></span>
									<span class="title announcement"><?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'calendar', 'viewAnnouncement')); ?></span>
								</div>
							</div>
							<div class="loading-msg">
								<?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'calendar', 'loading')); ?>
							</div>
							<div class="detail-content-container">
								<div class="calendar-detail-contents">
									<div class="reldiv">


										<div class="header">
											<div class="icon"></div>
											<div class="header-contents">
												<div class="summary"></div>
												<div class="lockedmsg"><?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'calendar', 'locked')); ?></div>
												<div class="type"></div>
												<div class="creator"></div>
												<div class="date"></div>
												<div class="time"></div>
											</div>
											<div class="linebreak"><!-- --></div>
										</div>

										<div class="description"></div>

										<div class="actions" style="text-align: center; display: block;">
											<table class="actionButtonsHolder" style="margin: 10px auto 0;">
											  <tr id="actionRow1">
												<td align="center">
												<div class="button-1">
													<a class="actionButton" href="javascript:void(0)" onclick="calendar.eventAction('accept')">
														<?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'calendar', 'accept')); ?>
													</a>
												</div>
												</td>
												<td align="center">
												<div class="button-2">
													<a class="actionButton" href="javascript:void(0)" onclick="calendar.eventAction('decline')">
														<?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'calendar', 'decline')); ?>
													</a>
												</div>
												</td>
											   </tr>
											   <tr id="actionRow2">
												<td align="center" style="padding-top: 5px;">
												<div class="button-3">
													<a class="actionButton" href="javascript:void(0)" onclick="calendar.eventAction('tentative')">
														<?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'calendar', 'tentative')); ?>
													</a>
												</div>
												</td>
												<td align="center" style="padding-top: 5px;">
												<div class="button-4">
													<a class="actionButton" href="javascript:void(0)" onclick="calendar.eventAction('remove')">
														<?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'calendar', 'remove')); ?>
													</a>
												</div>												
												</td>
											   </tr>
											   <tr id="actionRow3">
											    <td>
												<div class="button-5">
													<a class="actionButton" href="javascript:void(0)" onclick="calendar.eventAction('signup')">
														<?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'calendar', 'signup')); ?>
													</a>
												</div>												
												</td>
												<td>
													<div class="button-6">
														<a class="actionButton" href="javascript:void(0)" onclick="calendar.eventAction('unsignup')">
															<?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'calendar', 'remove')); ?>
														</a>
													</div>
												</td>
											   </tr>
											  </table>
											<div style="clear: both; height: 1px; width: 100px"></div>
										</div>		
										
										<div class="noactions" style="display: block;">
											<div class="noactionsmsg"><?php echo ArmoryHtmlInnerHtml(ArmoryHtmlStrNode($lang, 'calendar', 'creator')); ?></div>
										</div>

										<div class="participant-container">
											<table>
												<thead>
													<tr>
														<th style="text-align: left;"><?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'calendar', 'player')); ?></th>
														<th style="text-align: left;"><?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'calendar', 'class')); ?></th>
														<th style="text-align: right;"><?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'calendar', 'status')); ?></th>
													</tr>
												</thead>
												<tbody class="participants">
													<tr><td></td></tr>
												</tbody>
											</table>
										</div>
										<div class="class-icon-container">
											<div class="class-icons">
												<div class="total"></div>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
					<div id="calendar-detail-simple" class="calendar-detail-simple" style="display:none">
						<div class="reldiv">
							<div class="calendar-detail-simple-bg"></div>
							<div class="calendar-detail-simple-head">
								<div class="close">
									<table><tr><td><a class="bluebutton" href="javascript:void(0)" onclick="calendar.hideDetail()"><div class="bluebutton-a"></div><div class="bluebutton-x"></div><div class="bluebutton-c"></div></a></td></tr></table>
								</div>
								<div class="title-container">
									<span class="title"></span>
								</div>
							</div>
							<div class="calendar-detail-simple-contents">
								<span class="description"></span>
								<?php if(ArmoryHtmlStrNode($lang, 'calendar', 'moreinfo')): ?>
									<div class="more-info" style="display:none">
										<?php echo ArmoryHtmlInnerHtml(ArmoryHtmlStrNode($lang, 'calendar', 'moreinfo')); ?>
									</div>
								<?php endif; ?>
							</div>
						</div>
					</div>
					<div id="calendar-confirmation-dialog" class="calendar-confirmation-dialog" style="display:none">
						<div class="reldiv">
							<div class="calendar-detail-mini-bg"></div>
							<div class="calendar-detail-simple-head">
								<div class="close">
									<table><tr><td><a class="bluebutton" href="javascript:void(0)" onclick="calendar.hideConfirmation()"><div class="bluebutton-a"></div><div class="bluebutton-x"></div><div class="bluebutton-c"></div></a></td></tr></table>
								</div>
								<div class="title-container">
									<span class="title"><?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'calendar', 'spam')); ?></span>
								</div>
							</div>
							<div class="calendar-confirmation-contents">
							<br />
								<?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'calendar', 'complaint')); ?>
							<br />
								<div>
									<a class="actionButton" href="javascript:void(0)" onclick="calendar.hideConfirmation()">
										<?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'calendar', 'close')); ?>
									</a>
								</div>
							</div>
						</div>
					</div>
					<div id="calendar-day-events-select" class="calendar-day-events-select" style="display:none;">
						<div class="reldiv">
							<div class="calendar-day-events-select-bg"></div>
							<div class="calendar-day-events-select-head">
								<div class="close">
									<a class="bluebutton" href="javascript:void(0)" onclick="calendar.hideDayEventsSelect()"><div class="bluebutton-a"></div><div class="bluebutton-x"></div><div class="bluebutton-c"></div></a>
								</div>
								<div class="title-container">
									<span class="title"><?php echo ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'calendar', 'eventList')); ?></span>
								</div>
							</div>
							<div class="calendar-day-events-data">
								<div class="calendar-day-events-contents">
									<ol class="events" style="padding: 0; margin: 0">
										<li></li>
									</ol>
								</div>
							</div>
						</div>
					</div>
				</div>
				<table class="month" style="border-spacing: 0;" cellpadding="0" cellspacing="0">
					<thead style="margin: 0; padding: 0;">
						<tr><th></th></tr>
					</thead>
					<tbody>
						<tr>
							<td>
								<div class="reldiv">
									<div class="day-background"></div>
									<div class="calendar-box-gradient"></div>
									<div class="day-hasinvite"></div>
									<div class="day-deco-event"></div>
									<?php /* Explicit closing tag: served as text/html, a self-closing div stays open and swallows day-date/day-content into this display:none box. */ ?>
								<div class="calendar-box-today"></div>
									<div class="calendar-box-hover"></div>
									<div class="calendar-box-selected"></div>
									<div class="day-date hasshadow"></div>
									<div class="calendar-box-othermonth"></div>
									<div class="day-content"></div>
								</div>
							</td>
						</tr>
					</tbody>
				</table>
			</div>
		</div>
	</div>


<?php
    $markup = ob_get_clean();
    return ArmoryHtmlCharContentOpen($lang, 'calendar', $tabUrl,
            $header)
        . ArmoryHtmlCharHeader($lang, $header)
        . $markup
        . ArmoryHtmlCalendarScript($lang, $name, $realm)
        . ArmoryHtmlCharContentClose();
}

/** Full calendar page as HTML, same URL/visual as the XSLT one. */
function ArmoryHtmlCalendarPage($lang, $tabUrl, $header) {
    $headContent = '<script type="text/javascript" '
        . 'src="calendar/js/calendar.js"></script>' . "\n"
        . '<link rel="stylesheet" type="text/css" '
        . 'href="calendar/css/master.css" />' . "\n"
        . '<script type="text/javascript">' . "\n"
        . 'if(Browser.ie6)' . "\n"
        . "addStylesheet('calendar/css/ie6.css');" . "\n"
        . 'else if(Browser.ie7)' . "\n"
        . "addStylesheet('calendar/css/ie7.css');" . "\n"
        . 'else if(Browser.opera)' . "\n"
        . "addStylesheet('calendar/css/opera.css');" . "\n"
        . '</script>' . "\n";
    return ArmoryHtmlCharPage($lang, 'calendar',
        'character-calendar.xml',
        is_array($header) ? $header : array(),
        ArmoryHtmlCalendarContent($lang, $tabUrl, $header),
        'ri-armory.xml', $headContent);
}

/** Send the calendar page as HTML and stop. */
function ArmoryHtmlShowCalendarPage($tabUrl, $header,
        $cacheId = null, $cacheData = null) {
    ArmoryHtmlCharShow(
        ArmoryHtmlCalendarPage(Armory::GetLocale(), $tabUrl, $header),
        $cacheId, $cacheData);
}
