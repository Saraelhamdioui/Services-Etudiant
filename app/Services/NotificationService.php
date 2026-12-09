<?php
namespace App\Services;
use App\Core\Database;

/** Enregistre chaque tentative d'envoi et utilise SMTP si configuré, sinon mail() de PHP. */
final class NotificationService
{
    public function __construct(private Database $db) {}

    public function send(string $email,string $subject,string $body,?int $demandeId=null,?int $reclamationId=null,string $category='INFORMATION'): void
    {
        $id=$this->db->insert('INSERT INTO notifications(id_demande,id_reclamation,categorie,destinataire,statut_envoi) VALUES (?,?,?,?,?)',[$demandeId,$reclamationId,$category,$email,'EN_ATTENTE']);
        $sent=false;
        if (filter_var($email,FILTER_VALIDATE_EMAIL)) {
            try {
                $sent = getenv('MAIL_HOST') ? $this->smtpSend($email,$subject,$body) : $this->phpMail($email,$subject,$body);
            } catch (\Throwable $e) { error_log('Envoi e-mail : '.$e->getMessage()); }
        }
        $this->db->execute('UPDATE notifications SET statut_envoi=?,date_envoi=CASE WHEN ?=1 THEN CURRENT_TIMESTAMP ELSE date_envoi END WHERE id_notification=?',[$sent?'ENVOYEE':'ECHEC',$sent?1:0,$id]);
    }

    private function phpMail(string $to,string $subject,string $body): bool
    {
        if (!function_exists('mail')) return false;
        $from=$this->from();
        $headers="MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\nFrom: ".$from;
        return @mail($to,$this->encoded($subject),$body,$headers);
    }

    private function smtpSend(string $to,string $subject,string $body): bool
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
            $headers='From: =?UTF-8?B?'.base64_encode($fromName).'?= <'.$from.">\r\n".'To: <'.$to.">\r\n".'Subject: '.$this->encoded($subject)."\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\nDate: ".date(DATE_RFC2822)."\r\n\r\n";
            $message=$headers.str_replace(["\r\n","\r"],"\n",$body);$message=str_replace("\n","\r\n",$message);$message=preg_replace('/(^|\r\n)\./','$1..',$message);
            fwrite($socket,$message."\r\n.\r\n");$this->smtpRead($socket,[250]);$this->smtpCommand($socket,'QUIT',[221]);return true;
        } finally { fclose($socket); }
    }
    private function smtpCommand($socket,string $command,array $codes): string { fwrite($socket,$command."\r\n");return $this->smtpRead($socket,$codes); }
    private function smtpRead($socket,array $codes): string { $response='';do{$line=fgets($socket,515);if($line===false)throw new \RuntimeException('Réponse SMTP interrompue.');$response.=$line;}while(isset($line[3])&&$line[3]==='-');$code=(int)substr($response,0,3);if(!in_array($code,$codes,true))throw new \RuntimeException('Réponse SMTP inattendue : '.trim($response));return $response; }
    private function encoded(string $s): string { return '=?UTF-8?B?'.base64_encode($s).'?='; }
    private function from(): string { $from=(string)(getenv('MAIL_FROM')?:'no-reply@ensa.local');return filter_var($from,FILTER_VALIDATE_EMAIL)?$from:'no-reply@ensa.local'; }
}
