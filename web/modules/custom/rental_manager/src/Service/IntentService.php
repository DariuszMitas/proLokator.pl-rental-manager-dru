<?php

namespace Drupal\rental_manager\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\rental_manager\Entity\Intent;
use Drupal\rental_manager\Entity\Unit;

/**
 * Creates intent drafts and applies them only after confirm.
 */
class IntentService {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly RentalStorage $storage,
    private readonly ContractService $contracts,
    private readonly PaymentMonthService $payments,
    private readonly DocumentGenerator $generator,
    private readonly DemoClock $clock,
  ) {}

  /**
   * @param array<string, mixed> $payload
   */
  public function create(string $action, array $payload): Intent {
    $normalized = $action === 'create_amendment' ? 'amend_contract' : $action;
    $draft = match ($normalized) {
      'create_contract' => $this->draftCreateContract($payload),
      'amend_contract' => $this->draftAmend($payload),
      'mark_payment_month' => $this->draftPayment($payload),
      default => throw new \InvalidArgumentException('Unknown action: ' . $action),
    };

    /** @var \Drupal\rental_manager\Entity\Intent $intent */
    $intent = $this->entityTypeManager->getStorage('rental_intent')->create([
      'action' => $normalized,
      'payload' => json_encode($payload),
      'draft' => json_encode($draft),
    ]);
    $intent->save();
    return $intent;
  }

  /**
   * @return array<string, mixed>
   */
  public function confirm(Intent $intent): array {
    if ($intent->isConfirmed()) {
      throw new \RuntimeException('Intent already confirmed.');
    }
    $draft = $intent->getDraft();
    if (!empty($draft['error'])) {
      throw new \RuntimeException((string) $draft['error']);
    }
    $result = match ($intent->getAction()) {
      'create_contract' => $this->confirmCreateContract($intent),
      'amend_contract' => $this->confirmAmend($intent),
      'mark_payment_month' => $this->confirmPayment($intent),
      default => throw new \RuntimeException('Unknown action.'),
    };
    $intent->set('confirmed_at', $this->clock->now()->format('Y-m-d\TH:i:s'));
    $intent->save();
    return $result;
  }

  /**
   * @param array<string, mixed> $payload
   *
   * @return array<string, mixed>
   */
  private function draftCreateContract(array $payload): array {
    $unit = $this->unitFrom($payload);
    if (!$unit) {
      return ['error' => 'unit_id is required'];
    }
    if ($this->storage->currentContract($unit)) {
      return ['error' => 'This unit already has an active contract.'];
    }
    $dueDay = (int) ($payload['due_day'] ?? 10);
    if ($dueDay < 1 || $dueDay > 28) {
      return ['error' => 'Due day must be between 1 and 28.'];
    }
    return ['unit' => $unit->label(), 'due_day' => $dueDay, 'rent' => $payload['rent'] ?? NULL];
  }

  /**
   * @param array<string, mixed> $payload
   *
   * @return array<string, mixed>
   */
  private function draftAmend(array $payload): array {
    $unit = $this->unitFrom($payload);
    if (!$unit) {
      return ['error' => 'unit_id is required'];
    }
    $contract = $this->storage->currentContract($unit);
    if (!$contract) {
      return ['error' => 'An active contract is required.'];
    }
    return [
      'unit' => $unit->label(),
      'current_end' => substr((string) $contract->get('end_date')->value, 0, 10),
      'proposed_end' => $payload['end_date'] ?? substr((string) $contract->get('end_date')->value, 0, 10),
    ];
  }

  /**
   * @param array<string, mixed> $payload
   *
   * @return array<string, mixed>
   */
  private function draftPayment(array $payload): array {
    $unit = $this->unitFrom($payload);
    if (!$unit || !$this->storage->currentContract($unit)) {
      return ['error' => 'An active contract is required.'];
    }
    return ['unit' => $unit->label(), 'year' => $payload['year'] ?? NULL, 'month' => $payload['month'] ?? NULL];
  }

  /**
   * @return array<string, mixed>
   */
  private function confirmCreateContract(Intent $intent): array {
    $payload = $intent->getPayload();
    $unit = $this->unitFrom($payload);
    if (!$unit) {
      throw new \RuntimeException('unit_id is required');
    }
    $contract = $this->contracts->createActive(
      $unit,
      NULL,
      NULL,
      isset($payload['start_date']) ? (string) $payload['start_date'] : NULL,
      isset($payload['end_date']) ? (string) $payload['end_date'] : NULL,
      isset($payload['rent']) ? (string) $payload['rent'] : NULL,
      isset($payload['media']) ? (string) $payload['media'] : NULL,
      (int) ($payload['due_day'] ?? 10),
    );
    return ['ok' => TRUE, 'contract_id' => $contract->id()];
  }

  /**
   * @return array<string, mixed>
   */
  private function confirmAmend(Intent $intent): array {
    $payload = $intent->getPayload();
    $unit = $this->unitFrom($payload);
    $contract = $unit ? $this->storage->currentContract($unit) : NULL;
    if (!$unit || !$contract) {
      throw new \RuntimeException('An active contract is required.');
    }
    $this->contracts->amend(
      $contract,
      isset($payload['end_date']) ? (string) $payload['end_date'] : NULL,
      isset($payload['rent']) ? (string) $payload['rent'] : NULL,
      isset($payload['media']) ? (string) $payload['media'] : NULL,
      isset($payload['due_day']) ? (int) $payload['due_day'] : NULL,
      isset($payload['deposit']) ? (string) $payload['deposit'] : NULL,
    );
    $document = $this->generator->generate($unit, $contract, 'ANEKS');
    return ['ok' => TRUE, 'document_id' => $document->id()];
  }

  /**
   * @return array<string, mixed>
   */
  private function confirmPayment(Intent $intent): array {
    $payload = $intent->getPayload();
    $unit = $this->unitFrom($payload);
    $contract = $unit ? $this->storage->currentContract($unit) : NULL;
    if (!$contract) {
      throw new \RuntimeException('An active contract is required.');
    }
    $row = $this->payments->mark($contract, (int) $payload['year'], (int) $payload['month']);
    return ['ok' => TRUE, 'payment_month_id' => $row->id()];
  }

  /**
   * @param array<string, mixed> $payload
   */
  private function unitFrom(array $payload): ?Unit {
    $id = (int) ($payload['unit_id'] ?? 0);
    return $id > 0 ? $this->storage->loadUnit($id) : NULL;
  }

}
