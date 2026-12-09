<?php
// Migration additive et idempotente : champs nécessaires aux modèles administratifs Yasmine.
if (PHP_SAPI !== 'cli') exit(1);
$configFile=dirname(__DIR__).'/config/database.php';
if(!is_file($configFile)){fwrite(STDERR,"Configuration config/database.php introuvable. Copiez config/database.example.php vers config/database.php.\n");exit(1);}
$c=require $configFile;
$pdo=new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',$c['host'],$c['port'],$c['database']),$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$definitions=[
 ['SCOLARITE','annee_universitaire','Année universitaire','SELECT',1],
 ['SCOLARITE','annee_etude','Année d’étude','TEXTE',1],
 ['CONVENTION','entreprise','Nom de l’entreprise d’accueil','TEXTE',1],
 ['CONVENTION','adresse_entreprise','Adresse de l’entreprise','TEXTE',1],
 ['CONVENTION','telephone_entreprise','Téléphone de l’entreprise','TEXTE',0],
 ['CONVENTION','email_entreprise','E-mail de l’entreprise','TEXTE',0],
];
$findType=$pdo->prepare('SELECT id_type_document FROM types_documents WHERE code=?');
$findField=$pdo->prepare('SELECT id_champ FROM champs_types_documents WHERE id_type_document=? AND code_champ=?');
$insert=$pdo->prepare('INSERT INTO champs_types_documents(id_type_document,code_champ,libelle,type_valeur,obligatoire) VALUES (?,?,?,?,?)');
foreach($definitions as [$code,$field,$label,$type,$required]){
 $findType->execute([$code]);$typeRow=$findType->fetch();if(!$typeRow)throw new RuntimeException('Type de document absent : '.$code);
 $findField->execute([$typeRow['id_type_document'],$field]);if(!$findField->fetch())$insert->execute([$typeRow['id_type_document'],$field,$label,$type,$required]);
}
$models=[[ 'SCOLARITE','Attestation de scolarité'],['REUSSITE','Attestation de réussite'],['NOTES','Relevé de notes'],['CONVENTION','Convention de stage']];
$findModel=$pdo->prepare('SELECT id_modele FROM modeles_documents WHERE id_type_document=?');
$insertModel=$pdo->prepare('INSERT INTO modeles_documents(id_type_document,nom,chemin_modele,version_modele) VALUES (?,?,?,?)');
foreach($models as [$code,$name]){$findType->execute([$code]);$typeRow=$findType->fetch();$findModel->execute([$typeRow['id_type_document']]);if(!$findModel->fetch())$insertModel->execute([$typeRow['id_type_document'],$name,'templates/pdf/'.$code.'.php','2']);}
echo "Migration Yasmine terminée : champs des attestations et de la convention + 4 modèles enregistrés.\n";
