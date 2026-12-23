<?php

namespace Drupal\rental_manager\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\rental_manager\Access\AdminAccessControlHandler;

/**
 * A physical rental unit.
 */
#[ContentEntityType(
  id: 'rental_unit',
  label: new TranslatableMarkup('Unit'),
  entity_keys: [
    'id' => 'id',
    'uuid' => 'uuid',
    'label' => 'name',
  ],
  handlers: [
    'access' => AdminAccessControlHandler::class,
  ],
  admin_permission: 'access rental manager',
  base_table: 'rental_unit',
)]
class Unit extends ContentEntityBase {

  public const TYPES = [
    'apartment' => 'Apartment',
    'room' => 'Room',
    'house' => 'House',
    'basement' => 'Basement',
    'garage' => 'Garage',
    'parking' => 'Parking space',
    'other' => 'Other',
  ];

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {
    $fields = parent::baseFieldDefinitions($entity_type);
    $fields['code'] = BaseFieldDefinition::create('string')->setLabel(new TranslatableMarkup('Code'))->setRequired(TRUE)->setSetting('max_length', 8);
    $fields['name'] = BaseFieldDefinition::create('string')->setLabel(new TranslatableMarkup('Name'))->setRequired(TRUE)->setSetting('max_length', 190);
    $fields['type'] = BaseFieldDefinition::create('list_string')->setLabel(new TranslatableMarkup('Type'))->setSetting('allowed_values', self::TYPES)->setDefaultValue('apartment');
    $fields['address'] = BaseFieldDefinition::create('string')->setLabel(new TranslatableMarkup('Address'))->setSetting('max_length', 255);
    $fields['city'] = BaseFieldDefinition::create('string')->setLabel(new TranslatableMarkup('City'))->setSetting('max_length', 120);
    $fields['owner'] = BaseFieldDefinition::create('entity_reference')->setLabel(new TranslatableMarkup('Owner'))->setSetting('target_type', 'rental_person')->setRequired(TRUE);
    $fields['proxy'] = BaseFieldDefinition::create('entity_reference')->setLabel(new TranslatableMarkup('Proxy'))->setSetting('target_type', 'rental_person');
    $fields['archived'] = BaseFieldDefinition::create('boolean')->setLabel(new TranslatableMarkup('Archived'))->setDefaultValue(FALSE);
    return $fields;
  }

  public function isArchived(): bool {
    return (bool) $this->get('archived')->value;
  }

  public function getOwner(): ?Person {
    $owner = $this->get('owner')->entity;
    return $owner instanceof Person ? $owner : NULL;
  }

  public function getProxy(): ?Person {
    $proxy = $this->get('proxy')->entity;
    return $proxy instanceof Person ? $proxy : NULL;
  }

  public function getTypeLabel(): string {
    $type = (string) $this->get('type')->value;
    return self::TYPES[$type] ?? $type;
  }

}
