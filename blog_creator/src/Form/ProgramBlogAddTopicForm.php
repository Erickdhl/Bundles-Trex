<?php

namespace Drupal\blog_creator\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Url;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\CloseModalDialogCommand;
use Drupal\Core\Ajax\RedirectCommand;
use Drupal\user\Entity\User;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Formulario para programar un nuevo tema de blog.
 */
class ProgramBlogAddTopicForm extends FormBase implements ContainerInjectionInterface {

  /**
   * La conexión a la base de datos.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * La petición HTTP actual.
   *
   * @var \Symfony\Component\HttpFoundation\Request
   */
  protected $request;

  /**
   * Constructor.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   Servicio de base de datos.
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   Request actual para detectar AJAX.
   */
  public function __construct(Connection $database, Request $request) {
    $this->database = $database;
    $this->request = $request;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database'),
      $container->get('request_stack')->getCurrentRequest()
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'blog_creator_add_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['topic'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Topic'),
      '#maxlength' => 255,
      '#required' => TRUE,
    ];

    $form['keywords'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Keywords'),
      '#maxlength' => 255,
      '#required' => TRUE,
    ];

    $form['author'] = [
      '#type' => 'entity_autocomplete',
      '#title' => $this->t('Author'),
      '#target_type' => 'user',
      '#selection_handler' => 'active_user',
      '#selection_settings' => [
        'include_anonymous' => FALSE,
      ],
      '#required' => TRUE,
      '#attributes' => [
        'placeholder' => $this->t('Enter your username…'),
      ],
    ];

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Program Blog'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $author_uid = $form_state->getValue('author');
    if (!is_numeric($author_uid) || $author_uid <= 0) {
      $form_state->setErrorByName('author', $this->t('Select a valid author from the list.'));
      return;
    }
    $user = User::load($author_uid);
    if (!$user) {
      $form_state->setErrorByName('author', $this->t('The selected user does not exist.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $topic      = $form_state->getValue('topic');
    $keywords   = $form_state->getValue('keywords');
    $author_uid = (int) $form_state->getValue('author');

    // Inserta el nuevo tema.
    $id = $this->database->insert('blog_program_queue')
      ->fields([
        'topic'    => $topic,
        'keywords' => $keywords,
        'author'   => $author_uid,
        'created'  => \Drupal::time()->getRequestTime(),
        'executed' => 0,
      ])
      ->execute();

    // Asigna peso inicial.
    $this->database->update('blog_program_queue')
      ->fields(['weight' => $id])
      ->condition('id', $id)
      ->execute();

    // Mensaje de confirmación.
    $user = User::load($author_uid);
    $this->messenger()->addStatus($this->t(
      'Blog successfully programmed for the topic “@topic”, author “@author”.',
      ['@topic' => $topic, '@author' => $user->getAccountName()]
    ));

    // Si es petición AJAX: cerrar modal y redirigir.
    if ($this->request->isXmlHttpRequest()) {
      $response = new AjaxResponse();
      $response->addCommand(new CloseModalDialogCommand());
      $response->addCommand(new RedirectCommand(Url::fromRoute('blog_creator.program.list')->toString()));
      return $response;
    }

    // Redirección normal si no es AJAX.
    $form_state->setRedirect('blog_creator.program.list');
  }

}
