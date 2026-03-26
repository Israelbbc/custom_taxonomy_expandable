<?php

namespace Drupal\custom_taxonomy_expandable\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Provides a block that displays expandable taxonomy terms.
 *
 * @Block(
 * id = "taxonomy_expandable_block",
 * admin_label = @Translation("Taxonomy Expandable Block")
 * )
 */
class TaxonomyExpandableBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a new TaxonomyExpandableBlock.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, EntityTypeManagerInterface $entity_type_manager) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager')
    );
  }

  /**
   * Define la configuración por defecto del bloque.
   */
  public function defaultConfiguration() {
    return [
      'vocabulary' => '',
      'view_id' => '',      // Nuevo: ID de la vista
      'display_id' => 'default', // Nuevo: Display de la vista
    ] + parent::defaultConfiguration();
  }

  /**
   * Crea el formulario de configuración para elegir el vocabulario en la UI.
   */
  public function blockForm($form, FormStateInterface $form_state) {
    // Cargar todos los vocabularios disponibles.
    $vocabularies = $this->entityTypeManager->getStorage('taxonomy_vocabulary')->loadMultiple();
    $options = [];
    foreach ($vocabularies as $vid => $vocabulary) {
      $options[$vid] = $vocabulary->label();
    }

    $form['vocabulary'] = [
      '#type' => 'select',
      '#title' => $this->t('Selecciona el Vocabulario'),
      '#description' => $this->t('Elige el vocabulario base que se mostrará en el menú expansible.'),
      '#options' => $options,
      '#default_value' => $this->configuration['vocabulary'],
      '#required' => TRUE,
    ];

    $form['view_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Machine name de la Vista'),
      '#description' => $this->t('Ejemplo: taxonomia_ejemplares. Deja vacío si no quieres cargar una vista.'),
      '#default_value' => $this->configuration['view_id'],
    ];

    $form['display_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Machine name del Display'),
      '#description' => $this->t('Ejemplo: default, block_1, page_1.'),
      '#default_value' => $this->configuration['display_id'],
    ];

    return $form;
  }

  /**
   * Guarda la configuración del bloque.
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    $this->configuration['vocabulary'] = $form_state->getValue('vocabulary');
    $this->configuration['view_id'] = $form_state->getValue('view_id');
    $this->configuration['display_id'] = $form_state->getValue('display_id');
  }

  /**
   * Renderiza el bloque.
   */
  public function build() {
    $vocabulary = $this->configuration['vocabulary'];

    // Si no se ha configurado un vocabulario, mostrar un aviso.
    if (empty($vocabulary)) {
      return [
        '#markup' => '<p>' . $this->t('Por favor, configura el bloque y selecciona un vocabulario.') . '</p>',
      ];
    }

    // Cargar solo el primer nivel de términos (profundidad = 1) para ahorrar memoria.
    $term_storage = $this->entityTypeManager->getStorage('taxonomy_term');
    $terms = $term_storage->loadTree($vocabulary, 0, 1, TRUE);

    if (empty($terms)) {
      return [
        '#markup' => '<p>' . $this->t('No se encontraron términos raíz en el vocabulario seleccionado.') . '</p>',
      ];
    }

    // Armar un arreglo con la entidad y una bandera indicando si tiene hijos.
    $term_data = [];
    foreach ($terms as $term) {
      $children = $term_storage->loadChildren($term->id());
      $term_data[] = [
        'entity' => $term,
        'has_children' => !empty($children),
      ];
    }

    return [
      '#theme' => 'taxonomy_expandable',
      '#terms' => $term_data,
      '#vid' => $vocabulary,
      '#attached' => [
        'library' => [
          'custom_taxonomy_expandable/expandable',
        ],
        // AQUÍ inyectamos la configuración de la Vista al JavaScript
        'drupalSettings' => [
          'customTaxonomyExpandable' => [
            'vocabulary' => $vocabulary,
            'viewId' => $this->configuration['view_id'],
            'displayId' => $this->configuration['display_id'],
          ],
        ],
      ],
    ];
  }
}
