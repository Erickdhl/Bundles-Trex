<?php
// 
// namespace Drupal\blog_creator\Controller;
// 
// use Drupal\Core\Controller\ControllerBase;
// use Symfony\Component\HttpFoundation\RedirectResponse;
// 
// /**
//  * Redirige la ruta base a la pestaña Generate Blog.
//  */
// class BlogCreatorController extends ControllerBase {
// 
//   public function dashboard() {
//     return new RedirectResponse('/admin/config/blog-creator/generate');
//   }
// 
// }

namespace Drupal\blog_creator\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\JsonResponse;

use Drupal\dblog\DblogEntryInterface;
use Drupal\Core\Datetime\DateFormatterInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Redirige la ruta base a la pestaña Generate Blog.
 */
class BlogCreatorController extends ControllerBase {

  /**
   * Servicio de formateo de fechas.
   *
   * @var \Drupal\Core\Datetime\DateFormatterInterface
   */
  protected $dateFormatter;

  /**
   * Constructor.
   */
  public function __construct(DateFormatterInterface $date_formatter) {
    $this->dateFormatter = $date_formatter;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('date.formatter')
    );
  }

  public function details() {
    // 1) Conexión a la base de datos.
    $connection = \Drupal::database();

    // 2) Obtener el último wid del log “Iniciando generacion”.
    $last_wid = $connection->select('watchdog', 'w')
      ->fields('w', ['wid'])
      ->condition('w.type', 'blog_creator_generate')
      ->condition('w.message', '%Iniciando generacion%', 'LIKE')
      ->orderBy('w.wid', 'DESC')
      ->range(0, 1)
      ->execute()
      ->fetchField();

    if ($last_wid === FALSE) {
      // No hay ningún log “Iniciando generacion” todavía.
      return [
        '#markup' => $this->t('The blog creation process has not yet been called (“Starting generation”).'),
      ];
    }

    // 3) Obtener todos los logs con wid > $last_wid.
    $results = $connection->select('watchdog', 'w2')
      ->fields('w2', ['timestamp', 'severity', 'message'])
      ->condition('w2.type', 'blog_creator_generate')
      ->condition('w2.wid', $last_wid, '>')
      ->orderBy('w2.wid', 'ASC')
      ->execute()
      ->fetchAll();

    if (empty($results)) {
      return [
        '#markup' => $this->t('No logs were found after the last call “Starting generation”.'),
      ];
    }

    // 4) Formatear cada fila y construir la lista.
    $items = [];
    /** @var \stdClass $row */
    foreach ($results as $row) {
      $ts = (int) $row->timestamp;
      $fecha = $this->dateFormatter->format($ts, 'custom', 'Y-m-d H:i:s');

      $severity = (int) $row->severity;
      switch ($severity) {
        case 0:
          $estado = $this->t('EMERGENCY');
          break;
        case 1:
          $estado = $this->t('ALERT');
          break;
        case 2:
          $estado = $this->t('CRITICAL');
          break;
        case 3:
          $estado = $this->t('ERROR');
          break;
        case 4:
          $estado = $this->t('WARNING');
          break;
        case 5:
          $estado = $this->t('NOTICE');
          break;
        case 6:
          $estado = $this->t('INFO');
          break;
        case 7:
          $estado = $this->t('DEBUG');
          break;
        default:
          $estado = $this->t('UNKNOWN');
      }

      $message = $row->message;

      $items[] = $this->t('@fecha — @estado — @msg', [
        '@fecha'  => $fecha,
        '@estado' => $estado,
        '@msg'    => $message,
      ]);
    }

    // 5) Devolver un render array con theme 'item_list'.
    return [
      '#theme'  => 'item_list',
      '#title'  => $this->t('Logs from the last run of the blog builder'),
      '#items'  => $items,
      '#cache'  => ['max-age' => 0],
    ];
  }

  public function redirectToAdd() {
    // Usa Url::fromRoute para incluir el subdirectorio base.
    $url = Url::fromRoute('blog_creator.generate.add')->toString();
    return new RedirectResponse($url);
  }

  /**
   * Método que responde a /blog-queue-status.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   Un JSON con la forma:
   *     { "pending": N }
   *   donde N = número de ítems en la cola 'blog_creator_generate_blog'.
   */
  public function status() {
    // Obtenemos el servicio de colas y la cola específica.
    $queue = \Drupal::queue('blog_creator_generate_blog');

    // numberOfItems() solo existe en DatabaseQueue, pero en la mayoría de entornos
    // éste es el backend por defecto. Si no existe, devolvemos -1 para indicar “desconocido”.
    $pending = method_exists($queue, 'numberOfItems')
      ? $queue->numberOfItems()
      : -1;

    // Retornamos un JsonResponse con encabezados de aplicación/json.
    return new JsonResponse(['pending' => $pending]);
  }


}
