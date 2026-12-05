<?php

declare(strict_types=1);

namespace Drupal\Tests\visitors\Kernel;

use Drupal\Core\Routing\RouteObjectInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\visitors\VisitorsKlaroInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\Route;

/**
 * Tests optional Klaro services and how they change tracking.
 */
#[Group('visitors')]
#[RunTestsInSeparateProcesses]
class KlaroConsentTest extends KernelTestBase {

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

    $this->installConfig(['klaro', 'visitors']);
    // The installer kernel skips optional config during installConfig().
    // Install it once Klaro's purposes exist.
    $this->container->get('config.installer')->installOptionalConfig();
    // Skip path and per-user checks. These tests only cover consent.
    $this->config('visitors.config')
      ->set('visibility.request_path_pages', '')
      ->set('visibility.user_account_mode', 0)
      ->save();
    $request = Request::create('/');
    $request->attributes->set(RouteObjectInterface::ROUTE_NAME, '<front>');
    $request->attributes->set(RouteObjectInterface::ROUTE_OBJECT, new Route('/'));
    $request->setSession(new Session(new MockArraySessionStorage()));
    $this->container->get('request_stack')->push($request);
  }

  /**
   * Both services install disabled and depend on the analytics purpose.
   */
  public function testOptionalServicesInstallDisabled(): void {
    $storage = $this->container->get('entity_type.manager')->getStorage('klaro_app');
    $block = $storage->load('visitors');
    $cookies = $storage->load('visitors_cookies');

    $this->assertNotNull($block);
    $this->assertNotNull($cookies);
    $this->assertFalse($block->status());
    $this->assertFalse($cookies->status());
    $this->assertContains('analytics', $block->get('purposes'));
    $this->assertContains('visitors/js/visitors.js', $block->get('javascripts'));
    $this->assertNotContains('visitors/js/media.js', $block->get('javascripts'));
    $this->assertStringContainsString(
      'rememberCookieConsentGiven',
      $cookies->get('on_accept')
    );
    $this->assertStringContainsString(
      'forgetCookieConsentGiven',
      $cookies->get('on_decline')
    );

    $dependencies = $block->getDependencies();
    $this->assertContains('klaro', $dependencies['module']);
    $this->assertContains('visitors', $dependencies['module']);

    $klaro = $this->container->get('visitors.klaro');
    $this->assertNull($klaro->mode());
    $this->assertContains(
      'config:klaro.klaro_app.visitors',
      $klaro->cacheTags()
    );
  }

  /**
   * Blocking consent does not tell the tracker to wait for cookies.
   */
  public function testBlockModeOmitsCookieSetting(): void {
    $app = $this->container->get('entity_type.manager')
      ->getStorage('klaro_app')
      ->load('visitors');
    $app->setStatus(TRUE)->save();

    $this->assertSame(
      VisitorsKlaroInterface::MODE_BLOCK,
      $this->container->get('visitors.klaro')->mode()
    );

    $page = [];
    $attachments = $this->container->get('visitors.page_attachments');
    $attachments->pageAttachments($page);

    $this->assertContains(
      'config:klaro.klaro_app.visitors',
      $page['#cache']['tags']
    );
    $this->assertArrayNotHasKey(
      'klaro',
      $page['#attached']['drupalSettings']['visitors'] ?? []
    );
    $this->assertContains('visitors/visitors', $page['#attached']['library']);
  }

  /**
   * Cookie consent tells the tracker to wait for cookie consent.
   */
  public function testCookieModeSetsDrupalSetting(): void {
    $app = $this->container->get('entity_type.manager')
      ->getStorage('klaro_app')
      ->load('visitors_cookies');
    $app->setStatus(TRUE)->save();

    $this->assertSame(
      VisitorsKlaroInterface::MODE_COOKIES,
      $this->container->get('visitors.klaro')->mode()
    );

    $page = [];
    $attachments = $this->container->get('visitors.page_attachments');
    $attachments->pageAttachments($page);

    $this->assertSame(
      VisitorsKlaroInterface::MODE_COOKIES,
      $page['#attached']['drupalSettings']['visitors']['klaro']
    );
  }

  /**
   * Full blocking wins when both services are enabled.
   */
  public function testBlockModeWinsWhenBothEnabled(): void {
    $storage = $this->container->get('entity_type.manager')->getStorage('klaro_app');
    $storage->load('visitors')->setStatus(TRUE)->save();
    $storage->load('visitors_cookies')->setStatus(TRUE)->save();

    $this->assertSame(
      VisitorsKlaroInterface::MODE_BLOCK,
      $this->container->get('visitors.klaro')->mode()
    );
  }

}
