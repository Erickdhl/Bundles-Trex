<?php

namespace Drupal\payment_gateway\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Payment page: reads nid from PrivateTempStore and shows tour title.
 */
class PaymentForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'payment_gateway_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $store = \Drupal::service('tempstore.private')->get('payment_gateway');
    $nid = $store->get('current_nid');

    if (!$nid) {
      $this->messenger()->addWarning($this->t('No tour selected.'));
      $form['message'] = [
        '#markup' => $this->t('Please go back to a tour page and click “Book now”.'),
      ];
      return $form;
    }

    $node = \Drupal::entityTypeManager()->getStorage('node')->load($nid);
    if (!$node || $node->bundle() !== 'pagina_paquete_tour') {
      $this->messenger()->addError($this->t('Invalid tour.'));
      return $form;
    }

    // Show the TITLE (base property) — uses the node label.
    // Attach React bundle and pass data via drupalSettings.
    // Try to get image from field_pag_paq_tour_slider_img.
    $image_url = NULL;
    if ($node->hasField('field_pag_paq_tour_slider_img') && !$node->get('field_pag_paq_tour_slider_img')->isEmpty()) {
      $image_item = $node->get('field_pag_paq_tour_slider_img')->first();
      if ($image_item && $image_item->entity) {
        $image_url = \Drupal::service('file_url_generator')->generateString($image_item->entity->getFileUri());
      }
    }

    $form['#attached']['library'][] = 'payment_gateway/react_bundle';
    $module_path = \Drupal::service('extension.list.module')->getPath('payment_gateway');
    $assets_base = base_path() . $module_path . '/';
    $form['#attached']['drupalSettings']['payment_gateway'] = [
      'nid' => (int) $nid,
      'title' => $node->label(),
      'image' => $image_url,
      'assetsBase' => $assets_base,
    ];

    // Provide config via <script type="application/json" id="config"> for trex-simple.
    $form['config_json'] = [
      '#type' => 'html_tag',
      '#tag' => 'script',
      '#attributes' => [
        'type' => 'application/json',
        'id' => 'config',
      ],
      '#value' => \Drupal\Component\Serialization\Json::encode([
        'nid' => (int) $nid,
        'title' => $node->label(),
        'image' => $image_url,
      ]),
      '#weight' => -100,
    ];

    // Mount point for the React application (trex-simple expects #react-root).
    $form['app'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'react-root'],
    ];

    

    // Keep the nid in a hidden field for potential future submit.
    $form['tour_nid'] = [
      '#type' => 'hidden',
      '#value' => (int) $nid,
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // No processing yet. Will be implemented with payment logic.
  }

}
