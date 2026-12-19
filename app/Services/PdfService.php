<?php
namespace App\Services;

use App\Core\Database;

/** Génération des quatre documents administratifs ENSA à partir des champs validés. */
final class PdfService
{
    private const PDF_ENCODING_MARKER = "%ENSA-PDF-WINANSI-1";

    public function __construct(private Database $db) {}

    /** @return array{0:string,1:int} chemin relatif et identifiant agent */
    public function generate(int $requestId, bool $force = false, bool $markTreated = true): array
    {
        $r = $this->db->all("SELECT d.*, e.nom,e.prenom,e.numero_apogee,e.cin,e.filiere,e.email,
                t.code,t.libelle,s.nom AS service,x.id_agent
            FROM demandes d JOIN etudiants e ON e.id_etudiant=d.id_etudiant
            JOIN types_documents t ON t.id_type_document=d.id_type_document
            JOIN services s ON s.id_service=d.id_service
            JOIN decisions_demandes x ON x.id_demande=d.id_demande
            WHERE d.id_demande=? AND d.statut IN ('ACCEPTEE','TRAITEE') AND x.decision='ACCEPTEE'", [$requestId])[0] ?? null;
        if (!$r) throw new \RuntimeException('Le document est disponible uniquement après acceptation de la demande.');

        $existing = $this->db->all('SELECT chemin_fichier,date_generation FROM documents_generes WHERE id_demande=?', [$requestId])[0] ?? null;
        $root = dirname(__DIR__, 2);
        if (!$force && $existing && $this->hasCurrentEncoding($root.'/'.$existing['chemin_fichier'])) { if ($markTreated) $this->db->execute("UPDATE demandes SET statut='TRAITEE',date_traitement=COALESCE(date_traitement,CURRENT_TIMESTAMP) WHERE id_demande=? AND statut='ACCEPTEE'", [$requestId]); return [$existing['chemin_fichier'], (int)$r['id_agent']]; }

        $fields = $this->db->all('SELECT c.code_champ,c.libelle,v.valeur FROM valeurs_champs_demandes v JOIN champs_types_documents c ON c.id_champ=v.id_champ WHERE v.id_demande=?', [$requestId]);
        $values = [];
        foreach ($fields as $field) $values[$field['code_champ']] = (string)$field['valeur'];

        $templatePath = $root.'/templates/pdf/'.$r['code'].'.php';
        if (!is_file($templatePath)) throw new \RuntimeException('Modèle PDF introuvable : '.$r['code']);
        $template = require $templatePath;
        if (!is_array($template) || empty($template['title'])) throw new \RuntimeException('Le modèle PDF est invalide.');

        // Une simple correction d'encodage ne change pas la date de délivrance.
        $issuedAt = (!$force && $existing) ? strtotime((string)$existing['date_generation']) : false;
        $data = $r + ['champs' => $values, 'reference' => $this->reference($requestId, $r['date_depot']), 'date_delivrance' => date('d/m/Y',$issuedAt===false ? time() : $issuedAt)];
        $pages = match ($r['code']) {
            'SCOLARITE' => [$this->schoolCertificate($data, $template)],
            'REUSSITE' => [$this->successCertificate($data, $template)],
            'NOTES' => [$this->transcript($data, $template)],
            'CONVENTION' => $this->internshipAgreement($data, $template),
            default => throw new \RuntimeException('Type de document non configuré.')
        };
        $logoPath = $root.'/public/assets/ensa-logo.jpg';
        $pdf = $this->buildPdf($pages, is_file($logoPath) ? file_get_contents($logoPath) : null);
        $dir = $root.'/storage/documents';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) throw new \RuntimeException('Impossible de créer le dossier des documents.');
        $name = 'document_demande_'.$requestId.'.pdf';
        $path = $dir.'/'.$name;
        if (file_put_contents($path, $pdf, LOCK_EX) === false) throw new \RuntimeException('Impossible d’enregistrer le PDF.');
        $relative = 'storage/documents/'.$name;
        $hash = hash_file('sha256', $path);
        $model = $this->db->all('SELECT id_modele FROM modeles_documents WHERE id_type_document=?', [(int)$r['id_type_document']])[0] ?? null;
        $modelId = $model ? (int)$model['id_modele'] : $this->db->insert('INSERT INTO modeles_documents(id_type_document,nom,chemin_modele,version_modele) VALUES (?,?,?,?)', [(int)$r['id_type_document'], $template['title'], 'templates/pdf/'.$r['code'].'.php', '2']);
        if ($existing) $this->db->execute('UPDATE documents_generes SET id_modele=?,id_agent_generateur=?,chemin_fichier=?,empreinte=?'.($force?',date_generation=CURRENT_TIMESTAMP':'').' WHERE id_demande=?', [$modelId,(int)$r['id_agent'],$relative,$hash,$requestId]);
        else $this->db->execute('INSERT INTO documents_generes(id_demande,id_modele,id_agent_generateur,chemin_fichier,empreinte) VALUES (?,?,?,?,?)', [$requestId,$modelId,(int)$r['id_agent'],$relative,$hash]);
        if ($markTreated) $this->db->execute("UPDATE demandes SET statut='TRAITEE',date_traitement=CURRENT_TIMESTAMP WHERE id_demande=? AND statut='ACCEPTEE'", [$requestId]);
        return [$relative, (int)$r['id_agent']];
    }

