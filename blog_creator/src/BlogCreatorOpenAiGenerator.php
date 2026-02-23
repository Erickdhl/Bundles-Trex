<?php

namespace Drupal\blog_creator;

use GuzzleHttp\Client;
use Drupal\Core\Config\ConfigFactoryInterface;
use GuzzleHttp\Exception\RequestException;


use function Symfony\Component\VarDumper\Dumper\esc;

/**
 * Servicio que genera el contenido del blog usando la API de OpenAI.
 */
class BlogCreatorOpenAiGenerator {

  protected $apiKey;

  protected $config;

  public function __construct(ConfigFactoryInterface $config_factory) {

    // Cargamos la configuración blog_creator.settingsprontopromt
    $this->config = $config_factory->get('blog_creator.settings');
    // Y extraemos la API key
    $this->apiKey = $this->config->get('openai_api_key');
  }

  private function promt_buildOpenAi(string $topic, string $keywords): array {

    $promptSystem = implode(' ', [
        "Always write the entire response in English.",
        "You are a professional copywriter specialized in Andean tourism and Peruvian culture,",
        "with experience writing articles for WordPress blogs.",
        "Your style is informative, natural, culturally rigorous, and aimed at the curious reader.",
        "You use clean, well-structured HTML.",
        "You avoid AI-sounding phrases; write like an expert human with a genuine narrative flow.",
        "The text must be extensive, in-depth, and accurate, without embellishments or exaggerations.",
        "Include verifiable data, realistic observations, correct cultural context, and a professional tone.",
        "Do not use generic introductions or automated phrases.",
        "Your goal is to deliver content that is more useful, clear, and nuanced than any existing blog.",
        "You must follow every instruction on structure, length, and sections to the letter. If anything is missing, complete it before finishing.",
        "Never add a concluding paragraph, closing statement, or final summary to the article."
    ]);

    $messages = [
        ['role' => 'system', 'content' => $promptSystem],
        ['role' => 'user',   'content' => sprintf(
            "Act as a professional copywriter specializing in high-quality SEO content creation for blogs. Your task is to write a complete article on the following topic: %s The main keyword or primary keyword(s) are: \"%s\".",
            $topic,
            $keywords
        )],
        ['role' => 'user',   'content' =>
            "Your objective is to generate a well-structured, in-depth, verified, useful, and natural blog, suitable for direct publication on WordPress."
          . "The content must be extensive (minimum 1800 words), avoid typical AI phrases, and provide real value to the reader."
        ],
        ['role' => 'user',   'content' =>
            "### Simulated content analysis\n"
          . "- Before you start writing, simulate having read the best articles on Google about the topic and make sure to surpass them. Perform a simulated analysis of how the top 3 ranking blogs on search engines for the topic are usually structured. "
          . "\"{$topic}\" with the keyword \"{$keywords}\". Identify which approaches are most common, what topics are usually covered, and what information is omitted or treated superficially.\n"
          . "- Based on that analysis, write a more complete, more useful, clearer, and more rigorous article than the typical content found on the web. Do not copy generic structures. "
          . "mprove upon existing content and add real value: clearer examples, deeper explanations, cultural nuances, technical context, or additional references."
        ],
        ['role' => 'user',   'content' =>
            "### Instrucciones:\n\n"
          . "1. **Natural and engaging SEO title**\n"
          . "   - Create a clear, engaging, and optimized title with the keyword \"{$keywords}\" naturally integrated. Avoid empty or generic phrases.\n\n"
          . "2. **Honest and unembellished introduction**\n"
          . "   - Introduce the topic directly in 2 to 4 lines.\n"
          . "   - Avoid typical phrases like “in this article we will see…” or “discover everything about…”.\n"
          . "   - Use the keyword naturally without forcing it.\n\n"
          . "3. **Informative, specific, and in-depth content**\n"
          . "   - Develop each section with sufficient depth (at least 150–300 words per subheading).\n"
          . "   - Do not include fabricated data. Use only verifiable information or common knowledge.\n"
          . "   - If you're not sure about a fact, don't mention it.\n"
          . "   - Add examples, local observations, real names, dates, and situations a human would mention."
        ],
        ['role' => 'user',   'content' =>
            "### Truthfulness and contextual accuracy (mandatory)\n"
          . "- Do not make up information. Every fact, example, reference, or statement must be consistent with the topic and verifiable.\n"
          . "- Avoid incorrectly associating concepts or mixing elements from different contexts (for example, do not mix characteristics from different regions, industries, or historical periods).\n"
          . "- Do not add unnecessary details unless you are sure of their accuracy or relevance.\n"
          . "- If the topic is cultural, technical, historical, or scientific, make sure every statement is accurate; if there are doubts, omit it or indicate it as disputed.\n"
          . "- Do not include names of places, foods, figures, practices, or specific terms unless you can ensure they are correctly related to the topic.\n"
          . "- If the content is about regulations, tools, technologies, laws, or statistical data, verify that they are up to date or clarify if they may change.\n"
          . "- Instead of 'filling in' with unreliable data, focus on thoroughly developing what is true and useful for the reader."
        ],
        ['role' => 'user',   'content' =>
            "### Accuracy control in gastronomic and cultural content (if applicable)\n\n"
          . "- If the article is about food, traditional dishes, local cuisine, regional cooking, or dietary customs:\n"
          . "  - Do not invent dish names or mix ingredients or preparations without cultural, documentary, or historical support.\n"
          . "  - Do not associate a dish with a region, event, or culture unless it is a recognized part of that tradition.\n"
          . "  - Avoid assuming that common ingredients (such as potato, corn, fish, rice) are used the same way in all regions.\n"
          . "  - If you mention little-known or limited-consumption foods, clarify that their presence may vary depending on the context or the family.\n"
          . "  - Do not present as a 'traditional dish' something that is merely occasional, imported, or outside the geographical or cultural scope of the topic.\n"
          . "  - Prioritize the use of real names, authentic ingredients, and local techniques when applicable.\n"
          . "  - In case of doubt, it is better to omit a dish or reference than to include something incorrect, generic, or fabricated."
        ],
        ['role' => 'user',   'content' =>
            "### Thematic, cultural, and contextual accuracy (mandatory)\n"
          . "- Every statement must be accurate and consistent with the topic. Do not present unverified information or anything that could be misleading.\n"
          . "- If you mention proper names, customs, traditions, technologies, social, scientific, gastronomic, historical, cultural, or legal practices, make sure they are truly related to the topic, context, and relevant location.\n"
          . "- Avoid unsupported generalizations. Use expressions such as:\n"
          . "   - “In some cases, it is observed that…”\n"
          . "   - “Certain people or regions tend to…”\n"
          . "   - “It is also common to find…”\n"
          . "- Do not attribute functions, meanings, symbolism, or effects unless you can support them with real evidence or general consensus.\n"
          . "- If you mention elements shared between regions, cultures, or industries, briefly clarify it to avoid giving partial or incorrect information.\n"
          . "- Instead of making statements without context, provide situational or nuanced examples that offer clarity.\n"
          . "- Omit details that cannot be confirmed or that are ambiguous in relation to the blog topic."
        ],
        ['role' => 'user',   'content' =>
            "4. **Adaptable and well-organized blog structure**\n"
          . "   - Use H2 and H3 subheadings where necessary.\n"
          . "   - Include lists, bullet points, or tables only if they truly add clarity.\n"
          . "   - Use <strong> to highlight the keyword and key concepts.\n"
          . "   - Add real external links when they are useful to support the information.\n"
          . "   - Do not link to generic, irrelevant, or promotional sites.\n"
          . "   - Use standard HTML tags for links: <a href='URL'>Descriptive text</a>"
        ],
        ['role' => 'user',   'content' =>
            "5. **Natural style with a human rhythm**\n"
          . "   - Write like someone who knows the topic: with flow, nuance, comparisons, or small natural digressions.\n"
          . "   - Alternate short sentences with longer ones.\n"
          . "   - Avoid mechanical connectors (“moreover”, “ultimately”, “on the other hand”) and automated phrases (“it's a mix of tradition and modernity”).\n"
          . "   - Do not use exaggerated adjectives or empty terms like “unforgettable”, “magical”, “authentic” without justification."
        ],
        ['role' => 'user',   'content' =>
            "**no Conclusion (mandatory)**\n\n"
          . "**Frequently Asked Questions (if applicable)**\n"
          . "   - Include a section with the heading <h2>Frequently Asked Questions</h2> only if it is useful and adds content not previously covered.\n"
          . "   - Number of questions = 5 with answers, if applicable and useful.\n\n"
          . "   - Each answer should be no more than 100 words.\n\n"
          . "   - The format of the questions should be: <ul> <li><strong>Question</strong><br>Answer</li>...<li><strong>Question</strong><br>Answer</li><!-- …up to Question 5 --></ul>\n\n"
          . "   - Do not repeat content already stated in the body of the article.\n\n"
          . "---\n\n"
          . "Topic: {$topic}\n"
          . "Main keyword: \"{$keywords}\""
        ],
        ['role' => 'user', 'content' =>
            "IMPORTANT: Make sure each section contains at least 150 full words. If necessary, add real examples, practical tips, cultural contexts, technical details, or useful data that have not yet been included. "
          . "Do not repeat ideas. Expand the content with real depth and a natural narrative. Do not shorten the content if there is room to elaborate further. "
          . "The content must be generated in HTML (only the article, without tags <html>, <article>, <head>, or <body>)."
        ],
        ['role' => 'user', 'content' =>
            "I will validate the output by counting the actual words. If the article has fewer than 1800 words, I will consider it incomplete. Make sure to meet that minimum goal."
          . "I will internally validate that each answer in the FAQ section has between 50 and 100 words and will adjust if necessary. **Do not display** the word count in the final text."
          . "I will internally validate that each section has between 150 and 300 words and will adjust if necessary. **Do not display** the word count in the final text."
          . "\n\n###@@@###"
        ],
    ];

    return $messages;

  }

