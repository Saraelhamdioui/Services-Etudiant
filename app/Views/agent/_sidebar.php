<?php
$menus=['dashboard'=>['grid','Tableau de bord','agent'],'demandes'=>['file','Demandes','agent-demandes'],'historique'=>['clock','Historique','agent-historique'],'reclamations'=>['chat','Réclamations','agent-reclamations']];
?>
<div class="workspace agent-workspace">
    <aside class="sidebar agent-sidebar">
        <div class="agent-sidebar-top">
            <div class="sidebar-label">ESPACE AGENT</div>
            <div class="service-label">
                <span class="icon-box"><?=icon('grid')?></span>
                <span><b><?=e($user['service'])?></b><small>Service administratif</small></span>
            </div>
            <nav aria-label="Menu de l’espace">
                <a class="side-link" href="<?=url()?>"><?=icon('home')?> Accueil</a>
                <?php foreach($menus as $key=>$item):?>
                    <a class="side-link <?=$section===$key?'active':''?>" href="<?=url($item[2])?>" <?=$section===$key?'aria-current="page"':''?>><?=icon($item[0])?> <?=e($item[1])?></a>
                <?php endforeach;?>
            </nav>
        </div>
        <div class="sidebar-end">
            <div class="profile">
                <span class="avatar"><?=e(strtoupper(substr($user['prenom'],0,1).substr($user['nom'],0,1)))?></span>
                <span><b><?=e($user['prenom'].' '.$user['nom'])?></b><small>Agent · <?=e($user['service'])?></small></span>
            </div>
            <form method="post" action="<?=url('logout')?>">
                <?=csrf_field()?>
                <button class="btn secondary full" type="submit"><?=icon('logout')?> Se déconnecter</button>
            </form>
        </div>
    </aside>
    <section class="workspace-main">
        <div class="workspace-heading">
            <div>
                <p class="agent-breadcrumb"><span>Personnel administratif</span><span aria-hidden="true">/</span><span><?=e($title)?></span></p>
                <h1><?=e($title)?></h1>
                <p class="agent-service-caption">Service <?=e($user['service'])?></p>
            </div>
        </div>
