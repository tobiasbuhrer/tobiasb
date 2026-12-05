<?php

declare(strict_types=1);

namespace Drupal\visitors\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\visitors\Service\KlaroOptionalConfig;

/**
 * Implements hook_modules_installed().
 */
class ModuleHooks {

  /**
   * Constructs a ModuleHooks object.
   *
   * @param \Drupal\visitors\Service\KlaroOptionalConfig $klaroOptionalConfig
   *   Installs the optional Klaro services.
   */
  public function __construct(
    protected KlaroOptionalConfig $klaroOptionalConfig,
  ) {}

  /**
   * Implements hook_modules_installed().
   *
   * @param string[] $modules
   *   Modules that were just installed.
   * @param bool $is_syncing
   *   TRUE when configuration is being synced.
   */
  #[Hook('modules_installed')]
  public function modulesInstalled(array $modules, bool $is_syncing): void {
    if ($is_syncing || !in_array('klaro', $modules, TRUE)) {
      return;
    }
    $this->klaroOptionalConfig->install();
  }

}