    private function hasCurrentEncoding(string $path): bool
    {
        if (!is_file($path) || !is_readable($path)) return false;
        $header = file_get_contents($path, false, null, 0, 128);
        return is_string($header) && str_starts_with($header,'%PDF-') && str_contains($header,self::PDF_ENCODING_MARKER);
    }

    private function reference(int $id, string $date): string { return 'DEM-'.date('Y', strtotime($date)).'-'.str_pad((string)$id, 6, '0', STR_PAD_LEFT); }
    private function v(array $d, string $key, string $fallback='—'): string { $v=trim((string)($d['champs'][$key] ?? '')); return $v !== '' ? $v : $fallback; }
    private function dateFr(string $v): string { if ($v==='') return '—'; $d=\DateTimeImmutable::createFromFormat('!Y-m-d',$v); return $d ? $d->format('d/m/Y') : $v; }

    private function schoolCertificate(array $d, array $t): array
    {
        return [
            ['kind'=>'header'], ['kind'=>'title','text'=>'ATTESTATION DE SCOLARITÉ','size'=>18,'bold'=>true,'align'=>'center','y'=>650],
            ['kind'=>'text','text'=>'Le Directeur de l’École Nationale des Sciences Appliquées de Tétouan atteste que l’étudiant(e) :','x'=>68,'y'=>594,'size'=>10],
            ['kind'=>'text','text'=>strtoupper($d['prenom'].' '.$d['nom']),'x'=>82,'y'=>555,'size'=>12,'bold'=>true],
            ['kind'=>'text','text'=>'Numéro de la carte d’identité nationale : '.$d['cin'],'x'=>82,'y'=>522],
            ['kind'=>'text','text'=>'Code national / numéro Apogée : '.$d['numero_apogee'],'x'=>82,'y'=>493],
            ['kind'=>'text','text'=>'Poursuit ses études à l’École Nationale des Sciences Appliquées – Tétouan','x'=>68,'y'=>438,'size'=>10],
            ['kind'=>'text','text'=>'pour l’année universitaire : '.$this->v($d,'annee_universitaire','2026/2027'),'x'=>68,'y'=>420,'size'=>10],
            ['kind'=>'text','text'=>'Diplôme : Cycle Ingénieur','x'=>82,'y'=>370,'underline'=>true],
            ['kind'=>'text','text'=>'Filière : '.$d['filiere'],'x'=>82,'y'=>340,'underline'=>true],
            ['kind'=>'text','text'=>'Année : '.$this->v($d,'annee_etude','—'),'x'=>82,'y'=>310,'underline'=>true],
            ['kind'=>'text','text'=>'Fait à Tétouan, le '.$d['date_delivrance'],'x'=>340,'y'=>245,'size'=>10],
            ['kind'=>'text','text'=>'Le Directeur','x'=>390,'y'=>205,'size'=>11,'bold'=>true],
            ['kind'=>'text','text'=>'Service des Affaires Estudiantines','x'=>365,'y'=>185,'size'=>9],
            ['kind'=>'text','text'=>'N° étudiant : '.$d['numero_apogee'],'x'=>390,'y'=>145,'size'=>10,'bold'=>true],
            ['kind'=>'footer']
        ];
    }

