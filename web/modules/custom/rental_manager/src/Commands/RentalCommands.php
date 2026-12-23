<?php

namespace Drupal\rental_manager\Commands;

use Drupal\rental_manager\Service\DemoData;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;

/**
 * Demo install and reset commands.
 */
class RentalCommands extends DrushCommands {

  public function __construct(private readonly DemoData $demoData) {
    parent::__construct();
  }

  /**
   * Load the synthetic demo dataset.
   */
  #[CLI\Command(name: 'rental:demo-load', aliases: ['rdl'])]
  public function load(): void {
    $this->demoData->load();
    $this->logger()->success('Demo data loaded.');
  }

  /**
   * Reset demo data and private files.
   */
  #[CLI\Command(name: 'rental:demo-reset', aliases: ['rdr'])]
  public function reset(): void {
    $this->demoData->reset();
    $this->logger()->success('Demo data reset.');
  }

  /**
   * Create one administrator without demo people or units.
   */
  #[CLI\Command(name: 'rental:ensure-admin')]
  #[CLI\Option(name: 'email', description: 'Administrator email')]
  #[CLI\Option(name: 'password', description: 'Administrator password')]
  public function ensureAdmin(array $options = ['email' => '', 'password' => '']): void {
    $email = $options['email'] ?: getenv('ADMIN_EMAIL') ?: '';
    $password = $options['password'] ?: getenv('ADMIN_PASSWORD') ?: '';
    if ($email === '' || $password === '') {
      throw new \RuntimeException('ADMIN_EMAIL and ADMIN_PASSWORD are required.');
    }
    $this->demoData->ensureAdmin($email, $password);
    $this->demoData->seedTemplates();
    $this->logger()->success('Administrator is ready.');
  }

}
