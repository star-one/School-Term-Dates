<?php

declare(strict_types=1);

namespace Drupal\Tests\school_term_dates\Unit;

use Drupal\school_term_dates\AliasGenerator;
use PHPUnit\Framework\TestCase;

/**
 * Tests the URL alias slug.
 *
 * @group school_term_dates
 * @coversDefaultClass \Drupal\school_term_dates\AliasGenerator
 */
class AliasGeneratorTest extends TestCase {

  public function testSlugify(): void {
    $this->assertSame('primary-schools-2026-27', AliasGenerator::slugify('Primary Schools 2026/27!'));
    $this->assertSame('term-dates', AliasGenerator::slugify('  --Term   Dates--  '));
    $this->assertSame('', AliasGenerator::slugify('???'));
  }

}
