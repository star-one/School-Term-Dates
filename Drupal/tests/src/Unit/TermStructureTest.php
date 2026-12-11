<?php

declare(strict_types=1);

namespace Drupal\Tests\school_term_dates\Unit;

use Drupal\school_term_dates\TermStructure;

/**
 * Tests validation of the dates entered for a school year.
 *
 * @group school_term_dates
 * @coversDefaultClass \Drupal\school_term_dates\TermStructure
 */
class TermStructureTest extends SchoolTermDatesTestBase {

  public function testColumns(): void {
    $this->assertCount(12, TermStructure::dateColumns());
    $this->assertSame(['spring_a_start', 'spring_a_end', 'spring_b_start', 'spring_b_end'], TermStructure::columnsFor('spring'));
  }

  public function testValidYearHasNoErrors(): void {
    $this->assertSame([], TermStructure::validate($this->values2026(), []));
  }

  public function testEverythingRequired(): void {
    $errors = TermStructure::validate([], []);
    $this->assertCount(12, $errors);
    $this->assertSame('required', $errors['autumn_a_start']['code']);
  }

  public function testInvalidDate(): void {
    $values = $this->values2026();
    $values['spring_a_end'] = '2027-02-31';
    $this->assertSame('invalid', TermStructure::validate($values, [])['spring_a_end']['code']);
  }

  public function testOrdering(): void {
    $values = $this->values2026();
    // Spring Term A ends before it starts.
    $values['spring_a_end'] = '2027-01-01';
    // Autumn Term B starts on the day Term A ends.
    $values['autumn_b_start'] = '2026-10-23';
    // Summer starts before spring has ended.
    $values['summer_a_start'] = '2027-03-26';
    $errors = TermStructure::validate($values, []);
    $this->assertSame('a_end_before_start', $errors['spring_a_end']['code']);
    $this->assertSame('b_not_after_a', $errors['autumn_b_start']['code']);
    $this->assertSame('not_after_previous', $errors['summer_a_start']['code']);
  }

  public function testOverlapWithAnotherYear(): void {
    $other = $this->year($this->values2026());
    $values = $this->values2026();
    $errors = TermStructure::validate($values, [$other]);
    $this->assertSame('overlap', $errors['autumn_a_start']['code']);
    $this->assertSame('2026/27', $errors['autumn_a_start']['label']);
    // A different year does not overlap.
    $this->assertSame([], TermStructure::validate($this->values2027(), [$other]));
  }

}