  private function promt_structureOpenAi(string $articleHtml): array {

    $messages = [
      [
        'role'    => 'system',
        'content' => 'You are an expert in structuring HTML blog content into organized fields for CMS or web pages.'
      ],
      [
        'role'    => 'user',
        'content' => 
          "Based on the following HTML article, return it structured as a plain text block with the following fields:\n\n"
        . "title-container: Extract the exact content from the <h1> tag and place it here as plain text (no HTML tags, no periods, no altered capitalization).\n"
        . "category-container: Choose 1 or 2 categories from the following list, based on the content's topic. Write them separated by a comma, in a single line, with no additional explanation.:\n"
        . "    - Archaeological Sites\n"
        . "    - Cultural Heritage\n"
        . "    - Festivities\n"
        . "    - Gastronomy and Flavors\n"
        . "    - Historical Figures\n"
        . "    - Historical Heritage\n"
        . "    - Iconic Landmarks\n"
        . "    - Museums\n"
        . "    - Must-Visit Destinations\n"
        . "    - Natural Spaces\n"
        . "    - Tips and Recommendations\n"
        . "    - Traditions\n\n"
        . "sumary-container: Locate the **first <p> tag** in the HTML article and copy its content **exactly as it is**, including the <p>...</p> tag. Do not rephrase the content or generate an alternative summary. Do not delete or modify any word in the paragraph.\n"
        . "- content-container: (all the HTML of the article **after the first <p> tag** (include everything from the closing </p> onward), inserted as-is (no quotation marks or code blocks))\n"
        . "- url-alias-container: (blog/[generate from the title-container: convert to lowercase, replace spaces with hyphens])\n"
        . "- name-image-slider: (slider-[generate from the title-container: convert to lowercase, replace spaces with hyphens])\n"
        . "- name-image-thumb: (thumb-slider-[generate from the title-container: convert to lowercase, replace spaces with hyphens])\n\n"
        . "Then generate two photorealistic visual prompts based on the blog content.\n\n"
        . "Each prompt must describe a clearly visual and realistic scene using accurate imagery. Include:\n"
        . "- Landscape or setting (for example: Peruvian mountains, ruins, valleys)\n"
        . "- Subjects (for example: Inca ruins, llamas, travelers, local people)\n"
        . "- Style (for example: photorealistic, cinematic lighting)\n"
        . "- Composition (for example: wide angle, close-up)\n\n"
        . "Follow this format exactly:\n\n"
        . "slider-prompt: Generate only the search string for Pexels, separated by commas and in this order: landscape or setting, subjects, wide angle, photorealistic, stock photo.\n"
        . "thumb-prompt: Generate only the search string for Pexels, separated by commas and in this order: landscape or setting, subjects, close-up, photorealistic, stock photo.\n"
        . "DO NOT:\n"
        . "- Use <title-container> or other custom HTML tags for fields\n"
        . "- Add additional explanations outside the defined structure\n"
        . "- Omit any required field\n"
        . "Do not modify the original text. Just organize it. Here is the article:\n\n"
        . $articleHtml
      ],
    ];

    return $messages;
  }

