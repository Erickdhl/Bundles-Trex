<?php

namespace Drupal\blog_creator;

use Drupal\Core\Database\Connection;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\File\FileSystemInterface;
use Drupal\user\Entity\User;
use Drupal\node\Entity\Node;
use Drupal\path_alias\Entity\PathAlias;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\file\FileInterface;
use Drupal\file\Entity\File;
/**
 * Servicio principal del módulo blog_creator.
 */
class BlogCreatorManager {

  protected Connection $database;

  protected LoggerChannelFactoryInterface $loggerFactory;

  /**
   * Constructor con inyección de dependencias.
   */
  public function __construct(Connection $database, LoggerChannelFactoryInterface $logger_factory) {
    $this->database = $database;
    $this->loggerFactory = $logger_factory;
  }

  public function validateProcessBlogs(): bool {
    //$executeProcess
    $this->loggerFactory->get('blog_creator')->notice('Iniciando validacion para la creacion de blogs.');

    // 1. ¿Hay blogs pendientes?
    $hasPending = \Drupal::service('blog_creator.validator')->hasPendingBlogs();
    if ($hasPending) {
      \Drupal::logger('blog_creator')->notice('Existen blog pendientes a procesar.');

      //falta validacion qui si ya se ejecuto hoy (¿ya corrio hoy?)

      // 3. ¿hay configuracion?
      $config = \Drupal::service('blog_creator.validator')->loadConfiguration();
      if ($config) {
          \Drupal::logger('blog_creator')->notice('Configuración existente: ' . print_r((array) $config, TRUE));
          
          // 4. ¿hoy está habilitado?
          $thereIsDay = \Drupal::service('blog_creator.validator')->isThereDayInConfiguration($config);
          if ($thereIsDay) {
            \Drupal::logger('blog_creator')->notice('Hoy está habilitado según la configuración.');

            // 5. ¿estamos dentro de la ventana horaria?
            $isInWindow =  \Drupal::service('blog_creator.validator')->isWithinExecutionWindow($config);
            if ($isInWindow) {
              \Drupal::logger('blog_creator')->notice('Estamos dentro de la ventana horaria.');
              return TRUE;

            } else {
              \Drupal::logger('blog_creator')->notice('Estamos fuera de la ventana horaria.');
              return FALSE;
            }  

          } else {
            \Drupal::logger('blog_creator')->notice('Hoy no está habilitado según la configuración.');
            return FALSE;
          }

      } else {
          \Drupal::logger('blog_creator')->notice('No hay configuración.');
          return FALSE;
      }

      //fin bloque falta validacion qui si ya se ejecuto hoy (¿ya corrio hoy?)



    } else {
      \Drupal::logger('blog_creator')->notice('No hay blogs pendientes.');
      return FALSE;
    }
  }

