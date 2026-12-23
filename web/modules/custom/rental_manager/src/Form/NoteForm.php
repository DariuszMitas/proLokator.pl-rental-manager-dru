<?php

namespace Drupal\rental_manager\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\rental_manager\Service\NoteService;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Adds a note to a rental record.
 */
class NoteForm extends FormBase {

  public function __construct(private readonly NoteService $notes) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('rental_manager.notes'));
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'rental_manager_note_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, string $target = '', int $target_id = 0, string $redirect = '', array $redirect_params = []): array {
    $form_state->set('target', $target);
    $form_state->set('target_id', $target_id);
    $form_state->set('redirect', $redirect);
    $form_state->set('redirect_params', $redirect_params);
    $form['body'] = ['#type' => 'textarea', '#title' => $this->t('Note'), '#required' => TRUE, '#rows' => 2];
    $form['actions']['submit'] = ['#type' => 'submit', '#value' => $this->t('Add note')];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    if (trim((string) $form_state->getValue('body')) === '') {
      $form_state->setErrorByName('body', $this->t('Note body is required.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    try {
      $this->notes->add((string) $form_state->getValue('body'), [
        $form_state->get('target') => $form_state->get('target_id'),
      ]);
      $this->messenger()->addStatus($this->t('Note saved.'));
      $route = (string) $form_state->get('redirect');
      if ($route !== '') {
        $params = $form_state->get('redirect_params') ?: match ($form_state->get('target')) {
          'person' => ['rental_person' => $form_state->get('target_id')],
          'unit' => ['rental_unit' => $form_state->get('target_id')],
          'document' => ['rental_document' => $form_state->get('target_id')],
          default => [],
        };
        $form_state->setRedirect($route, $params);
      }
    }
    catch (\Throwable $e) {
      $this->messenger()->addError($e->getMessage());
    }
  }

}
