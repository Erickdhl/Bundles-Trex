<?php

namespace Drupal\blog_creator\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\CloseModalDialogCommand;
use Drupal\Core\Ajax\RedirectCommand;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Formulario para editar un tema de blog programado.
 */
class ProgramBlogEditTopicForm extends FormBase {

  /** @var Connection */
  protected $database;

  /** @var Request */
  protected $request;

  /** {@inheritdoc} */
  public function __construct(Connection $database, Request $request) {
    $this->database = $database;
    $this->request = $request;
  }

  /** {@inheritdoc} */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database'),
      $container->get('request_stack')->getCurrentRequest()
    );
  }

  /** {@inheritdoc} */
  public function getFormId() {
    return 'blog_creator_edit_form';
  }

  /** {@inheritdoc} */
  public function buildForm(array $form, FormStateInterface $form_state) {
    // Obtenemos el ID de la ruta: /blog_creator/{id}/edit
    $id = $this->getRouteMatch()->getParameter('id');
    // Cargamos el registro.
    $record = $this->database
      ->select('blog_program_queue', 'b')
      ->fields('b', ['topic','keywords','author'])
      ->condition('id', $id)
      ->execute()
      ->fetchAssoc();
    if (!$record) {
      $form['#markup'] = $this->t('Registro no encontrado.');
      return $form;
    }

    // Guarda el ID en un elemento oculto.
    $form['id'] = [
      '#type' => 'value',
      '#value' => $id,
    ];

    $form['topic'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Topic'),
      '#maxlength' => 255,
      '#required' => TRUE,
      '#default_value' => $record['topic'],
    ];

    $form['keywords'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Keywords'),
      '#maxlength' => 255,
      '#required' => TRUE,
      '#default_value' => $record['keywords'],
    ];

    $form['author'] = [
      '#type' => 'entity_autocomplete',
      '#title' => $this->t('Author'),
      '#target_type' => 'user',
      '#selection_handler' => 'active_user',
      '#default_value' => $record['author'] ? \Drupal\user\Entity\User::load($record['author']) : NULL,
      '#selection_settings' => ['include_anonymous' => FALSE],
      '#required' => TRUE,
    ];

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save changes'),
    ];

    return $form;
  }

  /** {@inheritdoc} */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $author = $form_state->getValue('author');
    if (!is_numeric($author) || $author <= 0 || !\Drupal\user\Entity\User::load($author)) {
      $form_state->setErrorByName('author', $this->t('Select a valid author.'));
    }
  }

  /** {@inheritdoc} */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $id       = $form_state->getValue('id');
    $topic    = $form_state->getValue('topic');
    $keywords = $form_state->getValue('keywords');
    $author   = (int) $form_state->getValue('author');

    // Actualiza la BD.
    $this->database->update('blog_program_queue')
      ->fields([
        'topic'    => $topic,
        'keywords' => $keywords,
        'author'   => $author,
      ])
      ->condition('id', $id)
      ->execute();

    $this->messenger()->addStatus($this->t('Theme updated successfully.'));

    // Si AJAX, cerramos modal y redirigimos.
    if ($this->request->isXmlHttpRequest()) {
      $response = new AjaxResponse();
      $response->addCommand(new CloseModalDialogCommand());
      $response->addCommand(new RedirectCommand(Url::fromRoute('blog_creator.program.list')->toString()));
      return $response;
    }

    $form_state->setRedirect('blog_creator.program.list');
  }

}
