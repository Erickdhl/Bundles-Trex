<?php

namespace Drupal\blog_creator;

use GuzzleHttp\Client;
use Drupal\Core\Config\ConfigFactoryInterface;
use GuzzleHttp\Exception\RequestException;

/**
 * Servicio que parafrasea un texto usando openAI.
 */
class BlogCreatorParafraseGenerator {

  protected $apiKey;

  protected $config;

  public function __construct(ConfigFactoryInterface $config_factory) {

    // Cargamos la configuración blog_creator.settingsprontopromt
    $this->config = $config_factory->get('blog_creator.settings');
    // Y extraemos la API key
    $this->apiKey = $this->config->get('openai_api_key');
  }
  
  public function programParaphrase() {

    // Verificamos si la API key está configurada
    $file_system   = \Drupal::service('file_system');
    $realPath      = $file_system->realpath('public://blog_creator/program_blog_real.txt');
    if (!file_exists($realPath)) {
      \Drupal::logger('blog_creator')->error("No se encontró program_blog_real.txt.");
      return;
    }
    $articleHtml   = file_get_contents($realPath);
    if ($articleHtml === FALSE) {
      \Drupal::logger('blog_creator')->error("No se pudo leer program_blog_real.txt");
      return;
    }

    $messages = $this->promtparafrase_article($articleHtml);

    // declaramos el cliente de GuzzleHttp que usaremos para la peticion
    $client = new Client([
      'base_uri' => 'https://api.openai.com/v1/',
      'headers'  => [
        'Authorization' => 'Bearer ' . $this->apiKey,
        'Content-Type'  => 'application/json',
      ],
    ]);

    // Hacemos la petición pasando solo el body
    try {
      $response = $client->post('chat/completions', [
        'json' => [
          'model'       => 'gpt-4o',
          'messages'    => $messages,
          'temperature' => 0.7,
        ],
      ]);

      // Procesamos la respuesta
      $data  = json_decode($response->getBody()->getContents(), TRUE);
      $reply = $data['choices'][0]['message']['content'] ?? '';

      // Limpiamos el bloque ```html…```
      $cleanReply = $this->cleanHtmlOutput($reply);

      // 5) Guardamos o devolvemos el resultado
      $outPath = $file_system->realpath('public://blog_creator/program_blog_paraphrased.txt');
      file_put_contents($outPath, $cleanReply);
      if (!file_exists($outPath)) {
        \Drupal::logger('blog_creator')->error("No se encontró program_blog_paraphrased.txt");
        return;
      }

      \Drupal::logger('blog_creator')->info('Artículo parafraseado guardado.');
      
    } catch (\Exception $e) {
      \Drupal::logger('blog_creator')->error("Error al parafrasear contenido con GPT-4: " . $e->getMessage());
    }
  }

  public function generateParaphrase() {
    try {

      // Verificamos si la API key está configurada
      $file_system   = \Drupal::service('file_system');
      $realPath      = $file_system->realpath('public://blog_creator/generate_blog_real.txt');
      if (!file_exists($realPath)) {
        \Drupal::logger('blog_creator')->error("No se encontró generate_blog_real.txt.");
        return;
      }
      $articleHtml   = file_get_contents($realPath);
      if ($articleHtml === FALSE) {
        \Drupal::logger('blog_creator')->error("No se pudo leer generate_blog_real.txt");
        return;
      }

      $messages = $this->promtparafrase_article($articleHtml);

      // declaramos el cliente de GuzzleHttp que usaremos para la peticion
      $client = new Client([
        'base_uri' => 'https://api.openai.com/v1/',
        'headers'  => [
          'Authorization' => 'Bearer ' . $this->apiKey,
          'Content-Type'  => 'application/json',
        ],
      ]);

    // Hacemos la petición pasando solo el body
    
      $response = $client->post('chat/completions', [
        'json' => [
          'model'       => 'gpt-4o',
          'messages'    => $messages,
          'temperature' => 0.7,
        ],
      ]);

      // Procesamos la respuesta
      $data  = json_decode($response->getBody()->getContents(), TRUE);
      $reply = $data['choices'][0]['message']['content'] ?? '';

      // Limpiamos el bloque ```html…```
      $cleanReply = $this->cleanHtmlOutput($reply);

      // 5) Guardamos o devolvemos el resultado
      $outPath = $file_system->realpath('public://blog_creator/generate_blog_paraphrased.txt');
      file_put_contents($outPath, $cleanReply);
      if (!file_exists($outPath)) {
        \Drupal::logger('blog_creator')->error("No se encontró generate_blog_paraphrased.txt");
        return;
      }

      \Drupal::logger('blog_creator_generate')->info('Artículo parafraseado guardado.');
      
    } 
    catch (RequestException $e) {
      // Si hay respuesta HTTP de OpenAI…
      if ($e->getResponse() !== null) {
        $status = $e->getResponse()->getStatusCode();
        $err    = (string) $e->getResponse()->getBody();
        switch ($status) {
          case 401:
            throw new \RuntimeException("Clave API inválida: {$err}", 401, $e);
          case 429:
            throw new \RuntimeException("Límite de tokens excedido: {$err}", 429, $e);
          default:
            throw new \RuntimeException("Error de OpenAI (HTTP {$status}): {$err}", $status, $e);
        }
      }
      // Si no hubo respuesta (fallo de red, DNS, time-out…)
      throw new \RuntimeException('Error de conexión con OpenAI: ' . $e->getMessage(), $e->getCode(), $e);
    }
    catch (\RuntimeException $e) {
      \Drupal::logger('blog_creator')->error("Error en petitionBlogToOpenAIparafrase" . $e->getMessage());
      throw $e;
    }
  }


