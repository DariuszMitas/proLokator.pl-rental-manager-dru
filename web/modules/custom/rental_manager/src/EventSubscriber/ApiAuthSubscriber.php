<?php

namespace Drupal\rental_manager\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Requires a bearer token for /api/v1 and ignores browser sessions.
 */
class ApiAuthSubscriber implements EventSubscriberInterface {

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      KernelEvents::REQUEST => ['onRequest', 40],
    ];
  }

  public function onRequest(RequestEvent $event): void {
    if (!$event->isMainRequest()) {
      return;
    }
    $request = $event->getRequest();
    if (!str_starts_with($request->getPathInfo(), '/api/v1')) {
      return;
    }
    $header = (string) $request->headers->get('Authorization', '');
    $token = getenv('DEMO_API_TOKEN') ?: 'demo-api-token';
    if ($header !== 'Bearer ' . $token) {
      $event->setResponse(new JsonResponse(['error' => 'Unauthorized'], 401));
    }
  }

}
