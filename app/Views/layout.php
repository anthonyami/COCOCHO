<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>COCOCHÓ · Gestión de inventarios y ventas</title>
  <script src="assets/appearance.js?v=<?=filemtime(dirname(__DIR__,2).'/public/assets/appearance.js')?>"></script>
  <link rel="stylesheet" href="assets/app.css?v=<?=filemtime(dirname(__DIR__,2).'/public/assets/app.css')?>">
  <script src="assets/app.js?v=<?=filemtime(dirname(__DIR__,2).'/public/assets/app.js')?>" defer></script>
  <link rel="stylesheet" href="assets/internal.css?v=<?=filemtime(dirname(__DIR__,2).'/public/assets/internal.css')?>">
  <link rel="stylesheet" href="assets/experience.css?v=<?=filemtime(dirname(__DIR__,2).'/public/assets/experience.css')?>">
  <script src="assets/experience.js?v=<?=filemtime(dirname(__DIR__,2).'/public/assets/experience.js')?>" defer></script>
</head>
<body class="page-<?=e($view)?>"><a class="skip-content" href="#main-content">Ir al contenido</a>
<?php if (!$user): require __DIR__.'/login.php'; else:
  $titles = [
    'dashboard' => 'Resumen del negocio',
    'products' => 'Productos',
    'movements' => 'Movimientos de inventario',
    'sales' => 'Ventas',
    'sale-new' => 'Registrar venta',
    'clients' => 'Clientes',
    'reports' => 'Reportes',
    'receipt' => 'Comprobante interno',
    'users' => 'Usuarios',
    'account' => 'Mi cuenta',
    'error' => 'Solicitud no disponible'
  ];
  $nav = [
    'dashboard' => ['01', 'Resumen'],
    'products' => ['02', 'Productos'],
    'movements' => ['03', 'Movimientos'],
    'sales' => ['04', 'Ventas'],
    'clients' => ['05', 'Clientes']
  ];
  if (Core\Security::admin()) {
    $nav += [
      'reports' => ['06', 'Reportes'],
      'users' => ['07', 'Usuarios']
    ];
  }
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-header">
    <a class="brand" href="<?=e(url('dashboard'))?>">
      <span class="brand-short"><img src="assets/logo-cococho-96.webp" width="96" height="96" alt="Café Cocochó" decoding="async"></span>
      <span class="brand-full"><img class="company-logo" src="assets/logo-cococho-300.webp" srcset="assets/logo-cococho-96.webp 96w, assets/logo-cococho-300.webp 300w" sizes="150px" width="300" height="300" alt="Café Cocochó" decoding="async"></span>
    </a>
    <button class="collapse-sidebar" type="button" aria-label="Contraer menú lateral" aria-expanded="true" title="Contraer menú lateral">
      <svg class="panel-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <rect width="18" height="18" x="3" y="3" rx="3" ry="3"/>
        <line x1="9" x2="9" y1="3" y2="21"/>
      </svg>
    </button>
    <button class="sidebar-close" type="button" aria-label="Cerrar navegación"><?=icon('close',18)?></button>
  </div>

  <div class="workspace-label">ESPACIO DE TRABAJO</div>

  <nav aria-label="Navegación principal">
    <?php foreach($nav as $key => [$number, $label]): ?>
      <a class="nav-link <?=($page === $key || ($key === 'sales' && in_array($page, ['sale-new', 'receipt']))) ? 'selected' : ''?>" href="<?=e(url($key))?>" data-label="<?=e($label)?>" aria-label="<?=e($label)?>">
        <span class="nav-icon" aria-hidden="true"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="<?=e(match($key){'dashboard'=>'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z','products'=>'m3 7 9-4 9 4v10l-9 4-9-4z M3 7l9 4 9-4 M12 11v10','movements'=>'M4 7h16 m-4-4 4 4-4 4 M20 17H4 m4-4-4 4 4 4','sales'=>'M5 3h14v18l-3-2-4 2-4-2-3 2z M8 8h8 M8 12h8','clients'=>'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M9 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8 M18 8h4 M20 6v4','reports'=>'M4 3v18h17 M8 16v-5 M13 16V7 M18 16V4',default=>'M12 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8 M4 21v-2a6 6 0 0 1 6-5h4a6 6 0 0 1 6 5v2'})?>"/></svg></span>
        <span class="nav-text"><?=$label?></span>
      </a>
    <?php endforeach ?>
  </nav>

  <div class="sidebar-bottom">
    <div class="origin">
      CAFÉ DE ESPECIALIDAD
      <span>Luya, Amazonas · Perú</span>
    </div>
    <a class="profile" href="<?=e(url('account'))?>" title="Mi cuenta: <?=e($user['name'])?>">
      <span class="avatar"><?=e(strtoupper(substr($user['name'], 0, 1)))?></span>
      <span class="profile-info">
        <strong><?=e($user['name'])?></strong>
        <small><?=Core\Security::admin() ? 'Administrador' : 'Operador'?></small>
      </span>
    </a>
    <form method="post" action="<?=e(url('logout'))?>" class="logout-form">
      <?=csrf()?>
      <button class="logout" type="submit"><?=icon('logout')?> Cerrar sesión</button>
    </form>
  </div>
</aside>

<div class="nav-backdrop" tabindex="-1" aria-hidden="true"></div>

<div class="shell">
  <header class="topbar">
    <div class="topbar-left">
      <button class="menu-toggle" type="button" aria-label="Abrir navegación" aria-controls="sidebar" aria-expanded="false">
        <svg class="panel-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <rect width="18" height="18" x="3" y="3" rx="3" ry="3"/>
          <line x1="9" x2="9" y1="3" y2="21"/>
        </svg>
        <span class="menu-toggle-text">Menú</span>
      </button>
      <div class="breadcrumbs">
        <span>Administración</span>
        <span class="slash">/</span>
        <strong><?=e($titles[$page] ?? 'COCOCHÓ')?></strong>
      </div>
    </div>
    <div class="topbar-utilities"><details class="appearance-menu"><summary aria-label="Cambiar apariencia" title="Apariencia"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2 M12 20v2 M2 12h2 M20 12h2 M5 5l2 2 M17 17l2 2 M5 19l2-2 M17 7l2-2"/></svg><span>Apariencia</span></summary><div class="appearance-popover"><?php require __DIR__.'/appearance.php'; ?></div></details><div class="top-date">
      <span><?=date('d/m/Y')?></span>
      <span class="dot"></span>
      <span class="op-status">En operación</span>
    </div>
    </div>
  </header>

  <main class="content" id="main-content">

    <?php foreach(['error', 'success'] as $type): if(isset($_SESSION[$type])): ?>
      <div role="alert" id="flash-<?=$type?>" tabindex="-1" class="notice <?=$type?>"><?=e($_SESSION[$type])?></div>
    <?php unset($_SESSION[$type]); endif; endforeach ?>

    <?php $old = $_SESSION['old'] ?? []; unset($_SESSION['old']); require __DIR__.'/'.$view.'.php'; ?>

    <?php if(Core\Security::admin()) require __DIR__.'/assistant.php'; ?>
    <footer class="footer">
      <strong>COCOCHÓ</strong>
      <span>Inventarios y ventas · Los comprobantes son de uso interno.</span>
    </footer>
  </main>
</div>
<?php endif ?>
</body>
</html>
