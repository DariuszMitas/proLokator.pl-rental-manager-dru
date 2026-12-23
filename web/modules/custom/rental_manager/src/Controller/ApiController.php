<?php

namespace Drupal\rental_manager\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\rental_manager\Entity\Contract;
use Drupal\rental_manager\Entity\Document;
use Drupal\rental_manager\Entity\Intent;
use Drupal\rental_manager\Entity\Unit;
use Drupal\rental_manager\Service\IntentService;
use Drupal\rental_manager\Service\PaymentMonthService;
use Drupal\rental_manager\Service\RentalStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Token-protected JSON API.
 */
class ApiController extends ControllerBase {

  public function __construct(
    private readonly RentalStorage $rentalStorage,
    private readonly PaymentMonthService $payments,
    private readonly IntentService $intents,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('rental_manager.storage'),
      $container->get('rental_manager.payments'),
      $container->get('rental_manager.intents'),
    );
  }

  public function units(): JsonResponse {
    $items = [];
    foreach ($this->rentalStorage->units() as $unit) {
      $items[] = $this->serializeUnit($unit);
    }
    return new JsonResponse(['items' => $items]);
  }

  public function unit(Unit $rental_unit): JsonResponse {
    $current = $this->rentalStorage->currentContract($rental_unit);
    $months = [];
    if ($current) {
      foreach ($this->rentalStorage->paymentMonths($current) as $month) {
        $months[] = [
          'year' => (int) $month->get('year')->value,
          'month' => (int) $month->get('month')->value,
          'amount' => $month->get('amount')->value,
        ];
      }
    }
    $documents = [];
    foreach ($this->rentalStorage->documents($rental_unit) as $document) {
      $documents[] = $this->serializeDocument($document);
    }
    return new JsonResponse([
      'unit' => $this->serializeUnit($rental_unit),
      'current_contract' => $current ? $this->serializeContract($current) : NULL,
      'documents' => $documents,
      'payment_months' => $months,
    ]);
  }

  public function markPayment(Request $request, Contract $rental_contract): JsonResponse {
    $data = $this->body($request);
    $year = (int) ($data['year'] ?? 0);
    $month = (int) ($data['month'] ?? 0);
    if ($year < 2000 || $month < 1 || $month > 12) {
      return new JsonResponse(['error' => 'year and month are required'], 400);
    }
    if (!$rental_contract->isActive()) {
      return new JsonResponse(['error' => 'An active contract is required.'], 409);
    }
    $row = $this->payments->mark($rental_contract, $year, $month, isset($data['amount']) ? (string) $data['amount'] : NULL);
    return new JsonResponse(['ok' => TRUE, 'year' => (int) $row->get('year')->value, 'month' => (int) $row->get('month')->value], 201);
  }

  public function createDocument(Request $request, Unit $rental_unit): JsonResponse {
    $data = $this->body($request);
    $title = trim((string) ($data['title'] ?? ''));
    if ($title === '') {
      return new JsonResponse(['error' => 'title is required'], 400);
    }
    $document = $this->entityTypeManager()->getStorage('rental_document')->create([
      'unit' => $rental_unit->id(),
      'type' => (string) ($data['type'] ?? 'INNE'),
      'title' => $title,
      'status' => Document::STATUS_DRAFT,
    ]);
    $document->save();
    return new JsonResponse(['ok' => TRUE, 'document' => $this->serializeDocument($document)], 201);
  }

  public function createIntent(Request $request): JsonResponse {
    $data = $this->body($request);
    try {
      $intent = $this->intents->create((string) ($data['action'] ?? ''), $data['payload'] ?? $data);
    }
    catch (\InvalidArgumentException $e) {
      return new JsonResponse(['error' => $e->getMessage()], 400);
    }
    return new JsonResponse($this->serializeIntent($intent), 201);
  }

  public function getIntent(Intent $rental_intent): JsonResponse {
    return new JsonResponse($this->serializeIntent($rental_intent));
  }

  public function confirmIntent(Intent $rental_intent): JsonResponse {
    try {
      $result = $this->intents->confirm($rental_intent);
    }
    catch (\RuntimeException $e) {
      return new JsonResponse(['error' => $e->getMessage()], 409);
    }
    return new JsonResponse(['ok' => TRUE, 'result' => $result, 'intent' => $this->serializeIntent($rental_intent)]);
  }

  /**
   * @return array<string, mixed>
   */
  private function body(Request $request): array {
    $data = json_decode($request->getContent() ?: '{}', TRUE);
    return is_array($data) ? $data : [];
  }

  /**
   * @return array<string, mixed>
   */
  private function serializeUnit(Unit $unit): array {
    return [
      'id' => (int) $unit->id(),
      'code' => $unit->get('code')->value,
      'name' => $unit->label(),
      'city' => $unit->get('city')->value,
      'owner' => $unit->getOwner()?->getDisplayName(),
    ];
  }

  /**
   * @return array<string, mixed>
   */
  private function serializeContract(Contract $contract): array {
    return [
      'id' => (int) $contract->id(),
      'status' => $contract->get('status')->value,
      'tenant' => $contract->getTenant()?->getDisplayName(),
      'start_date' => substr((string) $contract->get('start_date')->value, 0, 10),
      'end_date' => substr((string) $contract->get('end_date')->value, 0, 10),
      'rent' => $contract->get('rent_amount')->value,
      'due_day' => $contract->getDueDay(),
    ];
  }

  /**
   * @return array<string, mixed>
   */
  private function serializeDocument(Document $document): array {
    return [
      'id' => (int) $document->id(),
      'type' => $document->get('type')->value,
      'title' => $document->label(),
      'has_file' => $document->hasFile(),
    ];
  }

  /**
   * @return array<string, mixed>
   */
  private function serializeIntent(Intent $intent): array {
    return [
      'id' => (int) $intent->id(),
      'action' => $intent->get('action')->value,
      'draft' => $intent->getDraft(),
      'confirmed' => $intent->isConfirmed(),
    ];
  }

}
