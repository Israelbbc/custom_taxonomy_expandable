(function (Drupal, once) {
  Drupal.behaviors.taxonomyNavigator = {
    attach: function (context, settings) {
      const container = once('taxonomyNavigator', '#taxonomy-navigator', context)[0];
      if (!container) return;

      container.addEventListener('click', async (e) => {
        const card = e.target.closest('.taxonomy-card');
        if (!card) return;

        const tid = card.dataset.tid;
        const name = card.dataset.name;
        const hasChildren = card.classList.contains('has-children');

        // 1. Manejo visual: Marcar la tarjeta como activa
        const currentPanelWrapper = card.closest('.taxonomy-panel') || card.closest('.taxonomy-panel-root');
        currentPanelWrapper.querySelectorAll('.taxonomy-card').forEach(c => c.classList.remove('active-card'));
        card.classList.add('active-card');

        // 2. Limpieza de columnas en cascada
        const level = currentPanelWrapper.dataset.level ? parseInt(currentPanelWrapper.dataset.level) : 0;
        [...container.querySelectorAll('.taxonomy-panel')].forEach(p => {
          if (parseInt(p.dataset.level) > level) p.remove();
        });

        // 3. GENERAR LA CADENA DE TÉRMINOS (BREADCRUMB)
        // Leemos todas las tarjetas activas de izquierda a derecha
        const activeCards = Array.from(container.querySelectorAll('.active-card'));
        const breadcrumbHtml = activeCards.map(c => c.dataset.name).join(' <span style="color:#ccc; margin: 0 5px;">/</span> ');
        
        const breadcrumbContainer = document.getElementById('taxonomy-breadcrumb');
        if (breadcrumbContainer) {
          breadcrumbContainer.innerHTML = breadcrumbHtml;
        }

        // 4. ACTUALIZAR PANEL DERECHO CON LA VISTA
        const resultsInner = document.getElementById('taxonomy-results-inner');
        if (resultsInner) {
          resultsInner.innerHTML = `
            <div class="loading-state" style="text-align: center; padding: 40px; color: #666;">
              <p>Cargando registros para: <strong>${name}</strong>...</p>
              <div class="spinner" style="margin: 10px auto; width: 30px; height: 30px; border: 3px solid #f3f3f3; border-top: 3px solid #3498db; border-radius: 50%; animation: spin 1s linear infinite;"></div>
            </div>
          `;
          
          const viewId = settings.customTaxonomyExpandable?.viewId;
          const displayId = settings.customTaxonomyExpandable?.displayId || 'default';

          if (!viewId) {
             resultsInner.innerHTML = `<p>Por favor, configura una Vista en el bloque.</p>`;
          } else {
             const fetchUrl = `/taxonomy-expandable/results/${viewId}/${displayId}/${tid}`;
             try {
                const viewResponse = await fetch(fetchUrl);
                if (!viewResponse.ok) throw new Error('Error en el servidor');
                const viewHtml = await viewResponse.text();
                
                resultsInner.innerHTML = viewHtml;
                Drupal.attachBehaviors(resultsInner);
             } catch (error) {
                console.error('[Taxonomy]', error);
                resultsInner.innerHTML = `<p style="color: red;">Error al cargar el contenido.</p>`;
             }
          }
        }

        // 5. CARGAR SIGUIENTE COLUMNA SI TIENE HIJOS
        if (hasChildren) {
          try {
            const response = await fetch(`/taxonomy-expandable/children/${tid}`);
            const html = await response.text();

            if (html.trim() === '' || html.includes('No se encontró')) return;

            const panel = document.createElement('div');
            panel.classList.add('taxonomy-panel');
            panel.dataset.level = level + 1;
            panel.innerHTML = html;
            
            const innerRoot = panel.querySelector('.taxonomy-panel-root');
            if (innerRoot) innerRoot.removeAttribute('data-level');

            container.appendChild(panel);
            Drupal.attachBehaviors(panel);
            
            // Hacer scroll en el panel izquierdo para ver la nueva columna
            container.scrollLeft = container.scrollWidth;
          } catch (error) {
            console.error('[Taxonomy]', error);
          }
        }
      });
    },
  };
})(Drupal, once);
