<?php

namespace Drupal\blog_creator_cron;

class BlogImageGenerator {

  public function procesarImagenesDesdePrompts(): void {
    $logger = \Drupal::logger('blog_creator_cron');
    $file_system = \Drupal::service('file_system');

    $visual_file = 'public://blog_creator_cron/visual_prompts.txt';
    $blog_file = 'public://blog_creator_cron/blog.txt';

    if (!file_exists($blog_file) || !file_exists($visual_file)) {
      $logger->error("❌ Faltan archivos necesarios para generar el blog.");
      return;
    }

    $raw = file_get_contents($visual_file);
    $cleaned = str_replace('===VISUAL PROMPTS===', '', $raw);
    $lines = array_values(array_filter(array_map('trim', explode("\n", $cleaned))));

    if (count($lines) < 2) {
      $logger->error("❌ No se encontraron dos prompts válidos en visual_prompts.txt.");
      return;
    }

    $slider_prompt = preg_replace('/\*\*.*?\*\*:\s*/', '', $lines[0]);
    $thumb_prompt  = preg_replace('/\*\*.*?\*\*:\s*/', '', $lines[1]);

    //lamado a Dall-e
    // $dalleGen = \Drupal::service('blog_creator_cron.image_generator_dalle');
    $defaultGen = \Drupal::service('blog_creator_cron.image_generator_default');
    $pexelsGen = \Drupal::service('blog_creator_cron.image_generator_pexels');

    // Generación del slider
    try {
      //$slider_url = $dalleGen->generarImagenDalle($slider_prompt, 'slider_image.png', '1792x1024');
      //$logger->info("✅ Imagen 'slider_image.png' generada exitosamente con DALL·E.");
      $slider_url = $pexelsGen->generarImagenPexels($slider_prompt, 'slider_image.png', 'large');
      $logger->info("✅ Imagen 'slider_image_pexels.png' encontrada exitosamente con pexels.");
    } catch (\Throwable $e) {
      //$logger->warning("⚠️ Falla al generar 'slider_image.png' con DALL·E: " . $e->getMessage());
      $logger->warning("⚠️ Falla al generar 'slider_image.png' con pexels: " . $e->getMessage());
      $slider_url = $defaultGen->generarImagenDefault('slider_image.png');
      $logger->info("🟡 Imagen 'slider_image.png' generada con el generador default.");
    }

    // Generación del thumbnail
    try {
      //$thumb_url = $dalleGen->generarImagenDalle($thumb_prompt, 'thumbnail_image.png', '1024x1024');
      //$logger->info("✅ Imagen 'thumbnail_image.png' generada exitosamente con DALL·E.");
      $thumb_url = $pexelsGen->generarImagenPexels($thumb_prompt, 'thumbnail_image.png', 'large');
      $logger->info("✅ Imagen 'thumbnail_image_pexels.png' generada exitosamente con Pexels.");
    } catch (\Throwable $e) {
      //$logger->warning("⚠️ Falla al generar 'thumbnail_image.png' con DALL·E: " . $e->getMessage());
      $logger->warning("⚠️ Falla al generar 'thumbnail_image.png' con pexels " . $e->getMessage());
      $thumb_url = $defaultGen->generarImagenDefault('thumbnail_image.png');
      $logger->info("🟡 Imagen 'thumbnail_image.png' generada con el generador default.");
    }

    $blog = file_get_contents($blog_file);
    $blog .= "\n\nslider-container: $slider_url\nthumb-container: $thumb_url";

    $final_path = $file_system->realpath('public://blog_creator_cron/blog_final.txt');
    file_put_contents($final_path, $blog);

    $logger->info("✅ blog_final.txt generado y actualizado con rutas de imágenes.");
  }
}
