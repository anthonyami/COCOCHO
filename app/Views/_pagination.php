<?php if(($pages ?? 1) > 1): ?>
<nav class="pagination" aria-label="Paginación de resultados">
  <?php if(($p ?? 1) > 1): ?>
    <a class="button secondary small-btn" href="<?=e(page_url($page,(int)$p-1))?>" rel="prev"><?=icon('back')?> Anterior</a>
  <?php else: ?>
    <span class="button secondary small-btn is-disabled" aria-disabled="true"><?=icon('back')?> Anterior</span>
  <?php endif ?>
  <span class="pagination-info">Página <?=(int)($p ?? 1)?> de <?=(int)$pages?> · <?=(int)($total ?? 0)?> registros</span>
  <?php if(($p ?? 1) < $pages): ?>
    <a class="button secondary small-btn" href="<?=e(page_url($page,(int)$p+1))?>" rel="next">Siguiente <?=icon('arrow')?></a>
  <?php else: ?>
    <span class="button secondary small-btn is-disabled" aria-disabled="true">Siguiente <?=icon('arrow')?></span>
  <?php endif ?>
</nav>
<?php endif ?>
