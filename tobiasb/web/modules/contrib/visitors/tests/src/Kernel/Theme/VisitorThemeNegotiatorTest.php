<?php

declare(strict_types=1);

namespace Drupal\Tests\visitors\Kernel\Theme;

use Drupal\Core\Routing\RouteObjectInterface;
use Drupal\Core\Session\UserSession;
use Drupal\KernelTests\KernelTestBase;
use Drupal\user\Entity\Role;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Route;

/**
 * Tests admin-route marking for Visitors reports.
 */
#[Group('visitors')]
#[RunTestsInSeparateProcesses]
class VisitorThemeNegotiatorTest extends KernelTestBase {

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
    'visitors',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installConfig(['visitors']);
    $this->config('system.theme')
      ->set('default', 'olivero')
      ->set('admin', 'gin')
      ->save();

    $role = Role::create([
      'id'    => 'visitors_reporter',
      'label' => 'Visitors reporter',
    ]);
    $role->grantPermission('access visitors');
    $role->save();
    $this->container->get('current_user')->setAccount(new UserSession([
      'uid'   => 2,
      'roles' => ['visitors_reporter'],
    ]));

    $this->container->get('router.builder')->rebuild();
  }

  /**
   * Admin-themed reports are admin routes.
   */
  public function testAdminThemeSetsAdminRoute(): void {
    $this->config('visitors.config')->set('theme', 'admin')->save();

    $index = $this->requestFor('/visitors');
    $this->assertSame('visitors.index', $index->attributes->get(RouteObjectInterface::ROUTE_NAME));
    $this->assertAdminRoute($index);

    $hosts = $this->requestFor('/visitors/host');
    $this->assertSame('visitors.hosts', $hosts->attributes->get(RouteObjectInterface::ROUTE_NAME));
    $this->assertAdminRoute($hosts);
  }

  /**
   * Default-themed reports stay front-end routes.
   */
  public function testDefaultThemeLeavesAdminRouteUnset(): void {
    $this->config('visitors.config')->set('theme', 'default')->save();

    $index = $this->requestFor('/visitors');
    $hosts = $this->requestFor('/visitors/host');
    $this->assertNull($this->routeOption($index));
    $this->assertNull($this->routeOption($hosts));
  }

  /**
   * Dispatches the request so the route is marked before rendering.
   *
   * @param string $path
   *   The request path.
   *
   * @return \Symfony\Component\HttpFoundation\Request
   *   The routed request.
   */
  protected function requestFor(string $path): Request {
    $request = Request::create($path);
    $event = new RequestEvent(
      $this->container->get('http_kernel'),
      $request,
      HttpKernelInterface::MAIN_REQUEST,
    );
    $this->container->get('event_dispatcher')->dispatch($event, KernelEvents::REQUEST);
    return $request;
  }

  /**
   * Asserts AdminContext sees the route as an admin route.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The routed request.
   */
  protected function assertAdminRoute(Request $request): void {
    $route = $request->attributes->get(RouteObjectInterface::ROUTE_OBJECT);
    $this->assertInstanceOf(Route::class, $route);
    $this->assertTrue($route->getOption('_admin_route'));
    $this->assertTrue($this->container->get('router.admin_context')->isAdminRoute($route));
  }

  /**
   * Returns the admin-route option from a routed request.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The routed request.
   *
   * @return mixed
   *   The route option, or NULL when it is unset.
   */
  protected function routeOption(Request $request): mixed {
    $route = $request->attributes->get(RouteObjectInterface::ROUTE_OBJECT);
    $this->assertInstanceOf(Route::class, $route);
    return $route->getOption('_admin_route');
  }

}