  public function programBlogCreate() {
    // Recuperar el primer registro con executed = 0, ordenado por weight asc.
    $item = $this->database->select('blog_program_queue', 'q')
      ->fields('q', ['id', 'topic', 'keywords', 'author'])
      ->condition('q.executed', 0)
      ->orderBy('q.weight', 'ASC')
      ->range(0, 1)
      ->execute()
      ->fetchObject();

    // Asignar a variables locales.
    $id       = $item->id;
    $topic    = $item->topic;
    $keywords = $item->keywords;
    $author   = $item->author;

    //Imprimir las variables.
    $this->loggerFactory
      ->get('blog_creator')
      ->notice(
        'Próximo — ID: @id, Topic: @topic, Keywords: @keywords, Author UID: @author',
        [
          '@id'       => $id,
          '@topic'    => $topic,
          '@keywords' => $keywords,
          '@author'   => $author,
        ]
      );
    
    // Crear el blog usando la API de OpenAI.
    
    
    // 🚀 Generar nuevo blog
    try {
      
      $blogCreatorOpenAiGenerator = \Drupal::service('blog_creator.openai_generator');
      $blogCreatorOpenAiGenerator->petitionBlogToOpenAIProgram($topic, $keywords);

      $this->loggerFactory->get('blog_creator')->notice('Blog generado desde OpenAI exitosamente.');
    } catch (\Exception $e) {

      $this->loggerFactory->get('blog_creator')->notice('Error al generar blog con OpenAI: @msg', ['@msg' => $e->getMessage()]);
    }

    // 🖼️ Generar imágenes
    try {
      
      $imgGen = \Drupal::service('blog_creator.blog_image_generator');
      $imgGen->createOrSearchImageProgram();
      
      $this->loggerFactory->get('blog_creator')->notice('Imágenes generadas y blog_final.txt actualizado.');
    } catch (\Exception $e) {
      $this->loggerFactory->get('blog_creator')->notice('Error al generar imágenes: @msg', ['@msg' => $e->getMessage()]);
      
    }

    // Crear el nodo de blog y colocar los datos generados por OpenAI.
    // validar existencia de carpeta
    $file_path = 'public://blog_creator/program_blog_final.txt';

    if (!file_exists($file_path)) {
      $this->loggerFactory->get('blog_creator')->notice('Archivo program_blog_final.txt no encontrado en @path', ['@path' => $file_path]);
      return;
    }

    $file_content = file_get_contents($file_path);
    $entries = preg_split('/^\s*---\s*$/m', $file_content);

    foreach ($entries as $index => $entry) {
      if (trim($entry) === '') {
        continue;
      }

      $lines = preg_split("/\r\n|\n|\r/", trim($entry));
      $fields = [
        'title-container'       => '',
        'category-container'    => '',
        'sumary-container'      => '',
        'slider-container'      => '',
        'thumb-container'       => '',
        'name-image-slider'     => '',
        'name-image-thumb'      => '',
        'content-container'     => '',
        'url-alias-container'   => '',
        //Las etiquetas delimitadoras, se usan para marcar a otros campos, pero su contenido no se usa ni guarda
        'slider-prompt'       => '',
        'thumb-prompt'        => '',
      ];

      $current = NULL;
      foreach ($lines as $line) {
        $line = trim($line);
        foreach (array_keys($fields) as $key) {
          if (strpos($line, "$key:") === 0) {
            $fields[$key] = trim(substr($line, strlen("$key:")));
            $current = in_array($key, ['title-container', 'category-container', 'sumary-container', 'slider-container', 'thumb-container', 'name-image-slider', 'name-image-thumb', 'content-container', 'url-alias-container',]) ? $key : NULL;
            continue 2;
          }
        }
        if ($current) {
          $fields[$current] .= $line . "\n";
        }
      }

      // Lista de claves que deben existir y contener valor
      $required = [
        'title-container',
        'category-container',
        'content-container',
      ];

      // Array para acumular las claves que falten o estén vacías
      $faltantes = [];

      // Recorremos cada clave obligatoria
      foreach ($required as $key) {
          // Si el campo no existe o está vacío, lo añadimos a faltantes
          if (empty($fields[$key])) {
              $faltantes[] = $key;
          }
      }

      // Si hay alguna clave faltante, lanzamos excepción con detalle
      if (!empty($faltantes)) {
          // Convertimos el array de claves faltantes en una cadena separada por comas
          $lista = implode(', ', $faltantes);
          // Lanza excepción indicando exactamente qué campos faltan y en qué entrada
          $this->loggerFactory->get('blog_creator')->notice('Campos obligatorios faltantes en entrada #@i: @lista', [
            '@i' => $index + 1,
            '@lista' => $lista,
          ]);
          continue;
      }

      $timestamp = time();

      $term_ids = [];

      $category_names = array_map('trim', explode(',', $fields['category-container']));
      foreach ($category_names as $cat_name) {
        $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties([
          'name' => $cat_name,
          'vid' => 'tax_categories_blogs',
        ]);
        if (!$terms) {
          $this->loggerFactory->get('blog_creator')->error("Categoría '@cat' no encontrada en entrada #@i", ['@cat' => $cat_name, '@i' => $index + 1]);
          continue 2;
        }
        $term = reset($terms);
        $term_ids[] = ['target_id' => $term->id()];
      }

      // Cargar el usuario por UID.
      $user = User::load((int) $author);
      if (! $user) {
        $this->loggerFactory->get('blog_creator')->error('Usuario con UID @uid no encontrado para el ítem @id.', ['@uid' => $author,'@id'  => $id,]);
        return;
      }

      // Si existe, asignas directamente el UID para usarlo en el nodo.
      $uid = $user->id();

      // Guardar imágenes como .webp con nombre personalizado
      $slider_file = $this->saveImageFromUrl($fields['slider-container'], $fields['name-image-slider']);
      $thumb_file = $this->saveImageFromUrl($fields['thumb-container'], $fields['name-image-thumb']);

      $paragraph = Paragraph::create([
        'type' => 'ty_pa_field_text_long_page_blog',
        'field_type_par_text_long_pageblo' => [
          'value' => $fields['content-container'],
          'format' => 'full_html',
        ],
      ]);
      $paragraph->save();

      $node = Node::create([
        'type' => 'page_blog',
        'title' => $fields['title-container'],
        'field_conty_page_blog_category' => $term_ids,
        'field_conty_pageblog_sumary' => [
          'value' => $fields['sumary-container'],
          'format' => 'full_html',
        ],
        'field_conty_pageblog_slider_img' => $slider_file ? [
          'target_id' => $slider_file->id(),
          'alt' => 'Slider image for ' . $fields['title-container'],
        ] : NULL,
        'field_conty_pageblog_thum_img' => $thumb_file ? [
          'target_id' => $thumb_file->id(),
          'alt' => 'Thumbnail image for ' . $fields['title-container'],
        ] : NULL,
        'field_conty_pageblog_add_text_pa' => [
          'target_id' => $paragraph->id(),
          'target_revision_id' => $paragraph->getRevisionId(),
        ],
        'uid' => $uid,
        'created' => $timestamp,
      ]);
      $node->save();
      $this->loggerFactory->get('blog_creator')->notice("Nodo creado correctamente con título: '@title'", ['@title' => $fields['title-container']]);

      if (!empty($fields['url-alias-container'])) {
        $alias = $this->generateUniqueAlias($fields['url-alias-container']);
        try {
          PathAlias::create([
            'path' => '/node/' . $node->id(),
            'alias' => $alias,
            'langcode' => $node->language()->getId(),
          ])->save();
          $this->loggerFactory->get('blog_creator')->notice("Alias '@alias' creado para nodo @nid", ['@alias' => $alias, '@nid' => $node->id()]);
        }
        catch (\Exception $e) {
          $this->loggerFactory->get('blog_creator')->error("Error al crear alias '@alias': @msg", ['@alias' => $alias, '@msg' => $e->getMessage()]);
          return;
        }
      }

      $this->loggerFactory->get('blog_creator')->notice('Proceso finalizado para program_blog_final.txt desde cron.');

    }

    // Marcar el ítem como ejecutado con el campo executed = 1. de la tabla para no volver a procesar el registro.
    $this->database->update('blog_program_queue')
      ->fields(['executed' => 1])
      ->condition('id', $id)
      ->execute();

    $this->loggerFactory->get('blog_creator')->notice("Ítem con ID {$id} marcado como ejecutado.");

    // MARCAR COMO EJECUTA EL PROCEO HOY DIA
    // Marcamos que ya corrimos hoy para no repetir el proceso en el dia de hoy 
    \Drupal::service('blog_creator.validator')->markAsRun();
  }

