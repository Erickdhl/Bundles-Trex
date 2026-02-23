<?php

namespace Drupal\blog_creator_cron;

use GuzzleHttp\Client;
use Drupal\Core\Site\Settings;
use Drupal\Core\File\FileSystemInterface;

class ImageGenerateDalle {

  /**
   * Genera una imagen usando la API de DALL·E y la guarda en public://blog_creator_cron/
   *
   * @param string $prompt
   *   Texto descriptivo para la imagen.
   * @param string $filename
   *   Nombre del archivo de destino.
   * @param string $size
   *   Tamaño de la imagen (por ejemplo: '1024x1024').
   *
   * @return string
   *   URL de la imagen generada por la API.
   *
   * @throws \RuntimeException
   *   Si la imagen no se puede descargar o guardar.
   */
  public function generarImagenDalle(string $prompt, string $filename, string $size): string {
    $apiKey = Settings::get('openai_api_key');

    $client = new Client([
      'base_uri' => 'https://api.openai.com',
      'headers' => [
        'Authorization' => 'Bearer ' . $apiKey,
        'Content-Type' => 'application/json',
      ],
    ]);

    $response = $client->post('/v1/images/generations', [
      'json' => [
        'model' => 'dall-e-3',
        'prompt' => $prompt,
        'size' => $size,
        'quality' => 'standard',
        'n' => 1,
      ],
    ]);

    $data = json_decode($response->getBody(), true);
    $url = $data['data'][0]['url'];

    // Descarga y guardado en el sistema de archivos de Drupal
    $file_system = \Drupal::service('file_system');
    $directory = 'public://blog_creator_cron';
    $file_system->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY);

    $path = $file_system->realpath($directory . '/' . $filename);

    $image_data = file_get_contents($url);
    if ($image_data === false) {
      throw new \RuntimeException("No se pudo descargar la imagen desde $url");
    }

    if (file_put_contents($path, $image_data) === false) {
      throw new \RuntimeException("No se pudo guardar la imagen en $path");
    }
    // fin descarga y guardado

    return $url;
  }
}
