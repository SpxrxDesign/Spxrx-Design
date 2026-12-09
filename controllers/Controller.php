<?php
    class Controller {
        protected $settings = null;

        /** Données communes à toutes les pages publiques (textes, réseaux, prix) */
        protected function settings() : array {
            if($this->settings === null) $this->settings = (new SettingManager())->getAllSafe();
            return $this->settings;
        }

        /** Affiche une vue du site public dans le template */
        protected function render(string $view, array $data = [], ?string $title = null, string $active = "") {
            header("Cache-Control: private, no-store");
            $this->track($data);
            $v = new View($view, "site");
            $v->generate(array_merge([
                "settings" => $this->settings(),
                "active" => $active,
                "metaDescription" => functions::setting($this->settings(), "hero_text"),
                "me" => Session::user(),
                "unreadMsgs" => $this->unreadForUser(),
                "flashGlobal" => array_key_exists("flash", $data) ? null : Session::flash(),
            ], $data), true, $title);
        }

        /** Affiche une page de l'espace client (même style que l'admin : menu à gauche) */
        protected function renderClient(string $view, array $data = [], ?string $title = null, string $active = "") {
            header("Cache-Control: private, no-store");
            header("X-Robots-Tag: noindex");
            $v = new View($view, "client");
            $v->generate(array_merge([
                "settings" => $this->settings(),
                "active" => $active,
                "me" => Session::user(),
                "myDiscord" => Session::user() ? DiscordLogin::cardFor((int) Session::user()["id"]) : null,
                "flashGlobal" => array_key_exists("flash", $data) ? null : Session::flash(),
                "unreadMsgs" => $this->unreadForUser(),
            ], $data), true, $title);
        }

        /** Compte la page vue pour l'écran Stats (pages publiques en 200 seulement, jamais bloquant) */
        protected function track(array $data) : void {
            if((http_response_code() ?: 200) !== 200 || ($_SERVER["REQUEST_METHOD"] ?? "GET") !== "GET") return;
            try {
                $project = $data["project"] ?? null;
                (new StatsManager())->recordView("/".LANGUAGE."/".(defined("URI_PATH") ? URI_PATH : ""), $project instanceof Project ? (int) $project->get_id() : null);
            } catch(Throwable $e) { error_log("SpxrxDesign stats: ".$e->getMessage()); }
        }

        /** Nombre de conversations avec une réponse pas lue (pastille dans le header) */
        protected function unreadForUser() : int {
            $u = Session::user();
            if(!$u) return 0;
            try { return (new ConversationManager())->countUnreadFor("client", (int) $u["id"]); } catch(Throwable $e) { return 0; }
        }

        /**
         * Client connecté ET vérifié, sinon redirection (connexion ou « vérifie ton courriel »).
         * $retour = page où revenir après la connexion.
         */
        protected function requireVerifiedUser(string $retour) : User {
            $me = Session::user();
            $user = $me ? (new UserManager())->getUser((int) $me["id"]) : null;
            if(!$user) {
                if($me) Session::logoutUser();
                functions::redirectTo("Compte/Connexion?retour=".rawurlencode($retour));
            }
            if(!$user->isVerified()) functions::redirectTo("Compte/Verification");
            if(empty($me["verified"])) Session::setUser($user);
            return $user;
        }

        protected function notFound() {
            http_response_code(404);
            $this->render("Error", ["errorMsg" => "Page introuvable"], functions::t("Page introuvable"));
        }

        protected function isPost() : bool {
            return ($_SERVER["REQUEST_METHOD"] ?? "GET") === "POST";
        }
    }
?>
