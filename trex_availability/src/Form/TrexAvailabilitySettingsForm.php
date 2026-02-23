<?php

declare(strict_types=1);

namespace Drupal\trex_availability\Form;

use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Global settings form for Trex Availability.
 */
final class TrexAvailabilitySettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'trex_availability_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['trex_availability.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('trex_availability.settings');

    $form['enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable Trex Availability'),
      '#default_value' => $config->get('enabled') ?? TRUE,
      '#description' => $this->t('If unchecked, the block will not render anywhere.'),
    ];

    $form['api_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('API URL'),
      '#default_value' => (string) ($config->get('api_url') ?? ''),
      '#required' => TRUE,
      '#description' => $this->t('External availability endpoint (http/https).'),
    ];

    $form['public_key'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Public Key'),
      '#default_value' => (string) ($config->get('public_key') ?? ''),
      '#required' => TRUE,
      '#description' => $this->t('Header X-Public-Key value for the external API.'),
    ];

    $form['place_data_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Place Data URL'),
      '#default_value' => (string) ($config->get('place_data_url') ?? ''),
      '#description' => $this->t('Provided, circuits/routes will be loaded from here. Example: https:///public/places/1'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $api_url = trim((string) $form_state->getValue('api_url'));
    if ($api_url === '' || !UrlHelper::isValid($api_url, TRUE)) {
      $form_state->setErrorByName('api_url', $this->t('API URL must be a valid absolute URL.'));
    }
    else {
      $scheme = strtolower((string) parse_url($api_url, PHP_URL_SCHEME));
      if (!in_array($scheme, ['http', 'https'], TRUE)) {
        $form_state->setErrorByName('api_url', $this->t('API URL must use http or https.'));
      }
    }

    $place_data_url = trim((string) $form_state->getValue('place_data_url'));
    if ($place_data_url !== '') {
      if (!UrlHelper::isValid($place_data_url, TRUE)) {
        $form_state->setErrorByName('place_data_url', $this->t('Place Data URL must be a valid absolute URL.'));
      }
      else {
        $scheme = strtolower((string) parse_url($place_data_url, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], TRUE)) {
          $form_state->setErrorByName('place_data_url', $this->t('Place Data URL must use http or https.'));
        }
      }
    }

    parent::validateForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('trex_availability.settings')
      ->set('enabled', (bool) $form_state->getValue('enabled'))
      ->set('api_url', trim((string) $form_state->getValue('api_url')))
      ->set('public_key', trim((string) $form_state->getValue('public_key')))
      ->set('place_data_url', trim((string) $form_state->getValue('place_data_url')))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
