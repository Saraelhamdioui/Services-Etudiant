<?php /* Pagination qui conserve les filtres actifs. Attend : $route,$params,$page,$pages,$total */
if($pages>1):
$link=fn(int $n)=>url($route).'&amp;'.e(http_build_query($params+['p'=>$n]));?>
<nav class="pager" aria-label="Pagination"><?php if($page>1):?><a class="mini-btn" href="<?=$link($page-1)?>">← Précédent</a><?php endif;?><span>Page <?=e($page)?> / <?=e($pages)?></span><?php if($page<$pages):?><a class="mini-btn" href="<?=$link($page+1)?>">Suivant →</a><?php endif;?></nav>
<?php endif;?>
