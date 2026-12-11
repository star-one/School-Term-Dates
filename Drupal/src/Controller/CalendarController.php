<?php

declare(strict_types=1);

namespace Drupal\school_term_dates\Controller;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\CacheableResponse;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;
use Drupal\school_term_dates\SchoolYear;
use Drupal\school_term_dates\TermCalendarBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Serves the "Add to calendar" modal and the .ics calendar file.
 *
 * Access to both routes is checked by the route (node view access).
 */
class CalendarController extends ControllerBase {

  /**
   * Constructs the controller.
   */
  public function __construct(protected TermCalendarBuilder $calendarBuilder) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static($container->get('school_term_dates.calendar_builder'));
  }

  /**
   * The modal: offers to add the calendar directly, or to save the file.
   */
  public function modal(NodeInterface $node, string $year): array {
    $schoolYear = $this->findYear($node, $year);
    $params = ['node' => $node->id(), 'year' => $schoolYear->id()];

    $metadata = CacheableMetadata::createFromObject($node);
    $absolute = Url::fromRoute('school_term_dates.calendar_ics', $params, ['absolute' => TRUE])->toString(TRUE);
    $download = Url::fromRoute('school_term_dates.calendar_ics', $params, ['query' => ['download' => 1]])->toString(TRUE);
    $metadata->addCacheableDependency($absolute)->addCacheableDependency($download);

    $build = [
      '#theme' => 'school_term_dates_calendar',
      '#label' => $schoolYear->label(),
      // webcal:// opens the visitor's calendar app and offers to add the events.
      '#webcal_url' => preg_replace('#^https?://#', 'webcal://', $absolute->getGeneratedUrl()),
      '#ics_url' => $absolute->getGeneratedUrl(),
      '#download_url' => $download->getGeneratedUrl(),
      '#filename' => $this->filename($schoolYear),
      '#title' => $this->t('Add school year @label to your calendar', ['@label' => $schoolYear->label()]),
      '#attached' => ['library' => ['school_term_dates/calendar']],
    ];
    $metadata->applyTo($build);
    return $build;
  }

  /**
   * The .ics file. With ?download=1 it is sent as an attachment.
   */
  public function ics(Request $request, NodeInterface $node, string $year): CacheableResponse {
    $schoolYear = $this->findYear($node, $year);
    $ics = $this->calendarBuilder->build(
      $schoolYear,
      $node->id() . '-' . $schoolYear->id(),
      $request->getHost(),
      $request->server->getInt('REQUEST_TIME', time())
    );

    $disposition = $request->query->getBoolean('download') ? 'attachment' : 'inline';
    $response = new CacheableResponse($ics, 200, [
      'Content-Type' => 'text/calendar; charset=utf-8',
      'Content-Disposition' => $disposition . '; filename="' . $this->filename($schoolYear) . '"',
    ]);
    $metadata = CacheableMetadata::createFromObject($node);
    $metadata->addCacheContexts(['url.query_args:download', 'url.site']);
    $response->addCacheableDependency($metadata);
    return $response;
  }

  /**
   * The file name, for example school-term-dates-2026-27.ics.
   */
  protected function filename(SchoolYear $year): string {
    return 'school-term-dates-' . str_replace('/', '-', $year->label()) . '.ics';
  }

  /**
   * Finds a school year on a page by its first day, or throws a 404.
   */
  protected function findYear(NodeInterface $node, string $id): SchoolYear {
    if ($node->bundle() !== 'school_term_dates' || !$node->hasField('field_school_years')) {
      throw new NotFoundHttpException();
    }
    foreach ($node->get('field_school_years') as $item) {
      $year = SchoolYear::fromValues($item->getValue());
      if ($year && $year->id() === $id) {
        return $year;
      }
    }
    throw new NotFoundHttpException();
  }

}
