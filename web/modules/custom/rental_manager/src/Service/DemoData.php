<?php

namespace Drupal\rental_manager\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\user\Entity\User;

/**
 * Loads and resets the synthetic demo dataset.
 */
class DemoData {

  public const ADMIN_EMAIL = 'admin@example.test';
  public const ADMIN_PASSWORD = 'DemoAdmin!2026';

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly DocumentGenerator $generator,
  ) {}

  public function reset(): void {
    foreach ([
      'rental_intent',
      'rental_note',
      'rental_payment_month',
      'rental_document',
      'rental_document_template',
      'rental_contract',
      'rental_unit',
      'rental_person',
    ] as $type) {
      $storage = $this->entityTypeManager->getStorage($type);
      $ids = $storage->getQuery()->accessCheck(FALSE)->execute();
      if ($ids) {
        $storage->delete($storage->loadMultiple($ids));
      }
    }
    $this->generator->resetPrivateFiles();
    $this->ensureAdmin(self::ADMIN_EMAIL, self::ADMIN_PASSWORD);
    $this->load();
    $this->generator->makePrivateWritable();
  }

  public function load(): void {
    $this->ensureAdmin(self::ADMIN_EMAIL, self::ADMIN_PASSWORD);

    $personStorage = $this->entityTypeManager->getStorage('rental_person');
    if ($personStorage->getQuery()->accessCheck(FALSE)->range(0, 1)->execute()) {
      $this->generator->seedDefaultTemplates();
      $this->generator->makePrivateWritable();
      return;
    }

    /** @var \Drupal\rental_manager\Entity\Person $anna */
    $anna = $personStorage->create([
      'first_name' => 'Anna',
      'last_name' => 'Nowak',
      'email' => 'anna.nowak@example.test',
      'phone' => '500100100',
      'address' => 'Maple Street 12, Warsaw',
      'id_document' => 'DEMO123',
      'pesel' => '',
    ]);
    $anna->save();

    /** @var \Drupal\rental_manager\Entity\Person $piotr */
    $piotr = $personStorage->create([
      'first_name' => 'Piotr',
      'last_name' => 'Zielinski',
      'email' => 'piotr.zielinski@example.test',
      'phone' => '500200200',
      'address' => 'Oak Street 7, Poznan',
      'id_document' => 'DEMO456',
      'pesel' => '',
    ]);
    $piotr->save();

    $unitStorage = $this->entityTypeManager->getStorage('rental_unit');
    /** @var \Drupal\rental_manager\Entity\Unit $maple */
    $maple = $unitStorage->create([
      'code' => 'MAP12',
      'name' => 'Maple 12/4',
      'type' => 'apartment',
      'address' => 'Maple Street 12/4',
      'city' => 'Warsaw',
      'owner' => $anna->id(),
    ]);
    $maple->save();
    $oak = $unitStorage->create([
      'code' => 'OAK7',
      'name' => 'Oak 7',
      'type' => 'apartment',
      'address' => 'Oak Street 7',
      'city' => 'Poznan',
      'owner' => $anna->id(),
    ]);
    $oak->save();

    $this->entityTypeManager->getStorage('rental_contract')->create([
      'unit' => $maple->id(),
      'tenant' => $piotr->id(),
      'start_date' => '2026-01-01',
      'end_date' => '2026-12-31',
      'rent_amount' => '3200.00',
      'media_advance' => '450.00',
      'due_day' => 5,
      'deposit_amount' => '3200.00',
      'status' => 'active',
    ])->save();

    $this->generator->seedDefaultTemplates();
    $this->generator->makePrivateWritable();
  }

  public function seedTemplates(): void {
    $this->generator->seedDefaultTemplates();
    $this->generator->makePrivateWritable();
  }

  public function ensureAdmin(string $email, string $password): User {
    $storage = $this->entityTypeManager->getStorage('user');
    $users = $storage->loadByProperties(['name' => $email]);
    $user = $users ? reset($users) : NULL;
    if (!$user instanceof User) {
      $user = User::create([
        'name' => $email,
        'mail' => $email,
        'status' => 1,
      ]);
    }
    $user->setEmail($email);
    $user->setUsername($email);
    $user->setPassword($password);
    $user->activate();
    $user->addRole('administrator');
    $user->save();
    return $user;
  }

}
