<?php

namespace Drupal\blog_creator_cron;

class ImageGenerateDefault {

  public function generarImagenDefault(string $filename): string {
    $urls = [
        'slider_image.png' => 'https://drive.usercontent.google.com/download?id=1fGFOk-ESGH4YQJ0VGH_IKrKIdg4Jm--5&export=view&authuser=0',
        'thumbnail_image.png' => 'https://drive.usercontent.google.com/download?id=1ZNg5V05090K_72YBtZASR-D0JCO6b2B7&export=view&authuser=0',
      ];
    
      if (isset($urls[$filename])) {
        return $urls[$filename];
      }
    
      // En caso de que se pida otro archivo, retornar una imagen dummy genérica o error
      return 'https://picsum.photos/1024/768';
    }
}
