/**
 * @file
 * js/blog_creator.js
 *
 * Contiene:
 *  - Lógica de Drag & Drop y “Cargar más” para el listado de blogs.
 *  - Polling para “auto‐refrescar” la página mientras haya ítems en la cola.
 */

(function (Drupal, once, drupalSettings) {
  'use strict';

  // -------------------------------------------------------------
  // Sección 1: Configuración inicial y funciones auxiliares
  // -------------------------------------------------------------

  // Variables de configuración provenientes de drupalSettings.blogCreator
  var settings = window.drupalSettings && window.drupalSettings.blogCreator
    ? window.drupalSettings.blogCreator
    : null;

  if (settings) {
    console.log('CONFIGURACIONES: ', settings);
  }
  else {
    console.log('CONFIGURACIONES: blogCreator NO DEFINIDO', window.drupalSettings);
  }

  /**
   * Envia al servidor el nuevo orden de IDs (se utiliza tras drag & drop).
   */
  function updateOrderOnServer() {
    var orderUrl  = drupalSettings.blogCreator.orderUrl;
    var csrfToken = drupalSettings.blogCreator.csrfToken;
    var ids = Array.from(
      document.querySelectorAll('#blog-creator-table tbody tr')
    ).map(function (r) { return r.dataset.id; });

    fetch(orderUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': csrfToken
      },
      body: JSON.stringify({ order: ids.join(',') })
    })
    .then(function (res) {
      if (!res.ok) {
        console.error('Error al actualizar orden:', res.status);
      }
    })
    .catch(function (err) {
      console.error('Error de red al actualizar orden:', err);
    });
  }

  // Manejadores de Drag & Drop
  function onDragStart(e) {
    this.classList.add('dragging');
    e.dataTransfer.setData('text/plain', this.dataset.id);
  }
  function onDragEnd() {
    this.classList.remove('dragging');
    updateOrderOnServer();
  }
  function onDragOver(e) {
    e.preventDefault();
    var tbody    = this.closest('tbody');
    var dragging = tbody.querySelector('.dragging');
    var target   = e.target.closest('tr');
    if (target && target !== dragging) {
      var rect   = target.getBoundingClientRect();
      var offset = e.clientY - rect.top;
      if (offset > rect.height / 2) {
        target.after(dragging);
      } else {
        target.before(dragging);
      }
    }
  }

  // -------------------------------------------------------------
  // Sección 2: Comportamiento principal de blogCreator (DnD + Cargar más)
  // -------------------------------------------------------------
  Drupal.behaviors.blogCreator = {
    attach: function (context, settings) {
      // 1) Drag & Drop en filas
      once('blogCreatorRow', '#blog-creator-table tbody tr', context).forEach(function (row) {
        row.setAttribute('draggable', true);
        row.addEventListener('dragstart', onDragStart);
        row.addEventListener('dragend',   onDragEnd);
        row.addEventListener('dragover',  onDragOver);
      });

      // 2) “Cargar más” al hacer clic en el botón
      once('blogCreatorLoadMore', '#load-more', context).forEach(function (btn) {
        btn.addEventListener('click', function () {
          var offset = parseInt(this.dataset.offset, 10);
          var limit  = parseInt(this.dataset.limit, 10);
          fetch(Drupal.url('blog_creator/load/' + offset))
            .then(res => res.json())
            .then(response => {
              var tbody = document.querySelector('#blog-creator-table tbody');
              // Añade hasta `limit` nuevos elementos
              response.topics.forEach(function (topic) {
                var tr = document.createElement('tr');
                tr.dataset.id = topic.id;
                tr.innerHTML =
                  '<td>' + topic.topic + '</td>' +
                  '<td>' + topic.keywords + '</td>' +
                  '<td>' + topic.name + '</td>' +
                  '<td>' + topic.created_formatted + '</td>' +
                  '<td><button class="mover btn-draggable">' + Drupal.t('Mover') + '</button></td>';
                tbody.appendChild(tr);
              });

              // Reatacha comportamientos (DnD) a las nuevas filas
              Drupal.attachBehaviors(tbody, settings);

              // Actualiza el offset en el botón
              var newOffset = offset + response.topics.length;
              btn.dataset.offset = newOffset;

              // Si ya no hay más, quitar el botón
              if (!response.has_more) {
                btn.remove();
              }
            })
            .catch(err => console.error('Error cargando más temas:', err));
        });
      });
    }
  };

  // -------------------------------------------------------------
  // Sección 3: Comportamiento para “auto‐refrescar” mientras haya ítems en la cola
  // -------------------------------------------------------------
  Drupal.behaviors.blogCreatorQueueStatus = {
    attach: function (context, settings) {
      // Solo ejecutar si existe el contenedor que indica “procesando”

      console.log('⏳ blogCreatorQueueStatus.attach() disparado');

      var $processingContainer = document.querySelector('.blog-processing-container');
      if (!$processingContainer) {
        console.log('🔍 No existe .blog-processing-container, saliendo.');
        return;
      }

      console.log('✅ Encontrado .blog-processing-container, comienza polling.');

      // Si ya existe un intervalo previo, lo detenemos para no duplicar
      if (window.blogCreatorQueueInterval) {
        clearInterval(window.blogCreatorQueueInterval);
        console.log('⏹ Intervalo previo detenido');
      }

      // Intervalo de chequeo en milisegundos (5s por defecto)
      var checkIntervalMs = 5000;

      /**
       * Función que hace fetch al endpoint JSON y recarga si pending === 0.
       */
      function checkQueueStatus() {
        // URL absoluta del endpoint: /blog-queue-status
        var url = drupalSettings.path.baseUrl + 'blog-queue-status';

        fetch(url, {
          method: 'GET',
          headers: {
            'Accept': 'application/json'
          },
          credentials: 'same-origin'
        })
        .then(function (response) {
          return response.json();
        })
        .then(function (data) {
          // Si pending está definido y es 0, detenemos intervalo y recargamos
          console.log('📊 Respuesta JSON:', data);
          if (typeof data.pending !== 'undefined' && data.pending === 0) {
            clearInterval(window.blogCreatorQueueInterval);
            console.log('✔ pending=0, recargando página');
            // Forzamos recarga sin cache
            window.location.reload(true);
          }
          // Si pending > 0 o data.pending === -1, no hacemos nada y volvemos a chequear
          else {
            console.log('⏳ Quedan', data.pending, 'items en cola');
          }
        })
        .catch(function (error) {
          console.error('Error comprobando el estado de la cola:', error);
          // En caso de error de red, detener el intervalo
          clearInterval(window.blogCreatorQueueInterval);
        });
      }

      // Llamada inmediata para no esperar los 5s iniciales
      checkQueueStatus();

      // Iniciamos el intervalo periódico
      window.blogCreatorQueueInterval = setInterval(checkQueueStatus, checkIntervalMs);
      console.log('▶ Intervalo programado cada', checkIntervalMs, 'ms');
    }
  };

})(Drupal, once, drupalSettings);
