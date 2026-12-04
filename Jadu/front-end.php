<?php
/*
 * School Term Dates - Jadu Homepage widget (front-end)
 *
 * %YEARSJSON% is substituted by the CMS from the hidden #yearsjson field in settings.php.
 * Everything below treats that value as untrusted: it is re-parsed and re-validated here
 * (server-side) and every output is escaped.
 *
 * HOW IT WORKS
 *  - A "school year" is three terms (Autumn, Spring, Summer). Each term has two parts, Term A
 *    and Term B, with a half-term break between them. Only those dates are stored; the
 *    school year's own start/end are DERIVED: first day of Autumn Term A to last day of
 *    Summer Term B. (Any "start"/"end" keys in older saved JSON are ignored.)
 *  - Current year: the year whose derived dates contain today. Between two years (the summer
 *    holiday) the NEXT year that has data becomes the current year from the day after the
 *    previous year's last day of term. If there is no later year, the last year stays current.
 *  - Term time = today falls inside any Term A / Term B period; otherwise Holiday time.
 *  - Appearance: %SETTINGSDATA% is substituted from the hidden #settingsdata field in
 *    settings.php. It holds the infobox wording, the infobox / term card colours and any custom
 *    CSS as base64-encoded JSON, so nothing typed in settings.php can break out of the PHP string
 *    below. It is decoded and validated again here (colours must be #rrggbb, "<" is removed from
 *    the custom CSS). If it is missing or invalid, the defaults are used. The colours become CSS
 *    custom properties on .term-dates; the custom CSS follows the default styles, so it overrides them.
 *  - "Add to calendar" builds an .ics file in the browser: a one-day "term starts" event, a
 *    one-day "term ends" event, and a multi-day half-term event, all marked transparent
 *    (they do not block the user's time).
 *
 * ADAPTING THIS FOR ANOTHER JURISDICTION (different term pattern)
 *  Change settings.php and this file together: they share one JSON shape,
 *  { "id": "...", "terms": { "<termKey>": { "a": {"start","end"}, "b": {"start","end"} } } }
 *  1. Number/names of terms: edit $termKeys in termDatesClean() (and TERMS in settings.php).
 *     Four-term years (e.g. Australia, New Zealand), two semesters, three trimesters or
 *     quarters (e.g. USA) just mean a different list. The first key supplies the year start
 *     and the last key the year end (see $firstKey / $lastKey).
 *  2. Parts of a term: this assumes each term is two parts with a break between. For a term
 *     with no mid-term break, delete the "b" part (settings.php fields, the validation here,
 *     termDatesBreak(), the periods list, termDatesRenderYear() and the calendar events).
 *     For several breaks, turn "a"/"b" into an array of periods and loop over it.
 *  3. Time zone: 'Europe/London' appears in termDatesParse() and when $today is created.
 *  4. Year label: termDatesYearLabel() gives "2026/27" for years spanning two calendar
 *     years, and "2026" when the year starts and ends in the same calendar year (e.g. a
 *     January-December school year in the southern hemisphere).
 *  5. Wording and format: "Term A", "Half term", "holiday", "half term" and the date format
 *     'j M Y' (termDatesFmt()) are plain strings; localise them as needed. Calendar event
 *     titles are in termDatesCalendarData().
 *  6. Layout: .term-dates__columns uses three equal columns from 48em; change
 *     grid-template-columns if there are not three terms (e.g. repeat(4, 1fr)).
 *  7. Countdown: termDatesCountdown() counts in days up to 14 days, then rounded weeks.
 *  8. Different holiday rules (e.g. staggered regional dates, or a separate list of
 *     one-off closure days) need a new array in the JSON; add it to settings.php, validate it
 *     here, and render it - the parsing/escaping pattern in this file is the one to copy.
 */
$yearsJson = '%YEARSJSON%';
$settingsData = '%SETTINGSDATA%'; // base64 JSON from the hidden #settingsdata field
$widgetID  = 'widget_' . uniqid();