  /**
   * Genera un alias único si el alias propuesto ya existe.
   */
  protected function generateUniqueAlias($base_alias) {
    $alias = $base_alias;
    if ($alias[0] !== '/') {
      $alias = '/' . $alias;
    }

    $storage = \Drupal::entityTypeManager()->getStorage('path_alias');
    $counter = 1;
    $unique_alias = $alias;

    while ($storage->loadByProperties(['alias' => $unique_alias])) {
      $unique_alias = $alias . '-' . $counter;
      $counter++;
    }

    return $unique_alias;
  }

  /**
   * Descarga una imagen desde la URL, la convierte a .webp y la guarda como archivo permanente sin duplicados.
   */
  protected function saveImageFromUrl($url, $custom_name = NULL, $directory = 'public://blog_images') {
    if (empty($url)) {
      return NULL;
    }

    $file_system = \Drupal::service('file_system');
    $file_system->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);

    $data = @file_get_contents($url);
    if ($data === FALSE) {
      return NULL;
    }

    $image = @imagecreatefromstring($data);
    if (!$image) {
      return NULL;
    }

    $base_name = pathinfo($custom_name ?: basename(parse_url($url, PHP_URL_PATH)), PATHINFO_FILENAME);
    $file_name = $base_name . '.webp';
    $destination = $directory . '/' . $file_name;

