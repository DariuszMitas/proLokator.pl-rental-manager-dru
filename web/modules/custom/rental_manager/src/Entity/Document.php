<?php

namespace Drupal\rental_manager\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\rental_manager\Access\AdminAccessControlHandler;

/**
 * A unit document with an optional private file.
 */
#[ContentEntityType(
  id: 'rental_document',
  label: new TranslatableMarkup('Document'),
  entity_keys: [
    'id' => 'id',
    'uuid' => 'uuid',
    'label' => 'title',
  ],
  handlers: [
    'access' => AdminAccessControlHandler::class,
  ],
  admin_permission: 'access rental manager',
  base_table: 'rental_document',
)]
class Document extends ContentEntityBase {

  public const TYPES = [
    'UMOWA' => 'Lease',
    'ANEKS' => 'Amendment',
    'PROTOKOL' => 'Protocol',
    'INNE' => 'Other',
  ];

  public const STATUS_DRAFT = 'draft';
  public const STATUS_GENERATED = 'generated';
  public const STATUS_UPLOADED = 'uploaded';

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {
    $fields = parent::baseFieldDefinitions($entity_type);
    $fields['unit'] = BaseFieldDefinition::create('entity_reference')->setLabel(new TranslatableMarkup('Unit'))->setSetting('target_type', 'rental_unit')->setRequired(TRUE);
    $fields['contract'] = BaseFieldDefinition::create('entity_reference')->setLabel(new TranslatableMarkup('Contract'))->setSetting('target_type', 'rental_contract');
    $fields['template'] = BaseFieldDefinition::create('entity_reference')->setLabel(new TranslatableMarkup('Template'))->setSetting('target_type', 'rental_document_template');
    $fields['type'] = BaseFieldDefinition::create('list_string')->setLabel(new TranslatableMarkup('Type'))->setSetting('allowed_values', self::TYPES)->setDefaultValue('INNE');
    $fields['title'] = BaseFieldDefinition::create('string')->setLabel(new TranslatableMarkup('Title'))->setRequired(TRUE)->setSetting('max_length', 255);
    $fields['storage_path'] = BaseFieldDefinition::create('string')->setLabel(new TranslatableMarkup('Storage path'))->setSetting('max_length', 255);
    $fields['original_name'] = BaseFieldDefinition::create('string')->setLabel(new TranslatableMarkup('Original name'))->setSetting('max_length', 255);
    $fields['mime_type'] = BaseFieldDefinition::create('string')->setLabel(new TranslatableMarkup('MIME type'))->setSetting('max_length', 120);
    $fields['file_size'] = BaseFieldDefinition::create('integer')->setLabel(new TranslatableMarkup('Size'));
    $fields['issued_on'] = BaseFieldDefinition::create('datetime')->setLabel(new TranslatableMarkup('Issued on'))->setSetting('datetime_type', 'date');
    $fields['status'] = BaseFieldDefinition::create('string')->setLabel(new TranslatableMarkup('Status'))->setDefaultValue(self::STATUS_DRAFT)->setSetting('max_length', 32);
    $fields['uploaded_at'] = BaseFieldDefinition::create('datetime')->setLabel(new TranslatableMarkup('Uploaded at'))->setSetting('datetime_type', 'datetime');
    return $fields;
  }

  public function hasFile(): bool {
    return (string) $this->get('storage_path')->value !== '';
  }

  public function getUnit(): ?Unit {
    $unit = $this->get('unit')->entity;
    return $unit instanceof Unit ? $unit : NULL;
  }

}
