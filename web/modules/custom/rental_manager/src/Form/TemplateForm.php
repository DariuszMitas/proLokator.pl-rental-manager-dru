<?php

namespace Drupal\rental_manager\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\rental_manager\Entity\Unit;
use Drupal\rental_manager\Service\DocumentGenerator;
use Drupal\rental_manager\Service\RentalStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Uploads a global or unit DOCX template.
 */
class TemplateForm extends FormBase {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly RentalStorage $storage,
    private readonly DocumentGenerator $generator,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('rental_manager.storage'),
      $container->get('rental_manager.generator'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'rental_manager_template_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?Unit $rental_unit = NULL): array {
    $form_state->set('unit', $rental_unit);
    $form['#attributes']['enctype'] = 'multipart/form-data';
    $form['type'] = ['#type' => 'select', '#title' => $this->t('Type'), '#options' => ['UMOWA' => $this->t('Lease'), 'ANEKS' => $this->t('Amendment')]];
    $form['name'] = ['#type' => 'textfield', '#title' => $this->t('Name'), '#required' => TRUE];
    if (!$rental_unit) {
      $units = ['' => $this->t('Global')];
      foreach ($this->storage->units() as $unit) {
        $units[$unit->id()] = $unit->label();
      }
      $form['unit'] = ['#type' => 'select', '#title' => $this->t('Unit'), '#options' => $units];
    }
    $form['file'] = ['#type' => 'file', '#title' => $this->t('DOCX file'), '#required' => TRUE];
    $form['actions']['submit'] = ['#type' => 'submit', '#value' => $this->t('Upload template')];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $upload = $this->getRequest()->files->get('files');
    $file = is_array($upload) ? ($upload['file'] ?? NULL) : NULL;
    if (!$file || !$file->isValid()) {
      $form_state->setErrorByName('file', $this->t('A DOCX file is required.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $unit = $form_state->get('unit');
    $unitId = $unit?->id() ?: ($form_state->getValue('unit') ?: NULL);
    $upload = $this->getRequest()->files->get('files')['file'];
    /** @var \Drupal\rental_manager\Entity\DocumentTemplate $template */
    $template = $this->entityTypeManager->getStorage('rental_document_template')->create([
      'type' => $form_state->getValue('type'),
      'name' => $form_state->getValue('name'),
      'unit' => $unitId,
      'storage_path' => 'pending',
    ]);
    $this->generator->storeUploadedTemplate($template, $upload->getRealPath(), $upload->getClientOriginalName());
    $template->save();
    $this->messenger()->addStatus($this->t('Template uploaded.'));
    $form_state->setRedirect('rental_manager.templates');
  }

}
