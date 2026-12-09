<?php
    /**
     * Avis clients — /fr/Avis
     *   GET   tous les avis visibles + note moyenne ; formulaire pour les clients dont une demande est terminée
     *   POST  enregistre / remplace l'avis du client (publié aussi dans le salon des avis sur Discord)
     *   /Avis/Supprimer (POST) le client retire son avis
     */
    class ControllerAvis extends Controller {
        private function correction(): void {
            header("Content-Type: application/json; charset=utf-8");
            header("Cache-Control: no-store");
            if(!$this->isPost()) { http_response_code(405); die(json_encode(["ok" => false, "error" => functions::t("Méthode non autorisée.")])); }

            $me = Session::user();
            $user = $me ? (new UserManager())->getUser((int) $me["id"]) : null;
            if(!$user || !$user->isVerified()) { http_response_code(401); die(json_encode(["ok" => false, "error" => functions::t("Connecte-toi avec un compte confirmé pour laisser un avis.")])); }
            $csrf = is_string($_POST["csrf"] ?? null) ? $_POST["csrf"] : null;
            if(!Session::checkCsrf($csrf)) { http_response_code(403); die(json_encode(["ok" => false, "error" => functions::t("La page a expiré, réessaie.")])); }

            $ipKey = RateLimit::key((string) ($_SERVER["REMOTE_ADDR"] ?? "unknown"));
            if(RateLimit::blocked("review_fix", $ipKey, 8, 10)) { http_response_code(429); die(json_encode(["ok" => false, "error" => functions::t("Trop de demandes. Réessaie dans quelques minutes.")])); }
            RateLimit::hit("review_fix", $ipKey);

            $text = is_string($_POST["text"] ?? null) ? trim($_POST["text"]) : "";
            if(mb_strlen($text) < 10 || mb_strlen($text) > 700) { http_response_code(422); die(json_encode(["ok" => false, "error" => functions::t("Écris au moins quelques mots (10 caractères).") ])); }

            $payload = http_build_query(["text" => $text, "language" => "fr", "enabledOnly" => "false"]);
            $context = stream_context_create(["http" => [
                "method" => "POST",
                "header" => "Content-Type: application/x-www-form-urlencoded; charset=UTF-8\r\nAccept: application/json\r\nUser-Agent: SpxrxDesignReviewChecker/1.0\r\n",
                "content" => $payload,
                "timeout" => 8,
                "ignore_errors" => true,
            ]]);
            $response = @file_get_contents("https://api.languagetool.org/v2/check", false, $context);
            $result = is_string($response) ? json_decode($response, true) : null;
            if(!is_array($result) || !isset($result["matches"]) || !is_array($result["matches"])) {
                http_response_code(502);
                die(json_encode(["ok" => false, "error" => functions::t("La correction est indisponible pour le moment. Tu peux quand même publier ton avis sans correction.")]));
            }

            $matches = [];
            foreach(array_slice($result["matches"], 0, 50) as $match) {
                $replacements = [];
                foreach(array_slice($match["replacements"] ?? [], 0, 3) as $replacement) {
                    if(isset($replacement["value"]) && is_string($replacement["value"])) $replacements[] = $replacement["value"];
                }
                if($replacements) $matches[] = ["offset" => (int) ($match["offset"] ?? 0), "length" => (int) ($match["length"] ?? 0), "replacements" => $replacements];
            }
            die(json_encode(["ok" => true, "matches" => $matches], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        public function __construct(array $url) {
            Session::start();
            $rm = new ReviewManager();
            $me = Session::user();
            $user = $me ? (new UserManager())->getUser((int) $me["id"]) : null;
            $canReview = $user && $user->isVerified();   // tout compte confirmé ; « Client vérifié » reste pour ceux qui ont une commande terminée
            $mine = $user ? $rm->byUser((int) $user->get_id()) : null;
            $sub = strtolower($url[1] ?? "");

            if($sub === "correction") { $this->correction(); return; }

            if($sub === "supprimer" && $this->isPost() && $mine && Session::checkCsrf($_POST["csrf"] ?? null)) {
                Defer::add(fn() => Discord::deleteReviewMessage($mine));
                $rm->delete((int) $mine["id"]);
                Session::flash("success", "Ton avis a été retiré.");
                functions::redirectTo("Avis");
            }
            if($sub !== "" ) return $this->notFound();

            $error = null; $old = [];
            if($this->isPost()) {
                $old = ["stars" => (int) ($_POST["stars"] ?? 0), "body" => trim((string) ($_POST["body"] ?? "")), "product" => trim((string) ($_POST["product"] ?? ""))];
                if(!$canReview) $error = "Connecte-toi avec un compte confirmé pour laisser un avis.";
                elseif(!Session::checkCsrf($_POST["csrf"] ?? null)) $error = "La page a expiré, réessaie.";
                elseif(!empty($_POST["website"])) $error = "Envoi impossible.";
                elseif($old["stars"] < 1 || $old["stars"] > 5) $error = "Choisis une note de 1 à 5 étoiles.";
                elseif(mb_strlen($old["body"]) < 10) $error = "Écris au moins quelques mots (10 caractères).";
                elseif(mb_strlen($old["body"]) > 700) $error = "Ton avis est trop long (700 caractères maximum).";
                if(!$error) {
                    $avatar = null;
                    $v = (new DiscordVerificationManager())->forUser((int) $user->get_id());
                    if($v) $avatar = DiscordVerificationManager::avatarUrl($v);
                    $r = $rm->save(["user_id" => (int) $user->get_id()], (string) $user->get_name(), $avatar, $old["stars"], $old["body"], $old["product"], "site");
                    if($r["status"] === "visible") Defer::add(fn() => Discord::postReview($r));
                    Session::flash("success", $mine ? "Ton avis a été mis à jour. Merci !" : "Merci pour ton avis ! Il est en ligne.");
                    functions::redirectTo("Avis");
                }
            }

            $this->render("Avis", [
                "summary" => $rm->summary(), "reviews" => $rm->visible(60), "me" => $me, "canReview" => $canReview, "mine" => $mine,
                "old" => $old ?: ($mine ? ["stars" => (int) $mine["stars"], "body" => $mine["body"], "product" => $mine["product"]] : []),
                "error" => $error, "flash" => Session::flash(), "discordInvite" => DiscordConfig::inviteUrl(),
                "metaDescription" => functions::t("Les avis des clients de SpxrxDesign : logos, bannières et affiches pour l'e-sport et le sport."),
            ], functions::t("Avis clients"), "Avis");
        }
    }
