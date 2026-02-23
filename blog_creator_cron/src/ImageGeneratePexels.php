<?php

namespace Drupal\blog_creator_cron;

use Drupal\Core\Site\Settings;
use Drupal\Core\File\FileSystemInterface;
use GuzzleHttp\Client;

class ImageGeneratePexels {

  /**
   * Genera una imagen desde Pexels usando búsqueda por palabra clave.
   *
   * @param string $prompt
   *   Palabra clave de búsqueda.
   * @param string $filename
   *   Nombre del archivo para guardar.
   * @param string $size
   *   Tamaño (pexels: 'original', 'large', 'medium', etc.)
   *
   * @return string
   *   URL pública de la imagen o ruta local guardada.
   *
   * @throws \RuntimeException
   *   Si no se encuentra imagen o hay error de red.
   */
  public function generarImagenPexels(string $prompt, string $filename, string $size = 'large'): string {
    $apiKey = Settings::get('pexels_api_key');
    $client = new Client([
      'base_uri' => 'https://api.pexels.com/v1/',
      'headers' => [
        'Authorization' => $apiKey,
      ],
    ]);

    $response = $client->get('search', [
      'query' => [
        'query' => $prompt,
        'per_page' => 1,
      ],
    ]);

    $data = json_decode($response->getBody(), true);
    $photo = $data['photos'][0] ?? null;

    if (!$photo || empty($photo['src'][$size])) {
      throw new \RuntimeException("No se encontró imagen de tamaño '$size' para '$prompt'");
    }

    $image_url = $photo['src'][$size];

    // Descargar y guardar imagen
    $image_data = file_get_contents($image_url);
    if ($image_data === false) {
      throw new \RuntimeException("No se pudo descargar la imagen desde $image_url");
    }

    $file_system = \Drupal::service('file_system');
    $directory = 'public://blog_creator_cron';
    $file_system->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY);

    $path = $file_system->realpath($directory . '/' . $filename);
    file_put_contents($path, $image_data);
    // fin descarga y guardado

    return $image_url;
  }
}
