<?php
$helpStock=implode("\n",array_map(fn($p)=>$p['name'].': '.$p['stock'].' kg'.($p['stock']<=$p['min_stock']?' · Reponer existencias':''),array_filter($helpProducts,fn($p)=>$p['active'])));
$helpPrices=implode(', ',array_map(fn($p)=>$p['name'].' a '.money($p['price']).' por kg',array_filter($helpProducts,fn($p)=>$p['active'])));
$answers=[
 'usuarios'=>'Para ver y registrar usuarios, abre Usuarios en el menú lateral. Solo el administrador tiene acceso. Allí puedes crear una cuenta con nombre, correo, contraseña y rol.',
 'clientes'=>'Abre Clientes en el menú lateral. Puedes registrar o editar datos y pulsar Historial para consultar las compras de cada cliente.',
 'contrasena'=>'Abre Mi cuenta pulsando tu nombre en el menú lateral. Introduce tu contraseña actual y una nueva de 12 a 72 caracteres.',
 'vender'=>'Abre Ventas y pulsa Registrar venta. Selecciona cliente, producto, presentación y medio de pago. Revisa el total y confirma. El stock se descuenta al confirmar.',
 'comprobante'=>'En Ventas, abre el comprobante de la operación y pulsa Imprimir comprobante. Puedes imprimirlo o guardarlo como PDF desde el navegador.',

 'stock'=>"Existencias al cargar esta página:\n".$helpStock,
 'ventas'=>'Hoy se registraron '.count($helpSales).' ventas por '.money(array_sum(array_column($helpSales,'total'))).'. Consulta Ventas para ver sus comprobantes.',
 'precios'=>'Las presentaciones comerciales son: 250 g S/15, 500 g S/30 y 1 kg S/60 para Geisha, Marsellesa y Sarchi. Revisa el catálogo por si se han actualizado los precios.',
 'envios'=>'En Registrar venta, selecciona Envío a domicilio. Completa nombre del destinatario, DNI de 8 dígitos y dirección. Puedes copiar los datos del cliente y revisar el despacho en el comprobante.',
 'inventario'=>'Para ingresar café, abre Movimientos, selecciona Entrada y registra los kilogramos con un motivo. Las ventas descuentan stock automáticamente. Para mermas utiliza Salida con el motivo correspondiente.',
 'reportes'=>'Abre Reportes, selecciona las fechas y aplica los filtros. Cada sección permite exportar CSV.',
];
?>
<button type="button" class="assistant-launch" id="assistant-launch" aria-expanded="false" aria-controls="assistant-panel" aria-label="Abrir asistente Cafecito COCOCHÓ"><span class="cafecito-greeting" aria-hidden="true">¿Te ayudo?</span><span class="cafecito-steam" aria-hidden="true"><i></i><i></i><i></i></span><img class="cafecito-mascot" src="assets/cafecito-mascota-224.webp" srcset="assets/cafecito-mascota-224.webp 224w, assets/cafecito-mascota-448.webp 448w" sizes="112px" width="1312" height="1199" alt="" decoding="async"><span class="cafecito-name">Tu cafecito</span></button>
<aside class="assistant-panel" id="assistant-panel" aria-label="Asistente del administrador" hidden data-csrf="<?=e(Core\Security::token())?>" data-answers="<?=e(json_encode($answers,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT))?>">
 <div class="assistant-header"><div class="cafecito-panel-title"><img src="assets/cafecito-mascota-224.webp" width="1312" height="1199" alt="" decoding="async"><div><h2>Tu cafecito</h2><span>Asistente de COCOCHÓ</span></div></div><button type="button" id="assistant-close" aria-label="Cerrar asistente"><?=icon('close',16)?></button></div>
 <p>¡Hola! Soy tu cafecito. Pregúntame sobre tus ventas, inventario o cómo usar COCOCHÓ.</p>
 <label>¿Qué necesitas consultar?<input id="assistant-query" type="search" placeholder="Ej. stock, ventas o envíos" maxlength="1500"></label><button type="button" id="assistant-send" class="button primary"><?=icon('send')?> Preguntar</button>
 <div class="assistant-topics"><?php foreach(['stock'=>'Stock actual','ventas'=>'Ventas de hoy','precios'=>'Presentaciones','envios'=>'Envíos','inventario'=>'Registrar entradas','reportes'=>'Reportes'] as $key=>$label): ?><button type="button" data-help-topic="<?=e($key)?>"><?=e($label)?></button><?php endforeach ?></div>
 <div class="assistant-answer" id="assistant-answer" role="status">Selecciona un tema para empezar.</div>
</aside>
