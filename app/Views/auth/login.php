<section class="auth-wrap wrap">
    <div class="auth-panel">
        <div class="auth-campus-copy">
            <span class="eyebrow light">ENSA TÉTOUAN</span>
            <h1>Au service de la <em>réussite.</em></h1>
            <p>Retrouvez les demandes de votre service et accompagnez les étudiants dans leurs démarches.</p>
        </div>
        <div class="panel-footer">Université Abdelmalek Essaâdi <span>2026 / 2027</span></div>
    </div>
    <div class="auth-form">
        <span class="icon-box"><?=icon('lock')?></span>
        <span class="eyebrow">PERSONNEL ADMINISTRATIF</span>
        <h2>Bienvenue.</h2>
        <p>Connectez-vous avec votre compte administratif.</p>
        <?php if($error):?><div class="alert error" role="alert"><?=e($error)?></div><?php endif;?>
        <form method="post" action="<?=url('login')?>">
            <?=csrf_field()?>
            <label for="login">Identifiant</label>
            <input id="login" name="login" placeholder="Votre identifiant" autocomplete="username" maxlength="80" required>
            <label for="password">Mot de passe</label>
            <div class="password-field">
                <input type="password" id="password" name="password" placeholder="Votre mot de passe" autocomplete="current-password" maxlength="72" required>
                <button class="eye" type="button" data-password aria-label="Afficher le mot de passe" aria-pressed="false"><?=icon('eye')?></button>
            </div>
            <button class="btn primary full" type="submit">Se connecter <?=icon('arrow')?></button>
        </form>
    </div>
</section>
