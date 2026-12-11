<?php

declare(strict_types=1);

namespace Drupal\Tests\school_term_dates\Unit;

use Drupal\school_term_dates\SchoolYear;

/**
 * Tests the school year value object.
 *
 * @group school_term_dates
 * @coversDefaultClass \Drupal\school_term_dates\SchoolYear
 */
class SchoolYearTest extends SchoolTermDatesTestBase {

  public function testDerivedDatesAndLabel(): void {
    $year = $this->year($this->values2026());
    $this->assertSame('2026-09-02', $year->id());
    $this->assertSame('2027-07-21', $year->end()->format('Y-m-d'));
    $this->assertSame('2026/27', $year->label());
  }

  public function testSingleCalendarYearLabel(): void {
    // All dates fall within one calendar year.
    $values = [
      'autumn_a_start' => '2026-01-05', 'autumn_a_end' => '2026-02-10',
      'autumn_b_start' => '2026-02-20', 'autumn_b_end' => '2026-03-31',
      'spring_a_start' => '2026-04-14', 'spring_a_end' => '2026-05-20',
      'spring_b_start' => '2026-05-30', 'spring_b_end' => '2026-06-30',
      'summer_a_start' => '2026-07-10', 'summer_a_end' => '2026-08-20',
      'summer_b_start' => '2026-08-30', 'summer_b_end' => '2026-11-30',
    ];
    $this->assertSame('2026', $this->year($values)->label());
  }

  public function testHalfTermIsTheGapBetweenTermAAndTermB(): void {
    $year = $this->year($this->values2026());
    $break = $year->breakFor('autumn');
    $this->assertSame('2026-10-24', $break[0]->format('Y-m-d'));
    $this->assertSame('2026-11-01', $break[1]->format('Y-m-d'));
  }

  public function testBackToBackTermsHaveNoBreak(): void {
    $values = $this->values2026();
    $values['autumn_b_start'] = '2026-10-24';
    $this->assertNull($this->year($values)->breakFor('autumn'));
  }

  public function testInvalidYearsAreRejected(): void {
    $this->assertNull(SchoolYear::fromValues([]));
    $values = $this->values2026();
    $values['summer_b_end'] = '2027-05-01';
    $this->assertNull(SchoolYear::fromValues($values));
  }

}
