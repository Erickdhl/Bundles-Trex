<?php

namespace Drupal\blog_creator\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Database\Connection;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configura días y hora de ejecución del cron.
 */
class ProgramBlogSettingsForm extends FormBase {

  /**
   * La conexión a la base de datos.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructor con inyección de la base de datos.
   */
  public function __construct(Connection $database) {
    $this->database = $database;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'program_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    // 1) Cargamos la única fila de configuración.
    $cfg = $this->database->select('blog_creator_schedule', 's')
      ->fields('s')
      ->range(0, 1)
      ->execute()
      ->fetchAssoc();

    // 2) Preparamos valores por defecto.
    $default_days = [];
    $default_hour = 'none';
    if ($cfg) {
      // days como array de claves.
      $default_days = strlen($cfg['days']) ? explode(',', $cfg['days']) : [];
      // hour tal cual ('none' o 'HH:00').
      $default_hour = $cfg['hour'];
    }

    // 3) Checkbox para los días.
    $form['days'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Execution days'),
      '#options' => [
        'monday'    => $this->t('Monday'),
        'tuesday'   => $this->t('Tuesday'),
        'wednesday' => $this->t('Wednesday'),
        'thursday'  => $this->t('Thursday'),
        'friday'    => $this->t('Friday'),
        'saturday'  => $this->t('Saturday'),
        'sunday'    => $this->t('Sunday'),
      ],
      '#default_value' => $default_days,
    ];

    // 4) Select con horas de 00:00 a 23:00 e entry “none”.
    $hour_options = ['none' => $this->t('- None -')];
    for ($h = 0; $h <= 23; $h++) {
      $key = str_pad($h, 2, '0', STR_PAD_LEFT) . ':00';
      $hour_options[$key] = $key;
    }
    $form['hour'] = [
      '#type' => 'select',
      '#title' => $this->t('Execution hour'),
      '#options' => $hour_options,
      '#default_value' => $default_hour,
      '#required' => TRUE,
    ];

    // 5) Botón de guardar.
    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save settings'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    // No hay validación extra: el select impone valores válidos.
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // 1) Convertimos días a CSV.
    $days_array = array_filter($form_state->getValue('days'));
    $days_csv = implode(',', $days_array);

    // 2) Leemos la hora.
    $hour = $form_state->getValue('hour');

    // 3) Detectamos si ya existe la fila (siempre id = 1).
    $id = $this->database->select('blog_creator_schedule', 's')
      ->fields('s', ['id'])
      ->range(0, 1)
      ->execute()
      ->fetchField();

    // 4) Insert o update.
    if ($id) {
      $this->database->update('blog_creator_schedule')
        ->fields([
          'days' => $days_csv,
          'hour' => $hour,
        ])
        ->condition('id', $id)
        ->execute();
    }
    else {
      $this->database->insert('blog_creator_schedule')
        ->fields([
          'days' => $days_csv,
          'hour' => $hour,
        ])
        ->execute();
    }

    $this->messenger()->addStatus($this->t('Program settings saved.'));
  }

}