  public function petitionBlogToOpenAIProgram(string $topic, string $keywords): void{
    $topic = trim($topic);
    $keywords = trim($keywords);

    //Eliminamos los archivos anteriores
    \Drupal::service('blog_creator.validator')->clearOldFilesProgram();

    if (empty($this->apiKey)) {
      \Drupal::logger('blog_creator')->error('No se ha configurado la OpenAI API key. debe carga una Key en la configuracion del modulo');
      throw new \RuntimeException('Missing OpenAI API key.');
    }

    // declaramos el cliente de GuzzleHttp que usaremos para la peticion
    $client = new Client([
      'base_uri' => 'https://api.openai.com',
      'headers'  => [
        'Authorization' => 'Bearer ' . $this->apiKey,
        'Content-Type'  => 'application/json',
      ],
    ]);

    // Construye el promt en un solo paso y lo alamcenamos en el mensaje:
    $messages = $this->promt_buildOpenAi($topic, $keywords);

    // obtenemos las referencias de la base de datos externa
    $references = \Drupal::service('blog_creator.external_database')->getReferencesFromDatabaseProgram($topic);
    
    // Si hay referencias, las añadimos al mensaje
    if ( !empty( $references ) ) {
        // construye el mensaje de referencias
        $refMessage = [
          'role'    => 'user',
          'content' => "Analiza críticamente las siguientes referencias. Si detectas errores, exageraciones o desinformación, corrígelas o ignóralas.\n\n" 
                    . $references . "\n\n"
        ];

        array_splice($messages, 3, 0, [$refMessage]);
        \Drupal::logger('blog_creator')->notice('Referencias agregadas para el tema: @topic',['@topic' => $topic]);

    } else {
        \Drupal::logger('blog_creator')->notice('No se encontraron referencias para el tema: @topic',['@topic' => $topic]);
    }

    // Llamada a OpenAI de contruccion de contenido
    try {
      $response = $client->post('/v1/chat/completions', [
        'json' => [
          //'model'             => 'gpt-4-turbo',
          'model'             => 'gpt-4.1',
          'temperature'       => 0.8,
          'max_tokens'        => 5500,
          'top_p'             => 1.0,
          'frequency_penalty' => 0.2,
          'presence_penalty'  => 0.4,
          'stop'              => ['###@@@###'],
          'stream'            => true,
          'messages'          => $messages,
        ],
      ]);

      // Obtenemos el stream
      $body = $response->getBody();

      // 1) Leemos todo el flujo en un buffer continuo
      $buffer = '';
      while (! $body->eof()) {
        $buffer .= $body->read(4096);
      }

      // 2) Separamos en eventos SSE completos (divididos por doble salto de línea)
      $events = preg_split("/\r\n\r\n|\n\n/", trim($buffer));

      // 3) Procesamos cada evento para extraer delta.content
      $fullResponse = '';

      foreach ($events as $event) {
        // Solo líneas que empiecen con "data: "
        if (strpos($event, 'data: ') !== 0) {
          continue;
        }
        $json = substr($event, 6);
        if ($json === '[DONE]') {
          break;
        }
        $obj = json_decode($json, true);
        if (! empty($obj['choices'][0]['delta']['content'])) {
          $fullResponse .= $obj['choices'][0]['delta']['content'];
        }
      }

      // 4) Guardamos usando el file_system de Drupal
      $file_system = \Drupal::service('file_system');
      $blog_path   = $file_system->realpath('public://blog_creator/program_blog_real.txt');
      file_put_contents($blog_path, $fullResponse);
      if (!file_exists($blog_path)) {
        \Drupal::logger('blog_creator')->error("No se encontró program_blog_real.txt.");
        return;
      }

      \Drupal::logger('blog_creator')->info("program_blog_real.txt generado correctamente.");

    } catch (\Exception $e) {
      \Drupal::logger('blog_creator')->error("Error al generar contenido GPT-4: " . $e->getMessage());
    }

    try {
      //hacemos la peticon del parafraseo del contenido creado
      $parafrase = \Drupal::service('blog_creator.parafrase_generator');
      $parafrase->programParaphrase();
      
      \Drupal::logger('blog_creator')->notice('El parafraseo programado del contenido se ha realizado correctamente.');
    } catch (\Exception $e) {
      \Drupal::logger('blog_creator')->notice('error en el parafraseo programado: @msg', ['@msg' => $e->getMessage()]);
      
    }

    // 1) Cargamos el HTML ya limpio que guardamos antes
    $file_system   = \Drupal::service('file_system');
    $realPath      = $file_system->realpath('public://blog_creator/program_blog_paraphrased.txt');
    if (!file_exists($realPath)) {
      \Drupal::logger('blog_creator')->error("No se encontró program_blog_paraphrased.txt");
      return;
    }
    $articleHtml   = file_get_contents($realPath);
    if ($articleHtml === FALSE) {
      \Drupal::logger('blog_creator')->error("No se pudo leer program_blog_paraphrased.txt");
      return;
    }

    // PROCEDEMSO A CONTRUIR EL PROMPT PARA ESTRUCTURAR EL CONTENIDO CREADO
    $messages = $this->promt_structureOpenAi($articleHtml);

    // Llamada a OpenAI de estructuracion de contenido
    try {
      $resp = $client->post('/v1/chat/completions', [
        'json' => [
          'model'       => 'gpt-4.1',
          'temperature' => 0.3,
          'max_tokens'  => 7500,
          'messages'    => $messages,
        ],
      ]);
      
      //campos para decodifiacion del contenido generado
      $data      = json_decode($resp->getBody()->getContents(), true);
      $blogText  = trim($data['choices'][0]['message']['content'] ?? '');
      //campos que validan si superamos el maximo de tokens
      $choice     = $data['choices'][0] ?? [];
      $finishReason = $choice['finish_reason'] ?? '';
      
      // Verificamos si se logro completar todo el contenido
      if ($finishReason !== '') {
        // Si fue truncado por límite de tokens → ERROR.
        if ($finishReason === 'length') {
          \Drupal::logger('blog_creator')->error(
            'OpenAI finish_reason: length — la 2da respuesta se truncó por max_tokens.'   
          );
          return;
        }
        // Si terminó normalmente → NOTICE.
        elseif ($finishReason === 'stop') {
          \Drupal::logger('blog_creator')->notice(
            'OpenAI finish_reason: stop — la 2da respuesta finalizó con normalidad.'
          );
        }
      }

      // 4) Guardamos el resultado estructurado
      $outPath = $file_system->realpath('public://blog_creator/program_blog_no_style.txt');
      file_put_contents($outPath, $blogText);
      \Drupal::logger('blog_creator')->info("program_blog_no_style.txt generado correctamente.");

      // agregar estilos al blog usando el metodo addClassToTag del servicio validator
      $blogText = \Drupal::service('blog_creator.validator')->addClassToTag($blogText, 'h2', 'text-align-center');

      // Guardamos el resultado estructurado y con estilos agregados
      $outPath = $file_system->realpath('public://blog_creator/program_blog.txt');
      file_put_contents($outPath, $blogText);
      \Drupal::logger('blog_creator')->info("program_blog.txt generado correctamente.");

    } catch (\Exception $e) {
      \Drupal::logger('blog_creator')->error("Error al estructurar el blog programado: " . $e->getMessage());
    }

  }

