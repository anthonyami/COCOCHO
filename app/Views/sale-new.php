<?php
$active = array_values(array_filter($products, fn($p) => $p['active']));
$previous = [];
if (is_array($old['product_id'] ?? null)) {
    foreach (array_slice($old['product_id'], 0, 50, true) as $index => $id) {
        $quantity = $old['quantity'][$index] ?? '';
        $price = $old['price'][$index] ?? '';
        if (is_scalar($id) && is_scalar($quantity) && is_scalar($price)) {
            $previous[] = ['id' => $id, 'quantity' => $quantity, 'price' => $price];
        }
    }
}
$oldDelivery = $old['delivery'] ?? 'local';
?>
<div class="page-heading">
  <div>
    <span class="eyebrow">NUEVA OPERACIÓN</span>
    <h1>Registrar venta</h1>
    <p>Selecciona cliente, empaque de café y confirma la operación con descuento automático de inventario.</p>
  </div>
  <a class="button secondary" href="<?=e(url('sales'))?>"><?=icon('back')?> Volver al historial</a>
</div>

<!-- Barra de catálogo visual con fotos de empaques y presentaciones oficiales -->
<section class="card coffee-quick-bar">
  <div class="quick-bar-header">
    <div class="quick-bar-thumb">
      <img src="assets/250-128.webp" srcset="assets/250-128.webp 128w, assets/250-256.webp 256w" sizes="56px" width="576" height="1024" alt="Empaque de café Cocochó" decoding="async">
    </div>
    <div class="quick-bar-info">
      <span class="eyebrow">PRESENTACIONES OFICIALES<?php $quickPrices = array_values(array_unique(array_map(fn($item) => (float)$item['price'], $active))); ?><?=count($quickPrices) === 1 ? ' · '.e(money($quickPrices[0])).' / KG' : ' · PRECIO SEGÚN VARIEDAD'?></span>
      <h2>Atajo rápido de venta</h2>
      <p>Selecciona un empaque para añadirlo directamente a la venta:</p>
    </div>
  </div>
  <div class="quick-varieties-grid">
    <?php foreach($active as $p): $hasStock=(float)$p['stock']>0; ?>
      <div class="quick-variety-card<?=$hasStock?'':' is-out-of-stock'?>" data-product-id="<?=$p['id']?>" data-price="<?=e($p['price'])?>" data-stock="<?=e($p['stock'])?>" data-name="<?=e($p['name'])?>">
        <div class="quick-variety-head">
          <span class="product-mark"><img class="variety-image" src="assets/<?=e(strtolower($p['variety']))?>-160.webp" srcset="assets/<?=e(strtolower($p['variety']))?>-160.webp 160w, assets/<?=e(strtolower($p['variety']))?>-800.webp 800w" sizes="76px" width="1254" height="1254" alt="Café <?=e($p['variety'])?>" loading="lazy" decoding="async" data-full="assets/<?=e(strtolower($p['variety']))?>-800.webp"></span>
          <div>
            <strong><?=e($p['name'])?></strong>
            <small>Stock: <?=e($p['stock'])?> kg · <?=money($p['price'])?>/kg</small>
          </div>
        </div>
        <?php if($hasStock): ?>
        <div class="quick-size-buttons">
          <button type="button" class="btn-quick-add" data-id="<?=$p['id']?>" data-qty="0.250" data-price="<?= $p['price'] ?>" title="Añadir ¼ kg de <?=e($p['name'])?>">
            + 250 g <span><?= money($p['price'] * 0.25) ?></span>
          </button>
          <button type="button" class="btn-quick-add" data-id="<?=$p['id']?>" data-qty="0.500" data-price="<?= $p['price'] ?>" title="Añadir ½ kg de <?=e($p['name'])?>">
            + 500 g <span><?= money($p['price'] * 0.5) ?></span>
          </button>
          <button type="button" class="btn-quick-add" data-id="<?=$p['id']?>" data-qty="1.000" data-price="<?= $p['price'] ?>" title="Añadir 1 kg de <?=e($p['name'])?>">
            + 1 kg <span><?= money($p['price']) ?></span>
          </button>
        </div>
        <?php else: ?>
        <p class="quick-out">Sin stock disponible</p>
        <?php endif ?>
      </div>
    <?php endforeach ?>
  </div>
  <?php if(!$active): ?><p class="empty">No hay productos activos. <a class="text-link" href="<?=e(url('products'))?>#product-form">Crea el primero</a> para empezar a vender.</p><?php endif ?>
