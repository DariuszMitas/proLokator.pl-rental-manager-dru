<?php

namespace Drupal\rental_manager\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\rental_manager\Entity\Person;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Creates or edits a person.
 */
class PersonForm extends FormBase {

  public function __construct(private readonly EntityTypeManagerInterface $entityTypeManager) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('entity_type.manager'));
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'rental_manager_person_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?Person $rental_person = NULL): array {
    $form_state->set('person', $rental_person);
    $form['first_name'] = ['#type' => 'textfield', '#title' => $this->t('First name'), '#required' => TRUE, '#default_value' => $rental_person?->get('first_name')->value];
    $form['last_name'] = ['#type' => 'textfield', '#title' => $this->t('Last name'), '#required' => TRUE, '#default_value' => $rental_person?->get('last_name')->value];
    $form['email'] = ['#type' => 'email', '#title' => $this->t('Email'), '#default_value' => $rental_person?->get('email')->value];
    $form['phone'] = ['#type' => 'textfield', '#title' => $this->t('Phone'), '#default_value' => $rental_person?->get('phone')->value];
    $form['address'] = ['#type' => 'textfield', '#title' => $this->t('Address'), '#default_value' => $rental_person?->get('address')->value];
    $form['id_document'] = ['#type' => 'textfield', '#title' => $this->t('Identity document'), '#default_value' => $rental_person?->get('id_document')->value];
    $form['pesel'] = ['#type' => 'textfield', '#title' => $this->t('PESEL'), '#default_value' => $rental_person?->get('pesel')->value];
    $form['actions']['submit'] = ['#type' => 'submit', '#value' => $this->t('Save person')];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $person = $form_state->get('person');
    if (!$person instanceof Person) {
      $person = $this->entityTypeManager->getStorage('rental_person')->create([]);
    }
    foreach (['first_name', 'last_name', 'email', 'phone', 'address', 'id_document', 'pesel'] as $field) {
      $person->set($field, $form_state->getValue($field));
    }
    $person->save();
    $this->messenger()->addStatus($this->t('Person saved.'));
    $form_state->setRedirect('rental_manager.person', ['rental_person' => $person->id()]);
  }

}
