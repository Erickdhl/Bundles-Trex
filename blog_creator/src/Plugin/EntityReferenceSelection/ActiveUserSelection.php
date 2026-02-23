<?php

namespace Drupal\blog_creator\Plugin\EntityReferenceSelection;

use Drupal\Core\Entity\Annotation\EntityReferenceSelection;
use Drupal\user\Plugin\EntityReferenceSelection\UserSelection;

/**
 * Provides an Entity Reference selection handler that only returns active users.
 *
 * @EntityReferenceSelection(
 *   id = "active_user",
 *   label = @Translation("Active users only"),
 *   entity_types = {"user"},
 *   group = "active_user",
 *   weight = 1
 * )
 */

 // modifica mi filtro de mi formulario dejando solo los usuarios activos a parit de llamadado en el formulario a '#selection_handler' => 'active_user',
class ActiveUserSelection extends UserSelection {

  /**
   * {@inheritdoc}
   */
  protected function buildEntityQuery($match = NULL, $match_operator = 'CONTAINS') {
    // Partimos de la query base de UserSelection.
    $query = parent::buildEntityQuery($match, $match_operator);
    // Forzamos siempre status = 1.
    $query->condition('status', 1);
    return $query;
  }

}
