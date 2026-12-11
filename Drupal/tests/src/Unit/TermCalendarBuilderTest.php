<?php

declare(strict_types=1);

namespace Drupal\Tests\school_term_dates\Unit;

use Drupal\school_term_dates\TermCalendarBuilder;

/**
 * Tests the .ics builder.
 *
 * @group school_term_dates
 * @coversDefaultClass \Drupal\school_term_dates\TermCalendarBuilder
 */
class TermCalendarBuilderTest extends SchoolTermDatesTestBase {

  public function testEvents(): void {
    $ics = (new TermCalendarBuilder())->build($this->year($this->values2026()), '5-2026-09-02', 'example.com', 1700000000);

    $this->assertStringStartsWith("BEGIN:VCALENDAR\r\n", $ics);
    // Three terms: start, half term and end each.
    $this->assertSame(9, substr_count($ics, 'BEGIN:VEVENT'));
    $this->assertSame(9, substr_count($ics, 'TRANSP:TRANSPARENT'));
    $this->assertStringContainsString('SUMMARY:Autumn term starts (2026/27)', $ics);
    // One-day event: DTEND is the next day.
    $this->assertStringContainsString("DTSTART;VALUE=DATE:20260902\r\nDTEND;VALUE=DATE:20260903", $ics);
    // Half term 24 Oct to 1 Nov inclusive; exclusive end is 2 Nov.
    $this->assertStringContainsString("DTSTART;VALUE=DATE:20261024\r\nDTEND;VALUE=DATE:20261102", $ics);
    $this->assertStringContainsString('UID:5-2026-09-02-autumn-halfterm@example.com', $ics);
    $this->assertStringContainsString('SUMMARY:Summer term ends (2026/27)', $ics);
  }

}
