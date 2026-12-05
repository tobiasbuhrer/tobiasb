<?php

namespace Drupal\Tests\visitors\Unit\Controller;

use Drupal\Tests\UnitTestCase;
use Drupal\visitors\Controller\PerformanceController;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpFoundation\RedirectResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\CoversMethod;

/**
 * Unit tests for the performance controller.
 */
#[CoversClass(PerformanceController::class)]
#[CoversMethod(PerformanceController::class, 'migrate')]
#[CoversMethod(PerformanceController::class, 'create')]
#[CoversMethod(PerformanceController::class, '__construct')]
#[UsesClass(PerformanceController::class)]
#[Group('visitors')]
class PerformanceControllerTest extends UnitTestCase {

  /**
   * The StatisticsMigrate controller under test.
   *
   * @var \Drupal\visitors\Controller\PerformanceController
   */
  protected $controller;

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $database;

  /**
   * Form builder.
   *
   * @var \Drupal\Core\Form\FormBuilderInterface|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $formBuilder;

  /**
   * Messenger.
   *
   * @var \Drupal\Core\Messenger\MessengerInterface|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $messenger;

  /**
   * URL generator.
   *
   * @var \Drupal\Core\Routing\UrlGeneratorInterface|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $urlGenerator;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $container = new ContainerBuilder();

    $this->database = $this->createMock('Drupal\Core\Database\Connection');
    $container->set('database', $this->database);

    $this->formBuilder = $this->createMock('Drupal\Core\Form\FormBuilderInterface');
    $container->set('form_builder', $this->formBuilder);

    $this->messenger = $this->createMock('Drupal\Core\Messenger\MessengerInterface');
    $container->set('messenger', $this->messenger);

    $this->urlGenerator = $this->createMock('Drupal\Core\Routing\UrlGeneratorInterface');
    $container->set('url_generator', $this->urlGenerator);

    \Drupal::setContainer($container);

    $this->controller = PerformanceController::create($container);
  }

  /**
   * Tests the migrate() method.
   */
  public function testMigrateStatisticsNotExist() {

    $schema = $this->createMock('Drupal\Core\Database\Schema');
    $schema->expects($this->once())
      ->method('tableExists')
      ->with('visitors_performance')
      ->willReturn(FALSE);

    $this->database->expects($this->once())
      ->method('schema')
      ->willReturn($schema);

    $this->urlGenerator->expects($this->once())
      ->method('generateFromRoute')
      ->willReturn('admin/config/system/visitors');

    $response = $this->controller->migrate();

    $this->assertInstanceOf(RedirectResponse::class, $response);
    $this->assertSame('admin/config/system/visitors', $response->getTargetUrl());
  }

  /**
   * Tests the migrate() method.
   */
  public function testMigrateStatisticsExist() {
    $schema = $this->createMock('Drupal\Core\Database\Schema');
    $schema->expects($this->once())
      ->method('tableExists')
      ->with('visitors_performance')
      ->willReturn(TRUE);

    $this->database->expects($this->once())
      ->method('schema')
      ->willReturn($schema);

    $this->formBuilder->expects($this->once())
      ->method('getForm')
      ->with('Drupal\visitors\Form\PerformanceForm')
      ->willReturn([]);

    $this->controller->migrate();
  }

  /**
   * Tests the create() method.
   */
  public function testCreate() {
    $container = \Drupal::getContainer();
    $controller = PerformanceController::create($container);
    $this->assertInstanceOf(PerformanceController::class, $controller);
  }

  /**
   * Tests the construct() method.
   */
  public function testConstruct() {

    $controller = new PerformanceController($this->database, $this->formBuilder, $this->messenger);
    $this->assertInstanceOf(PerformanceController::class, $controller);
  }

}
