<?php

namespace Drupal\Tests\visitors\FunctionalJavascript;

use Drupal\FunctionalJavascriptTests\WebDriverTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that Track User ID controls setUserId.
 */
#[Group('visitors')]
#[RunTestsInSeparateProcesses]
class TrackUserIdTest extends WebDriverTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['node', 'visitors'];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->drupalCreateContentType(['type' => 'page']);
    $this->config('visitors.config')
      ->set('track.userid', FALSE)
      ->save();
  }

  /**
   * Track User ID off does not push setUserId.
   */
  public function testTrackUserIdDisabledDoesNotSetUserId(): void {
    $node = $this->drupalCreateNode(['type' => 'page']);
    $account = $this->drupalCreateUser();
    $this->drupalLogin($account);
    $this->drupalGet('node/' . $node->id());

    $commands = $this->getSession()->evaluateScript(<<<'JS'
      return (function () {
        once.remove('visitorsTracker', 'html');
        window._paq = [];
        var commands = [];
        window._paq.push = function (command) {
          commands.push(command[0]);
          return commands.length;
        };
        Drupal.attachBehaviors(document, drupalSettings);
        return commands;
      }());
JS);

    $this->assertIsArray($commands);
    $this->assertContains('setTrackerUrl', $commands);
    $this->assertNotContains('setUserId', $commands);
  }

}
