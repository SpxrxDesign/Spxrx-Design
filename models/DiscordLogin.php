<?php
/**
 * Connexion / inscription avec Discord (OAuth2, portées « identify email »).
 *
 *  - Discord déjà lié à un compte du site        → connexion, profil rafraîchi (nom, avatar, bannière)
 *  - Courriel Discord (confirmé) = courriel d'un compte du site → les deux sont COMBINÉS en un seul compte
 *  - Sinon                                        → nouveau compte créé (courriel déjà confirmé par Discord)
 *
 * Le lien compte ↔ Discord vit dans `discord_verifications` (même table que la vérification des clients),
 * donc la page « Vérification Discord » et le bot continuent de marcher sans changement.
 */
class DiscordLogin {
    private const API = "https://discord.com/api/v10";
    private const CDN = "https://cdn.discordapp.com";

    public static function configured() : bool {
        return DiscordVerificationManager::configured();
    }

    /** Adresse de retour OAuth : fixe, à enregistrer telle quelle dans le portail Discord (OAuth2 → Redirects) */
    public static function redirectUri() : string {
        return rtrim(SITE_URL, "/")."/fr/Compte/DiscordRetour";
    }

    public static function authorizeUrl(string $state) : string {
        return "https://discord.com/oauth2/authorize?".http_build_query([
            "client_id" => DISCORD_CLIENT_ID, "response_type" => "code", "scope" => "identify email",
            "redirect_uri" => self::redirectUri(), "state" => $state, "prompt" => "none",
        ]);
    }

    // ─── Appels Discord ───

