<?php
$dayTotal = array_sum(array_column($todaySales, 'total'));
$monthTotal = array_sum(array_column($monthSales, 'total'));
$stock = array_sum(array_column($products, 'stock'));
$activeProducts = array_values(array_filter($products, fn($p) => $p['active']));
$activeCount = count($activeProducts);
$clientTotal = (int)($clientCount ?? 0);
$saleTotal = (int)($salesCount ?? 0);
$setupDone = ($activeCount > 0 ? 1 : 0) + ($clientTotal > 0 ? 1 : 0) + ($saleTotal > 0 ? 1 : 0);
$showSetup = $saleTotal === 0 || isset($_GET['guia']);
$low = array_filter($products, fn($p) => $p['active'] && $p['stock'] <= $p['min_stock']);
$activePrices = array_values(array_unique(array_map(fn($p) => (float)$p['price'], array_filter($products, fn($p) => $p['active']))));
$priceLabel = count($activePrices) === 1 ? money($activePrices[0]).' / kg' : 'precio según variedad';
?>
<section class="cococho-cinema" id="cococho-cinema" aria-label="Bienvenida a Café Cocochó">
 <img src="assets/cafe-960.webp" srcset="assets/cafe-480.webp 480w, assets/cafe-960.webp 960w, assets/cafe-1145.webp 1145w" sizes="100vw" width="1145" height="1374" alt="Café Cocochó, café de especialidad" class="cinema-photo" fetchpriority="high" decoding="async">
 <div class="cinema-shade"></div><div class="cinema-copy"><span>LUYA · AMAZONAS · PERÚ</span><h1>Del grano<br><em>a tu taza.</em></h1><p>Café de nuestro origen. Hecho para acompañar tus días.</p><button type="button" class="button primary cinema-enter">Entrar al negocio</button></div>
 <button class="cinema-skip" type="button">Saltar introducción</button><div class="cinema-progress"><i></i></div>
</section>
<section class="welcome-coffee">
 <div class="welcome-copy"><span class="welcome-origin">COCOCHÓ <span>LUYA, AMAZONAS</span></span><p class="welcome-greeting">Bienvenido, <?=e(explode(' ',trim($user['name']))[0])?>.</p><h1 class="welcome-typewriter" aria-label="Un buen café. Un gran día por delante."><span class="type-line" aria-hidden="true">Un buen café.</span><br><span class="type-line" aria-hidden="true">Un gran día por delante.</span></h1><p class="welcome-message">Detrás de cada bolsa hay esfuerzo, origen y una historia que merece llegar más lejos. Hoy seguimos construyendo la nuestra.</p><div class="welcome-actions"><a class="button primary" href="<?=e(url('sale-new'))?>">Empezar una venta</a><a class="welcome-inventory" href="<?=e(url('products'))?>">Consultar inventario</a></div><div class="welcome-signature"><span></span>Hecho con dedicación. Compartido con orgullo.</div></div>
 <div class="welcome-photo"><img src="assets/cafe-960.webp" srcset="assets/cafe-480.webp 480w, assets/cafe-960.webp 960w, assets/cafe-1145.webp 1145w" sizes="(max-width: 1100px) 100vw, 45vw" width="1145" height="1374" alt="Café Cocochó, empaques y granos de nuestro origen" loading="lazy" decoding="async"><div class="welcome-photo-caption"><span>CAFÉ DE ESPECIALIDAD</span><strong>Nuestro origen.<br>Tu próximo logro.</strong><small>Geisha · Marsellesa · Sarchi</small></div></div>
</section>

