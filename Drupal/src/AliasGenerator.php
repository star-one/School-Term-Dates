<?php

declare(strict_types=1);

namespace Drupal\school_term_dates;

use Drupal\Component\Transliteration\TransliterationInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Path\PathValidatorInterface;
use Drupal\node\NodeInterface;

/**
 * Builds a URL alias for a School Term Dates page from its title.
 */
class AliasGenerator {

  /**
   * Constructs the generator.
   */
  public function __construct(
    protected TransliterationInterface $transliteration,
    protected EntityTypeManagerInterface $entityTypeManager,
    protected PathValidatorInterface $pathValidator,
  ) {}

  /**
   * Turns text into a URL-safe slug: lower case letters, numbers and hyphens.
   */
  public static function slugify(string $text): string {
    $slug = strtolower($text);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    return trim((string) $slug, '-');
  }

  /**
   * Returns a unique alias such as /primary-schools-2026-27, or NULL.
   *
   * @return string|null
   *   NULL when the page has no title yet.
   */
  public function aliasFor(NodeInterface $node): ?string {
    $title = trim((string) $node->label());
    if ($title === '') {
      return NULL;
    }
    $langcode = $node->language()->getId();
    $slug = static::slugify($this->transliteration->transliterate($title, $langcode, ''));
    if ($slug === '') {
      $slug = 'school-term-dates';
    }
    $base = '/' . substr($slug, 0, 200);

    $n = 0;
    do {
      $alias = $n === 0 ? $base : $base . '-' . $n;
      $n++;
    } while ($this->isTaken($alias, $langcode, $node));
    return $alias;
  }

  /**
   * Whether the alias is already used by another page or an existing route.
   */
  protected function isTaken(string $alias, string $langcode, NodeInterface $node): bool {
    $query = $this->entityTypeManager->getStorage('path_alias')->getQuery()
      ->accessCheck(FALSE)
      ->condition('alias', $alias)
      ->condition('langcode', $langcode);
    if (!$node->isNew()) {
      $query->condition('path', '/node/' . $node->id(), '<>');
    }
    if ($query->range(0, 1)->execute()) {
      return TRUE;
    }
    // Do not hide a real page such as /admin behind an alias.
    return $this->pathValidator->getUrlIfValidWithoutAccessCheck($alias) !== FALSE;
  }

}
