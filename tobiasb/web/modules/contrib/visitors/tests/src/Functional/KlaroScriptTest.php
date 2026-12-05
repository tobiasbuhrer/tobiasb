<?php

declare(strict_types=1);

namespace Drupal\Tests\visitors\Functional;

use Drupal\Tests\BrowserTestBase;
use Drupal\user\Entity\Role;
use Drupal\user\RoleInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that Klaro blocks the Visitors tracker script.
 */
#[Group('visitors')]
#[RunTestsInSeparateProcesses]
class KlaroScriptTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'node',
    'visitors',
    'klaro',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $role = Role::load(RoleInterface::ANONYMOUS_ID);
    $role->grantPermission('use klaro');
    $role->save();

    $app = $this->container->get('entity_type.manager')
      ->getStorage('klaro_app')
      ->load('visitors');
    $app->setStatus(TRUE)->save();
  }

  /**
   * The tracker library is not an executable script until consent.
   */
  public function testVisitorsScriptIsBlocked(): void {
    $this->drupalGet('<front>');
    $content = $this->getSession()->getPage()->getContent();

    preg_match_all('/<script\b[^>]*>/', $content, $matches);
    $blocked = FALSE;
    foreach ($matches[0] as $tag) {
      $is_tracker = str_contains($tag, 'data-name="visitors"')
        && str_contains($tag, 'visitors/js/visitors.js');
      $plain = (bool) preg_match('/(?:^|\s)type="text\/plain"/', $tag);
      $src_is_tracker = (bool) preg_match(
        '/(?:^|\s)src="[^"]*visitors\/js\/visitors\.js/',
        $tag
      );
      if ($is_tracker && $plain && !$src_is_tracker) {
        $blocked = TRUE;
      }
    }
    $this->assertTrue($blocked);
  }

}