<?php if($showSetup): ?>
<section class="setup-guide" aria-labelledby="setup-title">
  <div class="setup-intro">
    <span class="eyebrow">PRIMEROS PASOS</span>
    <h2 id="setup-title"><?=$setupDone === 3 ? 'Tu espacio está en marcha' : ($setupDone === 2 ? 'Todo listo para tu primera venta' : 'Prepara tu espacio de trabajo')?></h2>
    <p><?=$setupDone === 3 ? 'Estos son los pasos que ya completaste. Puedes volver a esta guía cuando quieras.' : ($setupDone === 2 ? 'Registra la primera operación y el panel empezará a mostrar tus números reales.' : 'Completa estos pasos para que el sistema refleje tu operación desde el primer día.')?></p>
  </div>
  <ol class="setup-steps">
    <li class="setup-step <?=$activeCount > 0 ? 'is-done' : ''?>">
      <span class="setup-marker" aria-hidden="true"><?=$activeCount > 0 ? icon('check', 15) : '1'?></span>
      <span class="setup-step-copy"><strong>Catálogo y stock</strong><small><?=$activeCount > 0 ? $activeCount.' producto'.($activeCount === 1 ? ' activo' : 's activos') : 'Crea tu primer producto'?></small></span>
      <a class="text-link" href="<?=e(url('products'))?>"><?=$activeCount > 0 ? 'Revisar' : 'Crear'?></a>
    </li>
    <li class="setup-step <?=$clientTotal > 0 ? 'is-done' : ''?>">
      <span class="setup-marker" aria-hidden="true"><?=$clientTotal > 0 ? icon('check', 15) : '2'?></span>
      <span class="setup-step-copy"><strong>Clientes</strong><small><?=$clientTotal > 0 ? $clientTotal.' cliente'.($clientTotal === 1 ? ' registrado' : 's registrados') : 'Registra a tu primer cliente'?></small></span>
      <a class="text-link" href="<?=e(url('clients'))?>"><?=$clientTotal > 0 ? 'Revisar' : 'Registrar'?></a>
    </li>
    <li class="setup-step <?=$saleTotal > 0 ? 'is-done' : ''?>">
      <span class="setup-marker" aria-hidden="true"><?=$saleTotal > 0 ? icon('check', 15) : '3'?></span>
      <span class="setup-step-copy"><strong>Primera venta</strong><small><?=$saleTotal > 0 ? $saleTotal.' venta'.($saleTotal === 1 ? ' registrada' : 's registradas') : 'Emite el comprobante y descuenta el stock'?></small></span>
      <a class="text-link" href="<?=e(url('sale-new'))?>">Vender</a>
    </li>
  </ol>
</section>
<?php endif ?>

<div class="page-heading">
  <div>
    <h2>Actividad del negocio</h2>
    <p>Disponibilidad actual de café tostado y movimientos del día.</p>
  </div>
  <?php if($showSetup): ?>
    <a class="subtle-link" href="<?=e(url('dashboard'))?>">Ocultar guía de primeros pasos</a>
  <?php else: ?>
    <a class="subtle-link" href="<?=e(url('dashboard', ['guia' => 1]))?>">Ver guía de primeros pasos</a>
  <?php endif ?>
</div>

<div class="stats">
  <article class="stat">
    <span class="stat-label">Ventas de hoy</span>
    <strong><span class="count-up" data-value="<?=e($dayTotal)?>" data-decimals="2" data-prefix="S/ "><?=money($dayTotal)?></span></strong>
    <small><?=count($todaySales)?> <?=count($todaySales) === 1 ? 'operación registrada' : 'operaciones registradas'?></small>
  </article>
  <article class="stat">
    <span class="stat-label">Ventas del mes</span>
    <strong><span class="count-up" data-value="<?=e($monthTotal)?>" data-decimals="2" data-prefix="S/ "><?=money($monthTotal)?></span></strong>
    <small><?=e(date('m/Y'))?> · Acumulado mensual</small>
  </article>
  <article class="stat">
    <span class="stat-label">Café en inventario</span>
    <strong><span class="count-up" data-value="<?=e($stock)?>" data-decimals="3"><?=number_format($stock, 3)?></span> <em>kg</em></strong>
    <small><?=count(array_filter($products, fn($p) => $p['active']))?> productos activos</small>
  </article>
  <article class="stat">
    <span class="stat-label">Alertas de inventario</span>
    <strong class="<?=$low ? 'stat-warning' : ''?>"><span class="count-up" data-value="<?=count($low)?>" data-decimals="0"><?=count($low)?></span> <em><?=count($low) === 1 ? 'producto' : 'productos'?></em></strong>
    <small><?=$low ? 'En el mínimo o por debajo' : 'Stock en niveles óptimos'?></small>
  </article>
