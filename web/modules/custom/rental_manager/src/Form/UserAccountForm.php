<?php

namespace Drupal\rental_manager\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\user\UserInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Creates or edits an administrator account.
 */
class UserAccountForm extends FormBase {

  public function __construct(private readonly EntityTypeManagerInterface $entityTypeManager) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('entity_type.manager'));
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'rental_manager_user_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?UserInterface $user = NULL): array {
    $form_state->set('account', $user);
    $form['mail'] = ['#type' => 'email', '#title' => $this->t('Email'), '#required' => TRUE, '#default_value' => $user?->getEmail()];
    $form['pass'] = ['#type' => 'password', '#title' => $this->t('Password'), '#required' => !$user];
    $form['actions']['submit'] = ['#type' => 'submit', '#value' => $this->t('Save administrator')];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $pass = (string) $form_state->getValue('pass');
    $account = $form_state->get('account');
    if ((!$account || $pass !== '') && strlen($pass) < 6) {
      $form_state->setErrorByName('pass', $this->t('Password must be at least 6 characters.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $account = $form_state->get('account');
    $email = (string) $form_state->getValue('mail');
    if (!$account instanceof UserInterface) {
      $account = $this->entityTypeManager->getStorage('user')->create([
        'name' => $email,
        'status' => 1,
      ]);
    }
    $account->setEmail($email);
    $account->setUsername($email);
    if ($form_state->getValue('pass')) {
      $account->setPassword($form_state->getValue('pass'));
    }
    $account->addRole('administrator');
    $account->activate();
    $account->save();
    $this->messenger()->addStatus($this->t('Administrator saved.'));
    $form_state->setRedirect('rental_manager.users');
  }

}
