<?php

namespace Drupal\rental_manager\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\rental_manager\Entity\Document;
use Drupal\rental_manager\Entity\Unit;
use Drupal\rental_manager\Service\DocumentGenerator;
use Drupal\rental_manager\Service\RentalStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Adds a document with an optional file.
 */
class DocumentForm extends FormBase {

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
    return 'rental_manager_document_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?Unit $rental_unit = NULL): array {
    $form_state->set('unit', $rental_unit);
    $form['#attributes']['enctype'] = 'multipart/form-data';
    $form['type'] = ['#type' => 'select', '#title' => $this->t('Type'), '#options' => Document::TYPES, '#default_value' => 'PROTOKOL'];
    $form['title'] = ['#type' => 'textfield', '#title' => $this->t('Title'), '#required' => TRUE];
    $form['file'] = ['#type' => 'file', '#title' => $this->t('File')];
    $form['actions']['submit'] = ['#type' => 'submit', '#value' => $this->t('Save document')];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $unit = $form_state->get('unit');
    $contract = $this->storage->currentContract($unit);
    /** @var \Drupal\rental_manager\Entity\Document $document */
    $document = $this->entityTypeManager->getStorage('rental_document')->create([
      'unit' => $unit->id(),
      'contract' => $contract?->id(),
      'type' => $form_state->getValue('type'),
      'title' => $form_state->getValue('title'),
      'status' => Document::STATUS_DRAFT,
    ]);
    $upload = $this->getRequest()->files->get('files');
    $file = is_array($upload) ? ($upload['file'] ?? NULL) : NULL;
    if ($file && $file->isValid()) {
      $this->generator->storeUploadedDocument($document, $file->getRealPath(), $file->getClientOriginalName(), $file->getMimeType() ?: 'application/octet-stream');
    }
    $document->save();
    $this->messenger()->addStatus($this->t('Document saved.'));
    $form_state->setRedirect('rental_manager.unit', ['rental_unit' => $unit->id()]);
  }

}
