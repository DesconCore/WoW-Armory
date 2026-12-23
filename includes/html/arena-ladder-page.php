<?php

/**
 * HTML arena ladder page.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/arena/ladder.xsl used to produce -- same tabs,
 * pager, realm/battlegroup selectors, sortable table and emblem
 * cells from the same ladder data arena-ladder.php emitted as XML,
 * inside the same interior page shell -- but without building XML
 * or running an XSLT transform.
 *
 * The realm/battlegroup selectors are filled from the configured
 * battlegroup and realm list (the same data the migrated
 * battlegroups page uses). The XSLT read them through
 * document('../battlegroups.xml'), which no longer resolves to
 * XML since battlegroups.xml became an HTML page, so the old
 * rendering showed empty selectors.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/arena-shared-page.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/**
 * Battlegroups for the selectors: the single configured
 * battlegroup with every realm, as on the battlegroups page.
 */
function ArmoryHtmlArenaLadderBattlegroups() {
    $realms = array();
    if(is_array(Armory::$realmData)) {
        foreach(Armory::$realmData as $realm) {
            $realms[] = $realm['name'];
        }
    }
    return array(array(
        'display' => Armory::$armoryconfig['defaultBGName'],
        'realms' => $realms,
        'tournament' => false,
    ));
}

/**
 * Arena ladder body (ladder.xsl). $ladder is the paged-result
 * array arena-ladder.php built (battleGroup, filterField,
 * filterValue, maxPage, page, sortDir, sortField, teamSize),
 * $teams the BuildArenaLadderList() rows (each with 'data' and
 * 'emblem') or an empty array, and $battlegroups a list of
 * array('display' => ..., 'realms' => names, 'tournament' => bool).
 */
