<?php

declare(strict_types=1);

namespace Drupal\trex_availability\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Provides a 'Trex Availability' block.
 *
 * @Block(
 *   id = "trex_availability_block",
 *   admin_label = @Translation("Trex Availability")
 * )
 */
final class TrexAvailabilityBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    $now = new \DateTime('now', new \DateTimeZone('America/Lima'));
    $current_year = (int) $now->format('Y');

    return [
      // Campos por idioma (sin legacy).
      'heading_es' => '',
      'heading_en' => '',
      'description_es' => '',
      'description_en' => '',

      // Se elimina start_year. Solo queda end_year (opcional).
      'end_year' => $current_year + 2,

      // Disponibilidad por defecto para meses futuros cuando la respuesta esta vacia.
      'default_availability' => 0,

      // Configuracion por instancia.
      'use_selectors' => FALSE,
      'route_id' => '',
      'place_id' => '',
      'low' => 20,
      'mid' => 80,

      // Alineacion del heading (none|left|center|right).
      'alignment' => 'none',
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $config = $this->getConfiguration();

    // Campos por idioma (ES).
    $form['heading_es'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Heading (Spanish)'),
      '#default_value' => (string) ($config['heading_es'] ?? ''),
      '#description' => $this->t('Put the header in Spanish; leave empty to hide.'),
    ];
    $form['description_es'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Description (Spanish)'),
      '#default_value' => (string) ($config['description_es'] ?? ''),
      '#description' => $this->t('Put a description in Spanish; leave empty to hide.'),
      '#rows' => 2,
    ];

    // Campos por idioma (EN).
    $form['heading_en'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Heading (English)'),
      '#default_value' => (string) ($config['heading_en'] ?? ''),
      '#description' => $this->t('Put the header in English; leave empty to hide.'),
    ];
    $form['description_en'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Description (English)'),
      '#default_value' => (string) ($config['description_en'] ?? ''),
      '#description' => $this->t('Put a description in English; leave empty to hide.'),
      '#rows' => 2,
    ];

    // Alineacion del titulo.
    $form['alignment'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading alignment'),
      '#description' => $this->t('Choose how to align the H2 heading. "None" = no alignment class is added (theme controls it).'),
      '#options' => [
        'none' => $this->t('None (no style)'),
        'left' => $this->t('Left'),
        'center' => $this->t('Center'),
        'right' => $this->t('Right'),
      ],
      '#default_value' => $config['alignment'] ?? 'none',
    ];

    // End year (limite superior opcional).
    $form['end_year'] = [
      '#type' => 'number',
      '#title' => $this->t('End year'),
      '#default_value' => (int) ($config['end_year'] ?? (date('Y') + 2)),
      '#min' => 1970,
      '#description' => $this->t('Last year allowed in the calendar (optional).'),
    ];

    // Disponibilidad por defecto para meses futuros si la respuesta esta vacia.
    $form['default_availability'] = [
      '#type' => 'number',
      '#title' => $this->t('Default availability (future months when response is empty)'),
      '#default_value' => (int) ($config['default_availability'] ?? 0),
      '#min' => 0,
      '#description' => $this->t('If the API returns empty data for a future month, fill each day with this number. Put 0 to disable.'),
    ];

    $form['use_selectors'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Use circuit/route selectors'),
      '#default_value' => (bool) ($config['use_selectors'] ?? FALSE),
      '#description' => $this->t('If enabled, the block will load circuits/routes and show selectors.'),
    ];

    // Campos por instancia.
    $form['route_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Route ID'),
      '#default_value' => $config['route_id'] ?? '',
      '#states' => [
        'visible' => [
          ':input[name="settings[use_selectors]"]' => ['checked' => FALSE],
        ],
        'required' => [
          ':input[name="settings[use_selectors]"]' => ['checked' => FALSE],
        ],
      ],
    ];
    $form['place_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Place ID'),
      '#default_value' => $config['place_id'] ?? '',
      '#states' => [
        'visible' => [
          ':input[name="settings[use_selectors]"]' => ['checked' => FALSE],
        ],
        'required' => [
          ':input[name="settings[use_selectors]"]' => ['checked' => FALSE],
        ],
      ],
    ];

    $form['low'] = [
      '#type' => 'number',
      '#title' => $this->t('Low threshold'),
      '#default_value' => (int) ($config['low'] ?? 20),
      '#min' => 0,
    ];
    $form['mid'] = [
      '#type' => 'number',
      '#title' => $this->t('Medium threshold'),
      '#default_value' => (int) ($config['mid'] ?? 80),
      '#min' => 0,
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    // Guardar campos por idioma.
    $this->setConfigurationValue('heading_es', (string) $form_state->getValue('heading_es'));
    $this->setConfigurationValue('description_es', (string) $form_state->getValue('description_es'));
    $this->setConfigurationValue('heading_en', (string) $form_state->getValue('heading_en'));
    $this->setConfigurationValue('description_en', (string) $form_state->getValue('description_en'));

    // Alineacion.
    $alignment = (string) $form_state->getValue('alignment');
    if (!in_array($alignment, ['none', 'left', 'center', 'right'], TRUE)) {
      $alignment = 'none';
    }
    $this->setConfigurationValue('alignment', $alignment);

    // Guardar solo end_year.
    $end = (int) $form_state->getValue('end_year');
    $this->setConfigurationValue('end_year', $end);

    // Disponibilidad por defecto.
    $this->setConfigurationValue('default_availability', (int) $form_state->getValue('default_availability'));

    // Otros campos por instancia.
    $use_selectors = $form_state->getValue('use_selectors');
    if ($use_selectors === NULL) {
      $use_selectors = $form_state->getValue(['settings', 'use_selectors']);
    }
    if ($use_selectors === NULL) {
      $use_selectors = $form_state->getValue(['settings', 'settings', 'use_selectors']);
    }
    if ($use_selectors === NULL) {
      $input = $form_state->getUserInput();
      $use_selectors = $input['settings']['use_selectors']
        ?? $input['settings']['settings']['use_selectors']
        ?? NULL;
    }
    \Drupal::logger('trex_availability')->notice('Block submit use_selectors value: @value', [
      '@value' => is_null($use_selectors) ? 'NULL' : (string) (int) (bool) $use_selectors,
    ]);
    $this->setConfigurationValue('use_selectors', (bool) $use_selectors);
    $this->setConfigurationValue('route_id', (string) $form_state->getValue('route_id'));
    $this->setConfigurationValue('place_id', (string) $form_state->getValue('place_id'));

    $this->setConfigurationValue('low', (int) $form_state->getValue('low'));
    $this->setConfigurationValue('mid', (int) $form_state->getValue('mid'));
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $config = $this->getConfiguration();
    $global = \Drupal::config('trex_availability.settings');
    $enabled = (bool) ($global->get('enabled') ?? TRUE);
    if (!$enabled) {
      return [
        '#markup' => '',
        '#cache' => [
          'tags' => ['config:trex_availability.settings'],
        ],
      ];
    }

    // Idioma de la interfaz.
    $lang = \Drupal::languageManager()->getCurrentLanguage()->getId();
    $is_es = (strpos($lang, 'es') === 0);

    // Sin fallback entre idiomas: si esta vacio, queda vacio.
    if ($is_es) {
      $heading = (string) ($config['heading_es'] ?? '');
      $description = (string) ($config['description_es'] ?? '');
    }
    else {
      $heading = (string) ($config['heading_en'] ?? '');
      $description = (string) ($config['description_en'] ?? '');
    }

    // Etiquetas de la leyenda (solo items).
    $labels = $is_es
      ? [
          'high' => 'Alta',
          'low' => 'Baja',
          'soldout' => 'Agotado',
        ]
      : [
          'high' => 'High availability',
          'low' => 'Low availability',
          'soldout' => 'Sold out',
        ];

    // Ano/mes actuales (zona horaria Lima).
    $now = new \DateTime('now', new \DateTimeZone('America/Lima'));
    $year = (int) $now->format('Y');
    $month = (int) $now->format('n');

    // Ya no hay start_year. Solo limitamos por end_year si existe.
    $end = isset($config['end_year']) ? (int) $config['end_year'] : $year;
    if ($year > $end) {
      $year = $end;
      $month = 12;
    }

    $api = (string) ($global->get('api_url') ?? '');
    $public_key = (string) ($global->get('public_key') ?? '');
    $place_data_url = (string) ($global->get('place_data_url') ?? '');
    $use_selectors = (bool) ($config['use_selectors'] ?? FALSE);
    \Drupal::logger('trex_availability')->notice('Block build use_selectors value: @value', [
      '@value' => (string) (int) $use_selectors,
    ]);

    $build = [
      '#theme' => 'trex_availability',
      '#attached' => [
        'library' => ['trex_availability/availability'],
        'drupalSettings' => [
          'trexAvailability' => [
            'useSelectors' => $use_selectors,
            'routeId' => (string) ($config['route_id'] ?? ''),
            'placeId' => (string) ($config['place_id'] ?? ''),
            // Estas claves en drupalSettings ya no las usa el limite inferior del React
            // (el limite inferior se basa en data-year/data-month del DOM).
            'year' => $year,
            'month' => $month,

            'low' => (int) ($config['low'] ?? 20),
            'mid' => (int) ($config['mid'] ?? 80),

            // startYear eliminado.
            'endYear' => $end,

            'defaultAvailability' => (int) ($config['default_availability'] ?? 0),
            'debug' => TRUE,
          ],
        ],
      ],

      // Variables para Twig (data-* y encabezados).
      '#api' => $api,
      '#public_key' => $public_key,
      '#place_data_url' => $place_data_url,
      '#use_selectors' => $use_selectors,
      '#route_id' => (string) ($config['route_id'] ?? ''),
      '#place_id' => (string) ($config['place_id'] ?? ''),
      '#year' => $year,
      '#month' => $month,

      // Titulo y descripcion resueltos solo por el idioma actual (sin fallback).
      '#heading' => $heading,
      '#description' => $description,

      // Etiquetas para la leyenda (usar en Twig).
      '#labels' => $labels,

      // Alineacion a Twig.
      '#alignment' => (string) ($config['alignment'] ?? 'none'),

      // Cache por idioma + max-age.
      '#cache' => [
        'contexts' => ['languages:language_interface'],
        'tags' => \Drupal\Core\Cache\Cache::mergeTags(
          $this->getCacheTags(),
          ['config:trex_availability.settings']
        ),
        'max-age' => 3600,
      ],
    ];

    return $build;
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheMaxAge(): int {
    // Cache del markup por 1 hora; la data se actualiza via JS.
    return 3600;
  }

}
