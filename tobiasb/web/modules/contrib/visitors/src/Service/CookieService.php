<?php

namespace Drupal\visitors\Service;

use Drupal\visitors\VisitorsCookieInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Cookie service.
 */
class CookieService implements VisitorsCookieInterface {

  /**
   * The request stack.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

  /**
   * Constructs a new CookieService.
   *
   * @param \Symfony\Component\HttpFoundation\RequestStack $request_stack
   *   The request stack.
   */
  public function __construct(RequestStack $request_stack) {
    $this->requestStack = $request_stack;
  }

  /**
   * {@inheritdoc}
   */
  public function getId(): ?string {
    $request = $this->requestStack->getCurrentRequest();
    if ($request === NULL) {
      return NULL;
    }

    $_pk_id = NULL;
    foreach ($request->cookies as $name => $value) {
      if (strpos($name, '_pk_id_') === 0) {
        $_pk_id = $value;
      }
    }
    [$visitor_id] = is_string($_pk_id) ? explode('.', $_pk_id) : [NULL];

    return $visitor_id;
  }

}