    private function successCertificate(array $d, array $t): array
    {
        return [ ['kind'=>'header'], ['kind'=>'title','text'=>'ATTESTATION DE RÉUSSITE','size'=>18,'bold'=>true,'align'=>'center','y'=>650],
            ['kind'=>'text','text'=>'Le Directeur de l’École Nationale des Sciences Appliquées de Tétouan atteste que :','x'=>68,'y'=>590],
            ['kind'=>'text','text'=>strtoupper($d['prenom'].' '.$d['nom']),'x'=>82,'y'=>548,'size'=>13,'bold'=>true],
            ['kind'=>'text','text'=>'N° Apogée : '.$d['numero_apogee'].'     CIN : '.$d['cin'],'x'=>82,'y'=>510],
            ['kind'=>'text','text'=>'Filière : '.$d['filiere'],'x'=>82,'y'=>478],
            ['kind'=>'text','text'=>'a satisfait aux conditions de réussite correspondant à son cursus.','x'=>68,'y'=>420],
            ['kind'=>'text','text'=>'Année universitaire : '.$this->v($d,'annee_universitaire','2026/2027'),'x'=>68,'y'=>390],
            ['kind'=>'text','text'=>'Fait à Tétouan, le '.$d['date_delivrance'],'x'=>350,'y'=>245],
            ['kind'=>'text','text'=>'Le Directeur','x'=>400,'y'=>205,'bold'=>true], ['kind'=>'footer'] ];
    }

    private function transcript(array $d, array $t): array
    {
        $type=$this->v($d,'type_releve','COMPLET');
        $subtitle=match($type){'ANNEE'=>'Relevé annuel','SEMESTRE'=>'Relevé semestriel','MODULE'=>'Relevé de module',default=>'Relevé complet'};
        return [ ['kind'=>'header'], ['kind'=>'title','text'=>'RELEVÉ DE NOTES','size'=>18,'bold'=>true,'align'=>'center','y'=>650],
            ['kind'=>'text','text'=>$subtitle,'x'=>68,'y'=>615,'size'=>11,'bold'=>true],
            ['kind'=>'text','text'=>'Étudiant : '.$d['prenom'].' '.$d['nom'],'x'=>68,'y'=>570],
            ['kind'=>'text','text'=>'N° Apogée : '.$d['numero_apogee'].'     CIN : '.$d['cin'],'x'=>68,'y'=>542],
            ['kind'=>'text','text'=>'Filière : '.$d['filiere'],'x'=>68,'y'=>514],
            ['kind'=>'text','text'=>'Année universitaire : '.$this->v($d,'annee_universitaire','2026/2027'),'x'=>68,'y'=>486],
            ['kind'=>'text','text'=>'Semestre : '.$this->v($d,'semestre','Tous'),'x'=>68,'y'=>458],
            ['kind'=>'text','text'=>'Module : '.$this->v($d,'nom_module','Tous les modules'),'x'=>68,'y'=>430],
            ['kind'=>'text','text'=>'Les résultats et les notes détaillées doivent être renseignés et validés','x'=>68,'y'=>360],
            ['kind'=>'text','text'=>'par le service pédagogique compétent avant toute utilisation officielle.','x'=>68,'y'=>342],
            ['kind'=>'text','text'=>'Fait à Tétouan, le '.$d['date_delivrance'],'x'=>350,'y'=>245], ['kind'=>'text','text'=>'Le Directeur','x'=>400,'y'=>205,'bold'=>true], ['kind'=>'footer'] ];
    }