if (!function_exists('termDatesClean')) {

    function termDatesEsc($s)
    {
        return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    function termDatesParse($s)
    {
        if (!is_string($s) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) { return null; }
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $s, new DateTimeZone('Europe/London'));
        if (!$d || $d->format('Y-m-d') !== $s) { return null; }
        return $d;
    }

    function termDatesFmt($d)
    {
        return $d->format('j M Y');
    }

    /* "2026/27", or "2026" when the year starts and ends in the same calendar year. */
    function termDatesYearLabel($y)
    {
        $a = $y['start']->format('Y');
        $b = $y['end']->format('Y');
        return ($a === $b) ? $a : $a . '/' . $y['end']->format('y');
    }

    /* Parse + validate the JSON; invalid years are silently dropped. */
    function termDatesClean($json)
    {
        $data = json_decode($json, true);
        if (!is_array($data)) { return array(); }
        $termKeys = array('autumn' => 'Autumn', 'spring' => 'Spring', 'summer' => 'Summer');
        $keys = array_keys($termKeys);
        $firstKey = $keys[0];
        $lastKey  = $keys[count($keys) - 1];
        $years = array();
        foreach ($data as $i => $y) {
            if (!is_array($y)) { continue; }

            $terms = array();
            $ok = true;
            $prevEnd = null;
            foreach ($termKeys as $key => $label) {
                $t = (isset($y['terms'][$key]) && is_array($y['terms'][$key])) ? $y['terms'][$key] : null;
                if (!$t) { $ok = false; break; }
                $as = termDatesParse(isset($t['a']['start']) ? $t['a']['start'] : null);
                $ae = termDatesParse(isset($t['a']['end']) ? $t['a']['end'] : null);
                $bs = termDatesParse(isset($t['b']['start']) ? $t['b']['start'] : null);
                $be = termDatesParse(isset($t['b']['end']) ? $t['b']['end'] : null);
                if (!$as || !$ae || !$bs || !$be) { $ok = false; break; }
                // A start <= A end < B start <= B end, and terms follow one another in order
                if ($as > $ae || $ae >= $bs || $bs > $be) { $ok = false; break; }
                if ($prevEnd && $as <= $prevEnd) { $ok = false; break; }
                $prevEnd = $be;
                $terms[$key] = array('label' => $label, 'as' => $as, 'ae' => $ae, 'bs' => $bs, 'be' => $be);
            }
            if (!$ok) { continue; }

            $id = isset($y['id']) ? preg_replace('/[^A-Za-z0-9_-]/', '', (string)$y['id']) : '';
            if ($id === '') { $id = 'y' . $i; }
            // The school year's own start and end are derived from the first and last term.
            $years[] = array('id' => $id, 'start' => $terms[$firstKey]['as'], 'end' => $terms[$lastKey]['be'], 'terms' => $terms);
        }
        usort($years, function ($a, $b) {
            return strcmp($a['start']->format('Y-m-d'), $b['start']->format('Y-m-d'));
        });
        return $years;
    }

    /* "This is in 5 days' time" - days if 14 or fewer, else rounded weeks. */
    function termDatesCountdown($today, $target)
    {
        $days = (int)$today->diff($target)->days;
        if ($days <= 14) {
            $n = $days;
            $unit = ($days === 1) ? 'day' : 'days';
        } else {
            $n = (int)round($days / 7);
            $unit = ($n === 1) ? 'week' : 'weeks';
        }
        $possessive = ($n === 1) ? "\u{2019}s" : "\u{2019}"; // "1 day's time" / "3 days' time"
        return 'This is in ' . $n . ' ' . $unit . $possessive . ' time.';
    }

    /* Half-term break between Term A and Term B, or null when they are back to back. */
    function termDatesBreak($t)
    {
        $from = $t['ae']->modify('+1 day');
        $to   = $t['bs']->modify('-1 day');
        return ($from <= $to) ? array($from, $to) : null;
    }

    /* Default appearance settings; these are the values used when nothing has been saved. */
    function termDatesDefaults()
    {
        return array(
            'infobox_term_text'    => 'The next school holiday starts on',
            'infobox_holiday_text' => 'The next school half term starts on',
            'next_background'      => '#0f7a52',
            'next_text'            => '#ffffff',
            'autumn_colour'        => '#c2570c',
            'spring_colour'        => '#b7d2ff',
            'summer_colour'        => '#ffff88',
            'card_background'      => '#ffffff',
            'custom_css'           => ''
        );
    }

    /* Decode + validate the base64 JSON settings; anything missing or invalid falls back to the default. */
    function termDatesSettings($b64)
    {
        $s = termDatesDefaults();
        $raw = base64_decode((string)$b64, true);
        $data = ($raw !== false) ? json_decode($raw, true) : null;
        if (!is_array($data)) { return $s; }
        foreach (array('infobox_term_text', 'infobox_holiday_text') as $k) {
            if (isset($data[$k]) && is_string($data[$k])) {
                $v = trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $data[$k]));
                if ($v !== '') { $s[$k] = (strlen($v) > 255) ? substr($v, 0, 255) : $v; }
            }
        }
        foreach (array('next_background', 'next_text', 'autumn_colour', 'spring_colour', 'summer_colour', 'card_background') as $k) {
            if (isset($data[$k]) && is_string($data[$k]) && preg_match('/^#[0-9a-fA-F]{6}$/', $data[$k])) {
                $s[$k] = strtolower($data[$k]);
            }
        }
        if (isset($data['custom_css']) && is_string($data['custom_css'])) {
            // "<" is never needed in CSS; removing it means the CSS cannot close the style element.
            $css = trim(str_replace('<', '', $data['custom_css']));
            $s['custom_css'] = (strlen($css) > 20000) ? substr($css, 0, 20000) : $css;
        }
        return $s;
    }

    /* WCAG relative luminance of a #rrggbb colour. */
    function termDatesLuminance($hex)
    {
        $hex = ltrim($hex, '#');
        $c = array();
        foreach (array(0, 2, 4) as $o) {
            $v = hexdec(substr($hex, $o, 2)) / 255;
            $c[] = ($v <= 0.03928) ? $v / 12.92 : pow(($v + 0.055) / 1.055, 2.4);
        }
        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }

    /* White or dark text, whichever reads better on the given background. */
    function termDatesContrast($hex)
    {
        $l = termDatesLuminance($hex);
        $white = 1.05 / ($l + 0.05);
        $dark = ($l + 0.05) / (termDatesLuminance('#1d2733') + 0.05);
        return ($white >= $dark) ? '#ffffff' : '#1d2733';
    }

    /* CSS for the chosen colours (as custom properties), then the custom CSS so it overrides the defaults. */
    function termDatesStyle($s)
    {
        $map = array(
            'next_background' => '--td-next-bg', 'next_text' => '--td-next-fg',
            'autumn_colour' => '--td-autumn', 'spring_colour' => '--td-spring', 'summer_colour' => '--td-summer',
            'card_background' => '--td-card-bg'
        );
        $decl = array();
        foreach ($map as $k => $prop) {
            $decl[] = $prop . ':' . $s[$k];
            if (substr($k, -7) === '_colour') { $decl[] = $prop . '-fg:' . termDatesContrast($s[$k]); }
        }
        return '.term-dates{' . implode(';', $decl) . '}' . "\n" . $s['custom_css'];
    }

    function termDatesTime($d)
    {
        return '<time datetime="' . termDatesEsc($d->format('Y-m-d')) . '">' . termDatesEsc(termDatesFmt($d)) . '</time>';
    }

    /* One labelled row of a term card: a term/break marker plus a definition-list term and value. */
    function termDatesPeriod($type, $label, $value)
    {
        return '<div class="term-dates__period term-dates__period--' . $type . '"><dt class="term-dates__label">' . $label . '</dt>' . $value . '</div>';
    }

    function termDatesRange($from, $to)
    {
        return '<dd class="term-dates__range">' . termDatesTime($from) . ' <span class="term-dates__to">to</span> ' . termDatesTime($to) . '</dd>';
    }

    function termDatesRenderYear($y, $withCalendar, $widgetID, $headingId)
    {
        $label = termDatesYearLabel($y);
        $out  = '<h2 id="' . $headingId . '" class="term-dates__year-title">School year ' . termDatesEsc($label) . '</h2>';
        $out .= '<div class="term-dates__columns">';
        foreach ($y['terms'] as $key => $t) {
            $out .= '<div class="term-dates__column"><article class="term-dates__card term-dates__card--' . termDatesEsc($key) . '">';
            $out .= '<h3 class="term-dates__term">' . termDatesEsc($t['label']) . '</h3>';
            $out .= '<dl class="term-dates__periods">';
            $out .= termDatesPeriod('term', 'Term A', termDatesRange($t['as'], $t['ae']));
            $b = termDatesBreak($t);
            $out .= termDatesPeriod('break', 'Half term', $b ? termDatesRange($b[0], $b[1]) : '<dd class="term-dates__note">No break between Term A and Term B</dd>');
            $out .= termDatesPeriod('term', 'Term B', termDatesRange($t['bs'], $t['be']));
            $out .= '</dl></article></div>';
        }
        $out .= '</div>';
        if ($withCalendar) {
            $out .= '<p><button type="button" class="button button--primary" data-calendar-year="' . termDatesEsc($y['id']) . '">'
                  . 'Add to calendar<span class="term-dates__sr"> for school year ' . termDatesEsc($label) . '</span></button></p>';
        }
        return $out;
    }

    /* Calendar events per term: start of term (one day), end of term (one day), half term (multi-day). */
    function termDatesCalendarData($years)
    {
        $out = array();
        foreach ($years as $y) {
            $events = array();
            foreach ($y['terms'] as $t) {
                $events[] = array('title' => $t['label'] . ' term starts', 'start' => $t['as']->format('Y-m-d'), 'end' => $t['as']->format('Y-m-d'));
                $b = termDatesBreak($t);
                if ($b) {
                    $events[] = array('title' => $t['label'] . ' half term', 'start' => $b[0]->format('Y-m-d'), 'end' => $b[1]->format('Y-m-d'));
                }
                $events[] = array('title' => $t['label'] . ' term ends', 'start' => $t['be']->format('Y-m-d'), 'end' => $t['be']->format('Y-m-d'));
            }
            $out[$y['id']] = array('label' => termDatesYearLabel($y), 'events' => $events);
        }
        return $out;
    }
}

