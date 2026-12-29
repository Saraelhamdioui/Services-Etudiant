<?php
$studentSession = \App\Services\StudentSession::current();

$page = is_string($_GET['page'] ?? null) ? $_GET['page'] : 'home';
$isPublicPortal = str_starts_with($template, 'student/');
$isStudentSpace = $isPublicPortal;
$isAgentSpace = str_starts_with($template,'agent/') || ($template==='staff/reclamations' && ($user['role_compte']??'')==='AGENT');

$isAdminSpace = !$isPublicPortal && (($user['role_compte']??'')==='ADMIN' || str_starts_with($template, 'admin/'));
$isLoginSpace = $template === 'auth/login';

$isInternalSpace = (
    $page === 'login'
    || $page === 'admin'
    || $page === 'agent'
    || str_starts_with($page, 'admin-')
    || str_starts_with($page, 'agent-')
    || !empty($user['role_compte'])
);
?>

<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?=e($title ?? 'Accueil')?> | ENSA Services</title>

    <link rel="stylesheet" href="/assets/style.css">
    <script src="/assets/app.js" defer></script>
    <?php if ($isAgentSpace): ?>
        <link rel="stylesheet" href="/assets/agent.css">
    <?php endif; ?>
    <?php if ($isAdminSpace): ?>
        <link rel="stylesheet" href="/assets/admin.css">
    <?php endif; ?>
    <?php if ($isAdminSpace || $isLoginSpace): ?>
        <link rel="stylesheet" href="/assets/staff-theme.css">
    <?php endif; ?>
    <?php if ($isStudentSpace): ?>
        <link rel="stylesheet" href="/assets/student-space.css">
        <script src="/assets/student-space.js" defer></script>
    <?php endif; ?>
</head>

<body<?= $isPublicPortal ? ' class="portal-public"' : ($isAgentSpace ? ' class="portal-agent"' : ($isAdminSpace ? ' class="portal-admin"' : ($isLoginSpace ? ' class="portal-login"' : ''))) ?>>

    <a class="skip" href="#content">Aller au contenu</a>

    <header class="topbar">

        <a class="brand" href="<?=url()?>">

            <span class="brandmark">

                <?php if (is_file(dirname(__DIR__, 3).'/public/assets/ensa-logo.jpg')): ?>

                    <img src="/assets/ensa-logo.jpg" alt="Logo ENSA Tétouan">

                <?php else: ?>

                    <?=icon('logo')?>

                <?php endif; ?>

            </span>

            <span>
                ENSA<span class="brand-accent">services</span>
                <small>ÉCOLE NATIONALE DES SCIENCES APPLIQUÉES</small>
            </span>

        </a>

        <nav aria-label="Navigation principale">

            <?php if ($studentSession && !$isInternalSpace): ?>
                <form class="student-session-form" method="post" action="<?=url('student-logout')?>">
                    <?=csrf_field()?>
                    <button type="submit" class="home-link home-reset"><?=icon('home')?> Accueil</button>
                </form>
            <?php else: ?>
                <a class="home-link" href="<?=url()?>"><?=icon('home')?> Accueil</a>
            <?php endif; ?>

            <?php if (!$isLoginSpace && !$isAdminSpace && ((!$studentSession && (in_array($page, ['home', 'student', 'verify'], true) || $template === 'student/index' || !$isStudentSpace)) || $isInternalSpace)): ?>
                <a class="nav-button"
                   href="<?=url(isset($user) && $user ? ($user['role_compte'] === 'ADMIN' ? 'admin' : 'agent') : 'login')?>">
                    <?=icon('lock')?> Personnel administratif
                </a>
            <?php endif; ?>



        </nav>

    </header>

    <main id="content" class="page-enter">

        <?php require __DIR__.'/../'.$template.'.php'; ?>

    </main>

    <footer class="footer">

        <span>ENSA Tétouan · Université Abdelmalek Essaâdi</span>
        <span>Projet GI2 · 2026/2027</span>

    </footer>

<button type="button" id="back-to-top" class="back-to-top"
        aria-label="Retour en haut de la page" title="Retour en haut" hidden>
    <svg width="23" height="23" viewBox="0 0 24 24" fill="none"
         stroke="currentColor" stroke-width="2"
         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M12 19V5M5 12l7-7 7 7"/>
    </svg>
</button>
</body>

</html>