    private function internshipAgreement(array $d, array $t): array
    {
        $p1=[ ['kind'=>'header','compact'=>true], ['kind'=>'title','text'=>'CONVENTION DE STAGE','size'=>17,'bold'=>true,'align'=>'center','y'=>674],
            ['kind'=>'text','text'=>'(2 exemplaires imprimés en recto-verso)','x'=>190,'y'=>651,'size'=>9,'italic'=>true],
            ['kind'=>'text','text'=>'ENTRE','x'=>270,'y'=>614,'size'=>11,'bold'=>true],
            ['kind'=>'text','text'=>'L’École Nationale des Sciences Appliquées, Université Abdelmalek Essaâdi – Tétouan','x'=>60,'y'=>580,'size'=>9],
            ['kind'=>'text','text'=>'B.P. 2222, M’Hannech II, Tétouan, Maroc · https://ensa-tetouan.ac.ma','x'=>60,'y'=>562,'size'=>9],
            ['kind'=>'text','text'=>'Représentée par le Directeur de l’établissement, ci-après dénommé « L’ÉTABLISSEMENT »','x'=>60,'y'=>544,'size'=>9],
            ['kind'=>'text','text'=>'ET','x'=>285,'y'=>510,'size'=>11,'bold'=>true],
            ['kind'=>'text','text'=>'L’ENTREPRISE : '.$this->v($d,'entreprise','À compléter par l’entreprise d’accueil'),'x'=>60,'y'=>480,'size'=>9],
            ['kind'=>'text','text'=>'Adresse : '.$this->v($d,'adresse_entreprise'),'x'=>60,'y'=>462,'size'=>9],
            ['kind'=>'text','text'=>'Tél. : '.$this->v($d,'telephone_entreprise').'   Email : '.$this->v($d,'email_entreprise'),'x'=>60,'y'=>444,'size'=>9],
            ['kind'=>'text','text'=>'Représentée par '.$this->v($d,'encadrant_entreprise').' en qualité de '.$this->v($d,'fonction_encadrant'),'x'=>60,'y'=>426,'size'=>9],
            ['kind'=>'text','text'=>'Ci-après dénommée « L’ENTREPRISE »','x'=>320,'y'=>408,'size'=>9],
            ['kind'=>'article','title'=>'Article 1 : Engagement','text'=>'L’ENTREPRISE accepte de recevoir à titre de stagiaire '.$d['prenom'].' '.$d['nom'].', étudiant(e) de la filière '.$d['filiere'].' de l’ENSA de Tétouan, pour une période allant du '.$this->dateFr($this->v($d,'date_debut','')).' au '.$this->dateFr($this->v($d,'date_fin','')).'. En aucun cas, cette convention ne pourra autoriser les étudiants à s’absenter durant la période des contrôles ou des enseignements.','y'=>365],
            ['kind'=>'article','title'=>'Article 2 : Objet','text'=>'Le stage a pour objet essentiel d’assurer l’application pratique de l’enseignement donné par l’Établissement, en organisant des visites sur les installations et en réalisant des études proposées par L’ENTREPRISE. Sujet du stage : '.$this->v($d,'sujet_stage'),'y'=>275],
            ['kind'=>'article','title'=>'Article 3 : Encadrement et suivi','text'=>'L’ENTREPRISE désigne '.$this->v($d,'encadrant_entreprise').' ('.$this->v($d,'fonction_encadrant').') pour encadrer le stagiaire. L’ENSA désigne '.$this->v($d,'encadrant_ensa').' en qualité d’encadrant pédagogique.','y'=>185],
            ['kind'=>'article','title'=>'Article 4 : Programme','text'=>'Le thème du stage est : '.$this->v($d,'sujet_stage').'. Le programme est défini conjointement par l’Établissement, L’ENTREPRISE et le Stagiaire.','y'=>105], ['kind'=>'pageNumber','text'=>'Page 1 / 2'] ];
        $p2=[ ['kind'=>'header','compact'=>true],
            ['kind'=>'article','title'=>'Article 5 : Indemnité de stage','text'=>'Au cours du stage, le Stagiaire ne pourra prétendre à aucun salaire de la part de L’ENTREPRISE. Toutefois, si L’ENTREPRISE et l’étudiant le conviennent, une indemnité forfaitaire pourra être versée.','y'=>680],
            ['kind'=>'article','title'=>'Article 6 : Règlement','text'=>'Pendant la durée du stage, le Stagiaire reste placé sous la responsabilité de l’Établissement. L’étudiant est tenu d’informer l’école dans un délai de 24 heures sur toute modification portant sur la convention déjà signée. Le Stagiaire est soumis à la discipline et au règlement intérieur de L’ENTREPRISE.','y'=>580],
            ['kind'=>'article','title'=>'Article 7 : Confidentialité','text'=>'Le Stagiaire et l’ensemble des acteurs liés à son travail sont tenus au secret professionnel. Ils s’engagent à ne pas diffuser les informations recueillies sans accord préalable de L’ENTREPRISE. Cette obligation demeure valable après l’expiration du stage.','y'=>470],
            ['kind'=>'article','title'=>'Article 8 : Assurance accident de travail','text'=>'Le stagiaire devra obligatoirement souscrire une assurance couvrant la responsabilité civile et les accidents de travail durant le stage et les trajets effectués.','y'=>360],
            ['kind'=>'article','title'=>'Article 9 : Évaluation de l’entreprise','text'=>'Le stage accompli, le parrain établira un rapport d’appréciations générales sur le travail effectué. L’ENTREPRISE remettra au Stagiaire une attestation indiquant la nature et la durée des travaux effectués.','y'=>270],
            ['kind'=>'article','title'=>'Article 10 : Rapport de stage','text'=>'À l’issue du stage, le Stagiaire rédigera un rapport faisant état de ses travaux et de son vécu au sein de L’ENTREPRISE.','y'=>180],
            ['kind'=>'text','text'=>'Fait à Tétouan en deux exemplaires, le '.$d['date_delivrance'],'x'=>190,'y'=>105,'size'=>9],
            ['kind'=>'text','text'=>'Nom et signature du Stagiaire','x'=>55,'y'=>65,'size'=>8], ['kind'=>'text','text'=>'Le Coordonnateur de la filière','x'=>330,'y'=>65,'size'=>8],
            ['kind'=>'text','text'=>'Signature et cachet de l’Établissement','x'=>55,'y'=>25,'size'=>8], ['kind'=>'text','text'=>'Signature et cachet de L’ENTREPRISE','x'=>330,'y'=>25,'size'=>8], ['kind'=>'pageNumber','text'=>'Page 2 / 2'] ];
        return [$p1,$p2];
    }

