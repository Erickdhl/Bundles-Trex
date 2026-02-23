<?php

namespace Drupal\blog_creator_cron;

use GuzzleHttp\Client;
use Drupal\Core\Site\Settings;

/**
 * Servicio que genera el contenido del blog usando la API de OpenAI.
 */
class BlogOpenAiGenerator {

  protected $apiKey;

  public function __construct() {
    $this->apiKey = Settings::get('openai_api_key');
  }

  public function generarDesdeEntrada(string $tema, string $autor): void {
    $tema = trim($tema);
    $autor = trim($autor);

    $prompt = $this->construirPrompt($tema, $autor);

    $client = new Client([
      'base_uri' => 'https://api.openai.com',
      'headers' => [
        'Authorization' => 'Bearer ' . $this->apiKey,
        'Content-Type' => 'application/json',
      ],
    ]);

    try {
      $response = $client->post('/v1/chat/completions', [
        'json' => [
          'model' => 'gpt-3.5-turbo',
          'temperature' => 0.8,
          'max_tokens' => 2500,
          'messages' => [
            ['role' => 'system', 'content' => 'You are a professional tourism blog writer.'],
            ['role' => 'user', 'content' => $prompt],
          ],
        ],
      ]);

      $data = json_decode($response->getBody(), true);
      $output = trim($data['choices'][0]['message']['content'] ?? '');

      if (!$output) {
        throw new \Exception("Respuesta vacía del modelo.");
      }

      $separator = '===VISUAL PROMPTS===';
      $split_index = strpos($output, $separator);

      if ($split_index !== false) {
        $blog_text = trim(substr($output, 0, $split_index));
        $prompts_text = trim(substr($output, $split_index));
      } else {
        $blog_text = $output;
        $prompts_text = "No visual prompts found.";
      }

      //$module_path = \Drupal::service('extension.list.module')->getPath('blog_creator_cron');
      //file_put_contents($module_path . '/data/blog.txt', $blog_text);
      //file_put_contents($module_path . '/data/visual_prompts.txt', $prompts_text);
      // Usa el servicio de sistema de archivos para obtener la ruta real.
      $file_system = \Drupal::service('file_system');

      $blog_path = $file_system->realpath('public://blog_creator_cron/blog.txt');
      $visual_path = $file_system->realpath('public://blog_creator_cron/visual_prompts.txt');

      file_put_contents($blog_path, $blog_text);
      file_put_contents($visual_path, $prompts_text);

      \Drupal::logger('blog_creator_cron')->info("✅ Archivos blog.txt y visual_prompts.txt generados correctamente.");

    } catch (\Exception $e) {
      \Drupal::logger('blog_creator_cron')->error("❌ Error al generar contenido desde OpenAI: " . $e->getMessage());
    }
  }

  protected function construirPrompt(string $tema, string $autor): string {
    return <<<PROMPT
You are a professional blog writer. Your task is to generate a complete tourism blog article in English, using a given topic and author's name. The output will be used directly in a CMS such as Drupal or WordPress.

Use the following format and structure guidelines strictly. The output must be **plain text with field identifiers followed by colons (not HTML tags)**, except where HTML formatting is explicitly required inside the content values.

### INPUT EXAMPLE
> {$tema} - {$autor}

The response should be in plain text, formatted as a structured HTML-ready blog file, organized by labeled containers. This output will be directly used in CMS platforms like Drupal or WordPress.

---
### OUTPUT STRUCTURE (strict format):
title-container: [An attractive, SEO-friendly blog title in English]

category-container:
Choose 1 or 2 categories from the list below that best match the blog topic. Output them as plain text in one line, separated by commas, like this:
category-container: [Category 1], [Category 2]

Valid options are:
- Archaeological Sites
- Cultural Heritage
- Festivities
- Gastronomy and Flavors
- Historical Figures
- Historical Heritage
- Iconic Landmarks
- Museums
- Must-Visit Destinations
- Natural Spaces
- Tips and Recommendations
- Traditions

sumary-container:
This field must be labeled exactly as: sumary-container (with one 'm' — not 'summary').
Write a summary of at least 90 words, using a friendly tone. Format it like this:
<p>...summary content...</p>

content-container:
Generate approximately 700 words of content, structured with meaningful sections that are appropriate for the topic.
Each section should contain 1-2 paragraphs of 150–200 words each.
Do NOT include a section titled "Introduction", since the summary already serves that purpose. Use:
- <h2 class="text-align-center"> for all section titles
- <p> for paragraphs
- <ul> and <li> when bullet points are appropriate
- <strong> for highlighted terms if needed

Sections can include (only if relevant):
- Introduction or overview of the destination
- Geographical location and setting
- Historical or cultural context
- Description of physical features or activities
- Practical tips for visitors (when to go, how to get there, what to bring, behavior tips)
- Local traditions or interesting facts

Do not include centered paragraph text. Only use alignment for section titles if needed.

Include at least 5 full FAQs in this format:
<h2 class="text-align-center">Frequently Asked Questions</h2>
<p><strong>1. [Question]</strong><br>[Answer]</p>
Number each one and use <p> tags.

autor-user-container:
This field must use the label exactly as shown: autor-user-container (note: it's written in Spanish, not "author").
Insert the author's name exactly as provided in the input.

Example:
autor-user-container: [Insert the author’s name exactly as provided in the input]

url-alias-container: blog/[Generate from the title-container: convert to lowercase, replace spaces with hyphens]

name-image-slider: slider-[Generate from the title-container: convert to lowercase, replace spaces with hyphens]

name-image-thumb: thumb-[Generate from the title-container: convert to lowercase, replace spaces with hyphens]

---

### VISUAL PROMPTS

At the very end of the blog, return this heading exactly as written (this will be used to split the content programmatically):

===VISUAL PROMPTS===

Do not add any symbols, lines, or separators before or after. Only write that exact line.
Then include **two visual scene descriptions** based on the article, following this structure:

Then generate two photo-realistic visual prompts based on the content of the blog.

Each prompt must describe a clearly visual, realistic scene using precise imagery. Include:
- Time of day (e.g. sunrise, afternoon, sunny, midday)
- Landscape or setting (e.g. Peruvian mountains, ruins, valleys)
- Subjects (e.g. Inca ruins, llamas, travelers, local people)
- Style (e.g. photorealistic, cinematic lighting)
- Composition (e.g. wide angle, close-up)

Follow this format exactly:

1. **Slider Image Prompt**: Describe a wide, immersive scene that captures the destination’s atmosphere and beauty, suitable for a full-width website banner.
2. **Thumbnail Image Prompt**: Describe a tight, iconic and simple scene that represents the essence of the place and can be recognized easily.

---

DO NOT:
- Use <title-container> or other custom HTML tags for fields
- Add extra explanations outside of the defined structure
- Skip any required field
PROMPT;
}

}
