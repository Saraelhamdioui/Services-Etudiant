<?php
namespace App\Services;
use App\Core\Database;

/** Enregistre chaque tentative d'envoi et utilise SMTP si configuré, sinon mail() de PHP. */
final class NotificationService
{
    public function __construct(private Database $db) {}

    public function send(string $email,string $subject,string $body,?int $demandeId=null,?int $reclamationId=null,string $category='INFORMATION',?string $pdfPath=null,?string $pdfName=null): void
    {
        $id=$this->db->insert('INSERT INTO notifications(id_demande,id_reclamation,categorie,destinataire,statut_envoi) VALUES (?,?,?,?,?)',[$demandeId,$reclamationId,$category,$email,'EN_ATTENTE']);
        $sent=false;
        if (filter_var($email,FILTER_VALIDATE_EMAIL)) {
            try {
                [$mimeHeaders,$mimeBody]=$this->mime($body,$pdfPath,$pdfName);
                $sent = getenv('MAIL_HOST') ? $this->smtpSend($email,$subject,$mimeHeaders,$mimeBody) : $this->phpMail($email,$subject,$mimeHeaders,$mimeBody);
            } catch (\Throwable $e) { error_log('Envoi e-mail : '.$e->getMessage()); }
        }
        $this->db->execute('UPDATE notifications SET statut_envoi=?,date_envoi=CASE WHEN ?=1 THEN CURRENT_TIMESTAMP ELSE date_envoi END WHERE id_notification=?',[$sent?'ENVOYEE':'ECHEC',$sent?1:0,$id]);
    }

    /** MIME partagé par SMTP et mail(), pièce jointe facultative. */
    private function mime(string $body,?string $pdfPath=null,?string $pdfName=null): array
    {
        $textHeaders="Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64";
        $text=chunk_split(base64_encode($body),76,"\r\n");
        if ($pdfPath===null) return ["MIME-Version: 1.0\r\n".$textHeaders,$text];

        $root=realpath(dirname(__DIR__,2).'/storage/documents');
        $path=realpath($pdfPath);
        if ($root===false || $path===false || !str_starts_with($path,$root.DIRECTORY_SEPARATOR) || !is_file($path) || !is_readable($path)) {
            throw new \RuntimeException('Pièce jointe PDF indisponible.');
        }
        $size=filesize($path);
        if ($size===false || $size<5 || $size>10*1024*1024) throw new \RuntimeException('Taille de la pièce jointe PDF invalide.');
        $bytes=file_get_contents($path);
        if ($bytes===false || !str_starts_with($bytes,'%PDF-')) throw new \RuntimeException('Pièce jointe PDF invalide.');
        $name=$pdfName??basename($path);
        if (!preg_match('/^[A-Za-z0-9_-]{1,100}\.pdf$/D',$name)) $name='document.pdf';
        $boundary='ensa_'.bin2hex(random_bytes(18));
        $headers="MIME-Version: 1.0\r\nContent-Type: multipart/mixed; boundary=\"".$boundary."\"";
        $content="--".$boundary."\r\n".$textHeaders."\r\n\r\n".$text
            ."--".$boundary."\r\nContent-Type: application/pdf; name=\"".$name."\"\r\n"
            ."Content-Disposition: attachment; filename=\"".$name."\"\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            .chunk_split(base64_encode($bytes),76,"\r\n")."--".$boundary."--\r\n";
        return [$headers,$content];
    }

    private function phpMail(string $to,string $subject,string $mimeHeaders,string $body): bool
    {
        if (!function_exists('mail')) return false;
        $headers=$mimeHeaders."\r\nFrom: ".$this->from();
        return @mail($to,$this->encoded($subject),$body,$headers);
    }

    private function smtpSend(string $to,string $subject,string $mimeHeaders,string $body): bool
    {
        $host=(string)getenv('MAIL_HOST');$port=(int)(getenv('MAIL_PORT')?:587);$encryption=strtolower((string)(getenv('MAIL_ENCRYPTION')?:'tls'));
        $remote=($encryption==='ssl'?'ssl://':'').$host.':'.$port;
        $socket=@stream_socket_client($remote,$errno,$errstr,15,STREAM_CLIENT_CONNECT);
        if(!$socket)throw new \RuntimeException('Connexion SMTP impossible : '.$errstr.' ('.$errno.')');
        stream_set_timeout($socket,15);
        try {
            $this->smtpRead($socket,[220]);$this->smtpCommand($socket,'EHLO localhost',[250]);
            if($encryption==='tls'){$this->smtpCommand($socket,'STARTTLS',[220]);if(!stream_socket_enable_crypto($socket,true,STREAM_CRYPTO_METHOD_TLS_CLIENT))throw new \RuntimeException('Négociation TLS impossible.');$this->smtpCommand($socket,'EHLO localhost',[250]);}
            $username=(string)getenv('MAIL_USERNAME');$password=(string)getenv('MAIL_PASSWORD');
            if($username!==''){$this->smtpCommand($socket,'AUTH LOGIN',[334]);$this->smtpCommand($socket,base64_encode($username),[334]);$this->smtpCommand($socket,base64_encode($password),[235]);}
            $from=(string)(getenv('MAIL_FROM')?:$username);if(!filter_var($from,FILTER_VALIDATE_EMAIL))throw new \RuntimeException('MAIL_FROM doit contenir une adresse valide.');
            $this->smtpCommand($socket,'MAIL FROM:<'.$from.'>',[250]);$this->smtpCommand($socket,'RCPT TO:<'.$to.'>',[250,251]);$this->smtpCommand($socket,'DATA',[354]);
            $fromName=(string)(getenv('MAIL_FROM_NAME')?:'ENSA Services');
            $headers='From: =?UTF-8?B?'.base64_encode($fromName).'?= <'.$from.">\r\n".'To: <'.$to.">\r\n".'Subject: '.$this->encoded($subject)."\r\nDate: ".date(DATE_RFC2822)."\r\n".$mimeHeaders."\r\n\r\n";
            $message=$headers.$body;
            $message=preg_replace('/(^|\r\n)\./','$1..',$message);
            $this->writeAll($socket,rtrim($message,"\r\n")."\r\n.\r\n");
            $this->smtpRead($socket,[250]);
            try { $this->smtpCommand($socket,'QUIT',[221]); } catch (\Throwable $e) { /* Message déjà accepté. */ }
            return true;
        } finally { fclose($socket); }
    }
    private function writeAll($socket,string $data): void {
        $offset=0; $length=strlen($data);
        while ($offset<$length) {
            $written=fwrite($socket,substr($data,$offset));
            if ($written===false || $written===0) throw new \RuntimeException('Écriture SMTP interrompue.');
            $offset+=$written;
        }
    }
    private function smtpCommand($socket,string $command,array $codes): string { $this->writeAll($socket,$command."\r\n");return $this->smtpRead($socket,$codes); }
    private function smtpRead($socket,array $codes): string { $response='';do{$line=fgets($socket,515);if($line===false)throw new \RuntimeException('Réponse SMTP interrompue.');$response.=$line;}while(isset($line[3])&&$line[3]==='-');$code=(int)substr($response,0,3);if(!in_array($code,$codes,true))throw new \RuntimeException('Réponse SMTP inattendue : '.trim($response));return $response; }
    private function encoded(string $s): string { return '=?UTF-8?B?'.base64_encode($s).'?='; }
    private function from(): string { $from=(string)(getenv('MAIL_FROM')?:'no-reply@ensa.local');return filter_var($from,FILTER_VALIDATE_EMAIL)?$from:'no-reply@ensa.local'; }
}