    /** Requête HTTP (cURL) → [code HTTP, JSON ou null] */
    private static function http(string $method, string $url, ?string $body, array $headers) : array {
        if(!function_exists("curl_init")) return [0, null];
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 12, CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HTTPHEADER => array_merge($headers, ["User-Agent: SpxrxDesign-Site/1.0"])]);
        if($method === "POST") { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, $body); }
        $out = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $json = is_string($out) ? json_decode($out, true) : null;
        if($code >= 400 || !is_array($json)) { error_log("SpxrxDesign OAuth Discord: HTTP $code"); return [$code, null]; }
        return [$code, $json];
    }

    /** Code OAuth → profil Discord normalisé (ou null) */
    public static function profileFromCode(string $code) : ?array {
        [, $token] = self::http("POST", self::API."/oauth2/token", http_build_query([
            "client_id" => DISCORD_CLIENT_ID, "client_secret" => DISCORD_CLIENT_SECRET, "grant_type" => "authorization_code",
            "code" => $code, "redirect_uri" => self::redirectUri(),
        ]), ["Content-Type: application/x-www-form-urlencoded"]);
        if(empty($token["access_token"])) return null;
        [, $me] = self::http("GET", self::API."/users/@me", null, ["Authorization: Bearer ".$token["access_token"]]);
        return $me ? self::normalize($me) : null;
    }

    /** Profil à jour via le bot (sans que la personne ait à se reconnecter à Discord) */
    public static function profileFromBot(string $discordId) : ?array {
        if(!preg_match('/^\d{5,25}$/', $discordId) || DiscordConfig::token() === "") return null;
        [$code, $me] = Discord::api("GET", "/users/".$discordId);
        return $code === 200 && is_array($me) ? self::normalize($me) : null;
    }

    /** Réponse brute de Discord → champs sûrs (identifiants et hash vérifiés) */
    public static function normalize(array $me) : ?array {
        $id = (string) ($me["id"] ?? "");
        if(!preg_match('/^\d{5,25}$/', $id)) return null;
        $hash = fn($k) => !empty($me[$k]) && preg_match('/^[a-z0-9_]{1,80}$/i', (string) $me[$k]) ? (string) $me[$k] : null;
        $name = trim((string) ($me["global_name"] ?? "")) !== "" ? (string) $me["global_name"] : (string) ($me["username"] ?? "Discord");
        $email = mb_strtolower(trim((string) ($me["email"] ?? "")));
        return [
            "id" => $id,
            "name" => mb_substr($name, 0, 80),
            "avatar" => $hash("avatar"),
            "banner" => $hash("banner"),
            "accent" => isset($me["accent_color"]) && is_int($me["accent_color"]) && $me["accent_color"] >= 0 && $me["accent_color"] <= 0xFFFFFF ? $me["accent_color"] : null,
            // Le courriel ne sert que s'il est confirmé côté Discord (sinon n'importe qui pourrait prendre un compte)
            "email" => !empty($me["verified"]) && filter_var($email, FILTER_VALIDATE_EMAIL) && mb_strlen($email) <= 190 ? $email : null,
        ];
    }

    // ─── Images ───

    public static function avatarUrl(array $row, int $size = 128) : ?string {
        if(empty($row["discord_avatar"]) || empty($row["discord_id"])) return null;
        $ext = strpos($row["discord_avatar"], "a_") === 0 ? "gif" : "png";
        return self::CDN."/avatars/".rawurlencode($row["discord_id"])."/".rawurlencode($row["discord_avatar"]).".$ext?size=$size";
    }

    public static function bannerUrl(array $row, int $size = 600) : ?string {
        if(empty($row["discord_banner"]) || empty($row["discord_id"])) return null;
        $ext = strpos($row["discord_banner"], "a_") === 0 ? "gif" : "png";
        return self::CDN."/banners/".rawurlencode($row["discord_id"])."/".rawurlencode($row["discord_banner"]).".$ext?size=$size";
    }

    /** Couleur d'accent du profil Discord (« #rrggbb »), ou null */
    public static function accentColor(array $row) : ?string {
        return isset($row["discord_accent"]) && $row["discord_accent"] !== null ? sprintf("#%06x", (int) $row["discord_accent"]) : null;
    }

    /** Ce que les pages affichent pour un client : nom, avatar, bannière, couleur (null si pas de Discord lié) */
    public static function cardFor(int $userId) : ?array {
        try { $row = (new DiscordVerificationManager())->forUser($userId); } catch(Throwable $e) { return null; }
        if(!$row || ($row["discord_id"] ?? "") === "" || strpos((string) $row["discord_id"], "supprime-") === 0) return null;
        return [
            "name" => $row["discord_name"], "status" => $row["status"], "synced_at" => $row["synced_at"] ?? null,
            "avatar" => self::avatarUrl($row, 96), "banner" => self::bannerUrl($row, 1024), "accent" => self::accentColor($row),
        ];
    }

    // ─── Rafraîchissement ───

    /** Remet à jour nom / avatar / bannière d'un client via le bot (au plus 1×/minute par compte). À appeler après une connexion. */
    public static function refreshFromBot(int $userId) : void {
        $mgr = new DiscordVerificationManager();
        $row = $mgr->forUser($userId);
        if(!$row || strpos((string) $row["discord_id"], "supprime-") === 0) return;
        if(!empty($row["synced_at"]) && time() - strtotime((string) $row["synced_at"]) < 60) return;
        $p = self::profileFromBot((string) $row["discord_id"]);
        if($p) $mgr->saveProfile($userId, $p);
    }

    /** Mise à jour quotidienne (cron.php) : quelques profils par passage, pour ne jamais bousculer l'API Discord */
    public static function refreshStale(int $limit = 25) : int {
        $mgr = new DiscordVerificationManager();
        $n = 0;
        foreach($mgr->staleProfiles($limit) as $row) {
            $p = self::profileFromBot((string) $row["discord_id"]);
            if($p) { $mgr->saveProfile((int) $row["user_id"], $p); $n++; }
            else $mgr->touchSync((int) $row["user_id"]);
            usleep(300000);
        }
        return $n;
    }

    // ─── Connexion / inscription / fusion ───

    /**
     * Trouve, combine ou crée le compte du site pour ce profil Discord.
     * @return array [User|null, string état, string|null message d'erreur]
     *   état : « login » (déjà lié), « merged » (combiné avec un compte existant), « created » (nouveau compte)
     */
    public static function loginOrRegister(array $p) : array {
        $mgr = new DiscordVerificationManager();
        $um = new UserManager();

        // 1) Ce Discord est déjà lié à un compte
        $row = $mgr->byDiscordId($p["id"]);
        if($row) {
            $user = $um->getUser((int) $row["user_id"]);
            if($user) {
                // Son courriel Discord confirmé est le même que celui du site → on peut le considérer confirmé
                if(!$user->isVerified() && $p["email"] !== null && $p["email"] === mb_strtolower((string) $user->get_email())) {
                    $um->update((int) $user->get_id(), ["email_verified_at" => date("Y-m-d H:i:s"), "verify_token_hash" => null]);
                    $user = $um->getUser((int) $user->get_id());
                }
                $mgr->saveProfile((int) $user->get_id(), $p);
                $mgr->regrantRole((int) $user->get_id());   // déjà vérifié : le bot redonne le rôle client si besoin
                return [$user, "login", null];
            }
        }

        // 2) Pas de compte lié : il faut un courriel confirmé par Discord pour créer ou combiner
        if($p["email"] === null) {
            return [null, "", "Discord n'a pas donné de courriel confirmé. Confirme ton courriel dans les paramètres de Discord, puis réessaie."];
        }

        $existing = $um->getByEmail($p["email"]);
        if($existing) {
            // 2a) Compte du site avec le même courriel → on combine
            $other = $mgr->forUser((int) $existing->get_id());
            if($other && $other["discord_id"] !== $p["id"] && strpos((string) $other["discord_id"], "supprime-") !== 0) {
                return [null, "", "Ce compte du site est déjà lié à un autre compte Discord. Connecte-toi avec ton mot de passe."];
            }
            if(!$existing->isVerified()) {
                // Compte jamais confirmé : quelqu'un a pu l'ouvrir avec ce courriel sans en être le propriétaire.
                // Le vrai propriétaire arrive avec Discord → on confirme le courriel ET on change le mot de passe.
                $um->update((int) $existing->get_id(), [
                    "email_verified_at" => date("Y-m-d H:i:s"), "verify_token_hash" => null,
                    "password_hash" => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), "password_set" => 0,
                ]);
            }
            $res = $mgr->link((int) $existing->get_id(), $p["id"], $p["name"], $p["avatar"]);
            if($res !== "ok") return [null, "", "Impossible de combiner avec ce compte. Écris-nous."];
            $mgr->saveProfile((int) $existing->get_id(), $p);
            $mgr->regrantRole((int) $existing->get_id());
            return [$um->getUser((int) $existing->get_id()), "merged", null];
        }

        // 2b) Aucun compte : on en crée un (courriel déjà confirmé par Discord, mot de passe aléatoire)
        try {
            $id = $um->create(mb_substr($p["name"], 0, 120), $p["email"], bin2hex(random_bytes(24)), functions::lang());
            $um->update($id, ["email_verified_at" => date("Y-m-d H:i:s"), "password_set" => 0]);
        } catch(Throwable $e) {
            error_log("SpxrxDesign création compte Discord : ".$e->getMessage());
            return [null, "", "Impossible de créer le compte pour le moment. Réessaie dans un instant."];
        }
        $res = $mgr->link($id, $p["id"], $p["name"], $p["avatar"]);
        if($res !== "ok") return [null, "", "Ce compte Discord est déjà lié à un autre compte du site."];
        $mgr->saveProfile($id, $p);
        return [$um->getUser($id), "created", null];
    }
}
