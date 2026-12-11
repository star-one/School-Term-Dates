<?php

declare(strict_types=1);

namespace Drupal\Tests\school_term_dates\Unit;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\CacheableResponse;
use Drupal\Core\PageCache\ResponsePolicyInterface;
use Drupal\school_term_dates\PageCache\DateDependentResponsePolicy;
use Drupal\Tests\UnitTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tests that date-dependent pages are kept out of the Internal Page Cache.
 *
 * Needs a Drupal install to run (it uses core classes).
 *
 * @group school_term_dates
 * @coversDefaultClass \Drupal\school_term_dates\PageCache\DateDependentResponsePolicy
 */
class DateDependentResponsePolicyTest extends UnitTestCase {

  public function testTaggedResponseIsDenied(): void {
    $response = new CacheableResponse('page');
    $response->addCacheableDependency((new CacheableMetadata())->setCacheTags([DateDependentResponsePolicy::CACHE_TAG, 'node:1']));
    $this->assertSame(ResponsePolicyInterface::DENY, (new DateDependentResponsePolicy())->check($response, new Request()));
  }

  public function testOtherResponsesAreLeftAlone(): void {
    $policy = new DateDependentResponsePolicy();
    $this->assertNull($policy->check(new CacheableResponse('page'), new Request()));
    $this->assertNull($policy->check(new Response('page'), new Request()));
  }

}
