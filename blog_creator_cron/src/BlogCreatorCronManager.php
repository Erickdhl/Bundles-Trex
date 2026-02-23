<?php

namespace Drupal\blog_creator_cron;

use Drupal\Core\File\FileSystemInterface;
use Drupal\node\Entity\Node;
use Drupal\taxonomy\Entity\Term;
use Drupal\user\Entity\User;
use Drupal\path_alias\Entity\PathAlias;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\file\FileInterface;
use Drupal\file\Entity\File; // ✅ IMPORTACIÓN CORRECTA PARA CREAR ARCHIVO

/**
 * Servicio para procesar el archivo de blog y crear el contenido.
 */
class BlogCreatorCronManager {

  /**
   * Procesa el archivo TXT y crea múltiples blogs.
   */
  public function processBlogFile() {
    $logger = \Drupal::logger('blog_creator_cron');
    $logger->notice('Iniciando processBlogFile desde el cron.');

    // 🚀 Generar nuevo blog y visual prompts antes de procesarlos
    try {
      /** @var \Drupal\blog_creator_cron\BlogOpenAiGenerator $openai */
      $openai = \Drupal::service('blog_creator_cron.openai_generator');
       $openai->generarDesdeEntrada("Machupicchu, ruins of Cusco", "Guisela"); // 👈 cambiar la entrada de tema y autor

      $logger->info('✅ Blog generado desde OpenAI exitosamente.');
    } catch (\Exception $e) {
      $logger->error('❌ Error al generar blog con OpenAI: @msg', ['@msg' => $e->getMessage()]);
      return;
    }

    // 🖼️ Generar imágenes desde visual_prompts.txt y completar blog.txt
    try {
      /** @var \Drupal\blog_creator_cron\BlogImageGenerator $imgGen */
      $imgGen = \Drupal::service('blog_creator_cron.blog_image_generator');
      $imgGen->procesarImagenesDesdePrompts();

      $logger->info('🖼️ Imágenes generadas y blog_final.txt actualizado.');
    } catch (\Exception $e) {
      $logger->error('❌ Error al generar imágenes: @msg', ['@msg' => $e->getMessage()]);
      return;
    }

    //$module_path = \Drupal::service('extension.list.module')->getPath('blog_creator_cron');
    //$file_path = $module_path . '/data/blog_final.txt';
    $file_path = 'public://blog_creator_cron/blog_final.txt';

    if (!file_exists($file_path)) {
      $logger->error('Archivo no encontrado en @path', ['@path' => $file_path]);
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
        'autor-user-container'  => '',
        'url-alias-container'   => '',
      ];

      $current_field = null;

      foreach ($lines as $line) {
        $line = trim($line);

        foreach (array_keys($fields) as $key) {
          if (strpos($line, $key . ':') === 0) {
            $fields[$key] = trim(substr($line, strlen($key . ':')));
            $current_field = in_array($key, ['sumary-container', 'content-container']) ? $key : null;
            continue 2;
          }
        }

        if ($current_field) {
          $fields[$current_field] .= $line . "\n";
        }
      }

      if (empty($fields['title-container']) || empty($fields['category-container']) || empty($fields['content-container']) || empty($fields['autor-user-container'])) {
        $logger->warning('Campos obligatorios faltantes en entrada #@i', ['@i' => $index + 1]);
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
          $logger->error("Categoría '@cat' no encontrada en entrada #@i", ['@cat' => $cat_name, '@i' => $index + 1]);
          continue 2;
        }
        $term = reset($terms);
        $term_ids[] = ['target_id' => $term->id()];
      }

      $users = \Drupal::entityTypeManager()->getStorage('user')->loadByProperties(['name' => $fields['autor-user-container']]);
      if (!$users) {
        $logger->error("Usuario '@user' no encontrado en entrada #@i", ['@user' => $fields['autor-user-container'], '@i' => $index + 1]);
        continue;
      }
      $uid = reset($users)->id();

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
      $logger->info("Nodo creado correctamente con título: '@title'", ['@title' => $fields['title-container']]);

      if (!empty($fields['url-alias-container'])) {
        $alias = $this->generateUniqueAlias($fields['url-alias-container']);

        try {
          PathAlias::create([
            'path' => '/node/' . $node->id(),
            'alias' => $alias,
            'langcode' => $node->language()->getId(),
          ])->save();
          $logger->info("Alias '@alias' creado para nodo @nid", ['@alias' => $alias, '@nid' => $node->id()]);
        }
        catch (\Exception $e) {
          $logger->error("Error al crear alias '@alias': @msg", ['@alias' => $alias, '@msg' => $e->getMessage()]);
        }
      }
    }

    $logger->notice('Proceso finalizado de entradas desde cron.');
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

}
