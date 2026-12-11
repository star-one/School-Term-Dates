<?php

declare(strict_types=1);

namespace Drupal\Tests\school_term_dates\Unit;

use Drupal\school_term_dates\StyleBuilder;
use PHPUnit\Framework\TestCase;

/**
 * Tests the CSS built from the settings.
 *
 * @group school_term_dates
 * @coversDefaultClass \Drupal\school_term_dates\StyleBuilder
 */
class StyleBuilderTest extends TestCase {

  public function testColoursBecomeCustomProperties(): void {
    $css = StyleBuilder::css(['next_background' => '#0F7A52', 'summer_colour' => '#f2b705']);
    $this->assertStringContainsString('--td-next-bg:#0f7a52', $css);
    $this->assertStringContainsString('--td-summer:#f2b705', $css);
    // Dark text on a yellow background, for readability.
    $this->assertStringContainsString('--td-summer-fg:#1d2733', $css);
  }

  public function testInvalidColoursAreIgnoredAndCustomCssFollows(): void {
    $css = StyleBuilder::css(['next_background' => 'red; } body { display:none', 'custom_css' => ".term-dates__card { border: 0; }</style><script>x</script>"]);
    $this->assertStringNotContainsString('display:none', $css);
    $this->assertStringNotContainsString('<', $css);
    $this->assertStringContainsString('.term-dates__card { border: 0; }', $css);
  }

  public function testContrastColour(): void {
    // The default Autumn, Spring and Summer colours.
    $this->assertSame('#ffffff', StyleBuilder::contrastColour('#c2570c'));
    $this->assertSame('#1d2733', StyleBuilder::contrastColour('#b7d2ff'));
    $this->assertSame('#1d2733', StyleBuilder::contrastColour('#ffff88'));
  }

}