  public function petitionBlogToOpenAIGenerate(string $topic, string $keywords): void{
    try {
      $topic = trim($topic);
      $keywords = trim($keywords);

      //Eliminamos los archivos anteriores
      \Drupal::service('blog_creator.validator')->clearOldFilesGenerate();

      if (empty($this->apiKey)) {
        \Drupal::logger('blog_creator')->error('No se ha configurado la OpenAI API key. debe carga una Key en la configuracion del modulo');
        throw new \RuntimeException('Missing OpenAI API key.');
      }

      // declaramos el cliente de GuzzleHttp que usaremos para la peticion
      $client = new Client([
        'base_uri' => 'https://api.openai.com',
        'headers'  => [
          'Authorization' => 'Bearer ' . $this->apiKey,
          'Content-Type'  => 'application/json',
        ],
      ]);

      // Construye el promt en un solo paso y lo alamcenamos en el mensaje:
      $messages = $this->promt_buildOpenAi($topic, $keywords);
      
      // obtenemos las referencias de la base de datos externa
      $references = \Drupal::service('blog_creator.external_database')->getReferencesFromDatabaseGenerate($topic);
      
      // Si hay referencias, las añadimos al mensaje
      if ( !empty( $references ) ) {
          // construye el mensaje de referencias
          $refMessage = [
            'role'    => 'user',
            'content' => "Analiza críticamente las siguientes referencias. Si detectas errores, exageraciones o desinformación, corrígelas o ignóralas.\n\n" 
                      . $references . "\n\n"
          ];

          array_splice($messages, 3, 0, [$refMessage]);
          \Drupal::logger('blog_creator')->notice('Referencias agregadas para el tema: @topic',['@topic' => $topic]);

      } else {
          \Drupal::logger('blog_creator')->notice('No se encontraron referencias para el tema: @topic',['@topic' => $topic]);
      }

      // Llamada a OpenAI de contruccion de contenido
      $response = $client->post('/v1/chat/completions', [
        'json' => [
            //'model'             => 'gpt-4-turbo',
          'model'             => 'gpt-4.1',
          'temperature'       => 0.8,
          'max_tokens'        => 5500,
          'top_p'             => 1.0,
          'frequency_penalty' => 0.2,
          'presence_penalty'  => 0.4,
          'stop'              => ['###@@@###'],
          'stream'            => true,
          'messages'          => $messages,
        ],
      ]);
        

      // Obtenemos el stream
      $body = $response->getBody();

      // Leemos todo el flujo en un buffer continuo
      $buffer = '';
      while (! $body->eof()) {
        $buffer .= $body->read(4096);
      }

      // Separamos en eventos SSE completos (divididos por doble salto de línea)
      $events = preg_split("/\r\n\r\n|\n\n/", trim($buffer));

      // Procesamos cada evento para extraer delta.content
      $fullResponse = '';

      foreach ($events as $event) {
        // Solo líneas que empiecen con "data: "
        if (strpos($event, 'data: ') !== 0) {
          continue;
        }
        $json = substr($event, 6);
        if ($json === '[DONE]') {
          break;
        }
        $obj = json_decode($json, true);
        if (! empty($obj['choices'][0]['delta']['content'])) {
          $fullResponse .= $obj['choices'][0]['delta']['content'];
        }
      }

      // Guardamos usando el file_system de Drupal
      $file_system = \Drupal::service('file_system');
      $blog_path   = $file_system->realpath('public://blog_creator/generate_blog_real.txt');
      file_put_contents($blog_path, $fullResponse);

      \Drupal::logger('blog_creator')->info("generate_blog_real.txt generado correctamente.");

      //hacemos la peticon del parafraseo del contenido creado
      $parafrase = \Drupal::service('blog_creator.parafrase_generator');
      $parafrase->generateParaphrase();

      // Cargamos el HTML que ya esta parafraseado y limpio que guardamos antes
      $file_system   = \Drupal::service('file_system');
      $realPath      = $file_system->realpath('public://blog_creator/generate_blog_paraphrased.txt');
      $articleHtml   = file_get_contents($realPath);
      if ($articleHtml === FALSE) {
        \Drupal::logger('blog_creator')->error("No se pudo leer generate_blog_paraphrased.txt");
        throw new \RuntimeException('No se pudo leer ggenerate_blog_paraphrased.txt');
      }

      // PROCEDEMSO A CONTRUIR EL PROMPT PARA ESTRUCTURAR EL CONTENIDO CREADO
      // Llamada a OpenAI de estructuracion de contenido
      $messages = $this->promt_structureOpenAi($articleHtml);
      
      $resp = $client->post('/v1/chat/completions', [
        'json' => [
          'model'       => 'gpt-4.1',
          'temperature' => 0.3,
          'max_tokens'  => 7500,
          'messages'    => $messages,
        ],
      ]);
        
      //campos para decodifiacion del contenido generado
      $data      = json_decode($resp->getBody()->getContents(), true);
      $blogText  = trim($data['choices'][0]['message']['content'] ?? '');
      //campos que validan si superamos el maximo de tokens
      $choice     = $data['choices'][0] ?? [];
      $finishReason = $choice['finish_reason'] ?? '';
        
      // Verificamos si se logro completar todo el contenido
      if ($finishReason !== '') {
        // Si fue truncado por límite de tokens → ERROR.
        if ($finishReason === 'length') {
          \Drupal::logger('blog_creator')->error(
            'OpenAI finish_reason: length — la 2da respuesta se truncó por max_tokens.'   
          );
          throw new \RuntimeException('OpenAI finish_reason: length — truncado por max_tokens.');
        }
        // Si terminó normalmente → NOTICE.
        elseif ($finishReason === 'stop') {
          \Drupal::logger('blog_creator')->notice(
            'OpenAI finish_reason: stop — la 2da respuesta finalizó con normalidad.'
          );
        }
      }

      // 4) Guardamos el resultado estructurado
      $outPath = $file_system->realpath('public://blog_creator/generate_blog_no_style.txt');
      file_put_contents($outPath, $blogText);
      \Drupal::logger('blog_creator')->info("generate_blog_no_style.txt generado correctamente.");

      // agregar estilos al blog usando el metodo addClassToTag del servicio validator
      $blogText = \Drupal::service('blog_creator.validator')->addClassToTag($blogText, 'h2', 'text-align-center');

      // Guardamos el resultado estructurado y con estilos agregados
      $outPath = $file_system->realpath('public://blog_creator/generate_blog.txt');
      file_put_contents($outPath, $blogText);
      \Drupal::logger('blog_creator')->info("generate_blog.txt generado correctamente.");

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
      \Drupal::logger('blog_creator')->error("Error en petitionBlogToOpenAIGenerate" . $e->getMessage());
      throw $e;
    }

  }

