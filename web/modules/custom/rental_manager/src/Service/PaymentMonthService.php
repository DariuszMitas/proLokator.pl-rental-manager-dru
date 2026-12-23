<?php

namespace Drupal\rental_manager\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\rental_manager\Entity\Contract;
use Drupal\rental_manager\Entity\PaymentMonth;

/**
 * Marks or unmarks a contract month as paid.
 */
class PaymentMonthService {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly RentalStorage $storage,
    private readonly DemoClock $clock,
  ) {}

  public function mark(Contract $contract, int $year, int $month, ?string $amount = NULL, ?string $paidAt = NULL): PaymentMonth {
    $row = $this->storage->paymentMonth($contract, $year, $month);
    if (!$row) {
      /** @var \Drupal\rental_manager\Entity\PaymentMonth $row */
      $row = $this->entityTypeManager->getStorage('rental_payment_month')->create([
        'contract' => $contract->id(),
        'year' => $year,
        'month' => $month,
      ]);
    }
    $row->set('paid_at', $paidAt ?: $this->clock->today());
    $row->set('amount', $amount !== NULL && $amount !== '' ? number_format((float) $amount, 2, '.', '') : $contract->expectedMonthly());
    $row->save();
    return $row;
  }

  public function unmark(Contract $contract, int $year, int $month): void {
    $row = $this->storage->paymentMonth($contract, $year, $month);
    if ($row) {
      $row->delete();
    }
  }

  public function toggle(Contract $contract, int $year, int $month): bool {
    if ($this->storage->paymentMonth($contract, $year, $month)) {
      $this->unmark($contract, $year, $month);
      return FALSE;
    }
    $this->mark($contract, $year, $month);
    return TRUE;
  }

  public function isPaid(Contract $contract, int $year, int $month): bool {
    return $this->storage->paymentMonth($contract, $year, $month) instanceof PaymentMonth;
  }

}
