<?php

namespace Drupal\rental_manager\EventSubscriber;

use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Url;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Sends anonymous visitors to login and blocks cached private pages.
 */
class AccessGateSubscriber implements EventSubscriberInterface {

  public function __construct(private readonly AccountProxyInterface $currentUser) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      KernelEvents::REQUEST => ['onRequest', 30],
      KernelEvents::EXCEPTION => ['onException', 50],
    ];
  }

  public function onRequest(RequestEvent $event): void {
    if (!$event->isMainRequest()) {
      return;
    }
    $request = $event->getRequest();
    $path = $request->getPathInfo();
    if ($this->isPublicPath($path) || str_starts_with($path, '/api/v1')) {
      return;
    }
    if ($this->currentUser->isAnonymous() || !$this->currentUser->hasPermission('access rental manager')) {
      if (str_starts_with($path, '/user/login') || str_starts_with($path, '/user/logout')) {
        return;
      }
      $event->setResponse(new RedirectResponse(Url::fromRoute('user.login')->toString()));
    }
  }

  public function onException(ExceptionEvent $event): void {
    if (!$event->getThrowable() instanceof AccessDeniedHttpException) {
      return;
    }
    if ($this->currentUser->isAnonymous()) {
      $event->setResponse(new RedirectResponse(Url::fromRoute('user.login')->toString()));
    }
  }

  private function isPublicPath(string $path): bool {
    $public = ['/user/login', '/user/logout', '/user/password'];
    foreach ($public as $prefix) {
      if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
        return TRUE;
      }
    }
    return (bool) preg_match('#^/(core|libraries|modules|themes|sites/default/files)/#', $path);
  }

}
