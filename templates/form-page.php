<div id="cg-wrap">

  <div class="cg-topbar">
    <span class="cg-logo">Conecta TIC &nbsp;&bull;&nbsp; Cargue de Productos</span>
    <span class="cg-badge">Gestor</span>
  </div>

  <div id="cg-toast"></div>

  <form id="cg-form" enctype="multipart/form-data" novalidate>
    <?php wp_nonce_field('cg_nonce', '_cg_nonce_field'); ?>

    <!-- ══ VITRINA ══════════════════════════════════════════ -->
    <div class="cg-card">
      <div class="cg-card-title">Vitrina del Vendedor</div>

      <div class="cg-field">
        <label>Buscar vitrina / vendedor <span class="req">*</span></label>
        <div class="cg-vendor-wrap">
          <input type="text" id="cg-vendor-search" placeholder="Nombre, tienda o email..." autocomplete="off">
          <div id="cg-vendor-dropdown"></div>
        </div>
        <input type="hidden" name="vendor_id" id="cg-vendor-id">
      </div>

      <!-- Checkbox ubicación -->
      <div style="margin-top:20px; padding-top:16px; border-top:1px dashed #dde3f0;">
        <label class="cg-toggle-label" for="cg-change-location">
          <span class="cg-toggle-box" id="cg-toggle-box"></span>
          <input type="checkbox" id="cg-change-location" name="change_store_location" value="1" style="position:absolute;opacity:0;width:0;height:0;">
          ¿Desea actualizar la ubicación de la tienda?
        </label>
      </div>

      <!-- Campos ubicación (OCULTOS por defecto) -->
      <div id="cg-store-location" style="display:none; margin-top:18px;">
        <div class="cg-inset">
          <p class="cg-inset-title">Dirección de la Tienda</p>
          <div class="cg-field" style="margin-bottom:12px">
            <label>Calle / Dirección</label>
            <input type="text" name="store_address[street_1]" placeholder="Ej: Cra 10 #5-32">
          </div>
          <div class="cg-g3" style="margin-bottom:12px">
            <div class="cg-field"><label>Ciudad</label><input type="text" name="store_address[city]" placeholder="San Gil"></div>
            <div class="cg-field"><label>Departamento</label><input type="text" name="store_address[state]" placeholder="Santander"></div>
            <div class="cg-field"><label>Código Postal</label><input type="text" name="store_address[zip]" placeholder="684011"></div>
          </div>
          <div class="cg-g2" style="margin-bottom:12px">
            <div class="cg-field">
              <label>País</label>
              <select name="store_address[country]">
                <option value="CO" selected>Colombia</option>
                <option value="VE">Venezuela</option>
                <option value="EC">Ecuador</option>
                <option value="PE">Perú</option>
                <option value="MX">México</option>
                <option value="US">Estados Unidos</option>
              </select>
            </div>
            <div class="cg-field"><label>Complemento</label><input type="text" name="store_address[street_2]" placeholder="Apto, local, piso..."></div>
          </div>

          <!-- Mapa -->
          <div class="cg-field" style="margin-bottom:8px">
            <label>Verificar en mapa</label>
            <div style="display:flex;gap:8px;align-items:stretch">
              <input type="text" id="cg-address" placeholder="Escribe la dirección y presiona verificar..." style="flex:1">
              <button type="button" id="cg-btn-locate" class="cg-btn-blue">Verificar en mapa</button>
            </div>
          </div>
          <div class="cg-g2" style="margin-bottom:10px">
            <div class="cg-field"><label>Latitud</label><input type="text" name="lat" id="cg-lat" placeholder="Se completa al verificar" readonly></div>
            <div class="cg-field"><label>Longitud</label><input type="text" name="lng" id="cg-lng" placeholder="Se completa al verificar" readonly></div>
          </div>
          <div id="cg-map-box">
            <div id="cg-map"></div>
            <div id="cg-map-status">Ingresa la dirección y presiona "Verificar en mapa"</div>
          </div>
          <p class="cg-hint">Arrastra el marcador para ajustar la posición exacta.</p>
        </div>
      </div>
    </div>

    <!-- ══ TIPO DE PUBLICACIÓN ══════════════════════════════ -->
    <div class="cg-card">
      <div class="cg-card-title">Tipo de Publicación</div>

      <div class="cg-type-tabs" id="cg-type-tabs">
        <button type="button" class="cg-type-btn active" data-panel="panel-producto">📦 Producto</button>
        <button type="button" class="cg-type-btn"        data-panel="panel-servicio">📅 Servicio (Reservable)</button>
      </div>
      <input type="hidden" name="publication_type" id="cg-pub-type" value="producto">

      <!-- PANEL PRODUCTO -->
      <div id="panel-producto">
        <div class="cg-field" style="margin-bottom:14px">
          <label>Nombre del producto <span class="req">*</span></label>
          <input type="text" name="title" placeholder="Ej: Kit de artesanías típicas santandereanas">
        </div>
        <div class="cg-g3" style="margin-bottom:14px">
          <div class="cg-field">
            <label>Tipo</label>
            <select name="type">
              <option value="simple">Simple</option>
              <option value="virtual">Virtual</option>
              <option value="downloadable">Descargable</option>
            </select>
          </div>
          <div class="cg-field">
            <label>Categoría <span class="req">*</span></label>
            <select name="category_id" id="cg-cat-producto"><option value="">Cargando...</option></select>
          </div>
          <div class="cg-field"><label>Marca</label><input type="text" name="brand" placeholder="Opcional"></div>
        </div>
        <div class="cg-g2" style="margin-bottom:14px">
          <div class="cg-field cg-price"><label>Precio (COP) <span class="req">*</span></label><input type="number" name="price" placeholder="0" min="0" step="100"></div>
          <div class="cg-field cg-price"><label>Precio en oferta</label><input type="number" name="sale_price" placeholder="Opcional" min="0" step="100"></div>
        </div>
        <div class="cg-field">
          <label>Etiquetas (separadas por coma)</label>
          <input type="text" name="tags" placeholder="Ej: artesanía, regalo, colombia">
        </div>
      </div>

      <!-- PANEL SERVICIO (oculto por defecto) -->
      <div id="panel-servicio" style="display:none">
        <div class="cg-field" style="margin-bottom:14px">
          <label>Nombre del servicio <span class="req">*</span></label>
          <input type="text" name="booking_title" placeholder="Ej: Tour Canopy San Gil — 3 horas">
        </div>
        <div class="cg-g2" style="margin-bottom:14px">
          <div class="cg-field">
            <label>Categoría <span class="req">*</span></label>
            <select name="booking_category_id" id="cg-cat-servicio"><option value="">Cargando...</option></select>
          </div>
          <div class="cg-field"><label>Etiquetas</label><input type="text" name="booking_tags" placeholder="Ej: tour, aventura, guiado"></div>
        </div>

        <div class="cg-subsection">Configuración de Reserva</div>

        <div class="cg-g3" style="margin-bottom:14px">
          <div class="cg-field"><label>Duración <span class="req">*</span></label><input type="number" name="booking_duration" value="1" min="1"></div>
          <div class="cg-field">
            <label>Unidad</label>
            <select name="booking_duration_type">
              <option value="hour">Hora(s)</option>
              <option value="day">Día(s)</option>
              <option value="minute">Minuto(s)</option>
              <option value="month">Mes(es)</option>
            </select>
          </div>
          <div class="cg-field">
            <label>Tipo de duración</label>
            <select name="booking_duration_unit">
              <option value="fixed">Fija (define el gestor)</option>
              <option value="customer">Flexible (elige el cliente)</option>
            </select>
          </div>
        </div>
        <div class="cg-g2" style="margin-bottom:14px">
          <div class="cg-field cg-price"><label>Precio por bloque (COP) <span class="req">*</span></label><input type="number" name="booking_base_cost" placeholder="0" min="0" step="1000"></div>
          <div class="cg-field cg-price"><label>Costo por persona (0 = no aplica)</label><input type="number" name="booking_cost_per_person" placeholder="0" min="0" step="1000"></div>
        </div>
        <div class="cg-g3" style="margin-bottom:14px">
          <div class="cg-field"><label>Mín. personas</label><input type="number" name="booking_min_persons" value="1" min="1"></div>
          <div class="cg-field"><label>Máx. personas</label><input type="number" name="booking_max_persons" value="10" min="1"></div>
          <div class="cg-field"><label>Capacidad por bloque</label><input type="number" name="booking_qty" value="1" min="1"></div>
        </div>
        <div class="cg-g2" style="margin-bottom:14px">
          <div class="cg-field"><label>Reservable desde (días)</label><input type="number" name="booking_min_date" value="0" min="0"></div>
          <div class="cg-field"><label>Reservable hasta (días)</label><input type="number" name="booking_max_date" value="365" min="1"></div>
        </div>
        <div class="cg-g2" style="margin-bottom:14px">
          <div class="cg-field">
            <label>Requiere confirmación del vendedor</label>
            <select name="booking_requires_confirmation">
              <option value="no">No — confirmación automática</option>
              <option value="yes">Sí — el vendedor confirma</option>
            </select>
          </div>
          <div class="cg-field">
            <label>¿El cliente puede cancelar?</label>
            <select name="booking_can_cancel">
              <option value="yes">Sí</option>
              <option value="no">No</option>
            </select>
          </div>
        </div>
        <div class="cg-field">
          <label>Días disponibles para reserva</label>
          <div class="cg-days">
            <?php foreach([1=>'Lun',2=>'Mar',3=>'Mié',4=>'Jue',5=>'Vie',6=>'Sáb',7=>'Dom'] as $n=>$d): ?>
            <label class="cg-day"><input type="checkbox" name="booking_available_days[]" value="<?php echo $n;?>" checked><?php echo $d;?></label>
            <?php endforeach;?>
          </div>
        </div>
      </div>
    </div>

    <!-- ══ DESCRIPCIÓN ══════════════════════════════════════ -->
    <div class="cg-card">
      <div class="cg-card-title">Descripción</div>
      <div class="cg-field" style="margin-bottom:14px">
        <label>Descripción corta <span class="req">*</span></label>
        <textarea name="short_description" maxlength="300" id="cg-desc-short" rows="3" placeholder="Resumen del producto o servicio (máx. 300 caracteres)..."></textarea>
        <div id="cg-char-count">0 / 300</div>
      </div>
      <div class="cg-field">
        <label>Descripción completa</label>
        <textarea name="description" rows="5" placeholder="Detalle completo: qué incluye, requisitos, condiciones..."></textarea>
      </div>
    </div>

    <!-- ══ IMÁGENES ═════════════════════════════════════════ -->
    <div class="cg-card">
      <div class="cg-card-title">Imágenes</div>
      <div id="cg-dropzone">
        <div id="cg-dz-icon">⬆</div>
        <p>Arrastra imágenes aquí o <span id="cg-dz-link">selecciona archivos</span></p>
        <p id="cg-dz-hint">JPG, PNG, WEBP — máx. 5MB — La primera imagen será la principal</p>
      </div>
      <input type="file" name="images[]" id="cg-file-input" multiple accept="image/*" style="display:none">
      <div id="cg-preview"></div>
    </div>

    <!-- ══ SUBMIT ════════════════════════════════════════════ -->
    <button type="submit" id="cg-submit"><span id="cg-submit-text">Guardar</span></button>

  </form>
</div>
