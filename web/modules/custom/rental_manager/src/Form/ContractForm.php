<?php

namespace Drupal\rental_manager\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\rental_manager\Entity\Contract;
use Drupal\rental_manager\Entity\Unit;
use Drupal\rental_manager\Service\ContractService;
use Drupal\rental_manager\Service\RentalStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Creates or amends a contract.
 */
class ContractForm extends FormBase {

  public function __construct(
    private readonly RentalStorage $storage,
    private readonly ContractService $contracts,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('rental_manager.storage'), $container->get('rental_manager.contracts'));
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'rental_manager_contract_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?Unit $rental_unit = NULL, ?Contract $rental_contract = NULL): array {
    $form_state->set('unit', $rental_unit);
    $form_state->set('contract', $rental_contract);
    $people = ['' => $this->t('- None -')];
    foreach ($this->storage->people() as $person) {
      $people[$person->id()] = $person->getDisplayName();
    }
    $form['tenant'] = ['#type' => 'select', '#title' => $this->t('Tenant'), '#options' => $people, '#default_value' => $rental_contract?->get('tenant')->target_id];
    $form['tenant2'] = ['#type' => 'select', '#title' => $this->t('Second tenant'), '#options' => $people, '#default_value' => $rental_contract?->get('tenant2')->target_id];
    $form['start_date'] = ['#type' => 'date', '#title' => $this->t('Start date'), '#default_value' => $this->dateValue($rental_contract?->get('start_date')->value)];
    $form['end_date'] = ['#type' => 'date', '#title' => $this->t('End date'), '#default_value' => $this->dateValue($rental_contract?->get('end_date')->value)];
    $form['rent_amount'] = ['#type' => 'number', '#title' => $this->t('Rent (PLN)'), '#step' => '0.01', '#default_value' => $rental_contract?->get('rent_amount')->value];
    $form['media_advance'] = ['#type' => 'number', '#title' => $this->t('Media advance (PLN)'), '#step' => '0.01', '#default_value' => $rental_contract?->get('media_advance')->value];
    $form['due_day'] = ['#type' => 'number', '#title' => $this->t('Due day (1-28)'), '#min' => 1, '#max' => 28, '#required' => TRUE, '#default_value' => $rental_contract?->getDueDay() ?: 10];
    $form['deposit_amount'] = ['#type' => 'number', '#title' => $this->t('Deposit (PLN)'), '#step' => '0.01', '#default_value' => $rental_contract?->get('deposit_amount')->value];
    $form['actions']['submit'] = ['#type' => 'submit', '#value' => $this->t('Save contract')];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $due = (int) $form_state->getValue('due_day');
    if ($due < 1 || $due > 28) {
      $form_state->setErrorByName('due_day', $this->t('Due day must be between 1 and 28.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $unit = $form_state->get('unit');
    $contract = $form_state->get('contract');
    try {
      if ($contract instanceof Contract) {
        $contract->set('tenant', $form_state->getValue('tenant') ?: NULL);
        $contract->set('tenant2', $form_state->getValue('tenant2') ?: NULL);
        $contract->set('start_date', $form_state->getValue('start_date') ?: NULL);
        $this->contracts->amend(
          $contract,
          $form_state->getValue('end_date') ?: NULL,
          $this->stringOrNull($form_state->getValue('rent_amount')),
          $this->stringOrNull($form_state->getValue('media_advance')),
          (int) $form_state->getValue('due_day'),
          $this->stringOrNull($form_state->getValue('deposit_amount')),
        );
      }
      else {
        $this->contracts->createActive(
          $unit,
          $form_state->getValue('tenant') ? $this->storage->loadPerson((int) $form_state->getValue('tenant')) : NULL,
          $form_state->getValue('tenant2') ? $this->storage->loadPerson((int) $form_state->getValue('tenant2')) : NULL,
          $form_state->getValue('start_date') ?: NULL,
          $form_state->getValue('end_date') ?: NULL,
          $this->stringOrNull($form_state->getValue('rent_amount')),
          $this->stringOrNull($form_state->getValue('media_advance')),
          (int) $form_state->getValue('due_day'),
          $this->stringOrNull($form_state->getValue('deposit_amount')),
        );
      }
      $this->messenger()->addStatus($this->t('Contract saved.'));
      $form_state->setRedirect('rental_manager.unit', ['rental_unit' => $unit->id()]);
    }
    catch (\Throwable $e) {
      $this->messenger()->addError($e->getMessage());
    }
  }

  private function dateValue(?string $value): ?string {
    return $value ? substr($value, 0, 10) : NULL;
  }

  private function stringOrNull(mixed $value): ?string {
    return $value === NULL || $value === '' ? NULL : (string) $value;
  }

}
