<?php

namespace Drupal\rental_manager\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Form\FormBuilderInterface;
use Drupal\Core\Url;
use Drupal\rental_manager\Entity\Unit;
use Drupal\rental_manager\Form\NoteForm;
use Drupal\rental_manager\Service\ArchiveService;
use Drupal\rental_manager\Service\ContractService;
use Drupal\rental_manager\Service\PaymentMonthService;
use Drupal\rental_manager\Service\PortfolioService;
use Drupal\rental_manager\Service\RentalStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Unit card and unit actions.
 */
class UnitController extends ControllerBase {

  public function __construct(
    private readonly RentalStorage $rentalStorage,
    private readonly PaymentMonthService $payments,
    private readonly PortfolioService $portfolio,
    private readonly ArchiveService $archive,
    private readonly ContractService $contracts,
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
      $container->get('rental_manager.payments'),
      $container->get('rental_manager.portfolio'),
      $container->get('rental_manager.archive'),
      $container->get('rental_manager.contracts'),
      $container->get('form_builder'),
    );
  }

  /**
   * Unit card title.
   */
  public function title(Unit $rental_unit): string {
    return $rental_unit->label();
  }

  /**
   * Unit card.
   */
  public function card(Unit $rental_unit): array {
    $contract = $this->rentalStorage->currentContract($rental_unit);
    $year = $this->portfolio->currentYear();
    $months = [];
    for ($month = 1; $month <= 12; $month++) {
      $paid = $contract ? $this->payments->isPaid($contract, $year, $month) : FALSE;
      $months[] = [
        'label' => sprintf('%02d', $month),
        'paid' => $paid,
        'url' => $this->csrfUrl('rental_manager.payment_toggle', [
          'rental_unit' => $rental_unit->id(),
          'year' => $year,
          'month' => $month,
        ]),
      ];
    }
    $history = [];
    foreach ($this->rentalStorage->contractsForUnit($rental_unit) as $item) {
      $history[] = [
        'status' => $item->get('status')->value,
        'tenant' => $item->tenantLabel() ?: '—',
        'start' => substr((string) $item->get('start_date')->value, 0, 10),
        'end' => substr((string) $item->get('end_date')->value, 0, 10),
      ];
    }
    $documents = [];
    foreach ($this->rentalStorage->documents($rental_unit) as $document) {
      $documents[] = [
        'title' => $document->label(),
        'type' => $document->get('type')->value,
        'has_file' => $document->hasFile(),
        'url' => Url::fromRoute('rental_manager.document', ['rental_document' => $document->id()])->toString(),
        'download' => Url::fromRoute('rental_manager.document_download', ['rental_document' => $document->id()])->toString(),
      ];
    }
    $templates = [];
    foreach ($this->rentalStorage->templates($rental_unit) as $template) {
      $templates[] = [
        'name' => $template->label(),
        'type' => $template->get('type')->value,
        'global' => $template->isGlobal(),
        'download' => Url::fromRoute('rental_manager.template_download', ['rental_document_template' => $template->id()])->toString(),
      ];
    }
    $notes = [];
    foreach ($this->rentalStorage->notes('unit', (int) $rental_unit->id()) as $note) {
      $author = $note->get('author')->entity;
      $notes[] = [
        'body' => $note->get('body')->value,
        'author' => $author ? $author->getDisplayName() : '',
        'created' => date('Y-m-d H:i', (int) $note->get('created')->value),
      ];
    }
    $contractNotes = [];
    if ($contract) {
      foreach ($this->rentalStorage->notes('contract', (int) $contract->id()) as $note) {
        $author = $note->get('author')->entity;
        $contractNotes[] = [
          'body' => $note->get('body')->value,
          'author' => $author ? $author->getDisplayName() : '',
          'created' => date('Y-m-d H:i', (int) $note->get('created')->value),
        ];
      }
    }

    return [
      '#theme' => 'rental_unit_card',
      '#unit' => [
        'id' => $rental_unit->id(),
        'name' => $rental_unit->label(),
        'code' => $rental_unit->get('code')->value,
        'type' => $rental_unit->getTypeLabel(),
        'address' => $rental_unit->get('address')->value,
        'city' => $rental_unit->get('city')->value,
        'archived' => $rental_unit->isArchived(),
        'owner' => $rental_unit->getOwner()?->getDisplayName(),
        'owner_url' => $rental_unit->getOwner() ? Url::fromRoute('rental_manager.person', ['rental_person' => $rental_unit->getOwner()->id()])->toString() : '',
        'proxy' => $rental_unit->getProxy()?->getDisplayName(),
      ],
      '#contract' => $contract ? [
        'id' => $contract->id(),
        'tenant' => $contract->tenantLabel(),
        'start' => substr((string) $contract->get('start_date')->value, 0, 10),
        'end' => substr((string) $contract->get('end_date')->value, 0, 10),
        'rent' => $contract->get('rent_amount')->value,
        'media' => $contract->get('media_advance')->value,
        'due_day' => $contract->getDueDay(),
        'deposit' => $contract->get('deposit_amount')->value,
      ] : NULL,
      '#months' => $months,
      '#year' => $year,
      '#history' => $history,
      '#documents' => $documents,
      '#templates' => $templates,
      '#notes' => $notes,
      '#note_form' => $this->formBuilder->getForm(NoteForm::class, 'unit', (int) $rental_unit->id(), 'rental_manager.unit'),
      '#contract_notes' => $contractNotes,
      '#contract_note_form' => $contract ? $this->formBuilder->getForm(NoteForm::class, 'contract', (int) $contract->id(), 'rental_manager.unit', ['rental_unit' => $rental_unit->id()]) : [],
      '#archive_block' => $this->archive->canArchiveUnit($rental_unit),
      '#archive_url' => $this->csrfUrl('rental_manager.unit_archive', ['rental_unit' => $rental_unit->id()]),
      '#restore_url' => $this->csrfUrl('rental_manager.unit_restore', ['rental_unit' => $rental_unit->id()]),
      '#end_url' => $contract ? $this->csrfUrl('rental_manager.contract_end', ['rental_unit' => $rental_unit->id(), 'rental_contract' => $contract->id()]) : '',
      '#attached' => ['library' => ['rental_manager/ui']],
      '#cache' => ['max-age' => 0, 'contexts' => ['user.permissions']],
    ];
  }

  private function csrfUrl(string $route, array $params): string {
    $url = Url::fromRoute($route, $params);
    $token = \Drupal::csrfToken()->get($url->getInternalPath());
    return $url->setOption('query', ['token' => $token])->toString();
  }

  public function archive(Unit $rental_unit): RedirectResponse {
    try {
      $this->archive->archiveUnit($rental_unit);
      $this->messenger()->addStatus($this->t('Unit archived.'));
    }
    catch (\Throwable $e) {
      $this->messenger()->addError($e->getMessage());
    }
    return $this->redirect('rental_manager.unit', ['rental_unit' => $rental_unit->id()]);
  }

  public function restore(Unit $rental_unit): RedirectResponse {
    $this->archive->restoreUnit($rental_unit);
    $this->messenger()->addStatus($this->t('Unit restored.'));
    return $this->redirect('rental_manager.unit', ['rental_unit' => $rental_unit->id()]);
  }

  public function endContract(Unit $rental_unit, int $rental_contract): RedirectResponse {
    $contract = $this->rentalStorage->loadContract($rental_contract);
    if ($contract && (int) $contract->get('unit')->target_id === (int) $rental_unit->id()) {
      $this->contracts->end($contract);
      $this->messenger()->addStatus($this->t('Contract ended.'));
    }
    return $this->redirect('rental_manager.unit', ['rental_unit' => $rental_unit->id()]);
  }

  public function togglePayment(Unit $rental_unit, int $year, int $month): RedirectResponse {
    $contract = $this->rentalStorage->currentContract($rental_unit);
    if (!$contract) {
      $this->messenger()->addError($this->t('No active contract exists.'));
    }
    elseif ($month < 1 || $month > 12 || $year < 2000) {
      $this->messenger()->addError($this->t('The payment month is invalid.'));
    }
    else {
      $this->payments->toggle($contract, $year, $month);
    }
    return $this->redirect('rental_manager.unit', ['rental_unit' => $rental_unit->id()]);
  }

}
