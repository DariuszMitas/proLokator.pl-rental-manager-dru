<?php

namespace Drupal\rental_manager\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\rental_manager\Entity\Contract;
use Drupal\rental_manager\Entity\Person;
use Drupal\rental_manager\Entity\Unit;

/**
 * Creates, amends, and ends contracts.
 */
class ContractService {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly RentalStorage $storage,
    private readonly DemoClock $clock,
  ) {}

  public function assertDueDay(?int $dueDay): void {
    if ($dueDay === NULL) {
      return;
    }
    if ($dueDay < 1 || $dueDay > 28) {
      throw new \InvalidArgumentException('Due day must be between 1 and 28.');
    }
  }

  public function createActive(
    Unit $unit,
    ?Person $tenant,
    ?Person $tenant2,
    ?string $start,
    ?string $end,
    ?string $rent,
    ?string $media,
    int $dueDay = 10,
    ?string $deposit = NULL,
  ): Contract {
    $this->assertDueDay($dueDay);
    if ($this->storage->currentContract($unit)) {
      throw new \RuntimeException('This unit already has an active contract. End it or create an amendment.');
    }
    /** @var \Drupal\rental_manager\Entity\Contract $contract */
    $contract = $this->entityTypeManager->getStorage('rental_contract')->create([
      'unit' => $unit->id(),
      'tenant' => $tenant?->id(),
      'tenant2' => $tenant2?->id(),
      'start_date' => $start,
      'end_date' => $end,
      'rent_amount' => $this->money($rent),
      'media_advance' => $this->money($media),
      'due_day' => $dueDay ?: 10,
      'deposit_amount' => $this->money($deposit),
      'status' => ($tenant || $start) ? Contract::STATUS_ACTIVE : Contract::STATUS_DRAFT,
    ]);
    $contract->save();
    return $contract;
  }

  public function amend(Contract $contract, ?string $end, ?string $rent, ?string $media, ?int $dueDay, ?string $deposit): void {
    $this->assertDueDay($dueDay);
    if ($end) {
      $contract->set('end_date', $end);
    }
    if ($rent !== NULL && $rent !== '') {
      $contract->set('rent_amount', $this->money($rent));
    }
    if ($media !== NULL && $media !== '') {
      $contract->set('media_advance', $this->money($media));
    }
    if ($dueDay !== NULL) {
      $contract->set('due_day', $dueDay);
    }
    if ($deposit !== NULL && $deposit !== '') {
      $contract->set('deposit_amount', $this->money($deposit));
    }
    $contract->save();
  }

  public function end(Contract $contract): void {
    $contract->set('status', Contract::STATUS_ENDED);
    if ($contract->get('end_date')->isEmpty()) {
      $contract->set('end_date', $this->clock->today());
    }
    $contract->save();
  }

  private function money(?string $value): ?string {
    if ($value === NULL || $value === '') {
      return NULL;
    }
    return number_format((float) $value, 2, '.', '');
  }

}
