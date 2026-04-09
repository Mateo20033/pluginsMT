/* ── Conecta Gestor — form.js ── */
(function () {
  'use strict';

  var map = null, marker = null, files = [], pubType = 'producto';

  /* ────────────────────────────────────────────────────────
   * INIT
   * ────────────────────────────────────────────────────── */
  document.addEventListener('DOMContentLoaded', function () {
    initCheckbox();
    initTypeTabs();
    initVendorSearch();
    loadCategories();
    initDropzone();
    initCharCount();
    initForm();
    document.getElementById('cg-btn-locate').addEventListener('click', geocode);
  });

  /* ────────────────────────────────────────────────────────
   * CHECKBOX UBICACIÓN TIENDA
   * ────────────────────────────────────────────────────── */
  function initCheckbox() {
    var cb    = document.getElementById('cg-change-location');
    var label = document.querySelector('.cg-toggle-label');
    var box   = document.getElementById('cg-toggle-box');
    var panel = document.getElementById('cg-store-location');

    // Estado inicial: SIEMPRE oculto
    panel.style.display = 'none';
    label.classList.remove('checked');
    box.textContent = '';

    cb.addEventListener('change', function () {
      if (cb.checked) {
        label.classList.add('checked');
        box.textContent = '✓';
        panel.style.display = 'block';
        if (!map) {
          setTimeout(initMap, 50);
        } else {
          setTimeout(function () { map.invalidateSize(); }, 100);
        }
      } else {
        label.classList.remove('checked');
        box.textContent = '';
        panel.style.display = 'none';
      }
    });
  }

  /* ────────────────────────────────────────────────────────
   * MAPA
   * ────────────────────────────────────────────────────── */
  function initMap() {
    if (map) return;
    map = L.map('cg-map', { zoomControl: true }).setView([6.5565, -73.1329], 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap'
    }).addTo(map);
    map.on('click', function (e) {
      setMarker(e.latlng.lat, e.latlng.lng, 'Ubicación ajustada en el mapa');
    });
  }

  function setMarker(lat, lng, msg) {
    if (marker) map.removeLayer(marker);
    marker = L.marker([lat, lng], { draggable: true }).addTo(map);
    map.setView([lat, lng], 16);
    document.getElementById('cg-lat').value = lat.toFixed(6);
    document.getElementById('cg-lng').value = lng.toFixed(6);
    setMapStatus(msg, true);
    marker.on('dragend', function () {
      var p = marker.getLatLng();
      document.getElementById('cg-lat').value = p.lat.toFixed(6);
      document.getElementById('cg-lng').value = p.lng.toFixed(6);
      setMapStatus('Ajustado con arrastre', true);
    });
  }

  function setMapStatus(msg, ok) {
    var el = document.getElementById('cg-map-status');
    el.textContent = msg;
    el.className = ok ? 'ok' : '';
  }

  function geocode() {
    var addr = document.getElementById('cg-address').value.trim();
    if (!addr) { alert('Ingresa una dirección primero'); return; }
    setMapStatus('Buscando...', false);
    fetch('https://nominatim.openstreetmap.org/search?format=json&q=' +
      encodeURIComponent(addr + ', Colombia') + '&limit=1', {
      headers: { 'Accept-Language': 'es' }
    })
    .then(function (r) { return r.json(); })
    .then(function (d) {
      if (d && d.length) {
        setMarker(parseFloat(d[0].lat), parseFloat(d[0].lon), 'Verificado — arrastra para ajustar');
      } else {
        setMapStatus('No encontrado — haz clic en el mapa para ubicar', false);
      }
    })
    .catch(function () { setMapStatus('Error al buscar — haz clic en el mapa', false); });
  }

  /* ────────────────────────────────────────────────────────
   * TABS PRODUCTO / SERVICIO
   * ────────────────────────────────────────────────────── */
  function initTypeTabs() {
    var btns     = document.querySelectorAll('.cg-type-btn');
    var panelProd = document.getElementById('panel-producto');
    var panelServ = document.getElementById('panel-servicio');
    var hiddenInput = document.getElementById('cg-pub-type');

    // Estado inicial correcto
    panelProd.style.display = 'block';
    panelServ.style.display = 'none';

    btns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        btns.forEach(function (b) { b.classList.remove('active'); });
        btn.classList.add('active');

        var target = btn.getAttribute('data-panel');
        if (target === 'panel-producto') {
          panelProd.style.display = 'block';
          panelServ.style.display = 'none';
          pubType = 'producto';
          hiddenInput.value = 'producto';
        } else {
          panelProd.style.display = 'none';
          panelServ.style.display = 'block';
          pubType = 'servicio';
          hiddenInput.value = 'servicio';
        }
      });
    });
  }

  /* ────────────────────────────────────────────────────────
   * BUSCADOR VENDEDORES
   * ────────────────────────────────────────────────────── */
  function initVendorSearch() {
    var input = document.getElementById('cg-vendor-search');
    var dd    = document.getElementById('cg-vendor-dropdown');
    var timer;

    input.addEventListener('input', function () {
      clearTimeout(timer);
      timer = setTimeout(function () { fetchVendors(input.value.trim()); }, 300);
    });

    input.addEventListener('focus', function () { fetchVendors(input.value.trim()); });

    document.addEventListener('click', function (e) {
      if (!e.target.closest('.cg-vendor-wrap')) dd.style.display = 'none';
    });
  }

  function fetchVendors(q) {
    var dd  = document.getElementById('cg-vendor-dropdown');
    var url = CG.ajax_url + '?action=cg_search_vendors&nonce=' + CG.nonce + '&q=' + encodeURIComponent(q);
    fetch(url)
      .then(function (r) { return r.json(); })
      .then(function (data) {
        var list = data.success ? data.data : [];
        if (!list.length) {
          dd.innerHTML = '<div class="cg-vempty">No se encontraron vendedores</div>';
        } else {
          dd.innerHTML = list.map(function (v) {
            return '<div class="cg-vitem" data-id="' + v.id + '" data-name="' + escHtml(v.store_name) + '">' +
              '<strong>' + escHtml(v.store_name) + '</strong>' +
              '<small>' + escHtml(v.name) + ' &mdash; ' + escHtml(v.email) + '</small></div>';
          }).join('');
          dd.querySelectorAll('.cg-vitem').forEach(function (item) {
            item.addEventListener('mousedown', function () {
              document.getElementById('cg-vendor-id').value     = item.getAttribute('data-id');
              document.getElementById('cg-vendor-search').value = item.getAttribute('data-name');
              dd.style.display = 'none';
            });
          });
        }
        dd.style.display = 'block';
      })
      .catch(function () { dd.style.display = 'none'; });
  }

  /* ────────────────────────────────────────────────────────
   * CATEGORÍAS
   * ────────────────────────────────────────────────────── */
  function loadCategories() {
    var url = CG.ajax_url + '?action=cg_get_categories&nonce=' + CG.nonce;
    fetch(url)
      .then(function (r) { return r.json(); })
      .then(function (data) {
        var cats = data.success ? data.data : [];
        var html = '<option value="">Seleccionar categoría...</option>' +
          cats.map(function (c) { return '<option value="' + c.id + '">' + escHtml(c.name) + '</option>'; }).join('');
        document.getElementById('cg-cat-producto').innerHTML = html;
        document.getElementById('cg-cat-servicio').innerHTML = html;
      })
      .catch(function () {});
  }

  /* ────────────────────────────────────────────────────────
   * DRAG & DROP IMÁGENES
   * ────────────────────────────────────────────────────── */
  function initDropzone() {
    var dz    = document.getElementById('cg-dropzone');
    var input = document.getElementById('cg-file-input');

    dz.addEventListener('dragover',  function (e) { e.preventDefault(); dz.classList.add('over'); });
    dz.addEventListener('dragleave', function ()  { dz.classList.remove('over'); });
    dz.addEventListener('drop', function (e) {
      e.preventDefault(); dz.classList.remove('over');
      addFiles(e.dataTransfer.files);
    });
    dz.addEventListener('click', function () { input.click(); });
    input.addEventListener('change', function () { addFiles(input.files); input.value = ''; });
  }

  function addFiles(fileList) {
    Array.prototype.forEach.call(fileList, function (f) {
      if (!f.type.startsWith('image/')) return;
      var idx = files.length;
      files.push(f);
      var reader = new FileReader();
      reader.onload = function (ev) {
        var div = document.createElement('div');
        div.className = 'cg-thumb' + (idx === 0 ? ' main' : '');
        div.innerHTML = '<img src="' + ev.target.result + '"><button type="button">&times;</button>';
        div.querySelector('button').addEventListener('click', function () {
          files.splice(idx, 1);
          div.remove();
          document.querySelectorAll('.cg-thumb').forEach(function (el, i) {
            el.classList.toggle('main', i === 0);
          });
        });
        document.getElementById('cg-preview').appendChild(div);
      };
      reader.readAsDataURL(f);
    });
  }

  /* ────────────────────────────────────────────────────────
   * CONTADOR CHARS
   * ────────────────────────────────────────────────────── */
  function initCharCount() {
    var ta  = document.getElementById('cg-desc-short');
    var out = document.getElementById('cg-char-count');
    ta.addEventListener('input', function () { out.textContent = ta.value.length + ' / 300'; });
  }

  /* ────────────────────────────────────────────────────────
   * ENVÍO
   * ────────────────────────────────────────────────────── */
  function initForm() {
    document.getElementById('cg-form').addEventListener('submit', function (e) {
      e.preventDefault();

      var vendorId       = document.getElementById('cg-vendor-id').value;
      var locationOnly   = document.getElementById('cg-change-location').checked;
      var hasProductInfo = false;

      if (!vendorId) { toast('Debes seleccionar un vendedor.', 'error'); return; }

      // Detectar si el gestor llenó info de producto/servicio
      if (pubType === 'producto') {
        var title = document.querySelector('[name="title"]').value.trim();
        hasProductInfo = title.length > 0;
        if (hasProductInfo && !title) { toast('El nombre del producto es requerido.', 'error'); return; }
      } else {
        var btitle = document.querySelector('[name="booking_title"]').value.trim();
        hasProductInfo = btitle.length > 0;
        if (hasProductInfo && !btitle) { toast('El nombre del servicio es requerido.', 'error'); return; }
      }

      // Si no marcó ubicación NI llenó producto → error
      if (!locationOnly && !hasProductInfo) {
        toast('Completa al menos el nombre del producto o activa el cambio de ubicación.', 'error');
        return;
      }

      // Si solo marcó ubicación sin llenar dirección → advertir
      if (locationOnly && !hasProductInfo) {
        var street = document.querySelector('[name="store_address[street_1]"]').value.trim();
        var city   = document.querySelector('[name="store_address[city]"]').value.trim();
        if (!street && !city) {
          toast('Completa al menos la calle y ciudad de la tienda.', 'error');
          return;
        }
      }

      var btn = document.getElementById('cg-submit');
      var txt = document.getElementById('cg-submit-text');
      btn.disabled = true; txt.textContent = 'Guardando...';

      var fd = new FormData();
      // Copiar todos los campos del form EXCEPTO el input de archivos (lo manejamos manualmente)
      var formEl = document.getElementById('cg-form');
      var inputs = formEl.querySelectorAll('input:not([type="file"]), select, textarea');
      inputs.forEach(function(el) {
        if (el.name && el.type !== 'checkbox') fd.append(el.name, el.value);
        if (el.type === 'checkbox' && el.checked) fd.append(el.name, el.value);
      });
      fd.append('action', 'cg_save_product');
      fd.append('nonce', CG.nonce);
      // Agregar imágenes solo si hay
      if (files.length > 0) {
        files.forEach(function (f) { fd.append('images[]', f); });
      }

      fetch(CG.ajax_url, { method: 'POST', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data.success) {
            var msg = data.data.message || 'Guardado correctamente.';
            if (data.data.view_link) {
              msg += ' <a href="' + data.data.view_link + '" target="_blank" style="color:#fff;text-decoration:underline">Ver producto</a>';
            }
            toast(msg, 'success');
            resetForm();
          } else {
            toast((data.data && data.data.message) || 'Error al guardar.', 'error');
          }
        })
        .catch(function () { toast('Error de conexión. Intenta de nuevo.', 'error'); })
        .finally(function () { btn.disabled = false; txt.textContent = 'Guardar'; });
    });
  }

  function resetForm() {
    document.getElementById('cg-form').reset();
    document.getElementById('cg-vendor-id').value = '';
    document.getElementById('cg-vendor-search').value = '';
    document.getElementById('cg-preview').innerHTML = '';
    document.getElementById('cg-char-count').textContent = '0 / 300';
    files = [];

    // Reset checkbox ubicación
    var cb    = document.getElementById('cg-change-location');
    var label = document.querySelector('.cg-toggle-label');
    var box   = document.getElementById('cg-toggle-box');
    cb.checked = false;
    label.classList.remove('checked');
    box.textContent = '';
    document.getElementById('cg-store-location').style.display = 'none';
    if (marker && map) { map.removeLayer(marker); marker = null; }
    setMapStatus('Ingresa la dirección y presiona "Verificar en mapa"', false);

    // Reset tabs a Producto
    document.querySelectorAll('.cg-type-btn').forEach(function (b, i) {
      b.classList.toggle('active', i === 0);
    });
    document.getElementById('panel-producto').style.display = 'block';
    document.getElementById('panel-servicio').style.display = 'none';
    document.getElementById('cg-pub-type').value = 'producto';
    pubType = 'producto';
  }

  /* ────────────────────────────────────────────────────────
   * UTILS
   * ────────────────────────────────────────────────────── */
  function toast(msg, type) {
    var el = document.getElementById('cg-toast');
    el.innerHTML = msg;
    el.className = 'show ' + type;
    setTimeout(function () { el.className = ''; }, 6000);
  }

  function escHtml(str) {
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
  }

})();
