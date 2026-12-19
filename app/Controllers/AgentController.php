<?php
namespace App\Controllers;
use App\Core\Database;
use App\Models\AgentDemande;
use App\Services\AgentDecisionService;

/**
 * Espace Agent commun à Scolarité et Stage.
 * Le service est lu dans le compte authentifié ($user['id_service']) ; aucune valeur de service
 * n'est jamais acceptée depuis le navigateur.
 */
final class AgentController {
    private const LABELS = ['EN_ATTENTE'=>'En attente','ACCEPTEE'=>'Acceptée','REFUSEE'=>'Refusée','TRAITEE'=>'Traitée'];
    private AgentDemande $model;
    private int $sid = 0;
    private array $typeIds = [];

    public function __construct(private Database $db) { $this->model = new AgentDemande($db); }

    public function handle(array $user, string $page): void {
        $this->sid = (int)($user['id_service'] ?? 0);
        if (($user['role_compte'] ?? '') !== 'AGENT' || $this->sid < 1) { $this->fail(403, 'Accès non autorisé', $user); return; }
        $this->typeIds = array_map(fn($t) => (int)$t['id_type_document'], $this->model->types($this->sid));
        $method = $_SERVER['REQUEST_METHOD'];
        if ($page === 'agent-decision') {
            if ($method !== 'POST') { $this->fail(405, 'Méthode non autorisée', $user); return; }
            $this->decide($user); return;
        }
        if ($method !== 'GET') { $this->fail(405, 'Méthode non autorisée', $user); return; }
        match ($page) {
            'agent' => $this->dashboard($user),
            'agent-demandes' => $this->listing($user, false),
            'agent-historique' => $this->listing($user, true),
            'agent-demande' => $this->detail($user),
        };
    }

    private function fail(int $code, string $title, array $user, string $message = ''): void {
        http_response_code($code);
        view('shared/error', ['title'=>$title,'user'=>$user] + ($message !== '' ? ['message'=>$message] : []));
    }

    private function render(string $tpl, string $title, string $section, array $user, array $data = []): void {
        view('agent/'.$tpl, $data + ['title'=>$title,'user'=>$user,'section'=>$section,'statusLabels'=>self::LABELS]);
    }

    /** Paramètres de filtre non vides, pour construire les liens (filtres conservés). */
    private function params(array $f): array {
        $out = [];
        foreach ($f as $k => $v) if ($v !== '' && $v !== 0) $out[$k] = $v;
        return $out;
    }

    private function dashboard(array $user): void {
        $this->render('dashboard', 'Tableau de bord', 'dashboard', $user, [
            'totals' => $this->model->totals($this->sid),
            'byType' => $this->model->byType($this->sid),
        ]);
    }

    private function listing(array $user, bool $history): void {
        [$f, $errors] = AgentDemande::cleanFilters($_GET, $history, $this->typeIds);
        $page = (int)(filter_var($_GET['p'] ?? 1, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) ?: 1);
        $res = $this->model->search($this->sid, $f, $history, $page);
        $this->render($history ? 'historique' : 'demandes', $history ? 'Historique' : 'Demandes', $history ? 'historique' : 'demandes', $user, $res + [
            'pageNum' => $res['page'], 'filters' => $f, 'errors' => $errors, 'types' => $this->model->types($this->sid),
            'route' => $history ? 'agent-historique' : 'agent-demandes',
            'from' => $history ? 'historique' : 'demandes',
            'params' => $this->params($f),
            'statutOptions' => $history ? AgentDemande::STATUTS_DECIDES : AgentDemande::STATUTS,
        ]);
    }

    /** Origine (liste ou historique), filtres et page, pour le lien « Retour » du détail. */
    private function nav(array $src): array {
        $from = ($src['from'] ?? '') === 'historique' ? 'historique' : 'demandes';
        [$f] = AgentDemande::cleanFilters($src, $from === 'historique', $this->typeIds);
        $nav = $this->params($f);
        $p = (int)(filter_var($src['p'] ?? 1, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) ?: 1);
        if ($p > 1) $nav['p'] = $p;
        return [$from, $nav];
    }

    private function showDetail(array $user, array $demande, array $extra = []): void {
        [$from, $nav] = $this->nav($_SERVER['REQUEST_METHOD'] === 'POST' ? $this->postNav() : $_GET);
        $flash = $_SESSION['agent_flash'] ?? null; unset($_SESSION['agent_flash']);
        $this->render('demande', 'Détail de la demande', $from === 'historique' ? 'historique' : 'demandes', $user, $extra + [
            'd' => $demande, 'fields' => $this->model->fields((int)$demande['id_demande'], (int)$demande['id_type_document']),
            'from' => $from, 'nav' => $nav, 'flash' => $flash, 'motif' => '', 'error' => '',
        ]);
    }

    private function postNav(): array {
        $raw = is_string($_POST['nav'] ?? null) ? $_POST['nav'] : '';
        parse_str($raw, $parsed);
        return is_array($parsed) ? $parsed : [];
    }

    private function detail(array $user): void {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        // Demande d'un autre service ou inexistante : même réponse 404 (rien n'est révélé).
        $d = $id ? $this->model->find((int)$id, $this->sid) : null;
        if (!$d) { $this->fail(404, 'Demande introuvable', $user, 'Cette demande n’existe pas ou n’appartient pas à votre service.'); return; }
        $this->showDetail($user, $d);
    }

    private function decide(array $user): void {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $action = input('action');
        if (!$id || !in_array($action, ['accept','refuse'], true)) { $this->fail(400, 'Requête invalide', $user, 'Action ou demande non reconnue.'); return; }
        $d = $this->model->find((int)$id, $this->sid);
        if (!$d) { $this->fail(404, 'Demande introuvable', $user, 'Cette demande n’existe pas ou n’appartient pas à votre service.'); return; }
        $motif = $action === 'refuse' ? AgentDecisionService::cleanMotif(is_string($_POST['motif'] ?? null) ? $_POST['motif'] : '') : '';
        if ($action === 'refuse' && !AgentDecisionService::motifValid($motif)) {
            http_response_code(422);
            $this->showDetail($user, $d, ['motif' => $motif, 'error' => 'Le motif du refus est obligatoire (1 000 caractères maximum).']);
            return;
        }
        $result = (new AgentDecisionService($this->db))->decide((int)$id, $this->sid, (int)$user['id_compte'], $action === 'accept' ? 'ACCEPTEE' : 'REFUSEE', $motif);
        $_SESSION['agent_flash'] = match ($result) {
            AgentDecisionService::OK => ['ok'=>true, 'msg'=>$action === 'accept' ? 'La demande a été acceptée.' : 'La demande a été refusée. Le motif a été enregistré.'],
            AgentDecisionService::ALREADY => ['ok'=>false, 'msg'=>'Cette demande a déjà fait l’objet d’une décision : elle ne peut plus être modifiée.'],
            default => ['ok'=>false, 'msg'=>'La décision n’a pas pu être enregistrée.'],
        };
        [$from, $nav] = $this->nav($this->postNav());
        header('Location: '.url('agent-demande').'&id='.(int)$id.'&'.http_build_query(['from'=>$from] + $nav), true, 303);
        exit;
    }
}
