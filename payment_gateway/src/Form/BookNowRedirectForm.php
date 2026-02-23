<?php

namespace Drupal\payment_gateway\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Small form to push the current nid into PrivateTempStore and redirect.
 */
class BookNowRedirectForm extends FormBase {

  /**
   * NID to carry to payment route.
   *
   * @var int|null
   */
  protected $nid;

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'payment_gateway_book_now_redirect_form';
  }

  /**
   * Build with nid passed from hook_entity_view().
   *
   * @param int|null $nid
   *   Node ID from the current tour page.
   */
  public function buildForm(array $form, FormStateInterface $form_state, $nid = NULL) {
    $this->nid = $nid ? (int) $nid : NULL;

    $form['actions']['#type'] = 'actions';
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Book now'),
      '#attributes' => ['class' => ['btn', 'btn-primary']],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    if ($this->nid) {
      $store = \Drupal::service('tempstore.private')->get('payment_gateway');
      $store->set('current_nid', $this->nid);
    }
    // Clean URL, no nid or querystring.
    $form_state->setRedirect('payment_gateway.form');
  }

}
