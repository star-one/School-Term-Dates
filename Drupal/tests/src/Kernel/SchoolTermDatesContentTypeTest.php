<?php

declare(strict_types=1);

namespace Drupal\Tests\school_term_dates\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;

/**
 * Tests the School Term Dates content type.
 *
 * @group school_term_dates
 */
class SchoolTermDatesContentTypeTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'field', 'filter', 'text', 'link', 'path', 'path_alias', 'node', 'school_term_dates'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('path_alias');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'field', 'node', 'school_term_dates']);
  }

  /**
   * The content type exists and several pages can be created.
   */
  public function testMultiplePages(): void {
    $this->assertNotNull(NodeType::load('school_term_dates'));

    $year = [
      'autumn_a_start' => '2026-09-02', 'autumn_a_end' => '2026-10-23',
      'autumn_b_start' => '2026-11-02', 'autumn_b_end' => '2026-12-18',
      'spring_a_start' => '2027-01-05', 'spring_a_end' => '2027-02-12',
      'spring_b_start' => '2027-02-22', 'spring_b_end' => '2027-03-26',
      'summer_a_start' => '2027-04-12', 'summer_a_end' => '2027-05-28',
      'summer_b_start' => '2027-06-07', 'summer_b_end' => '2027-07-21',
    ];
    foreach (['Primary schools', 'Secondary schools'] as $title) {
      Node::create([
        'type' => 'school_term_dates',
        'title' => $title,
        'field_school_years' => [$year],
      ])->save();
    }

    $ids = \Drupal::entityQuery('node')->accessCheck(FALSE)->condition('type', 'school_term_dates')->execute();
    $this->assertCount(2, $ids);
    $node = Node::load((int) reset($ids));
    $this->assertSame('2026/27', $node->get('field_school_years')->first()->getSchoolYear()->label());
  }

  /**
   * The settings install with defaults.
   */
  public function testDefaultSettings(): void {
    $config = $this->config('school_term_dates.settings');
    $this->assertSame('#0f7a52', $config->get('next_background'));
    $this->assertSame('#ffffff', $config->get('next_text'));
    $this->assertSame('#c2570c', $config->get('autumn_colour'));
    $this->assertSame('#b7d2ff', $config->get('spring_colour'));
    $this->assertSame('#ffff88', $config->get('summer_colour'));
  }

  /**
   * Pages get a URL alias from the title, made unique when needed.
   */
  public function testAliasFromTitle(): void {
    $aliases = [];
    foreach ([1, 2] as $unused) {
      $node = Node::create(['type' => 'school_term_dates', 'title' => 'Primary Schools 2026/27']);
      $node->save();
      $loaded = \Drupal::entityTypeManager()->getStorage('path_alias')->loadByProperties(['path' => '/node/' . $node->id()]);
      $aliases[] = reset($loaded)->getAlias();
    }
    $this->assertSame(['/primary-schools-2026-27', '/primary-schools-2026-27-1'], $aliases);
  }

  /**
   * The optional content fields and related links exist.
   */
  public function testOptionalFields(): void {
    $node = Node::create([
      'type' => 'school_term_dates',
      'title' => 'Links',
      'field_content_above' => ['value' => '<p>Above</p>', 'format' => 'plain_text'],
      'field_related_links' => [
        ['uri' => 'https://example.com/a', 'title' => 'A'],
        ['uri' => 'https://example.com/b', 'title' => 'B'],
      ],
    ]);
    $node->save();
    $this->assertCount(2, Node::load($node->id())->get('field_related_links'));
    $this->assertTrue(Node::load($node->id())->get('field_content_below')->isEmpty());
  }

}
