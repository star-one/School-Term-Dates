<?php

declare(strict_types=1);

namespace Drupal\school_term_dates;

/**
 * Builds an iCalendar (.ics) file for one school year.
 *
 * Events are all-day and transparent (shown as free), so they do not block
 * anyone's diary: a one-day event for the start and for the end of each term,
 * and a multi-day event for each half-term break.
 */
class TermCalendarBuilder {

  /**
   * Builds the calendar text.
   *
   * @param \Drupal\school_term_dates\SchoolYear $year
   *   The school year.
   * @param string $uidBase
   *   A stable identifier for this page and year, so re-imports update events.
   * @param string $host
   *   The site host name, used in event UIDs.
   * @param int $now
   *   The current timestamp, used for DTSTAMP.
   */
  public function build(SchoolYear $year, string $uidBase, string $host, int $now): string {
    $lines = [
      'BEGIN:VCALENDAR',
      'VERSION:2.0',
      'PRODID:-//School Term Dates//Drupal//EN',
      'CALSCALE:GREGORIAN',
      'METHOD:PUBLISH',
      'X-WR-CALNAME:' . $this->escape('School term dates ' . $year->label()),
      'REFRESH-INTERVAL;VALUE=DURATION:P1D',
      'X-PUBLISHED-TTL:P1D',
    ];
    $stamp = gmdate('Ymd\THis\Z', $now);

    foreach ($year->terms() as $key => $t) {
      $lines = array_merge($lines, $this->event($uidBase . '-' . $key . '-start@' . $host, $stamp, $t['as'], $t['as']->modify('+1 day'), $t['label'] . ' term starts (' . $year->label() . ')'));
      $break = $year->breakFor($key);
      if ($break) {
        // DTEND is exclusive, so it is the day after the last day of the break.
        $lines = array_merge($lines, $this->event($uidBase . '-' . $key . '-halfterm@' . $host, $stamp, $break[0], $break[1]->modify('+1 day'), $t['label'] . ' half term (' . $year->label() . ')'));
      }
      $lines = array_merge($lines, $this->event($uidBase . '-' . $key . '-end@' . $host, $stamp, $t['be'], $t['be']->modify('+1 day'), $t['label'] . ' term ends (' . $year->label() . ')'));
    }

    $lines[] = 'END:VCALENDAR';
    return implode("\r\n", $lines) . "\r\n";
  }

  /**
   * Builds the lines of one all-day, transparent event.
   *
   * @return string[]
   */
  protected function event(string $uid, string $stamp, \DateTimeImmutable $start, \DateTimeImmutable $endExclusive, string $summary): array {
    return [
      'BEGIN:VEVENT',
      'UID:' . $uid,
      'DTSTAMP:' . $stamp,
      'DTSTART;VALUE=DATE:' . $start->format('Ymd'),
      'DTEND;VALUE=DATE:' . $endExclusive->format('Ymd'),
      'SUMMARY:' . $this->escape($summary),
      'TRANSP:TRANSPARENT',
      'END:VEVENT',
    ];
  }

  /**
   * Escapes text for an iCalendar value.
   */
  protected function escape(string $text): string {
    return str_replace(["\\", ";", ",", "\r\n", "\n"], ["\\\\", "\\;", "\\,", "\\n", "\\n"], $text);
  }

}
