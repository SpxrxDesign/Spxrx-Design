<?php
    /**
     * Vérification Discord — /fr/Verification/...
     *   /Verification            page (étapes : courriel confirmé → compte Discord → règlement → vérifié)
     *   /Verification/Discord    redirection vers Discord (OAuth2, portée « identify »)
     *   /Verification/Retour     retour de Discord (adresse à enregistrer dans le portail Discord)
     *   /Verification/Valider    (POST) règlement + question anti-robot → le site accepte, le bot donne le rôle
     *   /Verification/Delier     (POST) retirer le lien Discord (impossible une fois vérifié)
     *   /Verification/Statut     (JSON) état actuel, utilisé par la page pendant l'attente du bot
     */
    class ControllerVerification extends Controller {
        private $url;
        private $mgr;

        public function __construct(array $url) {
            Session::start();
            header("X-Robots-Tag: noindex");
            $this->url = array_values(array_slice($url, 1));
            $this->mgr = new DiscordVerificationManager();
            $user = $this->requireVerifiedUser("Verification");
            switch(strtolower($this->url[0] ?? "")) {
                case "": return $this->index($user);
                case "discord": return $this->oauthStart();
                case "retour": return $this->oauthReturn($user);
                case "valider": return $this->accept($user);
                case "delier": return $this->unlink($user);
                case "statut": return $this->status($user);
                default: return $this->notFound();
            }
        }

        private function index(User $user) {
            $row = $this->mgr->forUser((int) $user->get_id());
            // Question anti-robot (calcul simple) + heure d'affichage (un robot qui répond en 1 s est refusé)
            $a = random_int(2, 9); $b = random_int(2, 9);
            Session::set("verif_answer", $a + $b);
            Session::set("verif_shown", time());
            $this->renderClient("Verification", [
                "user" => $user, "row" => $row, "flash" => Session::flash(),
                "configured" => DiscordVerificationManager::configured(),
                "invite" => DiscordVerificationManager::inviteUrl(),
                "avatar" => $row ? DiscordVerificationManager::avatarUrl($row) : null,
                "question" => "$a + $b",
            ], functions::t("Vérification Discord"), "verification");
        }

        // ─── OAuth2 Discord ───
        private function oauthStart() {
            if(!DiscordVerificationManager::configured()) {
                Session::flash("error", "La connexion avec Discord n'est pas encore configurée. Réessaie plus tard.");
                functions::redirectTo("Verification");
            }
            $state = bin2hex(random_bytes(16));
            Session::set("discord_state", $state);
            header("Location: https://discord.com/oauth2/authorize?".http_build_query([
                "client_id" => DISCORD_CLIENT_ID, "response_type" => "code", "scope" => "identify",
                "redirect_uri" => DiscordVerificationManager::redirectUri(), "state" => $state, "prompt" => "consent",
            ]));
            die();
        }

        private function oauthReturn(User $user) {
            $state = (string) Session::get("discord_state");
            Session::remove("discord_state");
            $code = (string) ($_GET["code"] ?? "");
            if(isset($_GET["error"])) { Session::flash("error", "Connexion avec Discord annulée."); functions::redirectTo("Verification"); }
            if($state === "" || !hash_equals($state, (string) ($_GET["state"] ?? "")) || $code === "") {
                Session::flash("error", "La connexion avec Discord a expiré, réessaie.");
                functions::redirectTo("Verification");
            }
            $token = $this->http("POST", "https://discord.com/api/oauth2/token", http_build_query([
                "client_id" => DISCORD_CLIENT_ID, "client_secret" => DISCORD_CLIENT_SECRET, "grant_type" => "authorization_code",
                "code" => $code, "redirect_uri" => DiscordVerificationManager::redirectUri(),
            ]), ["Content-Type: application/x-www-form-urlencoded"]);
            $me = !empty($token["access_token"]) ? $this->http("GET", "https://discord.com/api/users/@me", null, ["Authorization: Bearer ".$token["access_token"]]) : null;
            if(empty($me["id"]) || !preg_match('/^\d{5,25}$/', (string) $me["id"])) {
                Session::flash("error", "Discord n'a pas répondu correctement. Réessaie dans un instant.");
                functions::redirectTo("Verification");
            }
            $name = (string) ($me["global_name"] ?? "") !== "" ? $me["global_name"] : (string) ($me["username"] ?? "Discord");
            $res = $this->mgr->link((int) $user->get_id(), (string) $me["id"], $name, !empty($me["avatar"]) && preg_match('/^[a-z0-9_]+$/i', (string) $me["avatar"]) ? $me["avatar"] : null);
            if($res === "ok" && ($np = DiscordLogin::normalize($me))) $this->mgr->saveProfile((int) $user->get_id(), $np);
            if($res === "taken") Session::flash("error", "Ce compte Discord est déjà lié à un autre compte du site.");
            elseif($res === "locked") Session::flash("error", "Ton compte est déjà vérifié avec un autre compte Discord. Écris-nous si tu dois le changer.");
            else Session::flash("success", "Compte Discord lié. Il reste à accepter le règlement.");
            functions::redirectTo("Verification");
        }

        /** Requête HTTP (cURL) → tableau JSON ou null */
        private function http(string $method, string $url, ?string $body, array $headers) : ?array {
            $ch = curl_init($url);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 12, CURLOPT_HTTPHEADER => array_merge($headers, ["User-Agent: SpxrxDesign-Site/1.0"])]);
            if($method === "POST") { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, $body); }
            $out = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $json = is_string($out) ? json_decode($out, true) : null;
            if($code >= 400 || !is_array($json)) { error_log("SpxrxDesign OAuth Discord: HTTP $code"); return null; }
            return $json;
        }

        // ─── Acceptation ───
        private function accept(User $user) {
            if(!$this->isPost()) functions::redirectTo("Verification");
            $row = $this->mgr->forUser((int) $user->get_id());
            $shown = (int) Session::get("verif_shown");
            $error = null;
            if(!Session::checkCsrf($_POST["csrf"] ?? null)) $error = "La page a expiré, réessaie.";
            elseif(!$row || $row["status"] !== "linked") $error = "Lie d'abord ton compte Discord.";
            elseif(!empty($_POST["website"]) || $shown === 0 || time() - $shown < 4) $error = "Vérification impossible. Réessaie dans quelques secondes.";
            elseif(empty($_POST["rules"])) $error = "Tu dois accepter le règlement.";
            elseif((int) ($_POST["answer"] ?? -1) !== (int) Session::get("verif_answer")) $error = "Mauvaise réponse à la question.";
            if($error) { Session::flash("error", $error); functions::redirectTo("Verification"); }
            $this->mgr->accept((int) $user->get_id());
            Session::flash("success", "Vérification acceptée ! Le bot te donne ton rôle sur Discord dans quelques secondes.");
            functions::redirectTo("Verification");
        }

        private function unlink(User $user) {
            if($this->isPost() && Session::checkCsrf($_POST["csrf"] ?? null)) {
                if($this->mgr->unlink((int) $user->get_id())) Session::flash("success", "Compte Discord retiré.");
                else Session::flash("error", "Impossible de retirer un compte déjà vérifié.");
            }
            functions::redirectTo("Verification");
        }

        private function status(User $user) {
            header("Content-Type: application/json");
            header("Cache-Control: no-store");
            $row = $this->mgr->forUser((int) $user->get_id());
            die(json_encode(["status" => $row["status"] ?? "none", "tries" => (int) ($row["attempts"] ?? 0)]));
        }
    }