function ArmoryHtmlArenaLadderContent($lang, $ladder, $teams, $battlegroups) {
    $lang = ArmoryHtmlValidLang($lang);
    if(!is_array($teams)) {
        $teams = array();
    }

    $defaultNormalBattlegroup = '';
    $defaultTournamentBattlegroup = '';
    foreach($battlegroups as $battlegroup) {
        if(!empty($battlegroup['tournament'])) {
            if($defaultTournamentBattlegroup === '') {
                $defaultTournamentBattlegroup = $battlegroup['display'];
            }
        }
        elseif($defaultNormalBattlegroup === '') {
            $defaultNormalBattlegroup = $battlegroup['display'];
        }
    }
    $teamSize = ArmoryHtmlArenaVal($ladder, 'teamSize');
    $battleGroup = ArmoryHtmlArenaVal($ladder, 'battleGroup');
    $arenaTournamentMode = ((string)$teamSize === '3'
        && (string)$battleGroup === (string)$defaultTournamentBattlegroup
);
    $currTab = $arenaTournamentMode
        ? 'arenaTournament' : $teamSize . 'v' . $teamSize;

    if($arenaTournamentMode) {
        $header = ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.arenaTournament');
    }
    elseif((string)$teamSize === '2' || (string)$teamSize === '3'
        || (string)$teamSize === '5') {
        $header = ArmoryHtmlStr($lang, array('arena', 'arenaLadderData'),
            'armory.arena-ladder-data.header.' . $teamSize . 'v' . $teamSize);
    }
    else {
        $header = '';
    }

    $html = '<div id="dataElement">' . "\n"
        . '<div class="parchment-top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="list">' . "\n"
        . ArmoryHtmlArenaTabs($lang, 'arenaLadder', $currTab, '')
        . '<div class="full-list">' . "\n"
        . '<div class="info-pane">' . "\n"
        . '<blockquote>' . "\n"
        . '<b class="iarenateams">' . "\n"
        . '<h4 style="width: 300px;"><a href="battlegroups.xml">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'arena', 'arena-ladders'))
        . '</a></h4>' . "\n"
        . '<h3 style="width: 300px;">' . ArmoryHtmlEsc($header)
        . '</h3>' . "\n"
        . '</b>' . "\n"
        . '</blockquote>' . "\n"
        . ArmoryHtmlArenaLadderTable($lang, $ladder, $teams, $battlegroups,
            $defaultNormalBattlegroup, $defaultTournamentBattlegroup,
            $arenaTournamentMode)
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** Ladder table, pager and selectors (ladder.xsl ladderTable). */
function ArmoryHtmlArenaLadderTable($lang, $ladder, $teams, $battlegroups,
        $defaultNormalBattlegroup, $defaultTournamentBattlegroup,
        $arenaTournamentMode) {
    $page = (int)ArmoryHtmlArenaVal($ladder, 'page');
    $maxPage = (int)ArmoryHtmlArenaVal($ladder, 'maxPage');
    $battleGroup = ArmoryHtmlArenaVal($ladder, 'battleGroup');
    $filterValue = ArmoryHtmlArenaVal($ladder, 'filterValue');
    $sortDir = ArmoryHtmlArenaVal($ladder, 'sortDir');
    $sortField = ArmoryHtmlArenaVal($ladder, 'sortField');
    $teamSize = (int)ArmoryHtmlArenaVal($ladder, 'teamSize');

    $html = '<script type="text/javascript">' . "\n"
        . ArmoryHtmlArenaLadderScript()
        . '</script>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . 'var defaultNormalBattlegroup = '
        . ArmoryHtmlArenaJsStr($defaultNormalBattlegroup) . ';' . "\n"
        . 'var defaultTournamentBattlegroup = '
        . ArmoryHtmlArenaJsStr($defaultTournamentBattlegroup) . ';' . "\n"
        . 'var arenaLadder = new ArenaLadder();' . "\n"
        . 'arenaLadder.initialize(' . "\n"
        . $page . ',' . "\n"
        . $maxPage . ',' . "\n"
        . ArmoryHtmlArenaJsStr($battleGroup) . ',' . "\n"
        . ArmoryHtmlArenaJsStr(ArmoryHtmlArenaVal($ladder, 'filterField'))
        . ',' . "\n"
        . ArmoryHtmlArenaJsStr($filterValue) . ',' . "\n"
        . ArmoryHtmlArenaJsStr($sortDir) . ',' . "\n"
        . ArmoryHtmlArenaJsStr($sortField) . ',' . "\n"
        . $teamSize . "\n"
        . ');' . "\n"
        . '$(document).ready(function(){' . "\n"
        . '$("#realmSelect").bgiframe();' . "\n"
        . '$("#battlegroupSelect").bgiframe();' . "\n"
        . '});' . "\n"
        . '</script>' . "\n";

    $paging = ArmoryHtmlPrintf(
        ArmoryHtmlStrNode($lang, 'itemsOptions', 'armory.search.paging'),
        array(1 => '<input id="pagingInput" '
                   . 'onkeyup="if(event.which == 13) arenaLadder.setPage(this.value)" '
                   . 'type="text" value="' . $page . '" />',
              2 => '<span id="totalPages">' . $maxPage . '</span>'));
    $showing = ArmoryHtmlPrintf(
        ArmoryHtmlStrNode($lang, 'itemsOptions', 'armory.search.showing'),
        array(1 => '<span id="currResults" class="bold"></span>',
              2 => '<span id="totalResults" class="bold"></span>'));
    $page2Style = ($maxPage <= 1) ? 'display: none' : '';
    $page3Style = ($maxPage <= 2) ? 'display: none' : '';

    $html .= '<div id="ladderContent">' . "\n"
        . '<div id="pager" class="pager page-body" style="text-align:right;">' . "\n"
        . '<form id="pagingForm" style="margin: 0; padding: 0; display: inline;" onsubmit="return false;">' . "\n"
        . '<div id="searchTypeHolder"></div>' . "\n"
        . '<div style="float: left; margin-left: 5px;">' . "\n"
        . $paging . "\n"
        . '</div>' . "\n"
        . '<div style="float: left; margin-left: 25px; line-height: 24px; height: 24px; display: none;">' . "\n"
        . $showing . "\n"
        . '</div>' . "\n"
        . '<div id="pageSelector" style="float: right">' . "\n"
        . '<a class="firstPg firstPg-' . ($page === 1 ? 'off' : 'on')
        . '" href="javascript:;" onclick="arenaLadder.setPage(1)"></a>' . "\n"
        . '<a class="prevPg prevPg-' . ($page === 1 ? 'off' : 'on')
        . '" href="javascript:;" onclick="arenaLadder.setPage('
        . ($page - 1) . ')"></a>' . "\n";
    // The three numbered page links, exactly as the XSLT chose
    // them (including its small-maxPage quirks).
    if(($page + 1) === $maxPage) {
        $html .= '<a id="pageSelect1" class="p" href="javascript:;" '
            . 'onclick="arenaLadder.setPage(' . ($page - 1) . ')">'
            . ($page - 1) . '</a>' . "\n"
            . '<a id="pageSelect2" style="' . $page2Style
            . '" class="sel" href="javascript:;">' . $page . '</a>' . "\n"
            . '<a id="pageSelect3" style="' . $page3Style
            . '" class="p" href="javascript:;" '
            . 'onclick="arenaLadder.setPage(' . ($page + 1) . ')">'
            . ($page + 1) . '</a>' . "\n";
    }
    elseif($page === $maxPage) {
        $html .= '<a id="pageSelect1" class="p" href="javascript:;" '
            . 'onclick="arenaLadder.setPage(' . ($page - 2) . ')">'
            . ($page - 2) . '</a>' . "\n"
            . '<a id="pageSelect2" style="' . $page2Style
            . '" class="p" href="javascript:;" '
            . 'onclick="arenaLadder.setPage(' . ($page - 1) . ')">'
            . ($page - 1) . '</a>' . "\n"
            . '<a id="pageSelect3" style="' . $page3Style
            . '" class="sel" href="javascript:;">' . $page . '</a>' . "\n";
    }
    else {
        $html .= '<a id="pageSelect1" class="sel" href="javascript:;">'
            . $page . '</a>' . "\n"
            . '<a id="pageSelect2" style="' . $page2Style
            . '" class="p" href="javascript:;" '
            . 'onclick="arenaLadder.setPage(' . ($page + 1) . ')">'
            . ($page + 1) . '</a>' . "\n"
            . '<a id="pageSelect3" style="' . $page3Style
            . '" class="p" href="javascript:;" '
            . 'onclick="arenaLadder.setPage(' . ($page + 2) . ')">'
            . ($page + 2) . '</a>' . "\n";
    }
    $atLastPage = ($page === $maxPage);
    $html .= '<a class="nextPg nextPg-' . ($atLastPage ? 'off' : 'on')
        . '" href="' . ($atLastPage ? 'javascript:void(0)' : 'javascript:;')
        . '" onclick="arenaLadder.setPage(' . ($page + 1) . ')"></a>' . "\n"
        . '<a class="lastPg lastPg-' . ($atLastPage ? 'off' : 'on')
        . '" href="' . ($atLastPage ? 'javascript:void(0)' : 'javascript:;')
        . '" onclick="arenaLadder.setPage(' . $maxPage . ')"></a>' . "\n"
        . '</div>' . "\n"
        . '<select id="pageSize" style="display:none;">' . "\n"
        . '<option value="10">10</option>' . "\n"
        . '<option selected="selected" value="20">20</option>' . "\n"
        . '<option value="30">30</option>' . "\n"
        . '<option value="40">40</option>' . "\n"
        . '</select>' . "\n";

    // Realm selector: realms of the current battlegroup, sorted.
    $html .= '<div style="background:url(images/icons/icon-realm.gif) 0 0 no-repeat; padding-left: 22px; float: right;  margin: 3px 20px 0 15px;">' . "\n"
        . '<select id="realmSelect" style="float: left;" onchange="arenaLadder.setFilter(\'realm\', this.value)">' . "\n"
        . '<option value="-1">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang,
            array('arena', 'arenaLadderData'),
            'armory.arena-ladder-data.all-realms'))
        . '</option>' . "\n";
    foreach($battlegroups as $battlegroup) {
        if((string)$battlegroup['display'] !== (string)$battleGroup) {
            continue;
        }
        $realms = $battlegroup['realms'];
        sort($realms, SORT_STRING);
        foreach($realms as $realm) {
            $html .= '<option value="' . ArmoryHtmlEsc($realm) . '"'
                . ((string)$filterValue === (string)$realm
                    ? ' selected="selected"' : '')
                . '>' . ArmoryHtmlEsc($realm) . '</option>' . "\n";
        }
    }
    $html .= '</select>' . "\n"
        . '</div>' . "\n";

    // Battlegroup selector: tournament or normal battlegroups,
    // sorted by display name.
    $html .= '<div style="background:url(images/icons/icon-bg.gif) 0 0 no-repeat; padding-left: 22px; float: right; margin: 3px 0 0 0;">' . "\n"
        . '<select id="battlegroupSelect" style="float: left;" onchange="arenaLadder.setBattlegroup(this.value)">' . "\n";
    $selectorGroups = array();
    foreach($battlegroups as $battlegroup) {
        if(!empty($battlegroup['tournament']) === $arenaTournamentMode) {
            $selectorGroups[] = $battlegroup;
        }
    }
    usort($selectorGroups, function($a, $b) {
        return strcmp((string)$a['display'], (string)$b['display']);
    });
    foreach($selectorGroups as $battlegroup) {
        $html .= '<option value="'
            . ArmoryHtmlEsc($battlegroup['display']) . '"'
            . ((string)$battleGroup === (string)$battlegroup['display']
                ? ' selected="selected"' : '')
            . '>' . ArmoryHtmlEsc($battlegroup['display'])
            . '</option>' . "\n";
    }
    $html .= '</select>' . "\n"
        . '</div>' . "\n"
        . '</form>' . "\n"
        . '</div>' . "\n";

    $headerSortStyle = ((string)$sortDir === 'd')
        ? 'header headerSortDown' : 'header headerSortUp';
    $columns = array(
        array('field' => 'rank', 'style' => '',
              'label' => ArmoryHtmlStr($lang, 'general', 'rank'),
              'sortArrow' => '<span class="sortArw"></span>'),
        array('field' => 'name', 'style' => 'width: 100%;',
              'label' => ArmoryHtmlStr($lang, 'arena', 'team-name'),
              'sortArrow' => '<span class="sortArw"></span>'),
        array('field' => 'realm', 'style' => 'width: 250px;',
              'label' => ArmoryHtmlStr($lang, 'semicommon', 'realm'),
              'sortArrow' => '<span class="sortArw"></span>'),
        array('field' => 'faction', 'style' => '',
              'label' => ArmoryHtmlStr($lang, 'semicommon', 'faction'),
              'sortArrow' => '<span class="sortArw"> </span>'),
        array('field' => 'sgw', 'style' => '',
              'label' => ArmoryHtmlStr($lang, 'arena', 'wins'),
              'sortArrow' => '<span class="sortArw"></span>'),
        array('field' => 'sgl', 'style' => '',
              'label' => ArmoryHtmlStr($lang, 'arena', 'losses'),
              'sortArrow' => '<span class="sortArw"></span>'),
        array('field' => 'rating', 'style' => '',
              'label' => ArmoryHtmlStr($lang, 'unsorted',
                  'armory.labels.rating'),
              'sortArrow' => '<span class="sortArw"></span>'),
    );
    $html .= '<div class="data">' . "\n"
        . '<table id="ladderTable" class="data-table sortTable" cellpadding="0" cellspacing="0" style="width: 100%">' . "\n"
        . '<thead>' . "\n"
        . '<tr class="masthead">' . "\n";
    foreach($columns as $column) {
        $sorted = ((string)$sortField === $column['field']
            || ($column['field'] === 'rank' && (string)$sortField === ''));
        $html .= '<th'
            . ($column['style'] !== ''
                ? ' style="' . $column['style'] . '"' : '')
            . ($sorted ? ' class="' . $headerSortStyle . '"' : '')
            . '><a href="javascript:;" onclick="arenaLadder.toggleSort(\''
            . $column['field'] . '\')">'
            . ArmoryHtmlEsc($column['label']) . $column['sortArrow']
            . '</a></th>' . "\n";
    }
    $html .= '</tr>' . "\n"
        . '</thead>' . "\n"
        . '<tbody>' . "\n";
    foreach($teams as $team) {
        $data = isset($team['data']) ? $team['data'] : array();
        $emblem = isset($team['emblem']) ? $team['emblem'] : array();
        $factionTxt = ArmoryHtmlStr($lang, 'unsorted',
            'armory.labels.faction.' . ArmoryHtmlArenaVal($data, 'factionId'));
        $losses = (float)ArmoryHtmlArenaVal($data, 'seasonGamesPlayed')
            - (float)ArmoryHtmlArenaVal($data, 'seasonGamesWon');
        $html .= '<tr>' . "\n"
            . '<td class="rightNum" style="font-weight: bold;">'
            . ArmoryHtmlArenaEscVal($data, 'ranking') . '</td>' . "\n"
            . '<td>' . ArmoryHtmlArenaEmblem($emblem, 24)
            . '<a href="team-info.xml?'
            . ArmoryHtmlArenaEscVal($data, 'realmUrl') . '">'
            . ArmoryHtmlArenaEscVal($data, 'name') . '</a></td>' . "\n"
            . '<td style="white-space: nowrap">'
            . ArmoryHtmlArenaEscVal($data, 'realm') . '</td>' . "\n"
            . '<td class="centNum"><img class="staticTip" '
            . 'onmouseover="setTipText(\'' . ArmoryHtmlEsc($factionTxt)
            . '\');" src="images/icons/faction/icon-'
            . ArmoryHtmlArenaEscVal($data, 'factionId') . '.gif" /></td>' . "\n"
            . '<td class="rightNum" style="font-weight: bold; color: #678705;">'
            . ArmoryHtmlArenaEscVal($data, 'seasonGamesWon') . '</td>' . "\n"
            . '<td class="rightNum" style="font-weight: bold; color: #9A1401;">'
            . ArmoryHtmlEsc($losses == (int)$losses
                ? (int)$losses : $losses) . '</td>' . "\n"
            . '<td class="rightNum" style="font-weight: bold;">'
            . ArmoryHtmlArenaEscVal($data, 'rating') . '</td>' . "\n"
            . '</tr>' . "\n";
    }
    $html .= '</tbody>' . "\n"
        . '</table>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** The ArenaLadder JavaScript object from ladder.xsl, verbatim. */
