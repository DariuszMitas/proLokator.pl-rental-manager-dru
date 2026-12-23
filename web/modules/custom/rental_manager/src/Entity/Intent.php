<?php

namespace Drupal\rental_manager\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\rental_manager\Access\AdminAccessControlHandler;

/**
 * A draft API intent that changes data only after confirm.
 */
#[ContentEntityType(
  id: 'rental_intent',
  label: new TranslatableMarkup('Intent'),
  entity_keys: [
    'id' => 'id',
    'uuid' => 'uuid',
    'label' => 'action',
  ],
  handlers: [
    'access' => AdminAccessControlHandler::class,
  ],
  admin_permission: 'access rental manager',
  base_table: 'rental_intent',
)]
class Intent extends ContentEntityBase {

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {
    $fields = parent::baseFieldDefinitions($entity_type);
    $fields['action'] = BaseFieldDefinition::create('string')->setLabel(new TranslatableMarkup('Action'))->setRequired(TRUE)->setSetting('max_length', 64);
    $fields['payload'] = BaseFieldDefinition::create('string_long')->setLabel(new TranslatableMarkup('Payload'));
    $fields['draft'] = BaseFieldDefinition::create('string_long')->setLabel(new TranslatableMarkup('Draft'));
    $fields['confirmed_at'] = BaseFieldDefinition::create('datetime')->setLabel(new TranslatableMarkup('Confirmed at'))->setSetting('datetime_type', 'datetime');
    return $fields;
  }

  /**
   * @return array<string, mixed>
   */
  public function getPayload(): array {
    $data = json_decode((string) $this->get('payload')->value, TRUE);
    return is_array($data) ? $data : [];
  }

  /**
   * @return array<string, mixed>
   */
  public function getDraft(): array {
    $data = json_decode((string) $this->get('draft')->value, TRUE);
    return is_array($data) ? $data : [];
  }

  public function isConfirmed(): bool {
    return !$this->get('confirmed_at')->isEmpty();
  }

}
