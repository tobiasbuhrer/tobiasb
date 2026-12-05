<?php

namespace Drupal\Tests\visitors\Unit\Controller;

use Drupal\Tests\UnitTestCase;
use Drupal\visitors\Controller\StatisticsMigrateController;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpFoundation\RedirectResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\CoversMethod;

/**
 * Unit tests for the HitDetails controller.
 */
#[CoversClass(StatisticsMigrateController::class)]
#[CoversMethod(StatisticsMigrateController::class, 'migrate')]
#[CoversMethod(StatisticsMigrateController::class, 'create')]
#[CoversMethod(StatisticsMigrateController::class, '__construct')]
#[UsesClass(StatisticsMigrateController::class)]
#[Group('visitors')]
class StatisticsMigrateControllerTest extends UnitTestCase {

  /**
   * The StatisticsMigrate controller under test.
   *
   * @var \Drupal\visitors\Controller\StatisticsMigrateController
   */
  protected $controller;

  /**
   * Module handler.
   *
   * @var \Drupal\Core\Extension\ModuleHandlerInterface|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $moduleHandler;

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

    $this->moduleHandler = $this->createMock('Drupal\Core\Extension\ModuleHandlerInterface');
    $container->set('module_handler', $this->moduleHandler);

    $this->formBuilder = $this->createMock('Drupal\Core\Form\FormBuilderInterface');
    $container->set('form_builder', $this->formBuilder);

    $this->messenger = $this->createMock('Drupal\Core\Messenger\MessengerInterface');
    $container->set('messenger', $this->messenger);

    $this->urlGenerator = $this->createMock('Drupal\Core\Routing\UrlGeneratorInterface');
    $container->set('url_generator', $this->urlGenerator);

    \Drupal::setContainer($container);

    $this->controller = StatisticsMigrateController::create($container);
  }

  /**
   * Tests the migrate() method.
   */
  public function testMigrateStatisticsNotExist() {
    $this->moduleHandler->expects($this->once())
      ->method('moduleExists')
      ->with('statistics')
      ->willReturn(FALSE);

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
    $this->moduleHandler->expects($this->once())
      ->method('moduleExists')
      ->with('statistics')
      ->willReturn(TRUE);

    $this->formBuilder->expects($this->once())
      ->method('getForm')
      ->with('Drupal\visitors\Form\StatisticsMigrateForm')
      ->willReturn([]);

    $this->controller->migrate();
  }

  /**
   * Tests the create() method.
   */
  public function testCreate() {
    $container = \Drupal::getContainer();
    $controller = StatisticsMigrateController::create($container);
    $this->assertInstanceOf(StatisticsMigrateController::class, $controller);
  }

  /**
   * Tests the construct() method.
   */
  public function testConstruct() {

    $controller = new StatisticsMigrateController($this->moduleHandler, $this->formBuilder, $this->messenger);
    $this->assertInstanceOf(StatisticsMigrateController::class, $controller);
  }

}
