<?php

declare(strict_types=1);

namespace Drupal\Tests\school_term_dates\Unit;

use Drupal\school_term_dates\TermTimeline;

/**
 * Tests current/future/past years and the next-event state.
 *
 * @group school_term_dates
 * @coversDefaultClass \Drupal\school_term_dates\TermTimeline
 */
class TermTimelineTest extends SchoolTermDatesTestBase {

  protected function years(): array {
    return [$this->year($this->values2027()), $this->year($this->values2026())];
  }

  public function testTermTimeShowsNextHoliday(): void {
    $result = TermTimeline::classify($this->years(), $this->utc('2026-10-01'));
    $this->assertSame('2026/27', $result['current']->label());
    $this->assertSame(['2027/28'], array_map(fn ($y) => $y->label(), $result['future']));
    $this->assertSame([], $result['past']);
    $this->assertSame('term', $result['state']);
    $this->assertSame('2026-10-24', $result['stateDate']->format('Y-m-d'));
  }

  public function testHalfTermShowsNextTermPeriod(): void {
    $result = TermTimeline::classify($this->years(), $this->utc('2026-10-28'));
    $this->assertSame('holiday', $result['state']);
    $this->assertSame('2026-11-02', $result['stateDate']->format('Y-m-d'));
  }

  public function testSummerHolidayMakesNextYearCurrent(): void {
    $result = TermTimeline::classify($this->years(), $this->utc('2027-08-15'));
    $this->assertSame('2027/28', $result['current']->label());
    $this->assertSame(['2026/27'], array_map(fn ($y) => $y->label(), $result['past']));
    $this->assertSame('holiday', $result['state']);
    $this->assertSame('2027-09-01', $result['stateDate']->format('Y-m-d'));
  }

  public function testAfterLastYearTheLastYearStaysCurrent(): void {
    $result = TermTimeline::classify($this->years(), $this->utc('2029-01-01'));
    $this->assertSame('2027/28', $result['current']->label());
    $this->assertNull($result['state']);
  }

  public function testNoYears(): void {
    $result = TermTimeline::classify([], $this->utc('2026-10-01'));
    $this->assertNull($result['current']);
    $this->assertNull($result['state']);
  }

  public function testCountdown(): void {
    $today = $this->utc('2026-10-01');
    $this->assertSame(['count' => 1, 'unit' => 'day'], TermTimeline::countdown($today, $this->utc('2026-10-02')));
    $this->assertSame(['count' => 14, 'unit' => 'day'], TermTimeline::countdown($today, $this->utc('2026-10-15')));
    $this->assertSame(['count' => 2, 'unit' => 'week'], TermTimeline::countdown($today, $this->utc('2026-10-16')));
    $this->assertSame(['count' => 4, 'unit' => 'week'], TermTimeline::countdown($today, $this->utc('2026-10-29')));
  }

}
