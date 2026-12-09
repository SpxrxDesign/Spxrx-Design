<?php
    /**
     * Liste d'attente du planning.
     *   /Attente           (POST) s'inscrire (courriel)
     *   /Attente/Retirer   ?t=jeton : se retirer (lien du courriel)
     */
    class ControllerAttente extends Controller {
        public function __construct(array $url) {
            Session::start();
            header("X-Robots-Tag: noindex");
            $action = strtolower($url[1] ?? "");
            if($action === "retirer") {
                $ok = (new Waitlist())->removeByToken((string) ($_GET["t"] ?? ""));
                return $this->render("Attente", ["noindex" => true, "message" => $ok ? functions::t("C'est fait : tu ne fais plus partie de la liste d'attente.") : functions::t("Ce lien n'est plus valide (tu as peut-être déjà été retiré).")], functions::t("Liste d'attente"));
            }
            if($action !== "" || !$this->isPost()) return $this->notFound();

            $back = $this->backUrl();
            $status = "invalide";
            if(!Session::checkCsrf($_POST["csrf"] ?? null) || trim((string) ($_POST["website"] ?? "")) !== "") $status = "expire";
            elseif(!Turnstile::check()) $status = "captcha";
            else {
                try { $status = (new Waitlist())->add((string) ($_POST["email"] ?? ""), functions::lang(), functions::ip()); }
                catch(Throwable $e) { error_log("SpxrxDesign attente : ".$e->getMessage()); $status = "erreur"; }
            }
            header("Location: ".$back.(strpos($back, "?") === false ? "?" : "&")."attente=".$status."#planning");
            die();
        }

        /** Page d'où vient le formulaire (toujours sur ce site) */
        private function backUrl() : string {
            $ref = (string) ($_SERVER["HTTP_REFERER"] ?? "");
            if($ref !== "" && strpos($ref, SITE_URL."/") === 0) return preg_replace('/([?&])attente=[a-z]+&?|#.*$/', '$1', $ref);
            return functions::url("Services");
        }
    }
