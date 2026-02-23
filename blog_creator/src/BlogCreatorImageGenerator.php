<?php

namespace Drupal\blog_creator;

class BlogCreatorImageGenerator {

  public function createOrSearchImageProgram(): void {
    $logger = \Drupal::logger('blog_creator');
    $file_system = \Drupal::service('file_system');

    $blog_file = $file_system->realpath('public://blog_creator/program_blog.txt');
    if (!file_exists($blog_file)) {
      $logger->error("No se encontró program_blog.txt para extraer los prompts.");
      return;
    }

    // 1) Leemos blog_estructurado.txt y buscamos las líneas slider-prompt y thumb-prompt
    $raw = file_get_contents($blog_file);
    // === CAMBIO: extracción de PROMPTS en un solo regex, dado que siempre viene slider-prompt: luego thumb-prompt: ===
    if (preg_match(
          '/slider-prompt:\s*(.*?)\s*thumb-prompt:\s*(.*?)\s*$/is',
          $raw,
          $matches
        )) {
      $slider_prompt = trim($matches[1]);  // CAMBIO: grupo 1 = texto entre slider-prompt: y thumb-prompt:
      $thumb_prompt  = trim($matches[2]);  // CAMBIO: grupo 2 = texto tras thumb-prompt: hasta el final
    }
    else {
      $slider_prompt = '';
      $thumb_prompt  = '';
    }
    // === FIN CAMBIO ===

    if ($slider_prompt === '' || $thumb_prompt === '') {
      $logger->error("No se encontraron ambos prompts (slider-prompt y thumb-prompt) en blog.txt.");
      return;
    }

    // 2) Servicios de generación
    $defaultGen = \Drupal::service('blog_creator.image_generator_default');
    $pexelsGen  = \Drupal::service('blog_creator.image_generator_pexels');

    // 3) Generación del slider
    try {
      $slider_url = $pexelsGen->generarImagenPexels($slider_prompt, 'slider_image.png', 'large');
      $logger->info("Imagen 'slider_image_pexels.png' encontrada exitosamente con Pexels.");
    }
    catch (\Throwable $e) {
      $logger->warning("Falla al generar slider con Pexels: " . $e->getMessage());
      $slider_url = $defaultGen->generarImagenDefault('slider_image.png');
      $logger->info("Imagen 'slider_image.png' generada con el generador default.");
    }

    // 4) Generación del thumbnail
    try {
      $thumb_url = $pexelsGen->generarImagenPexels($thumb_prompt, 'thumbnail_image.png', 'large');
      $logger->info("Imagen 'thumbnail_image_pexels.png' generada exitosamente con Pexels.");
    }
    catch (\Throwable $e) {
      $logger->warning("Falla al generar thumbnail con Pexels: " . $e->getMessage());
      $thumb_url = $defaultGen->generarImagenDefault('thumbnail_image.png');
      $logger->info("Imagen 'thumbnail_image.png' generada con el generador default.");
    }

    // 5) Añadimos las URLs al final de blog_final.txt
    $final_path = $file_system->realpath('public://blog_creator/program_blog_final.txt');
    $blog       = file_get_contents($blog_file) ?: '';
    $blog      .= "\n\nslider-container: $slider_url\nthumb-container: $thumb_url";
    file_put_contents($final_path, $blog);

    $logger->info("program_blog_final.txt generado y actualizado con rutas de imágenes.");
  }

  public function createOrSearchImageGenerate(): void {
    $logger = \Drupal::logger('blog_creator');
    $file_system = \Drupal::service('file_system');

    $blog_file = 'public://blog_creator/generate_blog.txt';
    if (!file_exists($blog_file)) {
      $logger->error("No se encontró generate_blog.txt para extraer los prompts.");
      return;
    }

    // 1) Leemos blog_estructurado.txt y buscamos las líneas slider-prompt y thumb-prompt
    $raw = file_get_contents($blog_file);
    // === CAMBIO: extracción de PROMPTS en un solo regex, dado que siempre viene slider-prompt: luego thumb-prompt: ===
    if (preg_match(
          '/slider-prompt:\s*(.*?)\s*thumb-prompt:\s*(.*?)\s*$/is',
          $raw,
          $matches
        )) {
      $slider_prompt = trim($matches[1]);  // CAMBIO: grupo 1 = texto entre slider-prompt: y thumb-prompt:
      $thumb_prompt  = trim($matches[2]);  // CAMBIO: grupo 2 = texto tras thumb-prompt: hasta el final
    }
    else {
      $slider_prompt = '';
      $thumb_prompt  = '';
    }
    // === FIN CAMBIO ===


    if ($slider_prompt === '' || $thumb_prompt === '') {
      $logger->error("No se encontraron ambos prompts (slider-prompt y thumb-prompt) en blog.txt.");
      return;
    }

    // 2) Servicios de generación
    $defaultGen = \Drupal::service('blog_creator.image_generator_default');
    $pexelsGen  = \Drupal::service('blog_creator.image_generator_pexels');

    // 3) Generación del slider
    try {
      $slider_url = $pexelsGen->generarImagenPexels($slider_prompt, 'slider_image.png', 'large');
      $logger->info("Imagen 'slider_image_pexels.png' encontrada exitosamente con Pexels.");
    }
    catch (\Throwable $e) {
      $logger->warning("Falla al generar slider con Pexels: " . $e->getMessage());
      $slider_url = $defaultGen->generarImagenDefault('slider_image.png');
      $logger->info("Imagen 'slider_image.png' generada con el generador default.");
    }

    // 4) Generación del thumbnail
    try {
      $thumb_url = $pexelsGen->generarImagenPexels($thumb_prompt, 'thumbnail_image.png', 'large');
      $logger->info("Imagen 'thumbnail_image_pexels.png' generada exitosamente con Pexels.");
    }
    catch (\Throwable $e) {
      $logger->warning("Falla al generar thumbnail con Pexels: " . $e->getMessage());
      $thumb_url = $defaultGen->generarImagenDefault('thumbnail_image.png');
      $logger->info("Imagen 'thumbnail_image.png' generada con el generador default.");
    }

    // 5) Añadimos las URLs al final de blog_final.txt
    $final_path = $file_system->realpath('public://blog_creator/generate_blog_final.txt');
    $blog       = file_get_contents($blog_file) ?: '';
    $blog      .= "\n\nslider-container: $slider_url\nthumb-container: $thumb_url";
    file_put_contents($final_path, $blog);

    $logger->info("generate_blog_final.txt generado y actualizado con rutas de imágenes.");
  }

  







}
