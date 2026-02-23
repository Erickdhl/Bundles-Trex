<?php

namespace Drupal\blog_creator;

use Drupal\Core\Database\Connection;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Datetime\DrupalDateTime;

/**
 * Servicio principal del módulo blog_creator.
 */
class BlogCreatorValidator {

  /**
   * Conexión a la base de datos.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected Connection $database;

  /**
   * Factory para obtener canales de logger.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected LoggerChannelFactoryInterface $loggerFactory;

  /**
   * Constructor con inyección de dependencias.
   */
  public function __construct(Connection $database, LoggerChannelFactoryInterface $logger_factory) {
    $this->database = $database;
    $this->loggerFactory = $logger_factory;
  }

  /**
   * Nuevo mensaje fijo en los logs de interfaz.
   */
  public function procesoPrueba(): void {
    $this->loggerFactory->get('blog_creator')->notice('Mensaje que indica la ejecucion del proceso de prueba.');
  }

  /**
   * Paso 1: Leer la configuración de ejecución.
   *
   * @return object|null
   *   Un objeto con las propiedades 'days' y 'hour' si existe y es válido,
   *   o NULL si no hay configuración o está deshabilitada.
   */
  public function loadConfiguration(): ?object {
    // 1.1) Hacemos SELECT de la única fila de blog_creator_schedule.
    $config = $this->database->select('blog_creator_schedule', 's')
      ->fields('s', ['days', 'hour'])
      ->range(0, 1)
      ->execute()
      ->fetchObject();

    // 1.2) Si no existe la fila, registramos y devolvemos NULL.
    if (!$config) {
      //$this->loggerFactory->get('blog_creator')->warning('No se encontró ninguna configuración en blog_creator_schedule.');
      return NULL;
    }

    // 1.3) Si hour = 'none' o days vacío, registramos y devolvemos NULL.
    if ($config->hour === 'none' || trim($config->days) === '') {
      //$this->loggerFactory->get('blog_creator')->notice('La configuración está deshabilitada (hour=none o days vacío).');
      return NULL;
    }

    // 1.4) Devolver el objeto con days e hour para los siguientes pasos.
    return $config;
  }

  public function isThereDayInConfiguration(object $config): bool {
    // 2.1) Obtén la zona horaria del sitio.
    $site_date = \Drupal::config('system.date')->get('timezone.default');
    // 2.2) Crea un objeto DrupalDateTime “ahora” en la zona local.
    $now = new DrupalDateTime('now', new \DateTimeZone($site_date));
    // 2.3) Extrae el nombre del día en minúsculas, p.ej. “monday”, “tuesday”.
    $weekday = strtolower($now->format('l'));

    // 2.4) Convierte el CSV ($config->days) en array y recorta espacios.
    $allowed = array_map('trim', explode(',', $config->days));

    // 2.5) Comprueba si el día de hoy está en la lista.
    if (!in_array($weekday, $allowed, TRUE)) {
      // Si no coincide, deja un aviso en los logs.
      // $this->loggerFactory->get('blog_creator')->notice("Hoy ($weekday) no está habilitado en la configuración: {$config->days}");
      return FALSE;
    }

    // Si coincide, devolvemos TRUE.
    return TRUE;
  }

  /**
   * Comprueba si la hora actual está dentro de la ventana de ejecución.
   *
   * Ventana = [hora_configurada, hora_configurada + 1 hora).
   *
   * @param object $config
   *   Objeto con $config->hour = 'HH:MM'.
   *
   * @return bool
   *   TRUE si la hora actual cae dentro de la ventana, FALSE en caso contrario.
   */
  public function isWithinExecutionWindow(object $config): bool {
    $site_tz = \Drupal::config('system.date')->get('timezone.default');

    // Hoy a las 00:00 en zona local.
    $local_start = (new DrupalDateTime('now', new \DateTimeZone($site_tz)))
      ->setTime(0, 0, 0);
    $local_date = $local_start->format('Y-m-d');

    // Hora configurada (por ejemplo "09:00") en local.
    $local_target = DrupalDateTime::createFromFormat(
      'Y-m-d H:i',
      "$local_date {$config->hour}",
      new \DateTimeZone($site_tz)
    );

    // Convertimos ese instante a UTC.
    $utc_target = clone $local_target;
    $utc_target->setTimezone(new \DateTimeZone('UTC'));
    $target_ts = $utc_target->getTimestamp();

    // Timestamp actual en UTC.
    $now_ts = \Drupal::time()->getRequestTime();

    // Si estamos fuera de [target_ts, target_ts + 3600), salimos.
    if ($now_ts < $target_ts || $now_ts >= $target_ts + 3600) {
      $this->loggerFactory
        ->get('blog_creator')
        ->notice(sprintf(
          'Hora actual (%s) fuera de ventana [%s – %s).',
          date('Y-m-d H:i:s', $now_ts),
          date('Y-m-d H:i:s', $target_ts),
          date('Y-m-d H:i:s', $target_ts + 3600)
        ));
      return FALSE;
    }

    return TRUE;
  }

