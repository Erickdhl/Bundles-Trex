<?php

namespace Drupal\blog_creator\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\user\Entity\User;
use Drupal\Core\Queue\QueueFactory;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Formulario para generar un blog (ahora en cola).
 */
class GenerateBlogCreateTopicForm extends FormBase {

  /**
   * Cola de trabajos.
   *
   * @var \Drupal\Core\Queue\QueueFactory
   */
  protected $queueFactory;

  /**
   * {@inheritdoc}
   */
  public function __construct(QueueFactory $queue_factory) {
    $this->queueFactory = $queue_factory;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('queue')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'generate_blog_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    // 1) Compruebo cola.
    $queue = $this->queueFactory->get('blog_creator_generate_blog');
    $pending = method_exists($queue, 'numberOfItems')
      ? $queue->numberOfItems()
      : 0;

    if ($pending > 0) {
      // ————————————————————————————————————————————
      // A) Spinner CSS (inline) para el “ring” animado.
      // ————————————————————————————————————————————
      $form['#attached']['html_head'][] = [
        [
          '#tag' => 'style',
          '#value' => '
            /* Spinner CSS inspirado en “SpinKit” (solo un ring animado) */
            .lds-ring {
              display: inline-block;
              position: relative;
              width: 64px;
              height: 64px;
            }
            .lds-ring div {
              box-sizing: border-box;
              display: block;
              position: absolute;
              width: 51px;
              height: 51px;
              margin: 6px;
              border: 6px solid #0074D9; /* color primario: azul */
              border-radius: 50%;
              animation: lds-ring 1.2s cubic-bezier(0.5, 0, 0.5, 1) infinite;
              border-color: #0074D9 transparent transparent transparent;
            }
            .lds-ring div:nth-child(1) {
              animation-delay: -0.45s;
            }
            .lds-ring div:nth-child(2) {
              animation-delay: -0.3s;
            }
            .lds-ring div:nth-child(3) {
              animation-delay: -0.15s;
            }
            @keyframes lds-ring {
              0% {
                transform: rotate(0deg);
              }
              100% {
                transform: rotate(360deg);
              }
            }
            /* Centrar vertical/horizontal en su contenedor */
            .blog-processing-container {
              text-align: center;
              margin: 2em 0;
            }
          ',
        ],
        'blog_creator_inline_spinner_css',
      ];

      // ————————————————————————————————————————————
      // B) Adjuntar la librería JS que hará polling al endpoint JSON
      //    con el estado de la cola. Cuando pending === 0, recarga.
      // ————————————————————————————————————————————
      $form['#attached']['library'][] = 'blog_creator/blog_creator';

      // ————————————————————————————————————————————
      // C) Contenedor para centrar spinner, mensaje y botón.
      // ————————————————————————————————————————————
      $form['processing'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['blog-processing-container']],
      ];

      // ————————————————————————————————————————————
      // D) Spinner: cuatro DIVs anidados para el “ring” (SpinKit).
      // ————————————————————————————————————————————
      $form['processing']['throbber'] = [
        '#type' => 'markup',
        '#markup' => '
          <div class="lds-ring" role="status">
            <div></div><div></div><div></div><div></div>
          </div>
        ',
      ];

      // ————————————————————————————————————————————
      // E) Mensaje de texto mientras se procesa.
      // ————————————————————————————————————————————
      $form['processing']['message'] = [
        '#type'   => 'markup',
        '#markup' => '<p>' . $this->t('Se está procesando el blog, este proceso puede tardar hasta 10 minutos. Espere…') . '</p>',
      ];

      return $form;
    }

    // ————————————————————————————————————————————
    // Si no hay pendientes, muestro el formulario normalmente:
    // ————————————————————————————————————————————
    $form['use_manual_author'] = [
      '#type'  => 'checkbox',
      '#title' => $this->t('Specify author manually'),
    ];

    $form['topic'] = [
      '#type'      => 'textfield',
      '#title'     => $this->t('Blog Topic'),
      '#maxlength' => 255,
      '#required'  => TRUE,
    ];

    $form['keywords'] = [
      '#type'      => 'textfield',
      '#title'     => $this->t('Keywords'),
      '#maxlength' => 255,
      '#required'  => TRUE,
    ];

    $form['author'] = [
      '#type'              => 'entity_autocomplete',
      '#title'             => $this->t('Author'),
      '#target_type'       => 'user',
      '#selection_handler' => 'active_user',
      '#selection_settings' => ['include_anonymous' => FALSE],
      '#attributes'        => ['placeholder' => $this->t('Enter your username…')],
      '#states'            => [
        'visible' => [
          ':input[name="use_manual_author"]' => ['checked' => TRUE],
        ],
        'required' => [
          ':input[name="use_manual_author"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['submit'] = [
      '#type'     => 'submit',
      '#value'    => $pending > 0
        ? $this->t('Procesando blog…')
        : $this->t('Generate Blog'),
      '#disabled' => ($pending > 0),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    // Bloqueo si la cola no está vacía.
    $queue = $this->queueFactory->get('blog_creator_generate_blog');
    $pending = method_exists($queue, 'numberOfItems')
      ? $queue->numberOfItems()
      : 0;
    if ($pending > 0) {
      $form_state->setErrorByName('submit', $this->t(
        'No puedes generar otro blog mientras el anterior sigue en cola.'
      ));
      return;
    }

    // Validación de autor manual.
    if ($form_state->getValue('use_manual_author')) {
      $author_value = $form_state->getValue('author');
      if (!is_numeric($author_value) || $author_value <= 0 || !User::load((int) $author_value)) {
        $form_state->setErrorByName('author', $this->t('Select a valid author.'));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $topic    = $form_state->getValue('topic');
    $keywords = $form_state->getValue('keywords');
    $author_uid = $form_state->getValue('use_manual_author')
      ? (int) $form_state->getValue('author')
      : \Drupal::currentUser()->id();

    // Encolo el trabajo.
    $queue = $this->queueFactory->get('blog_creator_generate_blog');
    $queue->createItem([
      'topic'      => $topic,
      'keywords'   => $keywords,
      'author_uid' => $author_uid,
    ]);

    // Mensaje inmediato.
    $this->messenger()->addStatus($this->t(
      'Se ha encolado la generación del blog para "@topic". Se ejecutará en los próximos 10 minutos.',
      ['@topic' => $topic]
    ));
  }

}
