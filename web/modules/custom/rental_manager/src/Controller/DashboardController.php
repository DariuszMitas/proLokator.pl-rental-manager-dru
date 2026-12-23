<?php

namespace Drupal\rental_manager\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\rental_manager\Service\PortfolioService;
use Drupal\rental_manager\Service\RentalStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Unit list and portfolio indicators.
 */
class DashboardController extends ControllerBase {

  public function __construct(
    private readonly RentalStorage $rentalStorage,
    private readonly PortfolioService $portfolio,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('rental_manager.storage'), $container->get('rental_manager.portfolio'));
  }

  /**
   * Active or archived unit list.
   */
  public function list(Request $request): array {
    $archived = $request->query->getBoolean('archived');
    $summary = $this->portfolio->summarize($this->rentalStorage->units($archived));
    $rows = [];
    foreach ($summary['rows'] as $row) {
      $unit = $row['unit'];
      $contract = $row['contract'];
      $rows[] = [
        'name' => $unit->label(),
        'code' => $unit->get('code')->value,
        'city' => $unit->get('city')->value,
        'owner' => $unit->getOwner()?->getDisplayName(),
        'tenant' => $contract?->tenantLabel() ?: '—',
        'paid' => $contract ? ($row['paid'] ? 'Paid' : 'Unpaid') : 'Vacant',
        'url' => Url::fromRoute('rental_manager.unit', ['rental_unit' => $unit->id()])->toString(),
      ];
    }
    return [
      '#theme' => 'rental_dashboard',
      '#free' => $summary['free'],
      '#ending' => $summary['ending'],
      '#unpaid' => $summary['unpaid'],
      '#rows' => $rows,
      '#archived' => $archived,
      '#attached' => ['library' => ['rental_manager/ui']],
      '#cache' => ['max-age' => 0, 'contexts' => ['user.permissions']],
    ];
  }

}
