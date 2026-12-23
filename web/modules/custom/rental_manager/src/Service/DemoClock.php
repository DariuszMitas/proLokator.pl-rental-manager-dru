<?php

namespace Drupal\rental_manager\Service;

/**
 * Current time, optionally frozen for demo checks.
 */
class DemoClock {

  public function __construct(private readonly ?string $frozenNow = NULL) {}

  public function now(): \DateTimeImmutable {
    $frozen = $this->frozenNow ?: (getenv('APP_FROZEN_NOW') ?: '');
    return new \DateTimeImmutable($frozen !== '' ? $frozen : 'now');
  }

  public function today(): string {
    return $this->now()->format('Y-m-d');
  }

}
