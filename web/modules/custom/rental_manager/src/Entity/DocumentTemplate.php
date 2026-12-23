<?php

namespace Drupal\rental_manager\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\rental_manager\Access\AdminAccessControlHandler;

/**
 * A global or unit-specific DOCX template.
 */
#[ContentEntityType(
  id: 'rental_document_template',
  label: new TranslatableMarkup('Document template'),
  entity_keys: [
    'id' => 'id',
    'uuid' => 'uuid',
    'label' => 'name',
  ],
  handlers: [
    'access' => AdminAccessControlHandler::class,
  ],
  admin_permission: 'access rental manager',
  base_table: 'rental_document_template',
)]
class DocumentTemplate extends ContentEntityBase {

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {
    $fields = parent::baseFieldDefinitions($entity_type);
    $fields['type'] = BaseFieldDefinition::create('list_string')->setLabel(new TranslatableMarkup('Type'))->setSetting('allowed_values', [
      'UMOWA' => 'Lease',
      'ANEKS' => 'Amendment',
    ])->setRequired(TRUE);
    $fields['name'] = BaseFieldDefinition::create('string')->setLabel(new TranslatableMarkup('Name'))->setRequired(TRUE)->setSetting('max_length', 190);
    $fields['unit'] = BaseFieldDefinition::create('entity_reference')->setLabel(new TranslatableMarkup('Unit'))->setSetting('target_type', 'rental_unit');
    $fields['storage_path'] = BaseFieldDefinition::create('string')->setLabel(new TranslatableMarkup('Storage path'))->setRequired(TRUE)->setSetting('max_length', 255);
    return $fields;
  }

  public function getUnit(): ?Unit {
    $unit = $this->get('unit')->entity;
    return $unit instanceof Unit ? $unit : NULL;
  }

  public function isGlobal(): bool {
    return $this->get('unit')->isEmpty();
  }

}
