<div class="page-heading"><div><span class="eyebrow">ADMINISTRACIÓN</span><h1>Usuarios y permisos</h1><p>Cuentas individuales para el personal del negocio.</p></div></div>
<?php
$currentUserId = (int)($user['id'] ?? 0);
$activeAdmins = 0;
foreach (($users ?? []) as $rowUser) {
    if (($rowUser['role'] ?? '') === 'admin' && !empty($rowUser['active'])) $activeAdmins++;
}
$hasEditOld = !empty($old['id']);
$editValues = $hasEditOld ? $old : ($edit ?? []);
$editActiveChecked = $hasEditOld ? !empty($old['active']) : (!empty($edit['active']));
?>
<section class="card"><div class="card-heading"><h2>Usuarios registrados <span class="count"><?=count($users ?? [])?></span></h2></div><div class="table-wrap"><table><thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>
<?php foreach(($users ?? []) as $u): $isSelf = (int)$u['id'] === $currentUserId; $isLastAdmin = (($u['role'] ?? '') === 'admin' && !empty($u['active']) && $activeAdmins <= 1); ?>
<tr>
  <td><?=e($u['name'])?><?= $isSelf ? ' <span class="muted">(tú)</span>' : '' ?></td>
  <td><?=e($u['email'])?></td>
  <td><?=e($u['role']==='admin'?'Administrador':'Operador')?></td>
  <td><span class="pill <?=!empty($u['active'])?'good':'neutral'?>"><?=e(!empty($u['active'])?'Activo':'Inactivo')?></span></td>
  <td>
    <a class="text-link" href="<?=e(url('users',['edit'=>$u['id']]))?>#user-edit-form"><?=icon('edit',14)?> Editar</a>
    <?php if($isSelf): ?>
      <span class="muted">No puedes desactivar tu cuenta</span>
    <?php elseif($isLastAdmin && !empty($u['active'])): ?>
      <span class="muted" title="Debe quedar al menos un administrador activo">Último administrador activo</span>
    <?php else: ?>
      <form method="post" action="<?=e(url('user.toggle'))?>" class="inline-form"><?=csrf()?><input type="hidden" name="id" value="<?=$u['id']?>"><button type="submit" class="button secondary small-btn" aria-label="<?=!empty($u['active'])?'Desactivar':'Activar'?> a <?=e($u['name'])?>"><?=!empty($u['active'])?'Desactivar':'Activar'?></button></form>
    <?php endif ?>
  </td>
</tr>
<?php endforeach ?>
<?php if(empty($users)): ?><tr><td colspan="5" class="empty">No hay usuarios registrados.</td></tr><?php endif ?>
</tbody></table></div></section>

<?php if(!empty($edit) || $hasEditOld): ?>
<section class="card form-card" id="user-edit-form"><div class="card-heading"><div><h2>Editar usuario</h2><p>Actualiza nombre, correo, rol y estado. Tu propia cuenta siempre permanece activa.</p></div></div>
<form method="post" action="<?=e(url('user.update'))?>" class="form-grid"><?=csrf()?><input type="hidden" name="id" value="<?=e($editValues['id'] ?? ($edit['id'] ?? ''))?>">
<label>Nombre<input name="name" maxlength="100" required value="<?=e($editValues['name'] ?? '')?>"></label>
<label>Correo<input type="email" name="email" maxlength="120" required value="<?=e($editValues['email'] ?? '')?>"></label>
<label>Rol<select name="role"><option value="operator" <?=($editValues['role'] ?? '')==='operator'?'selected':''?>>Operador</option><option value="admin" <?=($editValues['role'] ?? '')==='admin'?'selected':''?>>Administrador</option></select></label>
<label class="checkbox"><input type="checkbox" name="active" value="1" <?=$editActiveChecked?'checked':''?> <?=((int)($editValues['id'] ?? 0) === $currentUserId) ? 'checked disabled' : ''?>>Usuario activo</label>
<?php if((int)($editValues['id'] ?? 0) === $currentUserId): ?><input type="hidden" name="active" value="1"><p class="muted">No puedes desactivar tu propia cuenta.</p><?php endif ?>
<div class="form-actions"><button class="button primary"><?=icon('check')?> Guardar cambios</button><a class="button secondary" href="<?=e(url('users'))?>">Cancelar</a></div></form>

<div class="card-heading mt-24"><div><h2>Restablecer contraseña</h2><p>Genera una contraseña temporal de 12 a 72 caracteres para este usuario.</p></div></div>
<form method="post" action="<?=e(url('user.password'))?>" class="form-grid"><?=csrf()?><input type="hidden" name="id" value="<?=e($editValues['id'] ?? ($edit['id'] ?? ''))?>">
<label>Nueva contraseña (12 a 72 caracteres)<input type="password" name="password" minlength="12" maxlength="72" required autocomplete="new-password"></label>
<div class="form-actions"><button class="button secondary"><?=icon('key')?> Restablecer contraseña</button></div></form>
</section>
<?php endif ?>

<section class="card form-card" id="user-form"><div class="card-heading"><h2>Crear usuario</h2></div><form method="post" action="<?=e(url('user.save'))?>" class="form-grid"><?=csrf()?><label>Nombre<input name="name" maxlength="100" required value="<?=($hasEditOld?'':e($old['name']??''))?>"></label><label>Correo<input type="email" name="email" maxlength="120" required value="<?=($hasEditOld?'':e($old['email']??''))?>"></label><label>Rol<select name="role"><option value="operator" <?=((!$hasEditOld && ($old['role']??'')==='operator')?'selected':'')?>>Operador</option><option value="admin" <?=((!$hasEditOld && ($old['role']??'')==='admin')?'selected':'')?>>Administrador</option></select></label><label>Contraseña (12 a 72 caracteres)<input type="password" name="password" minlength="12" maxlength="72" required autocomplete="new-password"></label><div class="form-actions"><button class="button primary"><?=icon('plus')?> Crear usuario</button></div></form><p class="muted">El administrador gestiona productos, entradas, salidas, reportes y usuarios. El operador consulta inventario, registra ventas y gestiona clientes. Ambos pueden cambiar su contraseña.</p></section>
