<?php

namespace Drupal\rental_manager\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\rental_manager\Access\AdminAccessControlHandler;

/**
 * A lease period on one physical unit.
 */
#[ContentEntityType(
  id: 'rental_contract',
  label: new TranslatableMarkup('Contract'),
  entity_keys: [
    'id' => 'id',
    'uuid' => 'uuid',
    'label' => 'id',
  ],
  handlers: [
    'access' => AdminAccessControlHandler::class,
  ],
  admin_permission: 'access rental manager',
  base_table: 'rental_contract',
)]
class Contract extends ContentEntityBase {

  public const STATUS_DRAFT = 'draft';
  public const STATUS_ACTIVE = 'active';
  public const STATUS_ENDED = 'ended';

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {
    $fields = parent::baseFieldDefinitions($entity_type);
    $fields['unit'] = BaseFieldDefinition::create('entity_reference')->setLabel(new TranslatableMarkup('Unit'))->setSetting('target_type', 'rental_unit')->setRequired(TRUE);
    $fields['tenant'] = BaseFieldDefinition::create('entity_reference')->setLabel(new TranslatableMarkup('Tenant'))->setSetting('target_type', 'rental_person');
    $fields['tenant2'] = BaseFieldDefinition::create('entity_reference')->setLabel(new TranslatableMarkup('Second tenant'))->setSetting('target_type', 'rental_person');
    $fields['start_date'] = BaseFieldDefinition::create('datetime')->setLabel(new TranslatableMarkup('Start date'))->setSetting('datetime_type', 'date');
    $fields['end_date'] = BaseFieldDefinition::create('datetime')->setLabel(new TranslatableMarkup('End date'))->setSetting('datetime_type', 'date');
    $fields['rent_amount'] = BaseFieldDefinition::create('decimal')->setLabel(new TranslatableMarkup('Rent'))->setSetting('precision', 10)->setSetting('scale', 2);
    $fields['media_advance'] = BaseFieldDefinition::create('decimal')->setLabel(new TranslatableMarkup('Media advance'))->setSetting('precision', 10)->setSetting('scale', 2);
    $fields['due_day'] = BaseFieldDefinition::create('integer')->setLabel(new TranslatableMarkup('Due day'))->setDefaultValue(10);
    $fields['deposit_amount'] = BaseFieldDefinition::create('decimal')->setLabel(new TranslatableMarkup('Deposit'))->setSetting('precision', 10)->setSetting('scale', 2);
    $fields['deposit_paid_at'] = BaseFieldDefinition::create('datetime')->setLabel(new TranslatableMarkup('Deposit paid'))->setSetting('datetime_type', 'date');
    $fields['status'] = BaseFieldDefinition::create('list_string')->setLabel(new TranslatableMarkup('Status'))->setSetting('allowed_values', [
      self::STATUS_DRAFT => 'Draft',
      self::STATUS_ACTIVE => 'Active',
      self::STATUS_ENDED => 'Ended',
    ])->setDefaultValue(self::STATUS_DRAFT);
    return $fields;
  }

  public function getUnit(): ?Unit {
    $unit = $this->get('unit')->entity;
    return $unit instanceof Unit ? $unit : NULL;
  }

  public function getTenant(): ?Person {
    $tenant = $this->get('tenant')->entity;
    return $tenant instanceof Person ? $tenant : NULL;
  }

  public function getTenant2(): ?Person {
    $tenant = $this->get('tenant2')->entity;
    return $tenant instanceof Person ? $tenant : NULL;
  }

  public function isActive(): bool {
    return $this->get('status')->value === self::STATUS_ACTIVE;
  }

  public function getDueDay(): int {
    return (int) $this->get('due_day')->value;
  }

  public function expectedMonthly(): string {
    $rent = (float) ($this->get('rent_amount')->value ?? 0);
    $media = (float) ($this->get('media_advance')->value ?? 0);
    return number_format($rent + $media, 2, '.', '');
  }

  public function tenantLabel(): string {
    $names = [];
    if ($this->getTenant()) {
      $names[] = $this->getTenant()->getDisplayName();
    }
    if ($this->getTenant2()) {
      $names[] = $this->getTenant2()->getDisplayName();
    }
    return implode(', ', $names);
  }

}
