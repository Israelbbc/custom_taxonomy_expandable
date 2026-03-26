<?php

namespace Drupal\custom_taxonomy_expandable\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\Response;
use Drupal\taxonomy\Entity\Term;

/**
 * Controller for returning child taxonomy terms via AJAX.
 */
class TaxonomyExpandableController extends ControllerBase {

  /**
   * Returns HTML of child terms for a given parent term ID.
   */
  public function children($tid) {
    $term = Term::load($tid);
    if (!$term) {
      return new Response('No se encontró el término.', 404);
    }

    $vocabulary = $term->bundle();
    $term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
    
    // Cargar el siguiente nivel de hijos
    $children = $term_storage->loadTree($vocabulary, $tid, 1, TRUE);

    // Verificar si estos hijos tienen a su vez más hijos
    $term_data = [];
    foreach ($children as $child) {
      $grandchildren = $term_storage->loadChildren($child->id());
      $term_data[] = [
        'entity' => $child,
        'has_children' => !empty($grandchildren),
      ];
    }

    $render = [
      '#theme' => 'taxonomy_expandable',
      '#terms' => $term_data,
      '#attached' => [
        'library' => ['custom_taxonomy_expandable/expandable'],
      ],
    ];

    $html = \Drupal::service('renderer')->renderRoot($render);
    return new Response($html);
  }

  /**
   * Devuelve solo el HTML renderizado de una Vista dinámica filtrada por TID.
   */
  public function viewResults($view_id, $display_id, $tid) {
    $view = \Drupal\views\Views::getView($view_id);
    
    if (!$view || !$view->access($display_id)) {
      return new Response('<p>No se pudo cargar el listado o no tienes permisos.</p>', 404);
    }

    // Pasamos el TID como argumento contextual a la vista elegida
    $render = $view->buildRenderable($display_id, [$tid]);
    $html = \Drupal::service('renderer')->renderRoot($render);
    
    if (empty(trim($html))) {
      $html = '<div style="padding: 20px;"><p>No hay elementos registrados en esta categoría.</p></div>';
    }
    
    return new Response($html);
  }

}
