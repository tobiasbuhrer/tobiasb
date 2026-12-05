<?php

declare(strict_types=1);

namespace Drupal\visitors\Service;

use Drupal\Core\Config\Entity\ConfigEntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\visitors\VisitorsKlaroInterface;

/**
 * Reads the optional Visitors services from Klaro.
 */
final class KlaroConsent implements VisitorsKlaroInterface {

  /**
   * Constructs a KlaroConsent object.
   *
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   */
  public function __construct(
    protected ModuleHandlerInterface $moduleHandler,
    protected EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function isInstalled(): bool {
    return $this->moduleHandler->moduleExists('klaro')
      && $this->entityTypeManager->hasDefinition('klaro_app');
  }

  /**
   * {@inheritdoc}
   */
  public function mode(): ?string {
    if (!$this->isInstalled()) {
      return NULL;
    }
    if ($this->enabled('visitors')) {
      return self::MODE_BLOCK;
    }
    if ($this->enabled('visitors_cookies')) {
      return self::MODE_COOKIES;
    }
    return NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function cacheTags(): array {
    if (!$this->isInstalled()) {
      return [];
    }
    return [
      'config:klaro.klaro_app.visitors',
      'config:klaro.klaro_app.visitors_cookies',
    ];
  }

  /**
   * Whether a Klaro service is enabled.
   *
   * @param string $id
   *   The Klaro service id.
   *
   * @return bool
   *   TRUE when the service exists and is enabled.
   */
  protected function enabled(string $id): bool {
    $app = $this->entityTypeManager->getStorage('klaro_app')->load($id);
    return $app instanceof ConfigEntityInterface && $app->status();
  }

}
