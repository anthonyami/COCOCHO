<div class="login-shell">
  <section class="login-story">
    <div class="brand">
      COCOCHÓ
      <span>CAFÉ DE ESPECIALIDAD · AMAZONAS</span>
    </div>
    <div>
      <span class="login-kicker">Buenos días, bienvenida</span>
      <h1>Tu café, en orden.<br>Tu día, más ligero.</h1>
    </div>
    <small>
      Luya, Amazonas, Perú
      <span>Tu negocio, al día</span>
    </small>
  </section>

  <main class="login-panel">
    <div class="login-card">
      <span class="eyebrow">COCOCHÓ · CAFÉ DE ESPECIALIDAD</span>
      <h2>Qué gusto verte</h2>
      <p class="muted">Ingresa con tu correo y contraseña para ver tu negocio.</p>

      <?php if($error): ?>
        <div role="alert" id="login-error" class="notice error"><?=e($error)?></div>
      <?php endif ?>

      <form method="post" action="<?=e(url('login'))?>" class="form-stack">
        <?=csrf()?>
        <label>
          Correo electrónico
          <input type="email" name="email" required maxlength="120" autocomplete="username" placeholder="tu@cococho.pe" value="<?=e($email ?? '')?>" aria-invalid="<?=$error ? 'true' : 'false'?>"<?=$error ? ' aria-describedby="login-error"' : ''?>>
        </label>
        <label>
          Contraseña
          <input type="password" name="password" required maxlength="255" autocomplete="current-password" placeholder="Ingresa tu contraseña" aria-invalid="<?=$error ? 'true' : 'false'?>"<?=$error ? ' aria-describedby="login-error"' : ''?>>
        </label>
        <button class="button primary full" type="submit"><?=icon('login')?> Iniciar sesión</button>
      </form>

      <p class="login-foot">Acceso exclusivo para personal autorizado.</p>
    </div>
  </main>
</div>

