<?php

namespace Drupal\blog_creator\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configuración general del módulo Blog Creator.
 */
class BlogCreatorSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['blog_creator.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'blog_creator_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    // Llama primero al padre para incluir cualquier elemento extra que use ConfigFormBase.
    $form = parent::buildForm($form, $form_state);

    /** @var \Drupal\Core\Config\ImmutableConfig $config */
    $config = $this->config('blog_creator.settings');
    $stored_key = $config->get('openai_api_key');

    $form['openai_api_key'] = [
      '#type'          => 'password',
      '#title'         => $this->t('OpenAI API Key'),
      // Dejamos siempre vacío para que no se muestre el valor real.
      '#default_value' => '',
      // Si ya existe una clave guardada, mostramos placeholder de ********.
      '#placeholder'   => $stored_key ? str_repeat('*', 40) : '',
      '#description'   => $this->t('Introduce aquí tu clave de API de OpenAI. Deja en blanco para conservar la actual.'),
      '#size'          => 60,
      '#maxlength'     => 255,
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    // Sólo guardamos si el usuario introdujo algo nuevo.
    $new_key = $form_state->getValue('openai_api_key');
    if ((string) $new_key !== '') {
      $this->config('blog_creator.settings')
        ->set('openai_api_key', $new_key)
        ->save();
      $this->messenger()->addStatus($this->t('The API key has been saved successfully.'));
    }
    else {
      // No hizo cambios: mantenemos la clave anterior intacta.
      $this->messenger()->addStatus($this->t('The current API key was not changed.'));  
    }

    //parent::submitForm($form, $form_state);
  }

}
