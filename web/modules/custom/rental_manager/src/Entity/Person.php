<?php

namespace Drupal\rental_manager\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\rental_manager\Access\AdminAccessControlHandler;

/**
 * A person who can own or rent a unit and has no login account.
 */
#[ContentEntityType(
  id: 'rental_person',
  label: new TranslatableMarkup('Person'),
  entity_keys: [
    'id' => 'id',
    'uuid' => 'uuid',
    'label' => 'last_name',
  ],
  handlers: [
    'access' => AdminAccessControlHandler::class,
  ],
  admin_permission: 'access rental manager',
  base_table: 'rental_person',
)]
class Person extends ContentEntityBase {

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {
    $fields = parent::baseFieldDefinitions($entity_type);
    $fields['first_name'] = BaseFieldDefinition::create('string')->setLabel(new TranslatableMarkup('First name'))->setRequired(TRUE)->setSetting('max_length', 120);
    $fields['last_name'] = BaseFieldDefinition::create('string')->setLabel(new TranslatableMarkup('Last name'))->setRequired(TRUE)->setSetting('max_length', 120);
    $fields['email'] = BaseFieldDefinition::create('email')->setLabel(new TranslatableMarkup('Email'));
    $fields['phone'] = BaseFieldDefinition::create('string')->setLabel(new TranslatableMarkup('Phone'))->setSetting('max_length', 40);
    $fields['address'] = BaseFieldDefinition::create('string')->setLabel(new TranslatableMarkup('Address'))->setSetting('max_length', 255);
    $fields['id_document'] = BaseFieldDefinition::create('string')->setLabel(new TranslatableMarkup('Identity document'))->setSetting('max_length', 80);
    $fields['pesel'] = BaseFieldDefinition::create('string')->setLabel(new TranslatableMarkup('PESEL'))->setSetting('max_length', 20);
    $fields['archived'] = BaseFieldDefinition::create('boolean')->setLabel(new TranslatableMarkup('Archived'))->setDefaultValue(FALSE);
    return $fields;
  }

  public function getDisplayName(): string {
    return trim($this->get('first_name')->value . ' ' . $this->get('last_name')->value);
  }

  public function isArchived(): bool {
    return (bool) $this->get('archived')->value;
  }

}
