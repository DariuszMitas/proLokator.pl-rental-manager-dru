<?php

namespace Drupal\rental_manager\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\rental_manager\Access\AdminAccessControlHandler;

/**
 * A paid month flag on one contract.
 */
#[ContentEntityType(
  id: 'rental_payment_month',
  label: new TranslatableMarkup('Payment month'),
  entity_keys: [
    'id' => 'id',
    'uuid' => 'uuid',
    'label' => 'id',
  ],
  handlers: [
    'access' => AdminAccessControlHandler::class,
  ],
  admin_permission: 'access rental manager',
  base_table: 'rental_payment_month',
)]
class PaymentMonth extends ContentEntityBase {

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {
    $fields = parent::baseFieldDefinitions($entity_type);
    $fields['contract'] = BaseFieldDefinition::create('entity_reference')->setLabel(new TranslatableMarkup('Contract'))->setSetting('target_type', 'rental_contract')->setRequired(TRUE);
    $fields['year'] = BaseFieldDefinition::create('integer')->setLabel(new TranslatableMarkup('Year'))->setRequired(TRUE);
    $fields['month'] = BaseFieldDefinition::create('integer')->setLabel(new TranslatableMarkup('Month'))->setRequired(TRUE);
    $fields['paid_at'] = BaseFieldDefinition::create('datetime')->setLabel(new TranslatableMarkup('Paid at'))->setSetting('datetime_type', 'date');
    $fields['amount'] = BaseFieldDefinition::create('decimal')->setLabel(new TranslatableMarkup('Amount'))->setSetting('precision', 10)->setSetting('scale', 2);
    return $fields;
  }

}