</div>

<div class="dashboard-grid">
  <section class="card">
    <div class="card-heading">
      <div>
        <h2>Existencias por variedad</h2>
        <p>Café tostado listo para venta (<?=e($priceLabel)?>)</p>
      </div>
      <a href="<?=e(url('products'))?>" class="subtle-link">Ver catálogo completo</a>
    </div>
    <div class="stock-list">
      <?php foreach($products as $p): if(!$p['active']) continue; ?>
        <div class="stock-row">
          <div class="product-mark" title="Variedad <?=e($p['variety'])?>"><img class="variety-image" src="assets/<?=e(strtolower($p['variety']))?>-160.webp" srcset="assets/<?=e(strtolower($p['variety']))?>-160.webp 160w, assets/<?=e(strtolower($p['variety']))?>-800.webp 800w" sizes="76px" width="1254" height="1254" alt="Café <?=e($p['variety'])?>" loading="lazy" decoding="async" data-full="assets/<?=e(strtolower($p['variety']))?>-800.webp"></div>
          <div class="stock-name">
            <strong><?=e($p['name'])?></strong>
            <small><?=e($p['sku'])?> · <?=money($p['price'])?> / kg</small>
          </div>
          <div class="stock-value">
            <strong><?=e($p['stock'])?> kg</strong>
            <span class="pill <?=$p['stock'] <= $p['min_stock'] ? 'warning' : 'good'?>">
              <?=$p['stock'] <= $p['min_stock'] ? 'Stock bajo' : 'Disponible'?>
            </span>
          </div>
        </div>
      <?php endforeach ?>
      <?php if(!$products): ?>
        <p class="empty">No hay productos registrados.</p>
      <?php endif ?>
    </div>
  </section>

  <section class="card">
    <div class="card-heading">
      <div>
        <h2>Los favoritos del mes</h2>
        <p>Variedades con mayor rotación en kilogramos</p>
      </div>
    </div>
    <div class="ranking">
      <?php foreach(array_slice($top, 0, 5) as $i => $p): ?>
        <div class="rank-item">
          <?php $rankVariety=str_contains(strtolower($p['name']),'geisha')?'geisha':(str_contains(strtolower($p['name']),'marsellesa')?'marsellesa':(str_contains(strtolower($p['name']),'sarchi')?'sarchi':null)); ?>
          <span class="rank-photo"><?php if($rankVariety): ?><img src="assets/<?=e($rankVariety)?>-160.webp" srcset="assets/<?=e($rankVariety)?>-160.webp 160w, assets/<?=e($rankVariety)?>-800.webp 800w" sizes="42px" width="1254" height="1254" alt="<?=e($rankVariety)?>" loading="lazy" decoding="async" data-full="assets/<?=e($rankVariety)?>-800.webp"><?php else: ?><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M4 5h13v9a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5z M17 6h2a3 3 0 0 1 0 6h-2 M3 22h17"/></svg><?php endif ?></span>
          <div class="rank-name">
            <strong><?=e($p['name'])?></strong>
          </div>
          <span class="rank-qty"><?=e($p['quantity'])?> kg</span>
        </div>
      <?php endforeach ?>
      <?php if(!$top): ?>
        <p class="empty">Aún no hay ventas registradas este mes.</p>
      <?php endif ?>
    </div>
    <?php if($low): ?>
      <div class="stock-alert">
        <strong><?=icon('warning', 15)?> Reposición requerida</strong>
        <p><?=e(implode(', ', array_column($low, 'name')))?></p>
        <a class="text-link" href="<?=e(url('movements'))?>">Registrar entrada de café</a>
      </div>
    <?php endif ?>
  </section>
</div>

<section class="card">
  <div class="card-heading">
    <div>
      <h2>Últimas ventas</h2>
      <p>Actividad comercial reciente</p>
    </div>
    <a class="subtle-link" href="<?=e(url('sales'))?>">Ver todas las ventas</a>
  </div>
  <?php $sales = array_slice($monthSales, 0, 6); require __DIR__.'/_sales-table.php'; ?>
</section>
