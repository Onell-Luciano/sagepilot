<?php

declare(strict_types=1);

namespace SagePilot\Service;

use PHPMailer\PHPMailer\PHPMailer;
use SagePilot\Core\Config;

/** Envoi d'e-mails via SMTP (Mailpit en démonstration : http://localhost:8025). */
final class Mailer
{
    public function __construct(private readonly Config $config)
    {
    }

    /**
     * @param list<string>               $destinataires
     * @param array<string, string>      $piecesJointes nom => contenu binaire
     */
    public function envoyer(array $destinataires, string $sujet, string $html, array $piecesJointes = []): void
    {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $this->config->get('SMTP_HOST', 'mailpit');
        $mail->Port = $this->config->int('SMTP_PORT', 1025);
        $mail->SMTPAuth = $this->config->get('SMTP_USER') !== '';
        if ($mail->SMTPAuth) {
            $mail->Username = $this->config->get('SMTP_USER');
            $mail->Password = $this->config->get('SMTP_PASSWORD');
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            $mail->SMTPAutoTLS = false;
        }
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->setFrom($this->config->get('MAIL_FROM', 'sagepilot@sagepilot.local'), 'SagePilot');
        foreach ($destinataires as $d) {
            $mail->addAddress($d);
        }
        $mail->Subject = $sujet;
        $mail->isHTML(true);
        $mail->Body = $html;
        $mail->AltBody = trim(html_entity_decode(strip_tags(str_replace(['<br>', '</p>', '</li>'], "\n", $html))));
        foreach ($piecesJointes as $nom => $contenu) {
            $mail->addStringAttachment($contenu, $nom);
        }
        $mail->send();
    }
}
