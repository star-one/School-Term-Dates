<?php

declare(strict_types=1);

namespace Drupal\school_term_dates\PageCache;

use Drupal\Core\Cache\CacheableResponseInterface;
use Drupal\Core\PageCache\ResponsePolicyInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps pages that show "today"-dependent dates out of the Internal Page Cache.
 *
 * The countdown and the next-holiday heading change every day. Drupal's
 * Internal Page Cache ignores the max-age a page asks for and keeps the page
 * until one of its cache tags is invalidated, so without this a page could be
 * served with an out-of-date countdown for days. A denied page is still cached
 * by the Dynamic Page Cache, which does honour max-age, so it is rebuilt after
 * midnight. Denying also makes Drupal send "no-cache" headers, so browsers and
 * proxies check again instead of keeping the page.
 */
class DateDependentResponsePolicy implements ResponsePolicyInterface {

  /**
   * Cache tag added to the output of every page that shows a countdown.
   */
  const CACHE_TAG = 'school_term_dates_date_dependent';

  /**
   * {@inheritdoc}
   */
  public function check(Response $response, Request $request) {
    if ($response instanceof CacheableResponseInterface && in_array(self::CACHE_TAG, $response->getCacheableMetadata()->getCacheTags(), TRUE)) {
      return static::DENY;
    }
    return NULL;
  }

}