function ArmoryHtmlArenaLadderScript() {
    return <<<'JS'
//<![CDATA[
		var ArenaLadder = function() {

			var
				page,
				maxPage,
				battlegroup,
				filterField,
				filterValue,
				sortDir,
				sortField,
				teamSize;

				validTeamSizes = {
					2: true,
					3: true,
					5: true
				};

			this.initialize = function(Page, MaxPage, Battlegroup, FilterField, FilterValue, SortDir, SortField, TeamSize) {

				page        = Page;
				maxPage     = MaxPage;
				battlegroup = Battlegroup;
				filterField = FilterField;
				filterValue = FilterValue;
				sortField   = SortField;
				sortDir     = SortDir;
				teamSize    = TeamSize;

				var arenaTournamentMode = (teamSize == 3 && battlegroup == defaultTournamentBattlegroup);

				// Arena Tournament Tab Selected
				if(arenaTournamentMode) {

					var cook = getcookie2('default-arena-battlegroup');
					if(cook && cook.length)
						defaultNormalBattlegroup = cook;

					for(var size in validTeamSizes) {					
						size = parseInt(size);

						var link = $('#tab_' + size + 'v' + size + ' a:first');
						link.attr('href', getUrl({ teamSize: size, battlegroup: defaultNormalBattlegroup }));
					}

				// 2v2, 3v3, or 5v5 Tab Selected
				} else {

					setcookie('default-arena-battlegroup', battlegroup);

					for(var size in validTeamSizes) {					
						size = parseInt(size);
						if(size != teamSize) {
							var link = $('#tab_' + size + 'v' + size + ' a:first');
							link.attr('href', getUrl({ teamSize: size }));
						}
					}

					var link = $('#tab_arenaTournament a:first');
					link.attr('href', getUrl({ teamSize: 3, battlegroup: defaultTournamentBattlegroup }));
				}
			};

			this.setPage = function(pageNum) {
				pageNum = parseInt(pageNum);
				if(!isNaN(pageNum) && pageNum >= 1 && pageNum <= maxPage && pageNum != page) {
					page = pageNum;
					updateUrl();
				}
			};

			this.setBattlegroup = function(battlegroupName) {
				if(battlegroupName)	{
					resetAll();
					battlegroup = battlegroupName;
					updateUrl();
				}
			};

			this.setFilter = function(field, value) {
				if(field && value) {
					resetAll();
					if(parseInt(value) != -1) {
						filterField = field;
						filterValue = value;
					}
					updateUrl();
				}
			};

			this.setSort = function(field, dir) {
				if(field && dir) {
					sortField = field;
					sortDir   = dir;
					updateUrl();
				}
			};

			this.setTeamSize = function(size) {
				if(validTeamSizes[size]) {
					teamSize = size;
					updateUrl();
				}
			};

			this.toggleSort = function(field) {
				if(field) {
					if(sortField == field && sortDir == 'a') {
						sortDir = 'd';
					} else {
						sortDir = 'a';
					}
					sortField = field;
					updateUrl();
				}
			};

			function resetAll() {
				page        = 1;
				filterField = null;
				filterValue = null;
				sortField   = null;
				sortDir     = null;
			}

			function getDataObject() {

				var data = {
					page:        page,
					maxPage:     maxPage,
					battlegroup: battlegroup,
					filterField: filterField,
					filterValue: filterValue,
					sortField:   sortField,
					sortDir:     sortDir,
					teamSize:    teamSize
				};

				return data;
			}

			function getUrl(overrides) {

				var data = getDataObject();

				if(overrides != null) {
					for(var i in overrides) {
						data[i] = overrides[i];
					}
				}

				var
					url    = 'arena-ladder.xml',
					params = [];

				if(data.page > 1)
					params.push('p=' + data.page);

				params.push('ts=' + data.teamSize);
				params.push('b=' + urlEncode(data.battlegroup));

				if(data.filterField && data.filterValue)
				{
					params.push('ff=' + data.filterField);
					params.push('fv=' + urlEncode(data.filterValue));
				}

				if(
					data.sortField &&
					data.sortDir &&
					!(data.sortField == 'rank' && data.sortDir == 'a') // Default sorting
				) {
					params.push('sf=' + data.sortField);
					params.push('sd=' + data.sortDir);
				}

				for(var i = 0, len = params.length; i < len; ++i) {
					url += (i > 0 ? '&' : '?');
					url += params[i];
				}
				
				return url;			
			}

			function updateUrl() {

				var url = getUrl();

				location.href = url;
			}
		};
	
//]]>
JS;
}

/** Full arena ladder page as HTML, same URL/visual as the XML/XSLT version. */
function ArmoryHtmlArenaLadderPage($lang, $ladder, $teams) {
    return ArmoryHtmlInteriorPage(
        $lang,
        ArmoryHtmlArenaLadderContent($lang, $ladder, $teams,
            ArmoryHtmlArenaLadderBattlegroups()),
        array('globalSearch' => 1, 'requestUrl' => 'arena-ladder.xml',
            'relatedSrc' => 'ri-arena-ladder.xml'));
}

/** Send the arena ladder page as HTML; returns the HTML sent. */
function ArmoryHtmlShowArenaLadderPage($ladder, $teams) {
    header('Content-Type: text/html; charset=UTF-8');
    $html = ArmoryHtmlArenaLadderPage(Armory::GetLocale(), $ladder, $teams);
    echo $html;
    return $html;
}
