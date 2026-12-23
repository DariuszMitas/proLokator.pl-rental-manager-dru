<?php

namespace Drupal\rental_manager\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\rental_manager\Entity\Contract;
use Drupal\rental_manager\Entity\Document;
use Drupal\rental_manager\Entity\DocumentTemplate;
use Drupal\rental_manager\Entity\Note;
use Drupal\rental_manager\Entity\PaymentMonth;
use Drupal\rental_manager\Entity\Person;
use Drupal\rental_manager\Entity\Unit;

/**
 * Query helpers for rental entities.
 */
class RentalStorage {

  public function __construct(private readonly EntityTypeManagerInterface $entityTypeManager) {}

  /**
   * @return \Drupal\rental_manager\Entity\Unit[]
   */
  public function units(bool $archived = FALSE): array {
    $ids = $this->entityTypeManager->getStorage('rental_unit')->getQuery()
      ->accessCheck(FALSE)
      ->condition('archived', $archived ? 1 : 0)
      ->sort('name')
      ->execute();
    return $ids ? $this->entityTypeManager->getStorage('rental_unit')->loadMultiple($ids) : [];
  }

  /**
   * @return \Drupal\rental_manager\Entity\Person[]
   */
  public function people(bool $archived = FALSE): array {
    $ids = $this->entityTypeManager->getStorage('rental_person')->getQuery()
      ->accessCheck(FALSE)
      ->condition('archived', $archived ? 1 : 0)
      ->sort('last_name')
      ->execute();
    return $ids ? $this->entityTypeManager->getStorage('rental_person')->loadMultiple($ids) : [];
  }

  public function currentContract(Unit $unit): ?Contract {
    $ids = $this->entityTypeManager->getStorage('rental_contract')->getQuery()
      ->accessCheck(FALSE)
      ->condition('unit', $unit->id())
      ->condition('status', Contract::STATUS_ACTIVE)
      ->range(0, 1)
      ->execute();
    if (!$ids) {
      return NULL;
    }
    $contract = $this->entityTypeManager->getStorage('rental_contract')->load(reset($ids));
    return $contract instanceof Contract ? $contract : NULL;
  }

  /**
   * @return \Drupal\rental_manager\Entity\Contract[]
   */
  public function contractsForUnit(Unit $unit): array {
    $ids = $this->entityTypeManager->getStorage('rental_contract')->getQuery()
      ->accessCheck(FALSE)
      ->condition('unit', $unit->id())
      ->sort('id', 'DESC')
      ->execute();
    return $ids ? $this->entityTypeManager->getStorage('rental_contract')->loadMultiple($ids) : [];
  }

  public function paymentMonth(Contract $contract, int $year, int $month): ?PaymentMonth {
    $ids = $this->entityTypeManager->getStorage('rental_payment_month')->getQuery()
      ->accessCheck(FALSE)
      ->condition('contract', $contract->id())
      ->condition('year', $year)
      ->condition('month', $month)
      ->range(0, 1)
      ->execute();
    if (!$ids) {
      return NULL;
    }
    $row = $this->entityTypeManager->getStorage('rental_payment_month')->load(reset($ids));
    return $row instanceof PaymentMonth ? $row : NULL;
  }

  /**
   * @return \Drupal\rental_manager\Entity\PaymentMonth[]
   */
  public function paymentMonths(Contract $contract): array {
    $ids = $this->entityTypeManager->getStorage('rental_payment_month')->getQuery()
      ->accessCheck(FALSE)
      ->condition('contract', $contract->id())
      ->execute();
    return $ids ? $this->entityTypeManager->getStorage('rental_payment_month')->loadMultiple($ids) : [];
  }

  /**
   * @return \Drupal\rental_manager\Entity\Document[]
   */
  public function documents(?Unit $unit = NULL): array {
    $query = $this->entityTypeManager->getStorage('rental_document')->getQuery()
      ->accessCheck(FALSE)
      ->sort('id', 'DESC');
    if ($unit) {
      $query->condition('unit', $unit->id());
    }
    $ids = $query->execute();
    return $ids ? $this->entityTypeManager->getStorage('rental_document')->loadMultiple($ids) : [];
  }

  /**
   * @return \Drupal\rental_manager\Entity\DocumentTemplate[]
   */
  public function templates(?Unit $unit = NULL): array {
    $storage = $this->entityTypeManager->getStorage('rental_document_template');
    $ids = $storage->getQuery()->accessCheck(FALSE)->sort('name')->execute();
    $all = $ids ? $storage->loadMultiple($ids) : [];
    if (!$unit) {
      return $all;
    }
    return array_filter($all, static function (DocumentTemplate $template) use ($unit) {
      return $template->isGlobal() || (int) $template->get('unit')->target_id === (int) $unit->id();
    });
  }

  public function bestTemplate(string $type, ?Unit $unit): ?DocumentTemplate {
    $unitMatch = NULL;
    $global = NULL;
    foreach ($this->templates($unit) as $template) {
      if ($template->get('type')->value !== $type) {
        continue;
      }
      if ($unit && (int) $template->get('unit')->target_id === (int) $unit->id()) {
        $unitMatch = $template;
      }
      elseif ($template->isGlobal()) {
        $global = $template;
      }
    }
    return $unitMatch ?: $global;
  }

  /**
   * @return \Drupal\rental_manager\Entity\Note[]
   */
  public function notes(string $field, int $id): array {
    $ids = $this->entityTypeManager->getStorage('rental_note')->getQuery()
      ->accessCheck(FALSE)
      ->condition($field, $id)
      ->sort('created', 'DESC')
      ->execute();
    return $ids ? $this->entityTypeManager->getStorage('rental_note')->loadMultiple($ids) : [];
  }

  /**
   * @return \Drupal\rental_manager\Entity\Contract[]
   */
  public function contractsForPerson(Person $person): array {
    $storage = $this->entityTypeManager->getStorage('rental_contract');
    $ids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition($storage->getQuery()->orConditionGroup()
        ->condition('tenant', $person->id())
        ->condition('tenant2', $person->id()))
      ->execute();
    return $ids ? $storage->loadMultiple($ids) : [];
  }

  /**
   * @return \Drupal\rental_manager\Entity\Unit[]
   */
  public function unitsForPerson(Person $person): array {
    $storage = $this->entityTypeManager->getStorage('rental_unit');
    $ids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition($storage->getQuery()->orConditionGroup()
        ->condition('owner', $person->id())
        ->condition('proxy', $person->id()))
      ->execute();
    return $ids ? $storage->loadMultiple($ids) : [];
  }

  public function loadUnit(int $id): ?Unit {
    $unit = $this->entityTypeManager->getStorage('rental_unit')->load($id);
    return $unit instanceof Unit ? $unit : NULL;
  }

  public function loadPerson(int $id): ?Person {
    $person = $this->entityTypeManager->getStorage('rental_person')->load($id);
    return $person instanceof Person ? $person : NULL;
  }

  public function loadContract(int $id): ?Contract {
    $contract = $this->entityTypeManager->getStorage('rental_contract')->load($id);
    return $contract instanceof Contract ? $contract : NULL;
  }

  public function loadDocument(int $id): ?Document {
    $document = $this->entityTypeManager->getStorage('rental_document')->load($id);
    return $document instanceof Document ? $document : NULL;
  }

  public function loadTemplate(int $id): ?DocumentTemplate {
    $template = $this->entityTypeManager->getStorage('rental_document_template')->load($id);
    return $template instanceof DocumentTemplate ? $template : NULL;
  }

}
