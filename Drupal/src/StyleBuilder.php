<?php

declare(strict_types=1);

namespace Drupal\school_term_dates;

/**
 * Builds the CSS that applies the configured colours and custom styles.
 *
 * The colours become CSS custom properties on .term-dates, which the default
 * stylesheet uses. The custom CSS follows, so it overrides the defaults.
 */
final class StyleBuilder {

  /**
   * Maps a setting to the custom property it sets.
   */
  const COLOURS = [
    'next_background' => '--td-next-bg',
    'next_text' => '--td-next-fg',
    'autumn_colour' => '--td-autumn',
    'spring_colour' => '--td-spring',
    'summer_colour' => '--td-summer',
    'card_background' => '--td-card-bg',
  ];

  /**
   * Whether a value is a six-digit hex colour such as #0f7a52.
   */
  public static function isHex(mixed $value): bool {
    return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1;
  }

  /**
   * Returns the CSS for the given settings.
   */
  public static function css(array $settings): string {
    $declarations = [];
    foreach (self::COLOURS as $setting => $property) {
      $value = $settings[$setting] ?? NULL;
      if (!self::isHex($value)) {
        continue;
      }
      $declarations[] = $property . ':' . strtolower($value);
      if (in_array($setting, ['autumn_colour', 'spring_colour', 'summer_colour'], TRUE)) {
        // Text colour that stays readable on the accent colour.
        $declarations[] = $property . '-fg:' . self::contrastColour($value);
      }
    }
    $css = $declarations ? '.term-dates{' . implode(';', $declarations) . '}' : '';
    // The custom CSS is written by an administrator; "<" is never needed in
    // CSS and is removed so it cannot close the style element.
    $custom = trim(str_replace('<', '', (string) ($settings['custom_css'] ?? '')));
    return trim($css . "\n" . $custom);
  }

  /**
   * Chooses white or dark text, whichever contrasts more with a background.
   */
  public static function contrastColour(string $hex): string {
    $luminance = self::luminance($hex);
    $white = 1.05 / ($luminance + 0.05);
    $darkLuminance = self::luminance('#1d2733');
    $dark = ($luminance + 0.05) / ($darkLuminance + 0.05);
    return ($white >= $dark) ? '#ffffff' : '#1d2733';
  }

  /**
   * WCAG relative luminance of a hex colour.
   */
  private static function luminance(string $hex): float {
    $hex = ltrim($hex, '#');
    $channels = [];
    foreach ([0, 2, 4] as $offset) {
      $c = hexdec(substr($hex, $offset, 2)) / 255;
      $channels[] = ($c <= 0.03928) ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
    }
    return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
  }

}