  private function promtparafrase_article(string $articleHtml): array {
      // Define the messages exactly as an array
      $messages = [
          [
              'role'    => 'system',
              'content' => <<<'EOT'
  You are a clear and friendly assistant that rewrites English text into simpler, more natural language suitable for a general audience. You preserve important technical, cultural, and contextual terms, and improve fluency, readability, and structure while avoiding academic or overly formal tone.
  EOT
          ],
          [
              'role'    => 'user',
              'content' => <<<EOT
  Paraphrase the following English (US) text in a way that sounds like it was written by a real person — not AI. The goal is to produce clear, simple, and conversational English that follows QuillBot's 'Simple' mode paraphrasing, while also reducing the chance of detection by AI detectors like QuillBot's. The final result should ideally score 0% as AI-generated.

  Important:
  - It is better to sound slightly awkward, informal, or repetitive than to sound perfectly balanced or auto-generated.
  - You must avoid polished sentence structures that feel like textbook explanations.
  - Follow all instructions below as style rules, not just suggestions.

  Use everyday vocabulary and smooth-but-natural phrasing suitable for general readers. Replace approximately 1 in 3 words with simpler or more conversational alternatives while keeping the meaning.

  ### Do:
  - Break down long or complex sentences into smaller, clearer ones
  - Use casual transitions or tone shifts (“maybe”, “you could say”, “kind of”)
  - Include mild speculation when fitting (“people say...”, “seems like”, “probably”)
  - Rephrase with a spoken-explanation tone, even if slightly messy or redundant
  - Accept awkward or literal phrasing if it feels natural (e.g., “get cold” > “become chilled”)
  - Favor verbs tied to physical experience (“stay longer”, “eat together”) over abstract ones
  - Reorder or reframe ideas only if it improves clarity or flow

  ### Avoid:
  - Academic, formal, or encyclopedic tone
  - Perfectly parallel lists (e.g., “X, Y, and Z that do A, B, and C”)
  - Overly polished or lyrical language
  - Generic phrases often used by AI (e.g., “Experts believe…”, “This illustrates…”)
  - Technical or overly precise synonyms unless truly needed

  ### Instead of this → Use this:
  - “Experts believe it was built in the 1400s.” → “Some people think it was made maybe in the 1400s—but no one really knows for sure.”
  - “The site is famous for…” → “It’s kind of known for…”
  - “It demonstrates the use of…” → “It shows how people used to…”

  ***HTML Preservation Instructions***:
  - You may paraphrase any visible text between HTML tags, including section titles and body content.
  - This includes any text meant to be seen by readers — from titles to descriptions — but never the HTML tags themselves.
  - Do not add, remove, rename, rewrap, or reorder any HTML tags or their attributes.
  - Keep the exact same HTML structure: same tags, same nesting, same order.
  - Only modify the words between the tags — the tags themselves must remain untouched.

  Text to paraphrase:
  """{$articleHtml}"""
  EOT
          ],
      ];

      // Return the messages array unchanged
      return $messages;
  }


  private function cleanHtmlOutput(string $output): string {
    // trim() elimina espacios en blanco al inicio y al final
    $trimmed = trim($output);

    // El modificador 's' hace que el punto también matchee saltos de línea
    return preg_replace(
      '/^```html\s*(.*?)\s*```$/s',
      '$1',
      $trimmed
    ) ?: '';
  }
}