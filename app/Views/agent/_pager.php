<?php /* Pagination (10 lignes par page) qui conserve les filtres actifs. Attend : $route,$params,$pageNum,$pages,$total */
$per=\App\Models\AgentDemande::PER_PAGE;
$from=$total>0?($pageNum-1)*$per+1:0; $to=min($total,$pageNum*$per);
$link=fn(int $n)=>url($route).'&amp;'.e(http_build_query($params+['p'=>$n]));
// Pages affichées : première, dernière et deux voisines de la page courante ; « … » entre les trous
$shown=array_values(array_unique(array_filter([1,$pageNum-2,$pageNum-1,$pageNum,$pageNum+1,$pageNum+2,$pages],fn($n)=>$n>=1&&$n<=$pages)));
sort($shown);
if($total>0):?>
<nav class="pager" aria-label="Pagination">
<span class="pager-info">Affichage <?=e($from)?>–<?=e($to)?> sur <?=e($total)?></span>
<?php if($pages>1):?><span class="pager-pages"><?php if($pageNum>1):?><a class="mini-btn" href="<?=$link($pageNum-1)?>" rel="prev">← Précédent</a><?php endif;
$last=0; foreach($shown as $n): if($n-$last>1):?><span class="pager-gap" aria-hidden="true">…</span><?php endif;
if($n===$pageNum):?><span class="pager-current" aria-current="page"><?=e($n)?></span><?php else:?><a class="mini-btn" href="<?=$link($n)?>" aria-label="Page <?=e($n)?>"><?=e($n)?></a><?php endif; $last=$n; endforeach;
if($pageNum<$pages):?><a class="mini-btn" href="<?=$link($pageNum+1)?>" rel="next">Suivant →</a><?php endif;?></span><?php endif;?>
</nav>
<?php endif;?>
