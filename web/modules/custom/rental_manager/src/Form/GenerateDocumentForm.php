<?php

namespace Drupal\rental_manager\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\rental_manager\Service\ContractService;
use Drupal\rental_manager\Service\DocumentGenerator;
use Drupal\rental_manager\Service\RentalStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Generates a lease or amendment from a local template.
 */
class GenerateDocumentForm extends FormBase {

  public function __construct(
    private readonly RentalStorage $storage,
    private readonly ContractService $contracts,
    private readonly DocumentGenerator $generator,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('rental_manager.storage'),
      $container->get('rental_manager.contracts'),
      $container->get('rental_manager.generator'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'rental_manager_generate_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $request = $this->getRequest();
    $unitId = (int) $request?->query->get('unit');
    $typePref = strtoupper((string) $request?->query->get('type', 'UMOWA'));
    $units = [];
    foreach ($this->storage->units() as $unit) {
      $units[$unit->id()] = $unit->get('code')->value . ' · ' . $unit->label();
    }
    $people = ['' => $this->t('- None -')];
    foreach ($this->storage->people() as $person) {
      $people[$person->id()] = $person->getDisplayName();
    }
    $current = $unitId ? $this->storage->loadUnit($unitId) : NULL;
    $contract = $current ? $this->storage->currentContract($current) : NULL;

    $form['help'] = ['#markup' => '<p>' . $this->t('Values come from the database. A lease creates a contract when the unit is vacant. An amendment updates the current contract.') . '</p>'];
    $form['unit'] = ['#type' => 'select', '#title' => $this->t('Unit'), '#options' => $units, '#required' => TRUE, '#default_value' => $unitId ?: NULL];
    $form['type'] = ['#type' => 'select', '#title' => $this->t('Document type'), '#options' => ['UMOWA' => $this->t('Lease'), 'ANEKS' => $this->t('Amendment')], '#default_value' => in_array($typePref, ['UMOWA', 'ANEKS'], TRUE) ? $typePref : 'UMOWA'];
    $form['tenant'] = ['#type' => 'select', '#title' => $this->t('Tenant'), '#options' => $people, '#default_value' => $contract?->get('tenant')->target_id];
    $form['tenant2'] = ['#type' => 'select', '#title' => $this->t('Second tenant'), '#options' => $people, '#default_value' => $contract?->get('tenant2')->target_id];
    $form['start_date'] = ['#type' => 'date', '#title' => $this->t('Start date'), '#default_value' => $contract ? substr((string) $contract->get('start_date')->value, 0, 10) : ''];
    $form['end_date'] = ['#type' => 'date', '#title' => $this->t('End date'), '#default_value' => $contract ? substr((string) $contract->get('end_date')->value, 0, 10) : ''];
    $form['rent_amount'] = ['#type' => 'number', '#title' => $this->t('Rent (PLN)'), '#step' => '0.01', '#default_value' => $contract?->get('rent_amount')->value];
    $form['media_advance'] = ['#type' => 'number', '#title' => $this->t('Media advance (PLN)'), '#step' => '0.01', '#default_value' => $contract?->get('media_advance')->value];
    $form['due_day'] = ['#type' => 'number', '#title' => $this->t('Due day (1-28)'), '#min' => 1, '#max' => 28, '#default_value' => $contract?->getDueDay() ?: 10];
    $form['deposit_amount'] = ['#type' => 'number', '#title' => $this->t('Deposit (PLN)'), '#step' => '0.01', '#default_value' => $contract?->get('deposit_amount')->value];
    $form['actions']['submit'] = ['#type' => 'submit', '#value' => $this->t('Generate DOCX')];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $due = $form_state->getValue('due_day');
    if ($due !== NULL && $due !== '' && ((int) $due < 1 || (int) $due > 28)) {
      $form_state->setErrorByName('due_day', $this->t('Due day must be between 1 and 28.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $unit = $this->storage->loadUnit((int) $form_state->getValue('unit'));
    if (!$unit) {
      $this->messenger()->addError($this->t('Unit not found.'));
      return;
    }
    $type = strtoupper((string) $form_state->getValue('type'));
    $current = $this->storage->currentContract($unit);
    try {
      if ($type === 'ANEKS') {
        if (!$current) {
          throw new \RuntimeException('An active contract is required to generate an amendment.');
        }
        $this->contracts->amend(
          $current,
          $form_state->getValue('end_date') ?: NULL,
          $this->stringOrNull($form_state->getValue('rent_amount')),
          $this->stringOrNull($form_state->getValue('media_advance')),
          $form_state->getValue('due_day') !== '' ? (int) $form_state->getValue('due_day') : NULL,
          $this->stringOrNull($form_state->getValue('deposit_amount')),
        );
        $doc = $this->generator->generate($unit, $current, 'ANEKS');
      }
      else {
        if (!$current) {
          $current = $this->contracts->createActive(
            $unit,
            $form_state->getValue('tenant') ? $this->storage->loadPerson((int) $form_state->getValue('tenant')) : NULL,
            $form_state->getValue('tenant2') ? $this->storage->loadPerson((int) $form_state->getValue('tenant2')) : NULL,
            $form_state->getValue('start_date') ?: NULL,
            $form_state->getValue('end_date') ?: NULL,
            $this->stringOrNull($form_state->getValue('rent_amount')),
            $this->stringOrNull($form_state->getValue('media_advance')),
            (int) ($form_state->getValue('due_day') ?: 10),
            $this->stringOrNull($form_state->getValue('deposit_amount')),
          );
        }
        else {
          $current->set('tenant', $form_state->getValue('tenant') ?: $current->get('tenant')->target_id);
          $current->set('tenant2', $form_state->getValue('tenant2') ?: NULL);
          if ($form_state->getValue('start_date')) {
            $current->set('start_date', $form_state->getValue('start_date'));
          }
          $this->contracts->amend(
            $current,
            $form_state->getValue('end_date') ?: NULL,
            $this->stringOrNull($form_state->getValue('rent_amount')),
            $this->stringOrNull($form_state->getValue('media_advance')),
            $form_state->getValue('due_day') !== '' ? (int) $form_state->getValue('due_day') : NULL,
            $this->stringOrNull($form_state->getValue('deposit_amount')),
          );
        }
        $doc = $this->generator->generate($unit, $current, 'UMOWA');
      }
      $this->messenger()->addStatus($this->t('Document generated.'));
      $form_state->setRedirect('rental_manager.document_download', ['rental_document' => $doc->id()]);
    }
    catch (\Throwable $e) {
      $this->messenger()->addError($e->getMessage());
    }
  }

  private function stringOrNull(mixed $value): ?string {
    return $value === NULL || $value === '' ? NULL : (string) $value;
  }

}
