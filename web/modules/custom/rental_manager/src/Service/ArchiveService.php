<?php

namespace Drupal\rental_manager\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\rental_manager\Entity\Contract;
use Drupal\rental_manager\Entity\Person;
use Drupal\rental_manager\Entity\Unit;
use Drupal\user\UserInterface;

/**
 * Archives units and people, and disables administrator accounts.
 */
class ArchiveService {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly RentalStorage $storage,
  ) {}

  public function canArchiveUnit(Unit $unit): ?string {
    if ($unit->isArchived()) {
      return 'This unit is already archived.';
    }
    if ($this->storage->currentContract($unit)) {
      return 'End the active contract first.';
    }
    return NULL;
  }

  public function archiveUnit(Unit $unit): void {
    $block = $this->canArchiveUnit($unit);
    if ($block) {
      throw new \RuntimeException($block);
    }
    $unit->set('archived', TRUE);
    $unit->save();
  }

  public function restoreUnit(Unit $unit): void {
    $unit->set('archived', FALSE);
    $unit->save();
  }

  public function canArchivePerson(Person $person): ?string {
    if ($person->isArchived()) {
      return 'This person is already archived.';
    }
    foreach ($this->storage->contractsForPerson($person) as $contract) {
      $unit = $contract->getUnit();
      if ($contract->isActive() && $unit && !$unit->isArchived()) {
        return 'This person is a tenant on an active contract.';
      }
    }
    foreach ($this->storage->unitsForPerson($person) as $unit) {
      if (!$unit->isArchived() && (int) $unit->get('owner')->target_id === (int) $person->id()) {
        return 'This person owns an active unit.';
      }
    }
    return NULL;
  }

  public function archivePerson(Person $person): void {
    $block = $this->canArchivePerson($person);
    if ($block) {
      throw new \RuntimeException($block);
    }
    $person->set('archived', TRUE);
    $person->save();
  }

  public function restorePerson(Person $person): void {
    $person->set('archived', FALSE);
    $person->save();
  }

  public function canDisableAdmin(UserInterface $user): ?string {
    if (!$user->isActive()) {
      return 'This account is already disabled.';
    }
    if ($this->countEnabledAdmins((int) $user->id()) < 1) {
      return 'The last enabled administrator cannot be disabled.';
    }
    return NULL;
  }

  public function setAdminEnabled(UserInterface $user, bool $enabled): void {
    if (!$enabled) {
      $block = $this->canDisableAdmin($user);
      if ($block) {
        throw new \RuntimeException($block);
      }
      $user->block();
    }
    else {
      $user->activate();
    }
    $user->save();
  }

  public function countEnabledAdmins(?int $exceptId = NULL): int {
    $ids = $this->entityTypeManager->getStorage('user')->getQuery()
      ->accessCheck(FALSE)
      ->condition('status', 1)
      ->condition('roles', 'administrator')
      ->execute();
    $count = 0;
    foreach ($ids as $id) {
      if ($exceptId !== NULL && (int) $id === $exceptId) {
        continue;
      }
      if ((int) $id === 0) {
        continue;
      }
      $count++;
    }
    return $count;
  }

}
