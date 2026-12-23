<?php

namespace Drupal\rental_manager\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\rental_manager\Entity\Unit;
use Drupal\rental_manager\Service\RentalStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Creates or edits a unit.
 */
class UnitForm extends FormBase {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly RentalStorage $storage,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('entity_type.manager'), $container->get('rental_manager.storage'));
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'rental_manager_unit_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?Unit $rental_unit = NULL): array {
    $form_state->set('unit', $rental_unit);
    $people = [];
    foreach ($this->storage->people() as $person) {
      $people[$person->id()] = $person->getDisplayName();
    }
    $form['code'] = ['#type' => 'textfield', '#title' => $this->t('Code'), '#required' => TRUE, '#maxlength' => 8, '#default_value' => $rental_unit?->get('code')->value];
    $form['name'] = ['#type' => 'textfield', '#title' => $this->t('Name'), '#required' => TRUE, '#default_value' => $rental_unit?->get('name')->value];
    $form['type'] = ['#type' => 'select', '#title' => $this->t('Type'), '#options' => Unit::TYPES, '#default_value' => $rental_unit?->get('type')->value ?: 'apartment'];
    $form['address'] = ['#type' => 'textfield', '#title' => $this->t('Address'), '#default_value' => $rental_unit?->get('address')->value];
    $form['city'] = ['#type' => 'textfield', '#title' => $this->t('City'), '#default_value' => $rental_unit?->get('city')->value];
    $form['owner'] = ['#type' => 'select', '#title' => $this->t('Owner'), '#options' => $people, '#required' => TRUE, '#default_value' => $rental_unit?->get('owner')->target_id];
    $form['proxy'] = ['#type' => 'select', '#title' => $this->t('Proxy'), '#options' => ['' => $this->t('- None -')] + $people, '#default_value' => $rental_unit?->get('proxy')->target_id];
    $form['actions']['submit'] = ['#type' => 'submit', '#value' => $this->t('Save unit')];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $unit = $form_state->get('unit');
    if (!$unit instanceof Unit) {
      $unit = $this->entityTypeManager->getStorage('rental_unit')->create([]);
    }
    foreach (['code', 'name', 'type', 'address', 'city', 'owner'] as $field) {
      $unit->set($field, $form_state->getValue($field));
    }
    $unit->set('proxy', $form_state->getValue('proxy') ?: NULL);
    $unit->save();
    $this->messenger()->addStatus($this->t('Unit saved.'));
    $form_state->setRedirect('rental_manager.unit', ['rental_unit' => $unit->id()]);
  }

}
