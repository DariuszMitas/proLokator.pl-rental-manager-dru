<?php

namespace Drupal\rental_manager\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Form\FormBuilderInterface;
use Drupal\Core\Url;
use Drupal\rental_manager\Entity\Document;
use Drupal\rental_manager\Entity\DocumentTemplate;
use Drupal\rental_manager\Form\NoteForm;
use Drupal\rental_manager\Service\ContextBuilder;
use Drupal\rental_manager\Service\DocumentGenerator;
use Drupal\rental_manager\Service\RentalStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Documents, templates, and private downloads.
 */
class DocumentController extends ControllerBase {

  public function __construct(
    private readonly RentalStorage $rentalStorage,
    private readonly DocumentGenerator $generator,
    private readonly ContextBuilder $context,
    FormBuilderInterface $formBuilder,
  ) {
    $this->formBuilder = $formBuilder;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('rental_manager.storage'),
      $container->get('rental_manager.generator'),
      $container->get('rental_manager.context'),
      $container->get('form_builder'),
    );
  }

  public function list(): array {
    $rows = [];
    foreach ($this->rentalStorage->documents() as $document) {
      $rows[] = [
        'title' => $document->label(),
        'unit' => $document->getUnit()?->label(),
        'type' => $document->get('type')->value,
        'url' => Url::fromRoute('rental_manager.document', ['rental_document' => $document->id()])->toString(),
      ];
    }
    return [
      '#theme' => 'rental_documents',
      '#rows' => $rows,
      '#attached' => ['library' => ['rental_manager/ui']],
      '#cache' => ['max-age' => 0],
    ];
  }

  public function page(Document $rental_document): array {
    $notes = [];
    foreach ($this->rentalStorage->notes('document', (int) $rental_document->id()) as $note) {
      $author = $note->get('author')->entity;
      $notes[] = [
        'body' => $note->get('body')->value,
        'author' => $author ? $author->getDisplayName() : '',
        'created' => date('Y-m-d H:i', (int) $note->get('created')->value),
      ];
    }
    return [
      '#theme' => 'rental_document',
      '#document' => [
        'id' => $rental_document->id(),
        'title' => $rental_document->label(),
        'type' => $rental_document->get('type')->value,
        'has_file' => $rental_document->hasFile(),
        'unit' => $rental_document->getUnit()?->label(),
        'download' => Url::fromRoute('rental_manager.document_download', ['rental_document' => $rental_document->id()])->toString(),
        'delete' => $this->csrfUrl('rental_manager.document_delete', ['rental_document' => $rental_document->id()]),
      ],
      '#notes' => $notes,
      '#note_form' => $this->formBuilder->getForm(NoteForm::class, 'document', (int) $rental_document->id(), 'rental_manager.document'),
      '#attached' => ['library' => ['rental_manager/ui']],
      '#cache' => ['max-age' => 0],
    ];
  }

  public function download(Document $rental_document): BinaryFileResponse {
    $path = $this->generator->absoluteDocumentPath($rental_document);
    if (!$path || !is_file($path)) {
      throw new NotFoundHttpException();
    }
    $response = new BinaryFileResponse($path);
    $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $rental_document->get('original_name')->value ?: basename($path));
    return $response;
  }

  public function delete(Document $rental_document): RedirectResponse {
    $unitId = (int) $rental_document->get('unit')->target_id;
    $path = $this->generator->absoluteDocumentPath($rental_document);
    if ($path && is_file($path)) {
      @unlink($path);
    }
    $rental_document->delete();
    $this->messenger()->addStatus($this->t('Document deleted.'));
    return $this->redirect('rental_manager.unit', ['rental_unit' => $unitId]);
  }

  public function templates(): array {
    $rows = [];
    foreach ($this->rentalStorage->templates() as $template) {
      $rows[] = [
        'id' => $template->id(),
        'name' => $template->label(),
        'type' => $template->get('type')->value,
        'scope' => $template->isGlobal() ? 'Global' : ($template->getUnit()?->label() ?: ''),
        'download' => Url::fromRoute('rental_manager.template_download', ['rental_document_template' => $template->id()])->toString(),
        'delete' => $this->csrfUrl('rental_manager.template_delete', ['rental_document_template' => $template->id()]),
      ];
    }
    return [
      '#theme' => 'rental_templates',
      '#rows' => $rows,
      '#catalog' => $this->context->placeholderCatalog(),
      '#attached' => ['library' => ['rental_manager/ui']],
      '#cache' => ['max-age' => 0],
    ];
  }

  public function downloadTemplate(DocumentTemplate $rental_document_template): BinaryFileResponse {
    $path = $this->generator->absoluteTemplatePath($rental_document_template);
    if (!is_file($path)) {
      throw new NotFoundHttpException();
    }
    $response = new BinaryFileResponse($path);
    $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, basename($path));
    return $response;
  }

  public function deleteTemplate(DocumentTemplate $rental_document_template): RedirectResponse {
    $path = $this->generator->absoluteTemplatePath($rental_document_template);
    if (is_file($path)) {
      @unlink($path);
    }
    $rental_document_template->delete();
    $this->messenger()->addStatus($this->t('Template deleted.'));
    return $this->redirect('rental_manager.templates');
  }

  private function csrfUrl(string $route, array $params): string {
    $url = Url::fromRoute($route, $params);
    $token = \Drupal::csrfToken()->get($url->getInternalPath());
    return $url->setOption('query', ['token' => $token])->toString();
  }

}
