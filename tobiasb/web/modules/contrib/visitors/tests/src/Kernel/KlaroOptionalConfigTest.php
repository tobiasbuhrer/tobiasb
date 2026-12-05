<?php

declare(strict_types=1);

namespace Drupal\Tests\visitors\Kernel;

use Drupal\Core\Config\Entity\ConfigEntityInterface;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

require_once __DIR__ . '/../../../visitors.post_update.php';

/**
 * Tests installation of the optional Klaro services.
 */
#[Group('visitors')]
#[RunTestsInSeparateProcesses]
class KlaroOptionalConfigTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected $strictConfigSchema = FALSE;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'views',
    'charts',
    'klaro',
    'visitors',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installConfig(['klaro']);
    // Module installation may already import optional config. Remove it so
    // these tests cover the update and a later Klaro install on their own.
    $this->removeOptionalConfig();
  }

  /**
   * The post update creates both services and does not change an edit.
   */
  public function testPostUpdateCreatesDisabledServices(): void {
    $storage = $this->container->get('entity_type.manager')->getStorage('klaro_app');
    $this->assertNull($storage->load('visitors'));
    $this->assertNull($storage->load('visitors_cookies'));

    $message = visitors_post_update_install_klaro_services();

    $storage->resetCache();
    $block = $storage->load('visitors');
    $cookies = $storage->load('visitors_cookies');
    $this->assertNotNull($block);
    $this->assertNotNull($cookies);
    $this->assertFalse($block->status());
    $this->assertFalse($cookies->status());
    $this->assertContains('analytics', $block->get('purposes'));
    $this->assertContains('analytics', $cookies->get('purposes'));
    $this->assertContains('klaro', $this->moduleDependencies($block));
    $this->assertContains('visitors', $this->moduleDependencies($block));
    $this->assertSame(
      'Created Klaro services Visitors and Visitors (block cookies).',
      $message
    );

    $block->setStatus(TRUE)->save();
    $again = visitors_post_update_install_klaro_services();

    $storage->resetCache();
    $this->assertTrue($storage->load('visitors')->status());
    $this->assertFalse($storage->load('visitors_cookies')->status());
    $this->assertSame('Klaro services already exist.', $again);
    $views = $this->container->get('entity_type.manager')->getStorage('view');
    $this->assertNull($views->load('visitors'));
  }

  /**
   * Installing Klaro later creates the services. Other modules do not.
   */
  public function testModulesInstalledCreatesServices(): void {
    $storage = $this->container->get('entity_type.manager')->getStorage('klaro_app');

    visitors_modules_installed(['views'], FALSE);
    $this->assertNull($storage->load('visitors'));

    visitors_modules_installed(['klaro'], TRUE);
    $this->assertNull($storage->load('visitors'));
    $this->assertNull($storage->load('visitors_cookies'));

    visitors_modules_installed(['klaro'], FALSE);
    $storage->resetCache();
    $this->assertNotNull($storage->load('visitors'));
    $this->assertNotNull($storage->load('visitors_cookies'));
    $this->assertFalse($storage->load('visitors')->status());
    $this->assertFalse($storage->load('visitors_cookies')->status());
  }

  /**
   * The post update does nothing when Klaro is not installed.
   */
  public function testPostUpdateSkipsWhenKlaroIsNotInstalled(): void {
    $this->disableModules(['klaro']);

    $message = visitors_post_update_install_klaro_services();

    $active = $this->container->get('config.storage');
    $this->assertSame('Skipped: Klaro is not installed.', $message);
    $this->assertFalse($active->exists('klaro.klaro_app.visitors'));
    $this->assertFalse($active->exists('klaro.klaro_app.visitors_cookies'));
  }

  /**
   * Deletes optional config so the installer can create it again.
   */
  protected function removeOptionalConfig(): void {
    $views = $this->container->get('entity_type.manager')->getStorage('view');
    if ($view = $views->load('visitors')) {
      $view->delete();
    }
    $apps = $this->container->get('entity_type.manager')->getStorage('klaro_app');
    $loaded = $apps->loadMultiple(['visitors', 'visitors_cookies']);
    if ($loaded !== []) {
      $apps->delete($loaded);
    }
  }

  /**
   * Module dependencies stored on a Klaro service.
   *
   * @param \Drupal\Core\Config\Entity\ConfigEntityInterface $app
   *   The Klaro service.
   *
   * @return string[]
   *   Module names.
   */
  protected function moduleDependencies(ConfigEntityInterface $app): array {
    $dependencies = $app->getDependencies();
    return $dependencies['module']
      ?? $dependencies['enforced']['module']
      ?? [];
  }

}
