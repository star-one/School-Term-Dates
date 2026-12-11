<?php

declare(strict_types=1);

namespace Drupal\school_term_dates;

/**
 * One validated school year, built from stored field values.
 *
 * Invalid years are never built (fromValues() returns NULL), so display code
 * can trust every date it reads.
 */
final class SchoolYear {

  /**
   * @param \DateTimeImmutable $start
   *   First day of the first term.
   * @param \DateTimeImmutable $end
   *   Last day of the last term.
   * @param array $terms
   *   Keyed by term key: label, as (A start), ae (A end), bs (B start) and be
   *   (B end), each a \DateTimeImmutable except the label.
   */
  private function __construct(
    private \DateTimeImmutable $start,
    private \DateTimeImmutable $end,
    private array $terms,
  ) {}

  /**
   * Builds a school year, or returns NULL if the values are not valid.
   */
  public static function fromValues(array $values): ?self {
    $terms = [];
    $previousEnd = NULL;
    foreach (TermStructure::TERMS as $key => $label) {
      $as = TermStructure::parseDate(self::stringOrNull($values[$key . '_a_start'] ?? NULL));
      $ae = TermStructure::parseDate(self::stringOrNull($values[$key . '_a_end'] ?? NULL));
      $bs = TermStructure::parseDate(self::stringOrNull($values[$key . '_b_start'] ?? NULL));
      $be = TermStructure::parseDate(self::stringOrNull($values[$key . '_b_end'] ?? NULL));
      if (!$as || !$ae || !$bs || !$be) {
        return NULL;
      }
      // A start <= A end < B start <= B end, and terms follow in order.
      if ($as > $ae || $ae >= $bs || $bs > $be) {
        return NULL;
      }
      if ($previousEnd && $as <= $previousEnd) {
        return NULL;
      }
      $previousEnd = $be;
      $terms[$key] = ['label' => $label, 'as' => $as, 'ae' => $ae, 'bs' => $bs, 'be' => $be];
    }
    $keys = array_keys($terms);
    return new self($terms[$keys[0]]['as'], $terms[$keys[count($keys) - 1]]['be'], $terms);
  }

  private static function stringOrNull(mixed $value): ?string {
    return is_string($value) ? $value : NULL;
  }

  public function start(): \DateTimeImmutable {
    return $this->start;
  }

  public function end(): \DateTimeImmutable {
    return $this->end;
  }

  /**
   * The terms, keyed by term key.
   */
  public function terms(): array {
    return $this->terms;
  }

  /**
   * A stable identifier: the first day of the school year (Y-m-d).
   */
  public function id(): string {
    return $this->start->format('Y-m-d');
  }

  /**
   * "2026/27", or "2026" when the year starts and ends in the same year.
   */
  public function label(): string {
    $a = $this->start->format('Y');
    $b = $this->end->format('Y');
    return ($a === $b) ? $a : $a . '/' . $this->end->format('y');
  }

  /**
   * The half-term break between Term A and Term B of a term.
   *
   * @return \DateTimeImmutable[]|null
   *   The first and last day of the break, or NULL when Term A and Term B are
   *   back to back.
   */
  public function breakFor(string $termKey): ?array {
    $t = $this->terms[$termKey];
    $from = $t['ae']->modify('+1 day');
    $to = $t['bs']->modify('-1 day');
    return ($from <= $to) ? [$from, $to] : NULL;
  }

}
