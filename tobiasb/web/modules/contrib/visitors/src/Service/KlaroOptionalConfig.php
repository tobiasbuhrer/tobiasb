<?php

declare(strict_types=1);

namespace Drupal\visitors\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ConfigInstallerInterface;
use Drupal\Core\Config\FileStorage;
use Drupal\Core\Config\InstallStorage;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Extension\ModuleHandlerInterface;

/**
 * Installs the optional Visitors services into Klaro.
 */
final class KlaroOptionalConfig {

  /**
   * Klaro service config names provided by Visitors.
   */
  protected const SERVICES = [
    'klaro.klaro_app.visitors',
    'klaro.klaro_app.visitors_cookies',
  ];

  /**
   * Constructs a KlaroOptionalConfig object.
   *
   * @param \Drupal\Core\Config\ConfigInstallerInterface $configInstaller
   *   The config installer.
   * @param \Drupal\Core\Extension\ModuleExtensionList $moduleExtensionList
   *   The module extension list.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory.
   */
  public function __construct(
    protected ConfigInstallerInterface $configInstaller,
    protected ModuleExtensionList $moduleExtensionList,
    protected ModuleHandlerInterface $moduleHandler,
    protected ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Creates missing Klaro services when Klaro is installed.
   *
   * Existing services are left unchanged. The Visitors view that shares the
   * optional config directory is not installed.
   *
   * @return string
   *   A message for the update report.
   */
  public function install(): string {
    if (!$this->moduleHandler->moduleExists('klaro')) {
      return 'Skipped: Klaro is not installed.';
    }
    if ($this->configFactory->get('klaro.klaro_purpose.analytics')->isNew()) {
      return 'Skipped: the Klaro analytics purpose is not installed.';
    }

    $missing = [];
    foreach (self::SERVICES as $name) {
      if ($this->configFactory->get($name)->isNew()) {
        $missing[] = $name;
      }
    }
    if ($missing === []) {
      return 'Klaro services already exist.';
    }

    $path = $this->moduleExtensionList->getPath('visitors')
      . '/' . InstallStorage::CONFIG_OPTIONAL_DIRECTORY;
    $this->configInstaller->installOptionalConfig(new FileStorage($path), [
      'module' => 'klaro',
    ]);
    // installOptionalConfig() writes storage directly. Drop cached misses.
    $this->configFactory->reset();

    $created = 0;
    foreach ($missing as $name) {
      if (!$this->configFactory->get($name)->isNew()) {
        $created++;
      }
    }
    if ($created === 0) {
      return 'Skipped: Klaro services were not created.';
    }
    return 'Created Klaro services Visitors and Visitors (block cookies).';
  }

}
