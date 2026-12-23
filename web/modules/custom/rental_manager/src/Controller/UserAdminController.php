<?php

namespace Drupal\rental_manager\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\rental_manager\Service\ArchiveService;
use Drupal\user\UserInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Administrator account list.
 */
class UserAdminController extends ControllerBase {

  public function __construct(private readonly ArchiveService $archive) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('rental_manager.archive'));
  }

  public function list(): array {
    $rows = [];
    $ids = $this->entityTypeManager()->getStorage('user')->getQuery()
      ->accessCheck(FALSE)
      ->condition('roles', 'administrator')
      ->condition('uid', 0, '>')
      ->execute();
    foreach ($this->entityTypeManager()->getStorage('user')->loadMultiple($ids) as $user) {
      $rows[] = [
        'mail' => $user->getEmail(),
        'status' => $user->isActive() ? 'Enabled' : 'Disabled',
        'edit' => Url::fromRoute('rental_manager.user_edit', ['user' => $user->id()])->toString(),
        'toggle' => $this->csrfUrl($user->isActive() ? 'rental_manager.user_disable' : 'rental_manager.user_enable', ['user' => $user->id()]),
        'active' => $user->isActive(),
      ];
    }
    return [
      '#theme' => 'rental_users',
      '#rows' => $rows,
      '#attached' => ['library' => ['rental_manager/ui']],
      '#cache' => ['max-age' => 0],
    ];
  }

  private function csrfUrl(string $route, array $params): string {
    $url = Url::fromRoute($route, $params);
    $token = \Drupal::csrfToken()->get($url->getInternalPath());
    return $url->setOption('query', ['token' => $token])->toString();
  }

  public function disable(UserInterface $user): RedirectResponse {
    try {
      $this->archive->setAdminEnabled($user, FALSE);
      $this->messenger()->addStatus($this->t('Administrator disabled.'));
    }
    catch (\Throwable $e) {
      $this->messenger()->addError($e->getMessage());
    }
    return $this->redirect('rental_manager.users');
  }

  public function enable(UserInterface $user): RedirectResponse {
    $this->archive->setAdminEnabled($user, TRUE);
    $this->messenger()->addStatus($this->t('Administrator enabled.'));
    return $this->redirect('rental_manager.users');
  }

}
