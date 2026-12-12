<div class="table-wrap">
  <table id="sales-table">
    <thead>
      <tr>
        <th>Comprobante</th>
        <th>Fecha y hora</th>
        <th>Cliente</th>
        <th>Método de pago</th>
        <th class="numeric">Total</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach($sales as $s): ?>
        <tr>
          <td><a class="text-link strong" href="<?=e(url('receipt',['id'=>$s['id']]))?>">V-<?=str_pad((string)$s['id'],6,'0',STR_PAD_LEFT)?></a></td>
          <td class="muted"><?=e(date('d/m/Y H:i',strtotime($s['created_at'])))?></td>
          <td><?=e($s['client'])?></td>
          <td>
            <span class="pill-payment <?=strtolower($s['payment'])?>"><span class="payment-identity"><span><?=e($s['payment'])?></span><?php if($s['payment']==='Yape'): ?><img class="yape-logo" src="assets/yape-64.webp" width="64" height="64" alt="Logo de Yape" decoding="async"><?php elseif(in_array($s['payment'],['Transferencia','Tarjeta'],true)): ?><img class="bank-payment-icon" src="assets/transferencia-96.webp" width="96" height="96" alt="Tarjetas bancarias" decoding="async"><?php endif ?></span></span>
            <?php if(str_starts_with($s['notes'] ?? '', 'ENVÍO')): ?>
              <span class="pill-shipping" title="Envío a domicilio">Envío</span>
            <?php endif ?>
          </td>
          <td class="numeric strong"><?=money($s['total'])?></td>
          <td class="align-right"><a href="<?=e(url('receipt',['id'=>$s['id']]))?>" class="subtle-link">Ver comprobante</a></td>
        </tr>
      <?php endforeach ?>
      <?php if(!$sales): ?>
        <tr><td colspan="6" class="empty">No hay ventas registradas en este período.</td></tr>
      <?php endif ?>
    </tbody>
  </table>
</div>
