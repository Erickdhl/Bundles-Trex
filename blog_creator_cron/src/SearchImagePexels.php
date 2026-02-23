<?php

namespace Drupal\pexels_search;

use GuzzleHttp\Client;
use Drupal\Core\Site\Settings;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;

/**
 * Servicio para buscar imágenes desde la API de Pexels.
 */
class SearchImagePexels {

  protected string $apiKey;
  protected Client $client;
  protected FileSystemInterface $fileSystem;
  protected $logger;

  public function __construct(FileSystemInterface $fileSystem, LoggerChannelFactoryInterface $loggerFactory) {
    $this->apiKey = Settings::get('pexels_api_key');
    $this->client = new Client(['base_uri' => 'https://api.pexels.com']);
    $this->fileSystem = $fileSystem;
    $this->logger = $loggerFactory->get('pexels_search');
  }

  /**
   * Busca imágenes usando la API de Pexels y guarda resultados en un archivo.
   *
   * @param string $query
   *   Término de búsqueda.
   * @param int $cantidad
   *   Número de imágenes a obtener.
   * @param string $tamano
   *   Tamaño de imagen deseado (ej: original, large, medium, small).
   */
  public function buscar(string $query, int $cantidad = 1, string $tamano = 'large'): void {
    try {
      $response = $this->client->request('GET', '/v1/search', [
        'headers' => [
          'Authorization' => $this->apiKey,
        ],
        'query' => [
          'query' => $query,
          'per_page' => $cantidad,
        ],
      ]);

      $data = json_decode($response->getBody(), true);
      $fotos = $data['photos'] ?? [];

      if (empty($fotos)) {
        $this->logger->warning("⚠️ No se encontraron resultados para '$query'.");
        return;
      }

      // Ruta del archivo de salida
      $output_path = 'public://pexels_search/imagenes_resultado.txt';
      $real_path = $this->fileSystem->realpath($output_path);
      if (!file_exists(dirname($real_path))) {
        mkdir(dirname($real_path), 0775, true);
      }

      $contenido = "🔍 Resultados de búsqueda para: $query\n\n";

      foreach ($fotos as $index => $foto) {
        $contenido .= "Imagen #" . ($index + 1) . "\n";
        $contenido .= "Título: " . ($foto['alt'] ?? 'Sin descripción') . "\n";
        $contenido .= "Tamaño ($tamano): " . ($foto['src'][$tamano] ?? $foto['src']['original']) . "\n";
        $contenido .= "Autor: " . $foto['photographer'] . " (" . $foto['photographer_url'] . ")\n\n";
      }

      file_put_contents($real_path, $contenido);
      $this->logger->info("Archivo de resultados actualizado en: $real_path");

    } catch (\Exception $e) {
      $this->logger->error('Error al buscar en Pexels: ' . $e->getMessage());
    }
  }

}
