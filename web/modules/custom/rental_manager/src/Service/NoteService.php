<?php

namespace Drupal\rental_manager\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\rental_manager\Entity\Note;

/**
 * Stores notes on rental records.
 */
class NoteService {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly AccountProxyInterface $currentUser,
  ) {}

  public function add(string $body, array $targets): Note {
    $body = trim($body);
    if ($body === '') {
      throw new \InvalidArgumentException('Note body is required.');
    }
    /** @var \Drupal\rental_manager\Entity\Note $note */
    $note = $this->entityTypeManager->getStorage('rental_note')->create($targets + [
      'body' => $body,
      'author' => $this->currentUser->id(),
    ]);
    $note->save();
    return $note;
  }

}
