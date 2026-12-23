<?php

namespace Drupal\rental_manager\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\File\FileSystemInterface;
use Drupal\rental_manager\Entity\Contract;
use Drupal\rental_manager\Entity\Document;
use Drupal\rental_manager\Entity\DocumentTemplate;
use Drupal\rental_manager\Entity\Unit;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\TemplateProcessor;

/**
 * Merges local DOCX templates with database values.
 */
class DocumentGenerator {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly RentalStorage $storage,
    private readonly ContextBuilder $context,
    private readonly DemoClock $clock,
    private readonly FileSystemInterface $fileSystem,
  ) {}

  public function generate(Unit $unit, ?Contract $contract, string $type, ?DocumentTemplate $template = NULL): Document {
    $type = strtoupper($type);
    if ($type === 'ANEKS' && !$contract) {
      throw new \RuntimeException('An active contract is required to generate an amendment.');
    }
    $template ??= $this->storage->bestTemplate($type, $unit);
    if (!$template) {
      throw new \RuntimeException(sprintf('No DOCX template is available for type %s.', $type));
    }
    $absTemplate = $this->absoluteTemplatePath($template);
    if (!is_file($absTemplate)) {
      throw new \RuntimeException('The template file is missing.');
    }

    $values = $this->context->forDocument($unit, $contract, $type);
    $tmp = tempnam(sys_get_temp_dir(), 'rmdocx');
    copy($absTemplate, $tmp);
    $processor = new TemplateProcessor($tmp);
    foreach ($values as $key => $value) {
      $processor->setValue($key, $value !== '' ? $value : '—');
    }

    $rel = sprintf('uploads/u%d/gen-%s-%s.docx', $unit->id(), strtolower($type), $this->clock->now()->format('Ymd-His'));
    $absOut = $this->absolutePrivate($rel);
    $this->ensureDirectory(dirname($absOut));
    $processor->saveAs($absOut);
    @unlink($tmp);

    $title = sprintf('%s — %s', Document::TYPES[$type] ?? $type, $unit->label());
    if ($contract?->tenantLabel()) {
      $title .= ' (' . $contract->tenantLabel() . ')';
    }

    /** @var \Drupal\rental_manager\Entity\Document $doc */
    $doc = $this->entityTypeManager->getStorage('rental_document')->create([
      'unit' => $unit->id(),
      'contract' => $contract?->id(),
      'template' => $template->id(),
      'type' => $type,
      'title' => $title,
      'storage_path' => $rel,
      'issued_on' => $this->clock->today(),
      'status' => Document::STATUS_GENERATED,
      'uploaded_at' => $this->clock->now()->format('Y-m-d\TH:i:s'),
      'original_name' => basename($rel),
      'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
      'file_size' => is_file($absOut) ? (int) filesize($absOut) : NULL,
    ]);
    $doc->save();
    return $doc;
  }

  public function seedDefaultTemplates(): void {
    foreach (['UMOWA' => 'Global lease template', 'ANEKS' => 'Global amendment template'] as $type => $name) {
      $existing = $this->storage->bestTemplate($type, NULL);
      $rel = 'templates/global/' . $type . '.docx';
      $abs = $this->absolutePrivate($rel);
      $this->writeDefaultDocx($type, $abs);
      if (!$existing) {
        $this->entityTypeManager->getStorage('rental_document_template')->create([
          'type' => $type,
          'name' => $name,
          'storage_path' => $rel,
        ])->save();
      }
      else {
        $existing->set('storage_path', $rel);
        $existing->save();
      }
    }
  }

  public function storeUploadedTemplate(DocumentTemplate $template, string $sourcePath, string $originalName): void {
    $dir = $template->getUnit() ? 'templates/unit-' . $template->getUnit()->id() : 'templates/global';
    $rel = $dir . '/' . bin2hex(random_bytes(8)) . '-' . preg_replace('/[^A-Za-z0-9._-]/', '_', $originalName);
    $abs = $this->absolutePrivate($rel);
    $this->ensureDirectory(dirname($abs));
    copy($sourcePath, $abs);
    $template->set('storage_path', $rel);
  }

  public function storeUploadedDocument(Document $document, string $sourcePath, string $originalName, string $mime): void {
    $unitId = (int) $document->get('unit')->target_id;
    $rel = sprintf('uploads/u%d/%s-%s', $unitId, bin2hex(random_bytes(6)), preg_replace('/[^A-Za-z0-9._-]/', '_', $originalName));
    $abs = $this->absolutePrivate($rel);
    $this->ensureDirectory(dirname($abs));
    copy($sourcePath, $abs);
    $document->set('storage_path', $rel);
    $document->set('original_name', $originalName);
    $document->set('mime_type', $mime);
    $document->set('file_size', is_file($abs) ? (int) filesize($abs) : NULL);
    $document->set('status', Document::STATUS_UPLOADED);
  }

  public function absoluteTemplatePath(DocumentTemplate $template): string {
    return $this->absolutePrivate((string) $template->get('storage_path')->value);
  }

  public function absoluteDocumentPath(Document $document): ?string {
    if (!$document->hasFile()) {
      return NULL;
    }
    return $this->absolutePrivate((string) $document->get('storage_path')->value);
  }

  public function privateRoot(): string {
    $root = $this->fileSystem->realpath('private://');
    if (!$root) {
      $root = DRUPAL_ROOT . '/../private';
    }
    return rtrim($root, '/') . '/rental';
  }

  public function absolutePrivate(string $relative): string {
    return $this->privateRoot() . '/' . ltrim($relative, '/');
  }

  public function resetPrivateFiles(): void {
    $root = $this->privateRoot();
    if (is_dir($root)) {
      $this->deleteTree($root);
    }
    $this->ensureDirectory($root . '/uploads');
    $this->ensureDirectory($root . '/templates/global');
  }

  private function writeDefaultDocx(string $type, string $abs): void {
    $phpWord = new PhpWord();
    $section = $phpWord->addSection();
    $section->addText($type === 'ANEKS' ? 'LEASE AMENDMENT' : 'LEASE AGREEMENT', ['bold' => TRUE, 'size' => 16]);
    $section->addTextBreak();
    $section->addText('Date: ${today}');
    $section->addText('Unit: ${unit_name} (${unit_code}), ${unit_address}, ${unit_city}');
    $section->addText('Type: ${unit_type}');
    $section->addTextBreak();
    $section->addText('Owner: ${owner_name}');
    $section->addText('Proxy: ${proxy_name}');
    $section->addText('Tenant: ${tenant_name}');
    $section->addText('Second tenant: ${tenant2_name}');
    $section->addTextBreak();
    $section->addText('Period: ${contract_start} – ${contract_end}');
    $section->addText('Rent: ${contract_rent} PLN, media advance: ${contract_media} PLN');
    $section->addText('Monthly total: ${contract_monthly} PLN, due on day ${contract_due_day}');
    $section->addText('Deposit: ${contract_deposit} PLN');
    $section->addTextBreak(2);
    $section->addText('_________________          _________________');
    $section->addText('Owner                      Tenant');
    $this->ensureDirectory(dirname($abs));
    IOFactory::createWriter($phpWord, 'Word2007')->save($abs);
  }

  private function ensureDirectory(string $directory): void {
    if (!is_dir($directory) && !@mkdir($directory, 0775, TRUE) && !is_dir($directory)) {
      throw new \RuntimeException('Unable to create directory: ' . $directory);
    }
    @chmod($directory, 0775);
  }

  /**
   * Makes private demo files writable by the web server after a root Drush run.
   */
  public function makePrivateWritable(): void {
    $private = dirname(DRUPAL_ROOT) . '/private';
    $htaccess = $private . '/.htaccess';
    if (is_dir($private) && !is_file($htaccess)) {
      @file_put_contents($htaccess, "Require all denied\nDeny from all\nOptions -Indexes\n");
    }
    $roots = [
      $this->privateRoot(),
      $private,
      DRUPAL_ROOT . '/sites/default/files',
    ];
    foreach ($roots as $root) {
      if (!is_dir($root) && !@mkdir($root, 0775, TRUE) && !is_dir($root)) {
        continue;
      }
      $this->chmodTree($root);
    }
  }

  private function chmodTree(string $path): void {
    @chmod($path, is_dir($path) ? 0775 : 0664);
    if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
      @chown($path, 'www-data');
      @chgrp($path, 'www-data');
    }
    if (!is_dir($path)) {
      return;
    }
    $items = scandir($path) ?: [];
    foreach ($items as $item) {
      if ($item === '.' || $item === '..') {
        continue;
      }
      $this->chmodTree($path . '/' . $item);
    }
  }

  private function deleteTree(string $directory): void {
    $items = scandir($directory) ?: [];
    foreach ($items as $item) {
      if ($item === '.' || $item === '..') {
        continue;
      }
      $path = $directory . '/' . $item;
      if (is_dir($path)) {
        $this->deleteTree($path);
      }
      else {
        @unlink($path);
      }
    }
    @rmdir($directory);
  }

}
