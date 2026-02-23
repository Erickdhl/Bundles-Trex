<?php

namespace Drupal\blog_creator\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Controller que maneja:
 * - Listado de temas programados
 * - Formulario de alta
 * - Carga más vía AJAX
 * - Reordenamiento por drag & drop vía AJAX
 */
class ProgramBlogTopicProgrammingController extends ControllerBase {

  /**
   * Conexión a la base de datos.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructor inyectando la BD.
   */
  public function __construct(Connection $database) {
    $this->database = $database;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database')
    );
  }

  /**
   * Muestra la lista inicial (10 temas), el formulario y adjunta settings para JS.
   */
  public function list() {
    $limit = 10;
    $offset = 0;
    // Pedimos 11 para chequear si hay más.
    $raw_topics = $this->loadTopics($limit + 1, $offset);
    // Si vinieron > $limit, entonces hay más.
    $has_more = count($raw_topics) > $limit;
    #$topics = $this->loadTopics($limit, $offset);
    
    // Cortamos a los primeros $limit.
    $topics = array_slice($raw_topics, 0, $limit);

    // Formulario de alta.
    $add_form = \Drupal::formBuilder()->getForm(
      \Drupal\blog_creator\Form\ProgramBlogAddTopicForm::class
    );

    return [
      '#theme'    => 'blog_creator_list',
      '#topics'   => $topics,
      '#has_more' => $has_more,
      '#offset'   => $offset,
      '#limit'    => $limit,
      '#add_form' => $add_form,
      '#attached' => [
        'library' => ['blog_creator/blog_creator'],
        'drupalSettings' => [
          'blogCreator' => [
            'orderUrl'  => Url::fromRoute('blog_creator.order')->toString(),
            'csrfToken' => \Drupal::service('csrf_token')->get('blog_creator.order'),
          ],
        ],
      ],
    ];
  }

  /**
   * Callback AJAX para "Cargar más" (paginación).
   */
  public function load($offset) {
    $limit = 10;
    $raw_topics = $this->loadTopics($limit + 1, $offset);
    $has_more   = count($raw_topics) > $limit;
    $topics     = array_slice($raw_topics, 0, $limit);
  
    $result = [];
    foreach ($topics as $topic) {
      $result[] = [
        'id'                => $topic->id,
        'topic'             => $topic->topic,
        'keywords'          => $topic->keywords,
        'name'              => $topic->name,
        'created_formatted' => \Drupal::service('date.formatter')
          ->format($topic->created, 'custom', 'Y-m-d H:i'),
      ];
    }
  
    return new JsonResponse([
      'topics'   => $result,
      'limit'    => $limit,
      'has_more' => $has_more,
    ]);
  }

  /**
   * AJAX POST para actualizar el orden tras drag & drop.
   */
  public function order(Request $request) {
    // Leemos el JSON { order: "3,1,2,4" }
    $data = json_decode($request->getContent(), TRUE);
    $orderStr = isset($data['order']) && is_string($data['order'])
      ? $data['order']
      : '';
    $ids = $orderStr !== '' ? array_filter(explode(',', $orderStr), 'strlen') : [];

    // Recorremos IDs y actualizamos weight según posición.
    foreach ($ids as $weight => $id) {
      $this->database->update('blog_program_queue')
        ->fields(['weight' => $weight])
        ->condition('id', $id)
        ->execute();
    }

    return new JsonResponse(['status' => 'success']);
  }

  /**
   * Carga temas (JOIN con usuarios) y ordena por weight (si existe) o fecha.
   *
   * @return object[]
   */
  private function loadTopics($limit, $offset) {
    $query = $this->database->select('blog_program_queue', 'b');
    $query->fields('b', ['id', 'topic', 'keywords', 'author', 'created']);
    // **Sólo pendientes**:
    $query->condition('b.executed', 0);
    $query->join('users_field_data', 'u', 'b.author = u.uid');
    $query->fields('u', ['name']);

    // Si existe weight en la tabla, ordena por él; si no, por fecha DESC.
    $schema = $this->database->schema();
    if ($schema->fieldExists('blog_program_queue', 'weight')) {
      $query->orderBy('b.weight', 'ASC');
    }
    else {
      $query->orderBy('b.created', 'DESC');
    }

    $query->range($offset, $limit);
    return $query->execute()->fetchAll();
  }

}
