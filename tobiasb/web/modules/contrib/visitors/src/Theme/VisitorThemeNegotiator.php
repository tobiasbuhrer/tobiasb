<?php

namespace Drupal\visitors\Theme;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Routing\RouteObjectInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Theme\ThemeNegotiatorInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Route;

/**
 * A negotiator for custom visitors' theme.
 */
class VisitorThemeNegotiator implements ThemeNegotiatorInterface, EventSubscriberInterface {

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected $currentUser;

  /**
   * Constructs a new ThemeNegotiator.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   * @param \Drupal\Core\Session\AccountInterface $current_user
   *   The current user.
   */
  public function __construct(ConfigFactoryInterface $config_factory, AccountInterface $current_user) {
    $this->configFactory = $config_factory;
    $this->currentUser = $current_user;
  }

  /**
   * {@inheritdoc}
   */
  public function applies(RouteMatchInterface $route_match) {
    $access = $this->currentUser->hasPermission('access visitors');
    if (!$access) {
      return FALSE;
    }

    $route_object = $route_match->getRouteObject();
    if (!$route_object) {
      return FALSE;
    }

    return $this->isVisitorsRoute($route_match->getRouteName(), $route_object);
  }

  /**
   * Marks admin-themed reports before page variants are selected.
   *
   * Canvas chooses the page display variant before theme negotiation, so
   * setting _admin_route in applies() is too late to hide the front-end
   * menu.
   *
   * @param \Symfony\Component\HttpKernel\Event\RequestEvent $event
   *   The request event.
   */
  public function onRequest(RequestEvent $event): void {
    if (!$event->isMainRequest()) {
      return;
    }
    if (!$this->currentUser->hasPermission('access visitors')) {
      return;
    }

    $request = $event->getRequest();
    $route = $request->attributes->get(RouteObjectInterface::ROUTE_OBJECT);
    if (!$route instanceof Route) {
      return;
    }

    $route_name = $request->attributes->get(RouteObjectInterface::ROUTE_NAME);
    if (!$this->isVisitorsRoute(is_string($route_name) ? $route_name : NULL, $route)) {
      return;
    }
    $this->markAdminRouteWhenUsingAdminTheme($route);
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // Routing runs at priority 32. Page variants are selected later, while
    // the response is rendered.
    return [
      KernelEvents::REQUEST => ['onRequest', 31],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function determineActiveTheme(RouteMatchInterface $route_match) {
    // Get the visitors config.
    $config = $this->configFactory->get('visitors.config');
    $theme = $config->get('theme') ?: 'admin';

    return $this->configFactory->get('system.theme')->get($theme) ?: $theme;
  }

  /**
   * Checks whether the route is a Visitors report.
   *
   * @param string|null $route_name
   *   The route name.
   * @param \Symfony\Component\Routing\Route $route
   *   The matched route.
   *
   * @return bool
   *   TRUE when the route belongs to Visitors.
   */
  protected function isVisitorsRoute(?string $route_name, Route $route): bool {
    if (is_string($route_name) && strpos($route_name, 'visitors.') === 0) {
      return TRUE;
    }
    return strpos($route->getPath(), '/visitors') === 0;
  }

  /**
   * Marks the route as admin when reports use the admin theme.
   *
   * @param \Symfony\Component\Routing\Route $route
   *   The matched route.
   */
  protected function markAdminRouteWhenUsingAdminTheme(Route $route): void {
    $config       = $this->configFactory->get('visitors.config');
    $system_theme = $this->configFactory->get('system.theme');
    $theme        = $config->get('theme') ?: 'admin';
    $resolved     = $system_theme->get($theme) ?: $theme;
    $admin_theme  = $system_theme->get('admin');
    if ($admin_theme && $resolved === $admin_theme) {
      $route->setOption('_admin_route', TRUE);
    }
  }

}
