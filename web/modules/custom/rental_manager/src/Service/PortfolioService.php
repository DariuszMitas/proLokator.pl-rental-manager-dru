<?php

namespace Drupal\rental_manager\Service;

use Drupal\rental_manager\Entity\Unit;

/**
 * Builds dashboard rows and KPI counts.
 */
class PortfolioService {

  public function __construct(
    private readonly RentalStorage $storage,
    private readonly PaymentMonthService $payments,
    private readonly DemoClock $clock,
  ) {}

  /**
   * @param \Drupal\rental_manager\Entity\Unit[] $units
   *
   * @return array{free: int, ending: int, unpaid: int, rows: list<array<string, mixed>>}
   */
  public function summarize(array $units): array {
    $today = $this->clock->now()->setTime(0, 0);
    $limit = $today->modify('+30 days');
    $year = (int) $today->format('Y');
    $month = (int) $today->format('n');
    $free = 0;
    $ending = 0;
    $unpaid = 0;
    $rows = [];

    foreach ($units as $unit) {
      $contract = $this->storage->currentContract($unit);
      $paid = $contract ? $this->payments->isPaid($contract, $year, $month) : FALSE;
      $endSoon = FALSE;
      if ($contract && !$contract->get('end_date')->isEmpty()) {
        $end = new \DateTimeImmutable($contract->get('end_date')->value);
        if ($end <= $limit) {
          $endSoon = TRUE;
          $ending++;
        }
      }
      if (!$contract) {
        $free++;
      }
      elseif (!$paid) {
        $unpaid++;
      }
      $rows[] = [
        'unit' => $unit,
        'contract' => $contract,
        'paid' => $paid,
        'end_soon' => $endSoon,
      ];
    }

    return compact('free', 'ending', 'unpaid', 'rows');
  }

  public function currentYear(): int {
    return (int) $this->clock->now()->format('Y');
  }

  public function currentMonth(): int {
    return (int) $this->clock->now()->format('n');
  }

}