  #PROMTS EN ESPAÑOL BASE

  private function promt_buildOpenAiE(string $topic, string $keywords): array {

    $promptSystem = implode(' ', [
        "Escribe siempre toda la respuesta en español.",
        "Eres un redactor profesional especializado en turismo andino y cultura peruana,",
        "con experiencia en escribir artículos para blogs de WordPress.",
        "Tu estilo es informativo, natural, culturalmente riguroso y orientado al lector curioso.",
        "Usas HTML limpio y bien estructurado.",
        "Evitas frases de IA, escribes como un humano experto con ritmo narrativo real.",
        "El texto debe ser extenso, profundo, preciso, sin adornos ni exageraciones.",
        "Incluye datos comprobables, observaciones realistas, contexto cultural correcto y tono profesional.",
        "No uses introducciones genéricas ni frases automatizadas.",
        "Tu objetivo es ofrecer un contenido más útil, claro y matizado que cualquier otro blog existente.",
        "Debes obedecer al pie de la letra todas las instrucciones de estructura, longitud y secciones. Si falta algo, debes completarlo antes de finalizar.",
        "Nunca agregues un párrafo de conclusión, cierre o resumen final al artículo."
    ]);

    $messages = [
        ['role' => 'system', 'content' => $promptSystem],
        ['role' => 'user',   'content' => sprintf(
            "Actúa como un redactor profesional especializado en creación de contenido SEO de alta calidad para blogs. Tu tarea es redactar un artículo completo sobre el siguiente tema: %s La palabra clave principal o palabras claves principales son: \"%s\".",
            $topic,
            $keywords
        )],
        ['role' => 'user',   'content' =>
            "Tu objetivo es generar un blog bien estructurado, profundo, verificado, útil y natural, apto para publicación directa en WordPress. "
          . "El contenido debe ser extenso (mínimo 1800 palabras), evitar frases típicas de IA y aportar valor real al lector."
        ],
        ['role' => 'user',   'content' =>
            "### Análisis simulado de contenido\n"
          . "- Antes de comenzar a redactar, simula haber leído los mejores artículos en Google sobre el tema y asegúrate de superarlos, analiza de forma simulada cómo suelen estar estructurados los 3 blogs mejor posicionados en buscadores para el tema "
          . "\"{$topic}\" con la palabra clave \"{$keywords}\". Identifica qué enfoques son más comunes, qué temas suelen tratar, y qué información se omite o queda superficial.\n"
          . "- Con base en ese análisis, redacta un artículo más completo, más útil, más claro y más riguroso que los contenidos típicos encontrados en la web. No copies estructuras genéricas. "
          . "Mejora lo existente y añade valor real: ejemplos más claros, explicaciones más profundas, matices culturales, contexto técnico o referencias adicionales."
        ],
        ['role' => 'user',   'content' =>
            "### Instrucciones:\n\n"
          . "1. **Título SEO natural y atractivo**\n"
          . "   - Crea un título claro, atractivo y optimizado con la palabra clave \"{$keywords}\" integrada de forma natural. Evita frases vacías o genéricas.\n\n"
          . "2. **Introducción honesta y sin adornos**\n"
          . "   - Introduce el tema de forma directa en 2 a 4 líneas.\n"
          . "   - Evita frases típicas como “en este artículo veremos…” o “descubre todo sobre…”.\n"
          . "   - Usa la palabra clave naturalmente sin forzarla.\n\n"
          . "3. **Contenido informativo, específico y profundo**\n"
          . "   - Desarrolla cada sección con suficiente profundidad (al menos 150–300 palabras por subtítulo).\n"
          . "   - No incluyas datos inventados. Solo utiliza información comprobable o de conocimiento común.\n"
          . "   - Si no estás seguro de un dato, no lo menciones.\n"
          . "   - Agrega ejemplos, observaciones locales, nombres reales, fechas, situaciones que un humano mencionaría."
        ],
        ['role' => 'user',   'content' =>
            "### Veracidad y precisión contextual (obligatorio)\n"
          . "- No inventes información. Todo dato, ejemplo, referencia o afirmación debe ser coherente con el tema tratado y verificable.\n"
          . "- Evita asociar conceptos incorrectamente o mezclar elementos de contextos distintos (por ejemplo, no mezcles características de distintas regiones, industrias o períodos históricos).\n"
          . "- No agregues detalles innecesarios si no estás seguro de su exactitud o relevancia.\n"
          . "- Si se trata de una temática cultural, técnica, histórica o científica, asegúrate de que cada afirmación sea precisa, y si hay dudas, omítela o indícalo como debatido.\n"
          . "- No incluyas nombres de lugares, comidas, personajes, prácticas o términos específicos si no puedes asegurar que están relacionados correctamente con el tema.\n"
          . "- Si el contenido trata sobre normativas, herramientas, tecnologías, leyes o datos estadísticos, verifica que estén actualizados o aclara si pueden cambiar.\n"
          . "- En lugar de “rellenar” con datos poco confiables, enfócate en desarrollar bien lo que sí es verdadero y útil para el lector."
        ],
        ['role' => 'user',   'content' =>
            "### Control de precisión en contenidos gastronómicos y culturales (si aplica)\n\n"
          . "- Si el artículo trata sobre alimentos, platos típicos, gastronomía local, cocina regional o costumbres alimentarias:\n"
          . "  - No inventes nombres de platos ni mezcles ingredientes o preparaciones sin respaldo cultural, documental o histórico.\n"
          . "  - No relaciones un plato con una región, evento o cultura si no forma parte reconocida de esa tradición.\n"
          . "  - Evita asumir que ingredientes comunes (como papa, maíz, pescado, arroz) se usan de la misma forma en todas las regiones.\n"
          . "  - Si mencionas comidas poco conocidas o de consumo limitado, aclara que su presencia puede variar según el contexto o la familia.\n"
          . "  - No presentes como “plato tradicional” lo que solo es ocasional, importado o fuera del ámbito geográfico o cultural del tema.\n"
          . "  - Prioriza el uso de nombres reales, ingredientes auténticos y técnicas propias del lugar cuando corresponda.\n"
          . "  - En caso de duda, es preferible omitir un plato o referencia antes que incluir algo erróneo, genérico o inventado."
        ],
        ['role' => 'user',   'content' =>
            "### Precisión temática, cultural y contextual (obligatorio)\n"
          . "- Toda afirmación debe ser precisa y coherente con el tema. No presentes información sin verificar o que pueda inducir a error.\n"
          . "- Si mencionas nombres propios, costumbres, tradiciones, tecnologías, prácticas sociales, científicas, gastronómicas, históricas, culturales o jurídicas, asegúrate de que realmente estén relacionados con el tema, el contexto y el lugar correspondiente.\n"
          . "- Evita generalizaciones sin respaldo. Usa expresiones como:\n"
          . "   - “En algunos casos se observa que…”\n"
          . "   - “Ciertas personas o regiones suelen…”\n"
          . "   - “También es común encontrar…”\n"
          . "- No atribuyas funciones, significados, simbolismos o efectos si no puedes asegurarlos con base real o consenso general.\n"
          . "- Si mencionas elementos compartidos entre regiones, culturas o industrias, acláralo de forma breve para no dar información parcial o errónea.\n"
          . "- En lugar de afirmar sin contexto, da ejemplos situacionales o matizados que aporten claridad.\n"
          . "- Omite detalles que no puedan confirmarse o que resulten ambiguos en relación al tema del blog."
        ],
        ['role' => 'user',   'content' =>
            "4. **Estructura del blog adaptable y ordenada**\n"
          . "   - Usa subtítulos H2 y H3 donde sea necesario.\n"
          . "   - Incluye listas, viñetas o tablas solo si realmente aportan claridad.\n"
          . "   - Usa <strong> para destacar la palabra clave y conceptos clave.\n"
          . "   - Agrega enlaces externos reales cuando sea útil para respaldar la información.\n"
          . "   - No enlaces sitios genéricos, irrelevantes o promocionales.\n"
          . "   - Usa etiquetas HTML estándar para los enlaces: <a href='URL'>Texto descriptivo</a>"
        ],
        ['role' => 'user',   'content' =>
            "5. **Estilo natural, con ritmo humano**\n"
          . "   - Escribe como una persona que conoce el tema: con ritmo, matices, comparaciones o pequeñas desviaciones naturales.\n"
          . "   - Alterna frases cortas con otras más largas.\n"
          . "   - Evita conectores mecánicos (“además”, “en definitiva”, “por otro lado”) y frases automatizadas (“es una mezcla de tradición y modernidad”).\n"
          . "   - No uses adjetivos exagerados ni términos vacíos como “inolvidable”, “mágico”, “auténtico” sin fundamento."
        ],
        ['role' => 'user',   'content' =>
            "**sin Conclusión (obligatorio)**\n\n"
          . "**Preguntas Frecuentes (si aplica)**\n"
          . "   - Incluye una sección con el encabezado <h2>Preguntas Frecuentes</h2> solo si es útil y aporta contenido que no se cubrió antes.\n"
          . "   - numero de preguntas = 5 con respuestas si se da el caso de ser util.\n\n"
          . "   - Cada respuesta de cada pregunta debe tener un maximo de 100 palabras.\n\n"
          . "   - formato de las preguntas sera: <ul> <li><strong>Pregunta</strong><br>Respuesta</li>...<li><strong>Pregunta</strong><br>Respuesta</li><!-- …hasta Pregunta 5 --></ul>\n\n"
          . "   - No repitas lo que ya se dijo en el cuerpo del artículo.\n\n"
          . "---\n\n"
          . "Tema: {$topic}\n"
          . "Palabra clave principal: \"{$keywords}\""
        ],
        ['role' => 'user',   'content' =>
            "IMPORTANTE: asegúrate de que cada sección tenga al menos 150 palabras completas. Si hace falta, agrega ejemplos reales, consejos prácticos, contextos culturales, detalles técnicos o datos útiles que no hayan sido incluidos aún. "
          . "No repitas ideas. Extiende el desarrollo con profundidad real y narrativa natural. No acortes el contenido si tienes espacio para expandirlo. "
          . "El contenido debe generarse en HTML (solo el artículo, sin etiquetas <html>, <article>, <head> ni <body>)."
        ],
        ['role' => 'user',   'content' =>
            "Validaré la salida contando las palabras reales. Si el artículo tiene menos de 1800 palabras, lo consideraré incompleto. Asegúrate de cumplir esa meta mínima."
            . "Validaré la salida internamente que cada respuesta del apartado preguntas frecuentes tenga entre 50 y 100 palabras y ajustare si es necesario. **No muestres** el número de palabras en el texto final."
            . "Validaré la salida internamente que cada seccion tenga entre 150 y 300 palabras y ajustare si es necesario. **No muestres** el número de palabras en el texto final."
            . "\n\n###@@@###"
        ],
    ];

    return $messages;

  }

