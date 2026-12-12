<?php
$isShipping = str_starts_with($sale['notes'] ?? '', 'ENVÍO | ');
$recipientName = '';
$recipientDni = '';
$shippingAddr = '';
$cleanNotes = $sale['notes'] ?? '';

if ($isShipping) {
    $parts = explode(' | ', $sale['notes']);
    $recipientName = $parts[1] ?? '';
    $recipientDni = isset($parts[2]) ? preg_replace('/^DNI\s*/i', '', $parts[2]) : '';
    $shippingAddr = $parts[3] ?? '';
    $cleanNotes = implode(' | ', array_slice($parts, 4));
}
?>
<div class="page-heading no-print">
  <div>
    <span class="eyebrow">VENTA CONFIRMADA</span>
    <h1>Comprobante interno</h1>
    <p>Consulta el detalle de la operación o imprime una copia para tu cliente.</p>
  </div>
  <div class="row-links">
    <a class="button secondary" href="<?=e(url('sale-new'))?>"><?=icon('plus')?> Nueva venta</a>
    <button class="button primary" type="button" data-print><?=icon('printer')?> Imprimir comprobante</button>
  </div>
</div>

<section class="receipt card">
  <div class="receipt-head">
    <div class="receipt-brand"><img class="receipt-logo" src="assets/logo-cococho-300.webp" srcset="assets/logo-cococho-96.webp 96w, assets/logo-cococho-300.webp 300w" sizes="110px" width="300" height="300" alt="Café Cocochó"><div><span class="receipt-origin">DESDE NUESTRO ORIGEN</span><h2>COCOCHÓ</h2><p>Café tostado de especialidad<br>Luya · Amazonas · Perú</p></div></div>
    <div class="receipt-meta align-right">
      <span class="eyebrow">COMPROBANTE INTERNO</span>
      <h2 class="voucher-id">V-<?=str_pad((string)$sale['id'], 6, '0', STR_PAD_LEFT)?></h2>
      <p><?=e(date('d/m/Y H:i', strtotime($sale['created_at'])))?></p>
    </div>
  </div>

  <div class="receipt-info-grid">
    <div class="info-block">
      <span>CLIENTE</span>
      <strong><?=e($sale['client'])?></strong>
      <p>
        <?=e($sale['document'] ? 'Documento: '.$sale['document'] : 'Sin documento registrado')?>
        <?php if($sale['address']): ?><br><?=e($sale['address'])?><?php endif ?>
      </p>
    </div>
    <div class="info-block">
      <span>MÉTODO DE PAGO</span>
      <strong class="payment-badge-lg"><span class="payment-identity"><span><?=e($sale['payment'])?></span><?php if($sale['payment']==='Yape'): ?><img class="yape-logo" src="assets/yape-64.webp" width="64" height="64" alt="Logo de Yape" decoding="async"><?php elseif(in_array($sale['payment'],['Transferencia','Tarjeta'],true)): ?><img class="bank-payment-icon" src="assets/transferencia-96.webp" width="96" height="96" alt="Tarjetas bancarias" decoding="async"><?php endif ?></span></strong>
      <p>Atendido por: <?=e($sale['seller'])?></p>
    </div>
  </div>

  <?php if($isShipping): ?>
    <div class="receipt-shipping-block">
      <div class="shipping-block-title">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M3 4h11v13H3z M14 9h4l3 4v4h-7"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/></svg>
        <strong>INFORMACIÓN DE ENVÍO A DOMICILIO</strong>
      </div>
      <div class="shipping-block-grid">
        <div>
          <span>DESTINATARIO</span>
          <strong><?=e($recipientName)?></strong>
        </div>
        <div>
          <span>DNI DEL DESTINATARIO</span>
          <strong><?=e($recipientDni)?></strong>
        </div>
        <div class="wide">
          <span>DIRECCIÓN DE ENTREGA</span>
          <strong><?=e($shippingAddr)?></strong>
        </div>
      </div>
    </div>
  <?php endif ?>

  <div class="receipt-detail-heading"><h3>Detalle de la compra</h3><span><?=count($items)?> <?=count($items)===1?'producto':'productos'?></span></div><div class="table-wrap receipt-table-wrap">
    <table>
      <thead>
        <tr>
          <th>Producto</th>
          <th class="numeric">Cantidad (kg)</th>
          <th class="numeric">Precio / kg</th>
          <th class="numeric">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($items as $i): ?>
          <tr>
            <td class="strong"><?=e($i['product_name'])?></td>
            <td class="numeric"><?=e($i['quantity'])?> kg</td>
            <td class="numeric"><?=money($i['price'])?></td>
            <td class="numeric strong"><?=money($i['subtotal'])?></td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </div>

  <div class="receipt-total">
    <div><span class="total-label">TOTAL COBRADO</span><small class="receipt-currency">Importe en soles · PEN</small></div>
    <strong class="total-amount"><?=money($sale['total'])?></strong>
  </div>

  <?php if($cleanNotes): ?>
    <div class="receipt-notes">
      <strong>Observaciones:</strong>
      <span><?=e($cleanNotes)?></span>
    </div>
  <?php endif ?>

  <div class="receipt-foot">
    <strong>Gracias por elegir café de nuestro origen.</strong>
    <p>Documento de control interno para la gestión comercial y de inventarios. No es un comprobante tributario.</p>
  </div>
</section>