  /**
   * Comprueba si ya se ejecutó la cola hoy.
   *
   * @return bool
   *   TRUE si la cola ya fue procesada en la fecha de hoy, FALSE en caso contrario.
   */
  public function hasAlreadyRunToday(): bool {
    // Leemos la última fecha guardada (YYYY-MM-DD) de State API.
    $last_run = \Drupal::state()->get('blog_creator.last_run_date');
    // Calculamos la fecha 'hoy' en la zona local del sitio.
    $site_tz = \Drupal::config('system.date')->get('timezone.default');
    $today = (new DrupalDateTime('now', new \DateTimeZone($site_tz)))
      ->format('Y-m-d');

    if ($last_run === $today) {
      //$this->loggerFactory->get('blog_creator')->notice("Ya se procesó la cola hoy ({$today}).");
      return TRUE;//AAAAA
    }
    return FALSE;
  }

  /**
   * Marca en State API indicando que hoy ya hemos ejecutado la cola.
   */
  public function markAsRun(): void {
    $site_tz = \Drupal::config('system.date')->get('timezone.default');
    $today = (new DrupalDateTime('now', new \DateTimeZone($site_tz)))
      ->format('Y-m-d');
    \Drupal::state()->set('blog_creator.last_run_date', $today);
  }

  /**
     * Comprueba si hay blogs pendientes en la cola.
     *
     * @return bool
     *   TRUE si hay blogs pendientes, FALSE en caso contrario.
     */  
  public function hasPendingBlogs(): bool {
    // Hacemos un SELECT limit 1 para ver si existe algún registro pendiente.
    $pending_id = $this->database->select('blog_program_queue', 'q')
      ->fields('q', ['id'])
      ->condition('q.executed', 0)
      ->range(0, 1)
      ->execute()
      ->fetchField();

    $exists = (bool) $pending_id;

    return $exists;
  }

  /**
   * Agrega una clase CSS a todas las etiquetas especificadas en un archivo.
   *
   * @param string $file_uri
   *   URI del archivo Drupal (por ejemplo, 'public://blog_creator/blog_final.txt').
   * @param string $tag
   *   Nombre de la etiqueta HTML a modificar (por ejemplo, 'h2').
   * @param string $class
   *   Nombre de la clase CSS a agregar (por ejemplo, 'text-align-center').
   */

  public function addClassToTag(string $content, string $tag, string $class): string {
    // 1) Construimos una regex que localiza "<h2" (o cualquier $tag),
    //    justo antes de un espacio o antes de su ">" de cierre.
    $pattern = '/<(' . preg_quote($tag, '/') . ')(?=\s|>)/i';

    // 2) Reemplazamos esa coincidencia por "<h2 class=\"...\""
    //    dejando el ">" original intacto.
    $replacement = '<$1 class="' . $class . '"';

    // 3) Ejecutamos el reemplazo
    $updated = preg_replace($pattern, $replacement, $content);

    // 4) Si la regex falla, devolvemos el contenido original y logueamos
    if ($updated === null) {
      $this->loggerFactory->get('blog_creator')
        ->error("Error al aplicar la clase '{$class}' en etiquetas <{$tag}>");
      return $content;
    }

    // 5) Devolvemos el HTML ya modificado
    return $updated;
  }

  public function clearOldFilesProgram(): void {
    $paths = [
      'public://blog_creator/program_blog_real.txt',
      'public://blog_creator/program_blog_paraphrased.txt',
      'public://blog_creator/program_blog_final.txt',
      'public://blog_creator/program_blog_no_style.txt',
      'public://blog_creator/program_blog.txt',
    ];
    /** @var FileSystemInterface $fs */
    $fs = \Drupal::service('file_system');
    foreach ($paths as $uri) {
      // Realpath solo si el archivo ya existe.
      $full = $fs->realpath($uri);
      if (file_exists($full)) {
        // Borra el archivo
        @unlink($full);
        // O bien, usando la API de Drupal:
        // \Drupal::service('file_system')->delete($uri);
      }
    }
  }

  public function clearOldFilesGenerate(): void {
    $paths = [
      'public://blog_creator/generate_blog_real.txt',
      'public://blog_creator/generate_blog_paraphrased.txt',
      'public://blog_creator/generate_blog_final.txt',
      'public://blog_creator/generate_blog_no_style.txt',
      'public://blog_creator/generate_blog.txt',
    ];
    /** @var FileSystemInterface $fs */
    $fs = \Drupal::service('file_system');
    foreach ($paths as $uri) {
      // Realpath solo si el archivo ya existe.
      $full = $fs->realpath($uri);
      if (file_exists($full)) {
        // Borra el archivo
        @unlink($full);
        // O bien, usando la API de Drupal:
        // \Drupal::service('file_system')->delete($uri);
      }
    }
  }


}