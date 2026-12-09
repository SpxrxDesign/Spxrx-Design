<?php
require_once __DIR__."/lib/PHPMailer/Exception.php";
require_once __DIR__."/lib/PHPMailer/PHPMailer.php";
require_once __DIR__."/lib/PHPMailer/SMTP.php";

use PHPMailer\PHPMailer\PHPMailer;

/** Envoi des courriels (SMTP de Plesk via PHPMailer, ou mail() de PHP si SMTP_HOST est vide) */
class Mailer {
    /** @return bool true si le courriel est parti */
    public static function send(string $to, string $subject, string $html, string $text, ?string $replyTo = null) : bool {
        if(!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
        $mail = new PHPMailer(true);
        try {
            $mail->CharSet = "UTF-8";
            if(SMTP_HOST !== "") {
                $mail->isSMTP();
                $mail->Host = SMTP_HOST;
                $mail->Port = (int) SMTP_PORT;
                $mail->SMTPAuth = SMTP_USER !== "";
                $mail->Username = SMTP_USER;
                $mail->Password = SMTP_PASS;
                if(SMTP_SECURE === "ssl") $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                elseif(SMTP_SECURE === "tls") $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                else { $mail->SMTPSecure = ""; $mail->SMTPAutoTLS = false; }
                $mail->Timeout = 10;
            } else {
                $mail->isMail();
            }
            $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
            $mail->addAddress($to);
            if($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $mail->addReplyTo($replyTo);
            $mail->Subject = $subject;
            $mail->isHTML(true);
            $mail->Body = $html;
            $mail->AltBody = $text;
            return $mail->send();
        } catch(\Throwable $e) {
            error_log("SpxrxDesign mail: ".$mail->ErrorInfo." ".$e->getMessage());
            return false;
        }
    }

    /**
     * Gabarit HTML aux couleurs du site.
     * $lines = paragraphes (texte brut, échappé ici), $quote = extrait du message (optionnel).
     */
    public static function template(string $lang, string $title, array $lines, string $buttonLabel, string $buttonUrl, ?string $quote = null) : array {
        $e = fn($s) => htmlspecialchars($s, ENT_QUOTES, "UTF-8");
        $p = "";
        foreach($lines as $l) $p .= '<p style="margin:0 0 16px;font-size:16px;line-height:1.6;color:#45454F">'.nl2br($e($l)).'</p>';
        $q = $quote !== null && trim($quote) !== ""
            ? '<div style="margin:0 0 24px;padding:16px 18px;background:#FFF0F7;border-left:4px solid #FF4DA6;border-radius:10px;font-size:15px;line-height:1.6;color:#0B0B0F">'.nl2br($e(mb_strimwidth(trim($quote), 0, 400, "…"))).'</div>'
            : "";
        $foot = $lang === "en" ? "You're receiving this email because you have an account on" : "Tu reçois ce courriel parce que tu as un compte sur";
        $site = parse_url(SITE_URL, PHP_URL_HOST) ?: "SpxrxDesign";
        $html = '<!DOCTYPE html><html lang="'.$e($lang).'"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>
<body style="margin:0;padding:0;background:#F6F6F8;font-family:Helvetica,Arial,sans-serif">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F6F6F8;padding:32px 12px"><tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#FFFFFF;border-radius:18px;overflow:hidden">
<tr><td style="background:#0B0B0F;padding:22px 28px;color:#FFFFFF;font-size:20px;font-weight:800;letter-spacing:.04em">SPXRX<span style="color:#FF4DA6">DESIGN</span></td></tr>
<tr><td style="padding:32px 28px 12px">
<h1 style="margin:0 0 18px;font-size:22px;line-height:1.25;color:#0B0B0F">'.$e($title).'</h1>'.$p.$q.'
<a href="'.$e($buttonUrl).'" style="display:inline-block;background:#FF4DA6;color:#0B0B0F;text-decoration:none;font-weight:700;font-size:16px;padding:14px 26px;border-radius:999px">'.$e($buttonLabel).'</a>
<p style="margin:20px 0 0;font-size:13px;color:#8A8A94;word-break:break-all">'.$e($buttonUrl).'</p>
</td></tr>
<tr><td style="padding:24px 28px;font-size:12px;color:#8A8A94;border-top:1px solid #ECECF0">'.$e($foot).' '.$e($site).'.</td></tr>
</table></td></tr></table></body></html>';
        $text = $title."\n\n".implode("\n\n", $lines).($quote ? "\n\n« ".trim($quote)." »" : "")."\n\n".$buttonLabel." : ".$buttonUrl."\n";
        return [$html, $text];
    }
}
