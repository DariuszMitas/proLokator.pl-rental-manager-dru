<?php

namespace Drupal\rental_manager\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\rental_manager\Access\AdminAccessControlHandler;

/**
 * A chronological note attached to a rental record.
 */
#[ContentEntityType(
  id: 'rental_note',
  label: new TranslatableMarkup('Note'),
  entity_keys: [
    'id' => 'id',
    'uuid' => 'uuid',
    'label' => 'id',
  ],
  handlers: [
    'access' => AdminAccessControlHandler::class,
  ],
  admin_permission: 'access rental manager',
  base_table: 'rental_note',
)]
class Note extends ContentEntityBase {

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {
    $fields = parent::baseFieldDefinitions($entity_type);
    $fields['body'] = BaseFieldDefinition::create('string_long')->setLabel(new TranslatableMarkup('Body'))->setRequired(TRUE);
    $fields['author'] = BaseFieldDefinition::create('entity_reference')->setLabel(new TranslatableMarkup('Author'))->setSetting('target_type', 'user')->setRequired(TRUE);
    $fields['person'] = BaseFieldDefinition::create('entity_reference')->setLabel(new TranslatableMarkup('Person'))->setSetting('target_type', 'rental_person');
    $fields['unit'] = BaseFieldDefinition::create('entity_reference')->setLabel(new TranslatableMarkup('Unit'))->setSetting('target_type', 'rental_unit');
    $fields['contract'] = BaseFieldDefinition::create('entity_reference')->setLabel(new TranslatableMarkup('Contract'))->setSetting('target_type', 'rental_contract');
    $fields['document'] = BaseFieldDefinition::create('entity_reference')->setLabel(new TranslatableMarkup('Document'))->setSetting('target_type', 'rental_document');
    $fields['created'] = BaseFieldDefinition::create('created')->setLabel(new TranslatableMarkup('Created'));
    return $fields;
  }

}
