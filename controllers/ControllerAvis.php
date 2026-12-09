<?php
    /**
     * Avis clients — /fr/Avis
     *   GET   tous les avis visibles + note moyenne ; formulaire pour les clients dont une demande est terminée
     *   POST  enregistre / remplace l'avis du client (publié aussi dans le salon des avis sur Discord)
     *   /Avis/Supprimer (POST) le client retire son avis
     */
    class ControllerAvis extends Controller {
        public function __construct(array $url) {
            Session::start();
            $rm = new ReviewManager();
            $me = Session::user();
            $user = $me ? (new UserManager())->getUser((int) $me["id"]) : null;
            $canReview = $user && $user->isVerified();   // tout compte confirmé ; « Client vérifié » reste pour ceux qui ont une commande terminée
            $mine = $user ? $rm->byUser((int) $user->get_id()) : null;
            $sub = strtolower($url[1] ?? "");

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
                elseif(!Turnstile::check()) $error = Turnstile::ERROR;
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