$years = termDatesClean($yearsJson);
$settings = termDatesSettings($settingsData);
$today = new DateTimeImmutable('today', new DateTimeZone('Europe/London'));

/* Classify years: current / future / past.
 * The year containing today is current. If today is between two years (the summer holiday),
 * the next year with data becomes current from the day after the previous year's last day. */
$currentIdx = null;
foreach ($years as $i => $y) {
    if ($y['start'] <= $today && $today <= $y['end']) { $currentIdx = $i; break; }
}
if ($currentIdx === null) {
    foreach ($years as $i => $y) { if ($y['start'] > $today) { $currentIdx = $i; break; } }
}
if ($currentIdx === null && count($years)) { $currentIdx = count($years) - 1; }

$current = ($currentIdx !== null) ? $years[$currentIdx] : null;
$future = array();
$past   = array();
foreach ($years as $i => $y) {
    if ($i === $currentIdx) { continue; }
    if ($i > $currentIdx) { $future[] = $y; } else { $past[] = $y; }
}
$past = array_reverse($past); // most recent first

/* Term time / Holiday time state, from every Term A and Term B period */
$periods = array();
foreach ($years as $y) {
    foreach ($y['terms'] as $t) {
        $periods[] = array($t['as'], $t['ae']);
        $periods[] = array($t['bs'], $t['be']);
    }
}
usort($periods, function ($a, $b) { return strcmp($a[0]->format('Y-m-d'), $b[0]->format('Y-m-d')); });