    private function buildPdf(array $pages, ?string $jpeg): string
    {
        $objects=[]; $add=function(string $s)use(&$objects):int{$objects[]=$s;return count($objects);};
        $catalog=$add(''); $pagesObj=$add('');
        $font=$add('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>');
        $fontBold=$add('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>');
        $imageObj=null; $imageInfo=$jpeg ? @getimagesizefromstring($jpeg) : false;
        if($jpeg && $imageInfo && $imageInfo['mime']==='image/jpeg') $imageObj=$add('<< /Type /XObject /Subtype /Image /Width '.$imageInfo[0].' /Height '.$imageInfo[1].' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '.strlen($jpeg).' >>'."\nstream\n".$jpeg."\nendstream");
        $pageRefs=[];
        foreach($pages as $index=>$items){$stream=$this->renderPage($items,$imageObj!==null);$content=$add('<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream");$resources='<< /Font << /F1 '.$font.' 0 R /F2 '.$fontBold.' 0 R >>';if($imageObj)$resources.=' /XObject << /Im0 '.$imageObj.' 0 R >>';$resources.=' >>';$page=$add('<< /Type /Page /Parent '.$pagesObj.' 0 R /MediaBox [0 0 595 842] /Resources '.$resources.' /Contents '.$content.' 0 R >>');$pageRefs[]=$page.' 0 R';}
        $objects[$pagesObj-1]='<< /Type /Pages /Kids ['.implode(' ',$pageRefs).'] /Count '.count($pages).' >>';$objects[$catalog-1]='<< /Type /Catalog /Pages '.$pagesObj.' 0 R >>';
        $pdf="%PDF-1.4\n%âãÏÓ\n".self::PDF_ENCODING_MARKER."\n";$offsets=[0];foreach($objects as $i=>$obj){$offsets[]=strlen($pdf);$pdf.=($i+1)." 0 obj\n".$obj."\nendobj\n";}$xref=strlen($pdf);$pdf.="xref\n0 ".(count($objects)+1)."\n0000000000 65535 f \n";for($i=1;$i<=count($objects);$i++)$pdf.=sprintf('%010d 00000 n ',$offsets[$i])."\n";$pdf.='trailer << /Size '.(count($objects)+1).' /Root '.$catalog.' 0 R >>' . "\nstartxref\n$xref\n%%EOF";return $pdf;
    }

    private function renderPage(array $items,bool $hasLogo): string
    {
        $s="BT\n/F1 10 Tf\n";
        foreach($items as $it){$kind=$it['kind'];if($kind==='header'){
            if($hasLogo){$s.="ET\nq\n106 0 0 80 244 748 cm\n/Im0 Do\nQ\nBT\n";}
            $s.=$this->text('ROYAUME DU MAROC',42,805,9,true).$this->text('Université Abdelmalek Essaâdi',42,790,9,true).$this->text('École Nationale des Sciences Appliquées',42,776,8,true).$this->text('Tétouan · Service des Affaires Estudiantines',42,762,7,false);
            $s.=$this->text('UNIVERSITÉ ABDELMALEK ESSAÂDI',420,805,7,true).$this->text('ÉCOLE NATIONALE DES SCIENCES APPLIQUÉES',420,790,6,false).$this->text('TÉTOUAN',420,776,7,true);
            $s.="0.55 w 42 744 m 553 744 l S\nBT\n";
        }elseif($kind==='footer'){$s.="0.6 w 42 90 m 553 90 l S\n".$this->text('Adresse : M’Hannech II · B.P. 2222 · Tétouan · Maroc',42,72,8,false).$this->text('Tél. : 05 39 96 88 02 · Fax : 05 39 99 46 24',42,57,8,false).$this->text('Le présent document est délivré en un seul exemplaire.',105,28,8,true).$this->text('Toute copie doit être certifiée conforme.',155,15,8,false);
        }elseif($kind==='title'){$s.=$this->text($it['text'],($it['align']??'')==='center'?90:($it['x']??60),$it['y']??680,$it['size']??16,$it['bold']??true);}
        elseif($kind==='text'){$s.=$this->text($it['text'],$it['x']??60,$it['y']??700,$it['size']??10,$it['bold']??false);}
        elseif($kind==='article'){$s.=$this->text($it['title'],60,$it['y'],10,true);$wrapped=$this->wrap($it['text'],105);$yy=$it['y']-17;foreach($wrapped as $line){$s.=$this->text($line,60,$yy,8,false);$yy-=12;}}
        elseif($kind==='pageNumber'){$s.=$this->text($it['text'],500,12,7,false);}}
        $s.="ET";return $s;
    }
    private function text(string $value,int $x,int $y,int $size=10,bool $bold=false):string{$value=$this->pdfText($value);return '/'.($bold?'F2':'F1').' '.$size." Tf\n1 0 0 1 $x $y Tm\n<".$value."> Tj\n";}
    private function wrap(string $s,int $limit):array{$words=preg_split('/\s+/u',trim($s))?:[];$lines=[];$line='';foreach($words as $w){$candidate=$line===''?$w:$line.' '.$w;if(strlen(iconv('UTF-8','ISO-8859-1//IGNORE',$candidate)?:$candidate)>$limit&&$line!==''){$lines[]=$line;$line=$w;}else $line=$candidate;}if($line!=='')$lines[]=$line;return $lines;}
    private function pdfText(string $s): string
    {
        // Les polices PDF Helvetica utilisent WinAnsi (CP1252), qui conserve les accents français.
        // La chaîne hexadécimale évite les problèmes de parenthèses, antislashs et octets spéciaux.
        $s = str_replace(["\r","\n","\t"],' ',$s);
        $encoded = iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',$s);
        if ($encoded===false) throw new \RuntimeException('Encodage du texte PDF impossible.');
        return strtoupper(bin2hex($encoded));
    }
}
