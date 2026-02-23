<?php

namespace Drupal\blog_creator\Plugin\QueueWorker;

use Drupal\Core\Queue\QueueWorkerBase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\blog_creator\BlogCreatorManager;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;

/**
 * @QueueWorker(
 *   id = "blog_creator_generate_blog",
 *   title = @Translation("Generate blog from queue")
 * )
 */
class GenerateBlogQueueWorker extends QueueWorkerBase implements ContainerFactoryPluginInterface {

  /** @var \Drupal\blog_creator\BlogCreatorManager */
  protected $blogManager;

  public function __construct(array $configuration, $plugin_id, $plugin_definition, BlogCreatorManager $blog_manager) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->blogManager = $blog_manager;
  }

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('blog_creator.manager')
    );
  }

  /**
   * Aquí es donde se procesa cada ítem de la cola.
   *
   * @param mixed $data
   *   El array con 'topic', 'keywords' y 'author_uid' que encoló el formulario.
   */
  public function processItem($data) {
    \Drupal::logger('blog_creator_generate')->notice('Iniciando generacion');
    try {
      // Intentamos generar el blog.
      $this->blogManager->generateBlogCreate(
        $data['topic'],
        $data['keywords'],
        $data['author_uid']
      );
      //sleep(5);
      //intdiv(10, 0); // Simulamos un error para probar el manejo de excepciones.

      // Si no ocurre excepción, construimos el mensaje ya interpolado:
      $topic = $data['topic'] ?? 'no-topic';
      $mensaje_exito = "✔️ Blog created correctly for the (topic: {$topic})";
      \Drupal::logger('blog_creator_generate')->notice($mensaje_exito);
    }
    catch (\Throwable $e) {
       // Si falla, pintamos un mensaje ya interpolado con el topic y el texto de la excepción.
      $topic = $data['topic'] ?? 'no-topic';
      $error_text = $e->getMessage();
      $mensaje_error = "❌ Error processing blog creation for (topic: {$topic}): {$error_text}";

      \Drupal::logger('blog_creator_generate')->error($mensaje_error);
      // El ítem se considerará procesado y se eliminará de la cola, pese al error.
    }
  }
}