</section>

<form method="post" action="<?=e(url('sale.save'))?>" id="sale-form">
  <?=csrf()?>
  <input type="hidden" name="request_key" value="<?=e($old['request_key'] ?? bin2hex(random_bytes(32)))?>">

  <div class="sale-grid">
    <div class="sale-main-col">

      <!-- PASO 1: Cliente y método de pago -->
      <section class="card form-card">
        <div class="card-heading">
          <div>
            <h2><span class="step">1</span> Cliente, entrega y pago</h2>
            <p>Selecciona el cliente registrado y la modalidad de entrega</p>
          </div>
          <a class="text-link" href="<?=e(url('clients'))?>">+ Registrar cliente nuevo</a>
        </div>

        <div class="form-grid">
          <label>
            Cliente
            <select name="client_id" id="client-select" required>
              <option value="">Seleccionar cliente</option>
              <?php foreach($clients as $c): ?>
                <option value="<?=$c['id']?>"
                  data-name="<?=e($c['name'])?>"
                  data-document="<?=e($c['document'] ?? '')?>"
                  data-address="<?=e($c['address'] ?? '')?>"
                  data-phone="<?=e($c['phone'] ?? '')?>"
                  <?=($old['client_id'] ?? '') == $c['id'] ? 'selected' : ''?>>
                  <?=e($c['name'])?> <?=$c['document'] ? '· DNI/RUC: '.e($c['document']) : ''?>
                </option>
              <?php endforeach ?>
            </select>
          </label>

          <label>
            Método de pago
            <select name="payment" id="payment-select" required>
              <?php foreach(['Efectivo', 'Yape', 'Transferencia'] as $pay): ?>
                <option value="<?=e($pay)?>" <?=($old['payment'] ?? '') === $pay ? 'selected' : ''?>>
                  <?=e($pay)?>
                </option>
              <?php endforeach ?>
            </select>
          </label>

          <label>
            Modalidad de entrega
            <select name="delivery" id="delivery-select" aria-controls="shipping-box">
              <option value="local" <?=$oldDelivery === 'local' ? 'selected' : ''?>>Entrega en local / Mostrador</option>
              <option value="shipping" <?=$oldDelivery === 'shipping' ? 'selected' : ''?>>Envío a domicilio</option>
            </select>
          </label>
        </div>

        <!-- SECCIÓN DE ENVÍO (condicional) -->
        <div id="shipping-box" class="shipping-fields-box <?=$oldDelivery === 'shipping' ? 'active' : ''?>" <?=$oldDelivery === 'shipping' ? '' : 'hidden'?>>
          <div class="shipping-box-header">
            <div>
              <h3>Datos de despacho a domicilio</h3>
              <p id="shipping-help">Requeridos para envíos: nombre completo, DNI de 8 dígitos y dirección exacta.</p>
            </div>
            <button type="button" class="button secondary small-btn" id="btn-copy-client" title="Autocompletar con los datos del cliente seleccionado">
              <?=icon('copy')?> Copiar datos del cliente
            </button>
          </div>

          <div class="form-grid">
            <label>
              Nombre completo del destinatario
              <input name="recipient" id="ship-recipient" maxlength="100" placeholder="Ej. Juan Pérez Ramos" aria-describedby="shipping-help" value="<?=e($old['recipient'] ?? '')?>">
            </label>
            <label>
              DNI del destinatario (8 dígitos)
              <input name="recipient_dni" id="ship-dni" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" placeholder="12345678" aria-describedby="shipping-help" value="<?=e($old['recipient_dni'] ?? '')?>">
            </label>
            <label class="wide">
              Dirección de envío completa
              <input name="shipping_address" id="ship-address" maxlength="120" placeholder="Ej. Jr. Comercio 450, Luya, Amazonas" aria-describedby="shipping-help" value="<?=e($old['shipping_address'] ?? '')?>">
            </label>
          </div>
        </div>
      </section>

      <!-- PASO 2: Detalle de productos -->
      <section class="card">
        <div class="card-heading">
          <div>
            <h2><span class="step">2</span> Detalle de productos</h2>
            <p>Elige el café, selecciona la presentación rápida (250g, 500g, 1kg) o ingresa peso libre.</p>
          </div>
        </div>

        <div class="table-wrap">
          <table class="sale-table">
            <thead>
              <tr>
                <th class="col-product">Producto</th>
                <th class="col-presentation">Presentación rápida</th>
                <th class="col-weight">Kilogramos</th>
                <th class="col-price">Precio / kg</th>
                <th class="numeric col-subtotal">Subtotal</th>
                <th class="col-actions"></th>
              </tr>
            </thead>
            <tbody id="sale-lines"></tbody>
          </table>
        </div>

        <div class="card-padding sale-lines-footer">
          <button class="button secondary" id="add-line" type="button"><?=icon('plus')?> Agregar otra línea de café</button>
          <p id="sale-warning" class="inline-error" role="status"></p>
        </div>
      </section>

      <!-- PASO 3: Observaciones -->
      <section class="card form-card">
        <label>
          Observaciones adicionales (opcional)
          <textarea name="notes" maxlength="240" rows="2" placeholder="Número de comprobante bancario, referencia de pago o notas de entrega"><?=e($old['notes'] ?? '')?></textarea>
        </label>
      </section>

    </div>

    <!-- RESUMEN DE VENTA (Sticky sidebar) -->
    <aside class="card sale-summary">
      <span class="eyebrow">RESUMEN DE VENTA</span>
      <h2>Confirmar operación</h2>

      <div class="summary-line">
        <span>Modalidad</span>
        <strong id="summary-delivery" class="summary-badge local">En local</strong>
      </div>

      <div class="summary-line">
        <span>Líneas agregadas</span>
        <strong id="line-count">0</strong>
      </div>

      <div class="summary-line">
        <span>Peso total de café</span>
        <strong id="weight-total">0.000 kg</strong>
      </div>

      <div class="grand-total">
        <span>Total a cobrar</span>
        <strong id="sale-total">S/ 0.00</strong>
      </div>

      <p class="summary-note">
        Al confirmar, se descontará automáticamente el stock de cada café y se generará el comprobante interno imprimible.
      </p>

      <button class="button primary full" id="confirm-sale" type="submit" <?=(!$active || !$clients) ? 'disabled' : ''?>>
        <?=icon('check',18)?> Confirmar venta
      </button>

      <small>Comprobante de uso interno con trazabilidad.</small>
    </aside>

  </div>
</form>

<template id="product-options">
  <?php foreach($active as $p): $outOfStock=(float)$p['stock']<=0; ?>
    <option value="<?=$p['id']?>" data-price="<?=e($p['price'])?>" data-stock="<?=e($p['stock'])?>" data-name="<?=e($p['name'])?>"<?=$outOfStock?' disabled':''?>>
      <?=e($p['name'])?> · Stock: <?=e($p['stock'])?> kg<?=$outOfStock?' · Sin stock':''?>
    </option>
  <?php endforeach ?>
</template>

<div id="previous-lines" hidden data-lines="<?=e(json_encode($previous, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT))?>"></div>