$state = null;      // 'term' | 'holiday' | null
$stateDate = null;
$inside = false;
foreach ($periods as $p) {
    if ($p[0] <= $today && $today <= $p[1]) { $inside = true; break; }
}
if ($inside) {
    $state = 'term';
    $holidayStart = null;
    foreach ($periods as $p) {
        if ($p[0] <= $today && $today <= $p[1]) { $holidayStart = $p[1]->modify('+1 day'); break; }
    }
    $changed = true;
    while ($changed) { // merge back-to-back periods
        $changed = false;
        foreach ($periods as $p) {
            if ($p[0] <= $holidayStart && $p[1] >= $holidayStart) { $holidayStart = $p[1]->modify('+1 day'); $changed = true; }
        }
    }
    $stateDate = $holidayStart;
} else {
    foreach ($periods as $p) {
        if ($p[0] > $today) { $state = 'holiday'; $stateDate = $p[0]; break; }
    }
}
?>
<style>
.term-dates { --td-gap: 1rem; --td-space: 1rem; --td-radius: 0.75rem; --td-fg: #1d2733; --td-muted: #5d6b7a; --td-border: #dde3ea; --td-accent: #1f5fbf; --td-card-bg: #ffffff; --td-break-bg: #f3f6f9; --td-next-bg: #0f7a52; --td-next-fg: #ffffff; --td-autumn: #c2570c; --td-autumn-fg: #ffffff; --td-spring: #b7d2ff; --td-spring-fg: #1d2733; --td-summer: #ffff88; --td-summer-fg: #1d2733; color: var(--td-fg); font-size: 1rem; line-height: 1.4; max-width: 100%; box-sizing: border-box; }
.term-dates *, .term-dates *::before, .term-dates *::after { box-sizing: border-box; }
.term-dates__section { display: flex; flex-direction: column; gap: var(--td-gap); }
.term-dates__next { color: var(--td-next-fg); background: var(--td-next-bg); padding: 2em; }
.term-dates .term-dates__next h2, .term-dates .term-dates__next p { color: inherit; }
.term-dates__columns { display: grid; grid-template-columns: 1fr; gap: var(--td-gap); }
.term-dates__column { min-width: 0; }
.term-dates__card { --td-term: var(--td-accent); --td-term-fg: #ffffff; display: flex; flex-direction: column; height: 100%; overflow: hidden; border: 1px solid var(--td-border); border-radius: var(--td-radius); background: var(--td-card-bg); box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08); }
.term-dates__card--autumn { --td-term: var(--td-autumn); --td-term-fg: var(--td-autumn-fg); }
.term-dates__card--spring { --td-term: var(--td-spring); --td-term-fg: var(--td-spring-fg); }
.term-dates__card--summer { --td-term: var(--td-summer); --td-term-fg: var(--td-summer-fg); }
.term-dates .term-dates__term { margin: 0; padding: 0.75rem 1rem; background: var(--td-term); color: var(--td-term-fg); font-size: 1.25rem; letter-spacing: 0.02em; }
.term-dates__periods { display: grid; gap: 0.75rem; margin: 0; padding: var(--td-space); }
.term-dates__period { margin: 0; padding: 0.125rem 0 0.125rem 0.75rem; border-left: 0.25rem solid var(--td-term); }
.term-dates__period--break { padding: 0.5rem 0.75rem; border-left-style: dashed; border-radius: 0 0.5rem 0.5rem 0; background: var(--td-break-bg); }
.term-dates__label { margin: 0; color: var(--td-muted); font-size: 0.8125rem; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; }
.term-dates__range { margin: 0; font-size: 1.0625rem; font-weight: 600; }
.term-dates__to { margin: 0 0.25em; color: var(--td-muted); font-style: italic; font-weight: 400; }
.term-dates__note { margin: 0; color: var(--td-muted); font-style: italic; }
.term-dates__twister { margin-bottom: var(--td-gap); }
.term-dates__twister > summary { cursor: pointer; font-weight: 600; }
.term-dates__twister[open] > summary { margin-bottom: var(--td-gap); }
.term-dates__year { margin-bottom: calc(var(--td-gap) * 1.5); }
.term-dates summary:focus-visible, .term-dates .button:focus-visible { outline: 0.1875rem solid var(--td-accent); outline-offset: 0.125rem; }
.term-dates__sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
@media (min-width: 48em) { .term-dates__columns { grid-template-columns: 1fr 1fr 1fr; } }
<?=termDatesStyle($settings);?>
</style>

<div class="term-dates" id="<?=$widgetID;?>" data-state="<?=termDatesEsc($state === 'term' ? 'Term time' : ($state === 'holiday' ? 'Holiday time' : ''));?>">
<?php if ($state === 'term') { ?>
    <section class="term-dates__section" aria-labelledby="<?=$widgetID;?>-next">
        <div class="term-dates__next" data-state-show="Term time">
            <h2 id="<?=$widgetID;?>-next"><?=termDatesEsc($settings['infobox_term_text']);?> <?=termDatesEsc(termDatesFmt($stateDate));?></h2>
            <p><?=termDatesEsc(termDatesCountdown($today, $stateDate));?></p>
        </div>
    </section>
<?php } elseif ($state === 'holiday') { ?>
    <section class="term-dates__section" aria-labelledby="<?=$widgetID;?>-next">
        <div class="term-dates__next" data-state-show="Holiday time">
            <h2 id="<?=$widgetID;?>-next"><?=termDatesEsc($settings['infobox_holiday_text']);?> <?=termDatesEsc(termDatesFmt($stateDate));?></h2>
            <p><?=termDatesEsc(termDatesCountdown($today, $stateDate));?></p>
        </div>
    </section>
<?php } ?>

<?php if ($current) { ?>
    <section class="term-dates__section term-dates__year" aria-labelledby="<?=$widgetID;?>-current">
        <?=termDatesRenderYear($current, true, $widgetID, $widgetID . '-current');?>
    </section>
<?php } else { ?>
    <p>No school term dates have been published yet.</p>
<?php } ?>

<?php if (count($future)) { ?>
    <details class="term-dates__twister">
        <summary>Future school years &rarr;</summary>
<?php foreach ($future as $n => $y) { ?>
        <section class="term-dates__year" aria-labelledby="<?=$widgetID;?>-future-<?=$n;?>">
            <?=termDatesRenderYear($y, true, $widgetID, $widgetID . '-future-' . $n);?>
        </section>
<?php } ?>
    </details>
<?php } ?>

<?php if (count($past)) { ?>
    <details class="term-dates__twister">
        <summary>Past school years &rarr;</summary>
<?php foreach ($past as $n => $y) { ?>
        <section class="term-dates__year" aria-labelledby="<?=$widgetID;?>-past-<?=$n;?>">
            <?=termDatesRenderYear($y, false, $widgetID, $widgetID . '-past-' . $n);?>
        </section>
<?php } ?>
    </details>
<?php } ?>

    <script type="application/json" id="<?=$widgetID;?>-data"><?=json_encode(termDatesCalendarData($years), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);?></script>
</div>

<script>
(function () {
    var root = document.getElementById('<?=$widgetID;?>');
    if (!root) { return; }
    var data = {};
    try { data = JSON.parse(document.getElementById('<?=$widgetID;?>-data').textContent); } catch (e) { data = {}; }

    function compact(iso) { return iso.replace(/-/g, ''); }
    // All-day events end on the day AFTER their last day (DTEND is exclusive), so a one-day
    // event has DTEND = start + 1 day.
    function nextDay(iso) {
        var p = iso.split('-');
        return new Date(Date.UTC(+p[0], +p[1] - 1, +p[2] + 1)).toISOString().slice(0, 10);
    }
    function esc(s) { return String(s).replace(/\\/g, '\\\\').replace(/;/g, '\\;').replace(/,/g, '\\,').replace(/\r?\n/g, '\\n'); }

    function buildICS(year, id) {
        var stamp = new Date().toISOString().replace(/[-:]/g, '').replace(/\.\d{3}/, '');
        var lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//School Term Dates//Jadu widget//EN', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH'];
        year.events.forEach(function (ev, i) {
            lines.push('BEGIN:VEVENT',
                'UID:' + id + '-' + i + '@' + location.hostname,
                'DTSTAMP:' + stamp,
                'DTSTART;VALUE=DATE:' + compact(ev.start),
                'DTEND;VALUE=DATE:' + compact(nextDay(ev.end)),
                'SUMMARY:' + esc(ev.title + ' (' + year.label + ')'),
                'TRANSP:TRANSPARENT',
                'END:VEVENT');
        });
        lines.push('END:VCALENDAR');
        return lines.join('\r\n') + '\r\n';
    }

    root.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('[data-calendar-year]') : null;
        if (!btn) { return; }
        var id = btn.getAttribute('data-calendar-year');
        var year = data[id];
        if (!year) { return; }
        var blob = new Blob([buildICS(year, id)], { type: 'text/calendar;charset=utf-8' });
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = 'school-term-dates-' + year.label.replace('/', '-') + '.ics';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    });
})();
</script>