    $counter = 1;
    while (file_exists($destination)) {
      $file_name = $base_name . '_' . $counter . '.webp';
      $destination = $directory . '/' . $file_name;
      $counter++;
    }

    $real_path = $file_system->realpath($destination);
    if (!imagewebp($image, $real_path, 80)) {
      return NULL;
    }

    imagedestroy($image);

    // ✅ CORRECTO: Crear entidad File directamente
    $file = File::create([
      'uri' => $destination,
      'status' => FileInterface::STATUS_PERMANENT,
    ]);
    $file->save();

    return $file;
  }

  public function probar(string $topic, string $keywords, int $author_uid) {

    sleep(30);
    $this->loggerFactory->get('blog_creator')->notice('Probando el servicio de generación: topic="@topic", keywords="@keywords", author_uid=@uid',
    [
      '@topic'    => $topic,
      '@keywords' => $keywords,
      '@uid'      => $author_uid,
    ]);
  }

  public function generateBlogCreate(string $topic, string $keywords, int $author_uid): void {
    try {
      // 0) Normalizar inputs y log de inicio.
      $topic    = trim($topic);
      $keywords = trim($keywords);
      $this->loggerFactory->get('blog_creator')->notice(
        'Iniciando generación de blog: topic="@topic", keywords="@keywords", author_uid=@uid',
        ['@topic' => $topic, '@keywords' => $keywords, '@uid' => $author_uid]
      );

      // 1) Llamada a OpenAI
      \Drupal::service('blog_creator.openai_generator')
        ->petitionBlogToOpenAIGenerate($topic, $keywords);
      $this->loggerFactory->get('blog_creator')
        ->notice('Blog generado desde la interfaz con OpenAI exitosamente.');

      // 2) Generar imágenes
      \Drupal::service('blog_creator.blog_image_generator')
        ->createOrSearchImageGenerate();
      $this->loggerFactory->get('blog_creator')
        ->notice('Imágenes generadas y generate_blog_final.txt actualizado.');

      // 3) Leer el archivo generado
      $file_path = 'public://blog_creator/generate_blog_final.txt';
      if (! file_exists($file_path)) {
        throw new \RuntimeException("Archivo no encontrado en {$file_path}");
      }
      $file_content = file_get_contents($file_path);
      if ($file_content === FALSE) {
        throw new \RuntimeException("No se pudo leer {$file_path}");
      }

      // 4) Separar entradas por '---'
      $entries = preg_split('/^\s*---\s*$/m', $file_content);
      if (empty($entries)) {
        throw new \RuntimeException('El contenido está vacío o malformado.');
      }

      foreach ($entries as $index => $entry) {
        if (trim($entry) === '') {
          continue;
        }

        // 4.a) Extraer campos
        $lines = preg_split("/\r\n|\n|\r/", trim($entry));
        $fields = [
          'title-container'       => '',
          'category-container'    => '',
          'sumary-container'      => '',
          'slider-container'      => '',
          'thumb-container'       => '',
          'name-image-slider'     => '',
          'name-image-thumb'      => '',
          'content-container'     => '',
          'url-alias-container'   => '',
          //Las etiquetas delimitadoras, se usan para marcar a otros campos, pero su contenido no se usa ni guarda
          'slider-prompt'       => '',
          'thumb-prompt'        => '',
        ];
        $current = NULL;
        foreach ($lines as $line) {
          $line = trim($line);
          foreach (array_keys($fields) as $key) {
            if (strpos($line, "$key:") === 0) {
              $fields[$key] = trim(substr($line, strlen("$key:")));
              $current = in_array($key, ['title-container', 'category-container', 'sumary-container', 'slider-container', 'thumb-container', 'name-image-slider', 'name-image-thumb', 'content-container', 'url-alias-container',]) ? $key : NULL;
              continue 2;
            }
          }
          if ($current) {
            $fields[$current] .= $line . "\n";
          }
        }

        // 4.b) Validar campos obligatorios

        // Lista de claves que deben existir y contener valor
        $required = [
          'title-container',
          'category-container',
          'content-container',
        ];

        // Array para acumular las claves que falten o estén vacías
        $faltantes = [];

        // Recorremos cada clave obligatoria
        foreach ($required as $key) {
            // Si el campo no existe o está vacío, lo añadimos a faltantes
            if (empty($fields[$key])) {
                $faltantes[] = $key;
            }
        }

        // Si hay alguna clave faltante, lanzamos excepción con detalle
        if (!empty($faltantes)) {
            // Convertimos el array de claves faltantes en una cadena separada por comas
            $lista = implode(', ', $faltantes);
            // Lanza excepción indicando exactamente qué campos faltan y en qué entrada
            throw new \RuntimeException(
                "Faltan campos obligatorios ({$lista}) en la entrada #".($index + 1)
            );
        }


        // 5) Taxonomías
        $term_ids = [];
        foreach (explode(',', $fields['category-container']) as $cat) {
          $cat = trim($cat);
          $terms = \Drupal::entityTypeManager()
            ->getStorage('taxonomy_term')
            ->loadByProperties(['name' => $cat, 'vid' => 'tax_categories_blogs']);
          if (empty($terms)) {
            throw new \RuntimeException("Categoría '{$cat}' no encontrada en la entrada #".($index + 1));
          }
          $term_ids[] = ['target_id' => reset($terms)->id()];
        }

        // 6) Usuario
        $user = User::load($author_uid);
        if (! $user) {
          throw new \RuntimeException("Usuario UID {$author_uid} no encontrado.");
        }
        $uid = $user->id();

        // 7) Guardar imágenes
        $slider_file = $this->saveImageFromUrl($fields['slider-container'], $fields['name-image-slider']);
        $thumb_file  = $this->saveImageFromUrl($fields['thumb-container'], $fields['name-image-thumb']);

        // 8) Crear párrafo
        $paragraph = Paragraph::create([
          'type' => 'ty_pa_field_text_long_page_blog',
          'field_type_par_text_long_pageblo' => [
            'value'  => $fields['content-container'],
            'format' => 'full_html',
          ],
        ]);
        $paragraph->save();

        // 9) Crear nodo
        $node = Node::create([
          'type' => 'page_blog',
          'title' => $fields['title-container'],
          'field_conty_page_blog_category' => $term_ids,
          'field_conty_pageblog_sumary' => [
            'value'  => $fields['sumary-container'],
            'format' => 'full_html',
          ],
          'field_conty_pageblog_slider_img' => $slider_file ? [
            'target_id' => $slider_file->id(),
            'alt'       => 'Slider image for ' . $fields['title-container'],
          ] : NULL,
          'field_conty_pageblog_thum_img' => $thumb_file ? [
            'target_id' => $thumb_file->id(),
            'alt'       => 'Thumbnail image for ' . $fields['title-container'],
          ] : NULL,
          'field_conty_pageblog_add_text_pa' => [
            'target_id'        => $paragraph->id(),
            'target_revision_id'=> $paragraph->getRevisionId(),
          ],
          'uid'     => $uid,
          'created' => time(),
        ]);
        $node->save();

        // 10) Alias (opcional)
        if (! empty($fields['url-alias-container'])) {
          $alias = $this->generateUniqueAlias($fields['url-alias-container']);
          PathAlias::create([
            'path'     => '/node/' . $node->id(),
            'alias'    => $alias,
            'langcode' => $node->language()->getId(),
          ])->save();
        }
      }

      // Éxito final
      $this->loggerFactory->get('blog_creator')
        ->notice('Blog generado correctamente desde la interfaz.');
    }
    catch (\Exception $e) {
      // Log de detalle y re-lanzar para que lo capture el formulario o cron
      $this->loggerFactory->get('blog_creator')
        ->error('generateBlogCreate falló: @msg', ['@msg' => $e->getMessage()]);
      throw $e;
    }
  }



}
