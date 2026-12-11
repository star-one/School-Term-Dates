<?php

declare(strict_types=1);

namespace Drupal\school_term_dates\Plugin\Field\FieldFormatter;

use Drupal\Component\Serialization\Json;
use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Link;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Render\Markup;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\school_term_dates\PageCache\DateDependentResponsePolicy;
use Drupal\school_term_dates\SchoolYear;
use Drupal\school_term_dates\StyleBuilder;
use Drupal\school_term_dates\TermStructure;
use Drupal\school_term_dates\TermTimeline;
use Drupal\Component\Datetime\TimeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Shows the next-event infobox, the current school year, and twisters for
 * future and past school years.
 */
#[FieldFormatter(
  id: 'school_term_dates_year_formatter',
  label: new TranslatableMarkup('School term dates'),
  field_types: ['school_term_dates_year'],
)]
class SchoolYearFormatter extends FormatterBase implements ContainerFactoryPluginInterface {

  /**
   * Constructs the formatter.
   */
  public function __construct($plugin_id, $plugin_definition, FieldDefinitionInterface $field_definition, array $settings, $label, $view_mode, array $third_party_settings, protected ConfigFactoryInterface $configFactory, protected TimeInterface $time, protected DateFormatterInterface $dateFormatter) {
    parent::__construct($plugin_id, $plugin_definition, $field_definition, $settings, $label, $view_mode, $third_party_settings);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $plugin_id,
      $plugin_definition,
      $configuration['field_definition'],
      $configuration['settings'],
      $configuration['label'],
      $configuration['view_mode'],
      $configuration['third_party_settings'],
      $container->get('config.factory'),
      $container->get('datetime.time'),
      $container->get('date.formatter'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $entity = $items->getEntity();
    $settings = $this->configFactory->get('school_term_dates.settings');
    $date_config = $this->configFactory->get('system.date');

    // "Today" is the date in the site's time zone, held as midnight UTC so it
    // compares with the stored dates.
    $tz = new \DateTimeZone($date_config->get('timezone.default') ?: 'UTC');
    $request_time = $this->time->getRequestTime();
    $local = (new \DateTimeImmutable('@' . $request_time))->setTimezone($tz);
    $today = new \DateTimeImmutable($local->format('Y-m-d'), new \DateTimeZone('UTC'));

    $years = [];
    foreach ($items as $item) {
      if ($year = SchoolYear::fromValues($item->getValue())) {
        $years[] = $year;
      }
    }
    $timeline = TermTimeline::classify($years, $today);

    $widget_id = Html::getUniqueId('term-dates-' . ($entity->id() ?: 'preview'));
    $next = NULL;
    if ($timeline['state'] !== NULL) {
      $next = [
        'label' => (string) ($timeline['state'] === 'term' ? $settings->get('infobox_term_text') : $settings->get('infobox_holiday_text')),
        'iso' => $timeline['stateDate']->format('Y-m-d'),
        'text' => $this->day($timeline['stateDate']),
        'countdown' => $this->countdownText($today, $timeline['stateDate']),
        'id' => $widget_id . '-next',
      ];
    }

    $build = [
      '#theme' => 'school_term_dates',
      '#widget_id' => $widget_id,
      '#next' => $next,
      '#current' => $timeline['current'] ? $this->yearBuild($timeline['current'], TRUE, $widget_id . '-current', $entity) : NULL,
      '#future' => [],
      '#past' => [],
      '#custom_css' => ($css = StyleBuilder::css($settings->get())) !== '' ? Markup::create($css) : NULL,
      '#attached' => ['library' => ['school_term_dates/display']],
      // The output depends on today's date, so it expires at midnight in the
      // site's time zone. The tag keeps the page out of the Internal Page
      // Cache, which ignores max-age (see DateDependentResponsePolicy).
      '#cache' => [
        'max-age' => max(1, $local->modify('tomorrow')->getTimestamp() - $request_time),
        'tags' => Cache::mergeTags($entity->getCacheTags(), $settings->getCacheTags(), $date_config->getCacheTags(), [DateDependentResponsePolicy::CACHE_TAG]),
      ],
    ];
    foreach ($timeline['future'] as $n => $year) {
      $build['#future'][] = $this->yearBuild($year, TRUE, $widget_id . '-future-' . $n, $entity);
    }
    foreach ($timeline['past'] as $n => $year) {
      $build['#past'][] = $this->yearBuild($year, FALSE, $widget_id . '-past-' . $n, $entity);
    }

    return [0 => $build];
  }

  /**
   * Builds the render array for one school year.
   */
  protected function yearBuild(SchoolYear $year, bool $withCalendar, string $headingId, $entity): array {
    $terms = [];
    foreach ($year->terms() as $key => $t) {
      $break = $year->breakFor($key);
      $terms[] = [
        'key' => $key,
        'label' => $t['label'],
        'periods' => [
          ['type' => 'term', 'label' => $this->t('Term A'), 'from' => $this->dateParts($t['as']), 'to' => $this->dateParts($t['ae'])],
          $break
            ? ['type' => 'break', 'label' => $this->t('Half term'), 'from' => $this->dateParts($break[0]), 'to' => $this->dateParts($break[1])]
            : ['type' => 'break', 'label' => $this->t('Half term'), 'note' => $this->t('No break between Term A and Term B')],
          ['type' => 'term', 'label' => $this->t('Term B'), 'from' => $this->dateParts($t['bs']), 'to' => $this->dateParts($t['be'])],
        ],
      ];
    }

    $calendar = NULL;
    if ($withCalendar && $entity->id()) {
      $text = Markup::create(Html::escape((string) $this->t('Add to calendar')) . '<span class="visually-hidden">' . Html::escape((string) $this->t(' for school year @label', ['@label' => $year->label()])) . '</span>');
      $calendar = Link::createFromRoute($text, 'school_term_dates.calendar', [
        'node' => $entity->id(),
        'year' => $year->id(),
      ], [
        'attributes' => [
          // btn btn-start is the button style; use-ajax is Drupal's own hook
          // for opening the link in a modal dialog.
          'class' => ['btn', 'btn-start', 'use-ajax'],
          'data-dialog-type' => 'modal',
          'data-dialog-options' => Json::encode(['width' => 560, 'dialogClass' => 'term-dates-modal']),
        ],
      ])->toRenderable();
    }

    return [
      '#theme' => 'school_term_dates_year',
      '#year' => [
        'label' => $year->label(),
        'heading_id' => $headingId,
        'terms' => $terms,
      ],
      '#calendar' => $calendar,
    ];
  }

  /**
   * A date for a <time> element: machine and human readable forms.
   */
  protected function dateParts(\DateTimeImmutable $date): array {
    return ['iso' => $date->format('Y-m-d'), 'text' => $this->day($date)];
  }

  /**
   * Formats a date, for example 2 Sep 2026.
   */
  protected function day(\DateTimeImmutable $date): string {
    return $this->dateFormatter->format($date->setTime(12, 0)->getTimestamp(), 'custom', 'j M Y', 'UTC');
  }

  /**
   * "This is in 5 days' time." - days if 14 or fewer, otherwise weeks.
   */
  protected function countdownText(\DateTimeImmutable $today, \DateTimeImmutable $target): string {
    $c = TermTimeline::countdown($today, $target);
    if ($c['unit'] === 'day') {
      return (string) $this->formatPlural($c['count'], 'This is in 1 day’s time.', 'This is in @count days’ time.');
    }
    return (string) $this->formatPlural($c['count'], 'This is in 1 week’s time.', 'This is in @count weeks’ time.');
  }

}
