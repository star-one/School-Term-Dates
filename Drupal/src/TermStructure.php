<?php

declare(strict_types=1);

namespace Drupal\school_term_dates;

/**
 * Describes the dates stored for one school year, and validates them.
 *
 * A school year has three terms (Autumn, Spring, Summer). Each term has two
 * parts, Term A and Term B, each with a start and an end date. The half term
 * is the gap between Term A and Term B, so it is never stored. The school
 * year's own start and end are derived: the first day of Autumn Term A to the
 * last day of Summer Term B.
 */
final class TermStructure {

  const TERMS = [
    'autumn' => 'Autumn',
    'spring' => 'Spring',
    'summer' => 'Summer',
  ];

  const HALVES = [
    'a' => 'Term A',
    'b' => 'Term B',
  ];

  /**
   * The four date columns of one term, for example autumn_a_start.
   *
   * @return string[]
   */
  public static function columnsFor(string $term): array {
    $columns = [];
    foreach (array_keys(self::HALVES) as $half) {
      $columns[] = $term . '_' . $half . '_start';
      $columns[] = $term . '_' . $half . '_end';
    }
    return $columns;
  }

  /**
   * All date columns, in term order.
   *
   * @return string[]
   */
  public static function dateColumns(): array {
    $columns = [];
    foreach (array_keys(self::TERMS) as $term) {
      $columns = array_merge($columns, self::columnsFor($term));
    }
    return $columns;
  }

  /**
   * Parses a Y-m-d string as a UTC date, or returns NULL if it is not valid.
   */
  public static function parseDate(?string $value): ?\DateTimeImmutable {
    if ($value === NULL || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
      return NULL;
    }
    $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone('UTC'));
    if (!$date || $date->format('Y-m-d') !== $value) {
      return NULL;
    }
    return $date;
  }

  /**
   * Formats a date for display, for example 2 Sep 2026.
   */
  public static function format(\DateTimeImmutable $date): string {
    return $date->format('j M Y');
  }

  /**
   * Validates the dates entered for one school year.
   *
   * @param array $values
   *   Date strings (Y-m-d) keyed by column name.
   * @param \Drupal\school_term_dates\SchoolYear[] $otherYears
   *   The other school years on the page (not the one being edited).
   *
   * @return array
   *   Errors keyed by column name. Each is an array with a 'code' (required,
   *   invalid, a_end_before_start, b_not_after_a, b_end_before_start,
   *   not_after_previous or overlap) and, for overlap, the 'label' of the
   *   year that is overlapped. Empty when the dates are valid.
   */
  public static function validate(array $values, array $otherYears): array {
    $errors = [];
    $v = [];
    foreach (self::dateColumns() as $column) {
      $v[$column] = (string) ($values[$column] ?? '');
      if ($v[$column] === '') {
        $errors[$column] = ['code' => 'required'];
      }
      elseif (!self::parseDate($v[$column])) {
        $errors[$column] = ['code' => 'invalid'];
      }
    }

    $previousEnd = NULL;
    foreach (array_keys(self::TERMS) as $term) {
      $as = $term . '_a_start';
      $ae = $term . '_a_end';
      $bs = $term . '_b_start';
      $be = $term . '_b_end';
      if (!isset($errors[$ae]) && !isset($errors[$as]) && $v[$ae] < $v[$as]) {
        $errors[$ae] = ['code' => 'a_end_before_start'];
      }
      if (!isset($errors[$bs]) && !isset($errors[$ae]) && $v[$bs] <= $v[$ae]) {
        $errors[$bs] = ['code' => 'b_not_after_a'];
      }
      if (!isset($errors[$be]) && !isset($errors[$bs]) && $v[$be] < $v[$bs]) {
        $errors[$be] = ['code' => 'b_end_before_start'];
      }
      if ($previousEnd !== NULL && !isset($errors[$as]) && $v[$as] <= $previousEnd) {
        $errors[$as] = ['code' => 'not_after_previous'];
      }
      if (!isset($errors[$be])) {
        $previousEnd = $v[$be];
      }
    }

    // The school year runs from the first term's start to the last term's end
    // and must not overlap another school year on the page.
    $keys = array_keys(self::TERMS);
    $first = $keys[0] . '_a_start';
    $last = $keys[count($keys) - 1] . '_b_end';
    if (!isset($errors[$first]) && !isset($errors[$last])) {
      foreach ($otherYears as $other) {
        if ($v[$first] <= $other->end()->format('Y-m-d') && $v[$last] >= $other->start()->format('Y-m-d') && !isset($errors[$first])) {
          $errors[$first] = ['code' => 'overlap', 'label' => $other->label()];
        }
      }
    }
    return $errors;
  }

}
