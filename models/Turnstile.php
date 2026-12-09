<?php
/**
 * Captcha Cloudflare Turnstile sur les formulaires sensibles (création de compte, connexion, mot de passe oublié,
 * demandes, avis, connexion admin). Clés : TURNSTILE_SITE_KEY / TURNSTILE_SECRET_KEY dans defines.php.
 * Clés vides = captcha désactivé (le site marche comme avant).
 *   Vue :        <?= Turnstile::widget() ?>   (dans le <form>, avant le bouton)
 *   Contrôleur : if(!Turnstile::check()) $error = Turnstile::ERROR;
 */
class Turnstile {
    public const ERROR = "Vérification anti-robot échouée. Coche la case et réessaie.";
    private static $scriptAdded = false;

    public static function enabled() : bool {
        return defined("TURNSTILE_SITE_KEY") && TURNSTILE_SITE_KEY !== "" && defined("TURNSTILE_SECRET_KEY") && TURNSTILE_SECRET_KEY !== "";
    }

    /** Le widget (+ le script de Cloudflare, une seule fois par page) */
    public static function widget(string $action = "") : string {
        if(!self::enabled()) return "";
        $lang = defined("LANGUAGE") ? LANGUAGE : "fr";
        $html = '<div class="cf-turnstile" data-sitekey="'.functions::e(TURNSTILE_SITE_KEY).'" data-language="'.functions::e($lang).'"'
            .' data-theme="auto" data-size="flexible"'.($action !== "" ? ' data-action="'.functions::e($action).'"' : '').'></div>';
        if(!self::$scriptAdded) {
            self::$scriptAdded = true;
            // Suit le mode clair / sombre choisi sur le site (bouton lune/soleil)
            $html .= '<script>document.querySelectorAll(".cf-turnstile").forEach(function(e){e.setAttribute("data-theme",document.documentElement.getAttribute("data-theme")==="dark"?"dark":"light")})</script>'
                .'<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>';
        }
        return $html;
    }

    /** Vérifie la réponse du formulaire auprès de Cloudflare. Toujours vrai si le captcha est désactivé. */
    public static function check() : bool {
        if(!self::enabled()) return true;
        $token = is_string($_POST["cf-turnstile-response"] ?? null) ? $_POST["cf-turnstile-response"] : "";
        if($token === "" || strlen($token) > 2048) return false;
        if(!function_exists("curl_init")) { error_log("SpxrxDesign Turnstile: extension cURL absente"); return false; }
        $ch = curl_init("https://challenges.cloudflare.com/turnstile/v0/siteverify");
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_POSTFIELDS => http_build_query(["secret" => TURNSTILE_SECRET_KEY, "response" => $token, "remoteip" => functions::ip()]),
        ]);
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        // Un captcha activé doit être validé : une panne ne contourne pas la protection.
        if($raw === false || $code === 0 || $code >= 500) { error_log("SpxrxDesign Turnstile: Cloudflare injoignable ($code)"); return false; }
        $data = json_decode((string) $raw, true);
        if(empty($data["success"])) error_log("SpxrxDesign Turnstile refusé: ".implode(",", (array) ($data["error-codes"] ?? [])));
        return !empty($data["success"]);
    }
}
