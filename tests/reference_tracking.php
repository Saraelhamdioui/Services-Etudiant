<?php
// Test isolé du contrôleur, sans écrire dans la base ou envoyer de mail.
namespace App\Controllers {
    function view(string $template,array $data=[]):void {
        $GLOBALS['tracking_view']=$data;
    }
}
namespace {
    require dirname(__DIR__).'/app/bootstrap.php';
    use App\Core\Database;
    use App\Controllers\ComplementController;
    use App\Services\IdentityService;
    use App\Models\Etudiant;
    final class TrackingTestDatabase implements Database {
        public int $calls=0;
        public function all(string $sql,array $params=[]):array {
            ++$this->calls;
            if(!str_contains($sql,'d.id_demande=? AND d.id_etudiant=?')) throw new \RuntimeException('Requête non filtrée.');
            return $params===[10,1] ? [['id_demande'=>10,'document'=>'Relevé de notes','service'=>'Scolarité','statut'=>'REFUSEE','date_depot'=>'2026-12-19 18:45:00','motif_refus'=>'Dossier incomplet']] : [];
        }
        public function execute(string $sql,array $params=[]):void {throw new \RuntimeException('Écriture interdite.');}
        public function insert(string $sql,array $params=[]):int {throw new \RuntimeException('Écriture interdite.');}
        public function transaction(callable $work):mixed {return $work($this);}
    }
    function check_tracking(bool $condition,string $name):void {
        if (!$condition) throw new \RuntimeException('FAIL: '.$name);
        echo "PASS: ".$name.PHP_EOL;
    }
    $db=new TrackingTestDatabase();
    $controller=new ComplementController($db,new IdentityService(new Etudiant($db)));
    $method=(new ReflectionClass($controller))->getMethod('studentRequests');
    $method->setAccessible(true);
    $lookup=function($ref,$owner=1)use($method,$controller):array {
        $_GET=$ref===null?[]:['reference'=>$ref];
        $method->invoke($controller,['id_etudiant'=>$owner]);
        return $GLOBALS['tracking_view'];
    };
    check_tracking($lookup(null)['row']===null && $db->calls===0,'pas de liste ni de requête sans référence');
    $own=$lookup(' dem-2026-000010 ');
    check_tracking($own['row']['id_demande']===10 && $own['row']['motif_refus']==='Dossier incomplet','référence complète et motif');
    check_tracking($lookup('DEM-10')['row']['id_demande']===10,'ancienne référence courte');
    $foreign=$lookup('DEM-2026-000010',2);
    $missing=$lookup('DEM-2026-000011',1);
    check_tracking($foreign['row']===null && $foreign['error']===$missing['error'],'autre étudiant et code inconnu indistinguables');
    check_tracking($lookup('DEM-2025-000010')['row']===null,'année erronée');
    $before=$db->calls;
    foreach(['DEM-2026-1',"DEM-0","DEM-9999999999","DEM-1 OR 1=1",['10']] as $invalid) {
        check_tracking($lookup($invalid)['row']===null,'format refusé');
    }
    check_tracking($db->calls===$before,'aucune requête SQL pour les formats invalides');
}
