<?php

declare(strict_types=1);

namespace Drupal\visitors;

/**
 * Reads optional Klaro consent for Visitors tracking.
 */
interface VisitorsKlaroInterface {

  /**
   * Block the tracker until the visitor consents.
   */
  public const MODE_BLOCK = 'block';

  /**
   * Track without cookies until the visitor consents to cookies.
   */
  public const MODE_COOKIES = 'cookies';

  /**
   * Whether the Klaro module is installed.
   *
   * @return bool
   *   TRUE when Klaro can store a service.
   */
  public function isInstalled(): bool;

  /**
   * The active Visitors consent mode.
   *
   * Full blocking wins when both Klaro services are enabled.
   *
   * @return string|null
   *   self::MODE_BLOCK, self::MODE_COOKIES, or NULL when consent is off.
   */
  public function mode(): ?string;

  /**
   * Cache tags for the Visitors Klaro services.
   *
   * @return string[]
   *   Config cache tags, or an empty list when Klaro is not installed.
   */
  public function cacheTags(): array;

}
