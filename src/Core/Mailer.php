<?php

declare(strict_types=1);

namespace App\Core;

use PHPMailer\PHPMailer\PHPMailer;

//MAIL_MODE=log , le mail est écrit dans var/mails (dev) / MAIL_MODE=brevo : envoi réel par l'API HTTP de Brevo / MAIL_MODE=smtp : envoi réel avec PHPMailer
final class Mailer
{
    private static function nettoyer(string $t): string
    {
        //empêche l'injection d'en-têtes (retours à la ligne)
        return trim(str_replace(["\r", "\n"], ' ', $t));
    }

    public static function send(string $to, string $sujet, string $texte, ?string $replyTo = null): void
    {
        $to = self::nettoyer($to);
        $sujet = self::nettoyer($sujet);
        $from = Env::get('MAIL_FROM', 'no-reply@vite-gourmand.fr');
        try {
            if (Env::get('MAIL_MODE', 'log') === 'brevo') {
                $corps = [
                    'sender' => ['name' => 'Vite & Gourmand', 'email' => $from],
                    'to' => [['email' => $to]],
                    'subject' => $sujet,
                    'textContent' => $texte,
                ];
                if ($replyTo !== null) {
                    $corps['replyTo'] = ['email' => self::nettoyer($replyTo)];
                }
                $ch = curl_init('https://api.brevo.com/v3/smtp/email');
                curl_setopt_array($ch, [
                    CURLOPT_POST => true,
                    CURLOPT_HTTPHEADER => [
                        'accept: application/json',
                        'content-type: application/json',
                        'api-key: ' . Env::get('BREVO_API_KEY'),
                    ],
                    CURLOPT_POSTFIELDS => json_encode($corps),
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 10,
                ]);
                $rep = curl_exec($ch);
                $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($code < 200 || $code >= 300) {
                    throw new \RuntimeException('Brevo HTTP ' . $code . ' ' . $rep);
                }
                return;
            }
            if (Env::get('MAIL_MODE', 'log') === 'smtp') {
                $m = new PHPMailer(true);
                $m->isSMTP();
                $m->Timeout = 10;
                $m->Host = Env::get('SMTP_HOST');
                $m->Port = (int) Env::get('SMTP_PORT', '587');
                $m->SMTPAuth = true;
                $m->Username = Env::get('SMTP_USER');
                $m->Password = Env::get('SMTP_PASS');
                $m->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $m->CharSet = 'UTF-8';
                $m->setFrom($from, 'Vite & Gourmand');
                $m->addAddress($to);
                if ($replyTo !== null) {
                    $m->addReplyTo(self::nettoyer($replyTo));
                }
                $m->Subject = $sujet;
                $m->Body = $texte;
                $m->send();
                return;
            }
            $dossier = dirname(__DIR__, 2) . '/var/mails';
            if (!is_dir($dossier)) {
                @mkdir($dossier, 0775, true);
            }
            $contenu = "À : $to\nDe : $from\nSujet : $sujet\n\n$texte\n";
            file_put_contents($dossier . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.txt', $contenu);
        } catch (\Throwable $e) {
            //un mail qui échoue ne doit pas faire échouer la commande
            Log::error('Mail : ' . $e->getMessage());
        }
    }
}
