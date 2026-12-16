<?php
$studentSession = \App\Services\StudentSession::current();

$page = is_string($_GET['page'] ?? null) ? $_GET['page'] : 'home';
$isStudentSpace = $page === 'student' || $page === 'verify' || str_starts_with($page, 'student-');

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
    <?php if ($isStudentSpace): ?>
        <link rel="stylesheet" href="/assets/student-space.css">
        <script src="/assets/student-space.js" defer></script>
    <?php endif; ?>
</head>

<body>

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

            <!-- Accueil accessible à tous -->
            <a class="home-link" href="<?=url()?>">
                <?=icon('home')?> Accueil
            </a>

            <!-- Espace étudiant masqué dans l'espace administratif -->
            <?php if (!$isInternalSpace): ?>

                <a href="<?=url('student')?>">
                    Espace étudiant
                </a>

            <?php endif; ?>

            <!-- Espace interne masqué pour les étudiants identifiés -->
            <?php if ((!$studentSession && !$isStudentSpace) || $isInternalSpace): ?>

                <a class="nav-button"
                   href="<?=url(isset($user) && $user ? ($user['role_compte'] === 'ADMIN' ? 'admin' : 'agent') : 'login')?>">

                    <?=icon('lock')?> Espace interne

                </a>

            <?php endif; ?>

            <!-- Déconnexion uniquement dans l'espace étudiant -->
            <?php if ($studentSession && !$isInternalSpace): ?>

                <form class="student-session-form"
                      method="post"
                      action="<?=url('student-logout')?>">

                    <?=csrf_field()?>

                    <button type="submit"
                            class="nav-button student-logout"
                            aria-label="Quitter mon espace étudiant">

                        <?=icon('logout')?> Quitter mon espace

                        <span class="student-logout-name">
                            (<?=e($studentSession['prenom'])?>)
                        </span>

                    </button>

                </form>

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

</body>

</html>