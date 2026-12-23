<?php

namespace Drupal\rental_manager\Service;

use Drupal\rental_manager\Entity\Contract;
use Drupal\rental_manager\Entity\Person;
use Drupal\rental_manager\Entity\Unit;

/**
 * Builds DOCX placeholder values from rental records.
 */
class ContextBuilder {

  public function __construct(private readonly DemoClock $clock) {}

  /**
   * @return array<string, string>
   */
  public function forDocument(Unit $unit, ?Contract $contract, string $type = 'UMOWA'): array {
    $today = $this->clock->now();
    $values = [
      'today' => $today->format('Y-m-d'),
      'document_type' => $type,
      'document_issued_on' => $today->format('Y-m-d'),
      'unit_code' => (string) $unit->get('code')->value,
      'unit_name' => (string) $unit->get('name')->value,
      'unit_address' => (string) $unit->get('address')->value,
      'unit_city' => (string) $unit->get('city')->value,
      'unit_type' => $unit->getTypeLabel(),
      'contract_start' => $this->date($contract?->get('start_date')->value),
      'contract_end' => $this->date($contract?->get('end_date')->value),
      'contract_rent' => $this->money($contract?->get('rent_amount')->value),
      'contract_media' => $this->money($contract?->get('media_advance')->value),
      'contract_due_day' => $contract ? (string) $contract->getDueDay() : '',
      'contract_deposit' => $this->money($contract?->get('deposit_amount')->value),
      'contract_monthly' => $contract ? $this->money($contract->expectedMonthly()) : '',
    ];

    foreach ([
      'owner' => $unit->getOwner(),
      'proxy' => $unit->getProxy(),
      'tenant' => $contract?->getTenant(),
      'tenant2' => $contract?->getTenant2(),
    ] as $prefix => $person) {
      $values += $this->personValues($prefix, $person);
    }

    return $values;
  }

  /**
   * @return list<array{id: string, title: string, items: list<array{key: string, label: string}>}>
   */
  public function placeholderCatalog(): array {
    $personItems = static function (string $prefix): array {
      $fields = [
        'name' => 'Full name',
        'first_name' => 'First name',
        'last_name' => 'Last name',
        'id_document' => 'Identity document',
        'pesel' => 'PESEL',
        'address' => 'Address',
        'email' => 'Email',
        'phone' => 'Phone',
      ];
      $items = [];
      foreach ($fields as $suffix => $label) {
        $items[] = ['key' => $prefix . '_' . $suffix, 'label' => $label];
      }
      return $items;
    };

    return [
      ['id' => 'owner', 'title' => 'Owner', 'items' => $personItems('owner')],
      ['id' => 'proxy', 'title' => 'Proxy', 'items' => $personItems('proxy')],
      ['id' => 'tenant', 'title' => 'Tenant', 'items' => $personItems('tenant')],
      ['id' => 'tenant2', 'title' => 'Second tenant', 'items' => $personItems('tenant2')],
      ['id' => 'unit', 'title' => 'Unit', 'items' => [
        ['key' => 'unit_code', 'label' => 'Unit code'],
        ['key' => 'unit_name', 'label' => 'Unit name'],
        ['key' => 'unit_address', 'label' => 'Address'],
        ['key' => 'unit_city', 'label' => 'City'],
        ['key' => 'unit_type', 'label' => 'Unit type'],
      ]],
      ['id' => 'contract', 'title' => 'Contract', 'items' => [
        ['key' => 'contract_start', 'label' => 'Start date'],
        ['key' => 'contract_end', 'label' => 'End date'],
        ['key' => 'contract_rent', 'label' => 'Rent'],
        ['key' => 'contract_media', 'label' => 'Media advance'],
        ['key' => 'contract_monthly', 'label' => 'Monthly total'],
        ['key' => 'contract_due_day', 'label' => 'Due day'],
        ['key' => 'contract_deposit', 'label' => 'Deposit'],
        ['key' => 'today', 'label' => 'Today'],
      ]],
    ];
  }

  /**
   * @return array<string, string>
   */
  private function personValues(string $prefix, ?Person $person): array {
    return [
      $prefix . '_name' => $person?->getDisplayName() ?? '',
      $prefix . '_first_name' => $person ? (string) $person->get('first_name')->value : '',
      $prefix . '_last_name' => $person ? (string) $person->get('last_name')->value : '',
      $prefix . '_id_document' => $person ? (string) $person->get('id_document')->value : '',
      $prefix . '_pesel' => $person ? (string) $person->get('pesel')->value : '',
      $prefix . '_address' => $person ? (string) $person->get('address')->value : '',
      $prefix . '_email' => $person ? (string) $person->get('email')->value : '',
      $prefix . '_phone' => $person ? (string) $person->get('phone')->value : '',
    ];
  }

  private function date(?string $value): string {
    if (!$value) {
      return '';
    }
    return substr($value, 0, 10);
  }

  private function money(mixed $value): string {
    if ($value === NULL || $value === '') {
      return '';
    }
    return number_format((float) $value, 2, '.', '');
  }

}