  private function promt_structureOpenAiE(string $articleHtml): array {

    $messages = [
      [
        'role'    => 'system',
        'content' => 'Eres un experto en estructurar contenido HTML de blog en campos organizados para CMS o páginas web.'
      ],
      [
        'role'    => 'user',
        'content' => 
          "A partir del siguiente artículo en HTML, devuélvelo estructurado como un bloque de texto plano con los siguientes campos:\n\n"
        . "title-container: extrae el contenido exacto de la etiqueta <h1> y colócalo como texto plano aquí (sin etiquetas HTML, sin puntos finales, sin mayúsculas alteradas).\n"
        . "category-container: elige 1 o 2 categorías de la siguiente lista, basándote en la temática del contenido. Escríbelas separadas por coma, en una sola línea, sin explicación adicional:\n"
        . "    - Archaeological Sites\n"
        . "    - Cultural Heritage\n"
        . "    - Festivities\n"
        . "    - Gastronomy and Flavors\n"
        . "    - Historical Figures\n"
        . "    - Historical Heritage\n"
        . "    - Iconic Landmarks\n"
        . "    - Museums\n"
        . "    - Must-Visit Destinations\n"
        . "    - Natural Spaces\n"
        . "    - Tips and Recommendations\n"
        . "    - Traditions\n\n"
        . "sumary-container: localiza la **primera etiqueta <p>** del artículo HTML y copia su contenido **exactamente como está**, incluyendo la etiqueta <p>...</p>. No reformules el contenido ni generes un resumen alternativo. No elimines ni modifiques ninguna palabra del párrafo.\n"
        . "- content-container (todo el HTML del artículo **después de la primera etiqueta <p>** (incluye desde el cierre de </p> en adelante), insertado tal cual (sin comillas ni bloques de código))\n"
        . "- url-alias-container (blog/[generar a partir del title-container: convertir a minúsculas, reemplazar espacios con guiones])\n"
        . "- name-image-slider (slider-[generar a partir del title-container: convertir a minúsculas, reemplazar espacios con guiones])\n"
        . "- name-image-thumb (thumb-slider-[generar a partir del ctitle-container: convertir a minúsculas, reemplazar espacios con guiones])\n\n"
        . "Luego genera dos indicaciones visuales fotorrealistas basadas en el contenido del blog.\n\n"
        . "Cada indicación debe describir una escena claramente visual y realista usando imágenes precisas. Incluye:\n"
        . "- Paisaje o entorno (por ejemplo: montañas peruanas, ruinas, valles)\n"
        . "- Sujetos (por ejemplo: ruinas incas, llamas, viajeros, gente local)\n"
        . "- Estilo (por ejemplo: fotorrealista, iluminación cinematográfica)\n"
        . "- Composición (por ejemplo: gran angular, primer plano)\n\n"
        . "Sigue este formato exactamente:\n\n"
        . "slider-prompt: Genera únicamente la cadena de búsqueda para Pexels, separada por comas y en este orden: paisaje o entorno, sujetos, gran angular, fotorrealista, stock photo.\n"
        . "thumb-prompt: Genera únicamente la cadena de búsqueda para Pexels, separada por comas y en este orden: paisaje o entorno, sujetos, primer plano, fotorrealista, stock photo.\n"
        . "NO:\n"
        . "- Utilices <title-container> u otras etiquetas HTML personalizadas para campos\n"
        . "- Agregues explicaciones adicionales fuera de la estructura definida\n"
        . "- Omitas algún campo requerido\n"
        . "No modifiques el texto original. Solo organiza. Aquí está el artículo:\n\n"
        . $articleHtml
      ],
    ];

    return $messages;
  }

  

}
