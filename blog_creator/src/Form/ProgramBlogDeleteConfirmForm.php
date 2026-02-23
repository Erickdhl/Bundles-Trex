<?php

namespace Drupal\blog_creator\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;

/**
 * Formulario de confirmación para eliminar un tema de blog programado.
 */
class ProgramBlogDeleteConfirmForm extends ConfirmFormBase {

  /**
   * El ID del tema que se va a eliminar.
   *
   * @var int
   */
  protected $topicId;

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'blog_creator_delete_confirm_form';
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription() {
    return $this->t('This action cannot be undone. Please confirm carefully.');
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('Are you sure you want to delete this topic?');
  }

  /**
   * {@inheritdoc}
   */
  public function getConfirmText() {
    return $this->t('Yes');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelText() {
    return $this->t('No');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl() {
    // Volverá a la lista de temas.
    return Url::fromRoute('blog_creator.program.list');
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    // Capturamos el {id} de la ruta.
    $this->topicId = $this->getRouteMatch()->getParameter('id');
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Eliminamos el registro.
    \Drupal::database()
      ->delete('blog_program_queue')
      ->condition('id', (int) $this->topicId)
      ->execute();

    $this->messenger()->addStatus($this->t('Topic successfully deleted.'));
    // Al ser un modal AJAX, Drupal cerrará el diálogo y refrescará la vista.
    $form_state->setRedirect('blog_creator.program.list');
  }

}
