<?php

declare(strict_types=1);

namespace Drupal\Tests\school_term_dates\Unit;

use Drupal\school_term_dates\SchoolYear;
use PHPUnit\Framework\TestCase;

/**
 * Shared sample data: school years 2026/27 and 2027/28.
 */
abstract class SchoolTermDatesTestBase extends TestCase {

  /**
   * Values for the 2026/27 school year.
   */
  protected function values2026(): array {
    return [
      'autumn_a_start' => '2026-09-02', 'autumn_a_end' => '2026-10-23',
      'autumn_b_start' => '2026-11-02', 'autumn_b_end' => '2026-12-18',
      'spring_a_start' => '2027-01-05', 'spring_a_end' => '2027-02-12',
      'spring_b_start' => '2027-02-22', 'spring_b_end' => '2027-03-26',
      'summer_a_start' => '2027-04-12', 'summer_a_end' => '2027-05-28',
      'summer_b_start' => '2027-06-07', 'summer_b_end' => '2027-07-21',
    ];
  }

  /**
   * Values for the 2027/28 school year.
   */
  protected function values2027(): array {
    return [
      'autumn_a_start' => '2027-09-01', 'autumn_a_end' => '2027-10-22',
      'autumn_b_start' => '2027-11-01', 'autumn_b_end' => '2027-12-17',
      'spring_a_start' => '2028-01-04', 'spring_a_end' => '2028-02-11',
      'spring_b_start' => '2028-02-21', 'spring_b_end' => '2028-03-24',
      'summer_a_start' => '2028-04-10', 'summer_a_end' => '2028-05-26',
      'summer_b_start' => '2028-06-05', 'summer_b_end' => '2028-07-20',
    ];
  }

  protected function year(array $values): SchoolYear {
    $year = SchoolYear::fromValues($values);
    $this->assertNotNull($year);
    return $year;
  }

  protected function utc(string $date): \DateTimeImmutable {
    return new \DateTimeImmutable($date, new \DateTimeZone('UTC'));
  }

}
