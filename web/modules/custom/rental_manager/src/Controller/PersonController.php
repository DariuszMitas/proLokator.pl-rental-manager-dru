<?php

namespace Drupal\rental_manager\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Form\FormBuilderInterface;
use Drupal\Core\Url;
use Drupal\rental_manager\Entity\Person;
use Drupal\rental_manager\Form\NoteForm;
use Drupal\rental_manager\Service\ArchiveService;
use Drupal\rental_manager\Service\RentalStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Person list and person page.
 */
class PersonController extends ControllerBase {

  public function __construct(
    private readonly RentalStorage $rentalStorage,
    private readonly ArchiveService $archive,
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
      $container->get('rental_manager.archive'),
      $container->get('form_builder'),
    );
  }

  public function list(Request $request): array {
    $archived = $request->query->getBoolean('archived');
    $rows = [];
    foreach ($this->rentalStorage->people($archived) as $person) {
      $rows[] = [
        'name' => $person->getDisplayName(),
        'email' => $person->get('email')->value,
        'url' => Url::fromRoute('rental_manager.person', ['rental_person' => $person->id()])->toString(),
      ];
    }
    return [
      '#theme' => 'rental_people',
      '#rows' => $rows,
      '#archived' => $archived,
      '#attached' => ['library' => ['rental_manager/ui']],
      '#cache' => ['max-age' => 0],
    ];
  }

  public function title(Person $rental_person): string {
    return $rental_person->getDisplayName();
  }

  public function page(Person $rental_person): array {
    $units = [];
    foreach ($this->rentalStorage->unitsForPerson($rental_person) as $unit) {
      $units[] = [
        'name' => $unit->label(),
        'url' => Url::fromRoute('rental_manager.unit', ['rental_unit' => $unit->id()])->toString(),
      ];
    }
    foreach ($this->rentalStorage->contractsForPerson($rental_person) as $contract) {
      $unit = $contract->getUnit();
      if ($unit) {
        $units[] = [
          'name' => $unit->label(),
          'url' => Url::fromRoute('rental_manager.unit', ['rental_unit' => $unit->id()])->toString(),
        ];
      }
    }
    $notes = [];
    foreach ($this->rentalStorage->notes('person', (int) $rental_person->id()) as $note) {
      $author = $note->get('author')->entity;
      $notes[] = [
        'body' => $note->get('body')->value,
        'author' => $author ? $author->getDisplayName() : '',
        'created' => date('Y-m-d H:i', (int) $note->get('created')->value),
      ];
    }
    return [
      '#theme' => 'rental_person',
      '#person' => [
        'id' => $rental_person->id(),
        'name' => $rental_person->getDisplayName(),
        'email' => $rental_person->get('email')->value,
        'phone' => $rental_person->get('phone')->value,
        'address' => $rental_person->get('address')->value,
        'archived' => $rental_person->isArchived(),
      ],
      '#units' => $units,
      '#notes' => $notes,
      '#note_form' => $this->formBuilder->getForm(NoteForm::class, 'person', (int) $rental_person->id(), 'rental_manager.person'),
      '#archive_block' => $this->archive->canArchivePerson($rental_person),
      '#archive_url' => $this->csrfUrl('rental_manager.person_archive', ['rental_person' => $rental_person->id()]),
      '#restore_url' => $this->csrfUrl('rental_manager.person_restore', ['rental_person' => $rental_person->id()]),
      '#attached' => ['library' => ['rental_manager/ui']],
      '#cache' => ['max-age' => 0],
    ];
  }

  private function csrfUrl(string $route, array $params): string {
    $url = Url::fromRoute($route, $params);
    $token = \Drupal::csrfToken()->get($url->getInternalPath());
    return $url->setOption('query', ['token' => $token])->toString();
  }

  public function archive(Person $rental_person): RedirectResponse {
    try {
      $this->archive->archivePerson($rental_person);
      $this->messenger()->addStatus($this->t('Person archived.'));
    }
    catch (\Throwable $e) {
      $this->messenger()->addError($e->getMessage());
    }
    return $this->redirect('rental_manager.person', ['rental_person' => $rental_person->id()]);
  }

  public function restore(Person $rental_person): RedirectResponse {
    $this->archive->restorePerson($rental_person);
    $this->messenger()->addStatus($this->t('Person restored.'));
    return $this->redirect('rental_manager.person', ['rental_person' => $rental_person->id()]);
  }

}
