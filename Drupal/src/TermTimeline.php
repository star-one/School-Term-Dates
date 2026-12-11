<?php

declare(strict_types=1);

namespace Drupal\school_term_dates;

/**
 * Works out which school year is current and what happens next.
 *
 * Rules (the same as the Jadu widget):
 * - The current year is the one whose dates contain today. Between two years
 *   (the summer holiday) the next year that has data becomes current. If
 *   there is no later year, the last year stays current.
 * - Term time is any day inside a Term A or Term B period; any other day is
 *   holiday time.
 */
final class TermTimeline {

  /**
   * Classifies years and finds the term/holiday state.
   *
   * @param \Drupal\school_term_dates\SchoolYear[] $years
   *   Valid school years, in any order.
   * @param \DateTimeImmutable $today
   *   Midnight UTC of today's date in the site's time zone.
   *
   * @return array
   *   Keys: current (SchoolYear|null), future (SchoolYear[], soonest first),
   *   past (SchoolYear[], most recent first), state ('term', 'holiday' or
   *   NULL) and stateDate (the date the next holiday or term period starts).
   */
  public static function classify(array $years, \DateTimeImmutable $today): array {
    $years = array_values($years);
    usort($years, fn (SchoolYear $a, SchoolYear $b) => strcmp($a->id(), $b->id()));

    $currentIdx = NULL;
    foreach ($years as $i => $y) {
      if ($y->start() <= $today && $today <= $y->end()) {
        $currentIdx = $i;
        break;
      }
    }
    if ($currentIdx === NULL) {
      foreach ($years as $i => $y) {
        if ($y->start() > $today) {
          $currentIdx = $i;
          break;
        }
      }
    }
    if ($currentIdx === NULL && count($years)) {
      $currentIdx = count($years) - 1;
    }

    $current = ($currentIdx !== NULL) ? $years[$currentIdx] : NULL;
    $future = [];
    $past = [];
    foreach ($years as $i => $y) {
      if ($i === $currentIdx) {
        continue;
      }
      if ($i > $currentIdx) {
        $future[] = $y;
      }
      else {
        $past[] = $y;
      }
    }
    $past = array_reverse($past);

    // Every Term A and Term B period.
    $periods = [];
    foreach ($years as $y) {
      foreach ($y->terms() as $t) {
        $periods[] = [$t['as'], $t['ae']];
        $periods[] = [$t['bs'], $t['be']];
      }
    }
    usort($periods, fn ($a, $b) => strcmp($a[0]->format('Y-m-d'), $b[0]->format('Y-m-d')));

    $state = NULL;
    $stateDate = NULL;
    $inside = FALSE;
    foreach ($periods as $p) {
      if ($p[0] <= $today && $today <= $p[1]) {
        $inside = TRUE;
        break;
      }
    }
    if ($inside) {
      $state = 'term';
      $holidayStart = NULL;
      foreach ($periods as $p) {
        if ($p[0] <= $today && $today <= $p[1]) {
          $holidayStart = $p[1]->modify('+1 day');
          break;
        }
      }
      // Merge back-to-back periods.
      $changed = TRUE;
      while ($changed) {
        $changed = FALSE;
        foreach ($periods as $p) {
          if ($p[0] <= $holidayStart && $p[1] >= $holidayStart) {
            $holidayStart = $p[1]->modify('+1 day');
            $changed = TRUE;
          }
        }
      }
      $stateDate = $holidayStart;
    }
    else {
      foreach ($periods as $p) {
        if ($p[0] > $today) {
          $state = 'holiday';
          $stateDate = $p[0];
          break;
        }
      }
    }

    return [
      'current' => $current,
      'future' => $future,
      'past' => $past,
      'state' => $state,
      'stateDate' => $stateDate,
    ];
  }

  /**
   * Counts down to a date: days if 14 or fewer, otherwise rounded weeks.
   *
   * @return array
   *   Keys: count (int) and unit ('day' or 'week').
   */
  public static function countdown(\DateTimeImmutable $today, \DateTimeImmutable $target): array {
    $days = (int) $today->diff($target)->days;
    if ($days <= 14) {
      return ['count' => $days, 'unit' => 'day'];
    }
    return ['count' => (int) round($days / 7), 'unit' => 'week'];
  }

}
