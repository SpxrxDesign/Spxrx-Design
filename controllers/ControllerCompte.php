<?php
    /**
     * Comptes clients — /fr/Compte/...
     *   /Compte                     Mon compte (nom, mot de passe)
     *   /Compte/Connexion           ?retour=Messages/12
     *   /Compte/Inscription
     *   /Compte/Deconnexion         (POST)
     *   /Compte/MotDePasse          Mot de passe oublié
     *   /Compte/Reinitialiser/{jeton}
     *   /Compte/Verification        « Vérifie ton courriel » + renvoyer le lien
     *   /Compte/Verifier/{jeton}    Lien reçu par courriel
 *   /Compte/Avis                Mon avis (formulaire + défilement des avis des autres clients)
 *   /Compte/Discord             Connexion / inscription avec Discord (?retour=…, ?lier=1 pour lier un compte déjà connecté)
 *   /Compte/DiscordRetour       Retour de Discord (adresse à enregistrer dans le portail Discord → OAuth2 → Redirects)
 *   /Compte/DiscordActualiser   (POST) rafraîchit nom / avatar / bannière Discord
     */
    class ControllerCompte extends Controller {
        private $url;

        public function __construct(array $url) {
            Session::start();
            header("X-Robots-Tag: noindex");
            $this->url = array_values(array_slice($url, 1));
            switch(strtolower($this->url[0] ?? "")) {
                case "": return $this->profile();
                case "connexion": return $this->login();
                case "inscription": return $this->register();
                case "deconnexion": return $this->logout();
                case "motdepasse": return $this->forgot();
                case "reinitialiser": return $this->reset($this->url[1] ?? "");
                case "verification": return $this->verification();
                case "verifier": return $this->verify($this->url[1] ?? "");
                case "supprime": return $this->deleted();
                case "avis": return $this->reviews();
                case "discord": return $this->discordStart();
                case "discordretour": return $this->discordReturn();
                case "discordactualiser": return $this->discordRefresh();
                default: return $this->notFound();
            }
        }

        /** Page interne où retourner après la connexion (jamais un autre site) */
        public static function safeReturn(?string $r) : string {
            $r = trim((string) $r, "/");
            return preg_match('#^[A-Za-z0-9/_-]{0,120}$#', $r) && strpos($r, "//") === false && $r !== "" ? $r : "Espace";
        }

        private function page(string $view, array $data, string $title) {
            // Visuels du panneau rose : jamais bloquant
            try { $authWorks = array_slice(array_values(array_filter((new ProjectManager())->getFeatured(6), fn($p) => $p->cover())), 0, 3); }
            catch(Throwable $e) { $authWorks = []; }
            $this->render($view, array_merge(["showCta" => false, "noindex" => true, "authWorks" => $authWorks], $data), functions::t($title), "Compte");
        }

        // ─── Connexion ───
        private function login() {
            $retour = self::safeReturn($_GET["retour"] ?? $_POST["retour"] ?? "Espace");
            if(Session::user()) functions::redirectTo($retour);
            $error = null;
            $flash = Session::flash();
            if($flash && $flash["type"] === "error") $error = $flash["message"];
            if($this->isPost()) {
                $identifier = trim((string) ($_POST["email"] ?? ""));
                $password = (string) ($_POST["password"] ?? "");
                $ipKey = RateLimit::key(functions::ip());
                $identifierKey = RateLimit::key($identifier);
                $tries = (int) Session::get("user_tries");
                if(!Session::checkCsrf($_POST["csrf"] ?? null)) $error = "La page a expiré, réessaie.";
                elseif((int) Session::get("user_lock") > time()
                    || RateLimit::blocked("login", $ipKey, 10, 15)
                    || RateLimit::blocked("login", $identifierKey, 6, 15)) $error = "Trop d'essais. Réessaie dans quelques minutes.";
                elseif($admin = (new AdminManager())->attempt($identifier, $password)) {
                    Session::remove("user_tries");
                    Session::remove("user_lock");
                    RateLimit::clear("login", $ipKey);
                    RateLimit::clear("login", $identifierKey);
                    Session::setAdmin($admin);
                    functions::redirectTo("Admin");
                } elseif(filter_var($identifier, FILTER_VALIDATE_EMAIL)
                    && ($user = (new UserManager())->attempt($identifier, $password))) {
                    if((new Ban())->userBanned((int) $user->get_id())) {
                        $this->page("CompteConnexion", ["error" => "Ce compte a été suspendu. Écris-nous si tu penses que c'est une erreur.", "email" => $identifier, "retour" => $retour], "Connexion");
                        return;
                    }
                    Session::remove("user_tries");
                    RateLimit::clear("login", $identifierKey);
                    Session::setUser($user);
                    if(!empty($_POST["remember"]) && $user->isVerified()) RememberMe::issue((int) $user->get_id());
                    (new UserManager())->touch((int) $user->get_id(), functions::lang());
                    functions::redirectTo($user->isVerified() ? $retour : "Compte/Verification");
                } else {
                    RateLimit::hit("login", $ipKey);
                    RateLimit::hit("login", $identifierKey);
                    $tries++;
                    Session::set("user_tries", $tries);
                    if($tries >= 5) { Session::set("user_lock", time() + 300); Session::set("user_tries", 0); }
                    usleep(300000);
                    $error = "Identifiant ou mot de passe incorrect.";
                }
            }
            $this->page("CompteConnexion", ["error" => $error, "email" => $_POST["email"] ?? "", "retour" => $retour], "Connexion");
        }

        // ─── Connexion / inscription avec Discord ───
        private function discordStart() {
            $retour = self::safeReturn($_GET["retour"] ?? "Espace");
            $link = !empty($_GET["lier"]);
            if(!DiscordLogin::configured()) {
                Session::flash("error", "La connexion avec Discord n'est pas encore configurée. Réessaie plus tard.");
                functions::redirectTo($link ? "Compte" : "Compte/Connexion?retour=".rawurlencode($retour));
            }
            if($link && !Session::user()) functions::redirectTo("Compte/Connexion?retour=Compte");
            if(!$link && Session::user()) functions::redirectTo($retour);
            $this->discordRedirect(["retour" => $retour, "intent" => $link ? "link" : "login", "remember" => !empty($_GET["rester"])]);
        }

        /** Envoie vers Discord en gardant ce qu'il faut pour le retour (intention : login, link ou delete) */
        private function discordRedirect(array $ctx) {
            $state = bin2hex(random_bytes(16));
            Session::set("discord_login", array_merge($ctx, ["state" => $state, "lang" => functions::lang(), "at" => time()]));
            header("Location: ".DiscordLogin::authorizeUrl($state));
            die();
        }

        private function discordReturn() {
            $ctx = Session::get("discord_login");
            Session::remove("discord_login");
            $retour = self::safeReturn($ctx["retour"] ?? "Espace");
            $intent = in_array($ctx["intent"] ?? "", ["link", "delete"], true) ? $ctx["intent"] : "login";
            $fail = function(string $msg) use ($intent, $retour) {
                Session::flash("error", $msg);
                functions::redirectTo($intent === "login" ? "Compte/Connexion?retour=".rawurlencode($retour) : "Compte");
            };
            if(isset($_GET["error"])) $fail("Connexion avec Discord annulée.");
            $code = (string) ($_GET["code"] ?? "");
            if(!is_array($ctx) || empty($ctx["state"]) || !hash_equals((string) $ctx["state"], (string) ($_GET["state"] ?? "")) || $code === "" || time() - (int) ($ctx["at"] ?? 0) > 900) {
                $fail("La connexion avec Discord a expiré, réessaie.");
            }
            $profile = DiscordLogin::profileFromCode($code);
            if(!$profile) $fail("Discord n'a pas répondu correctement. Réessaie dans un instant.");
            $mgr = new DiscordVerificationManager();
            $um = new UserManager();

            // Déjà connecté sur le site : on lie son Discord, ou on confirme la suppression du compte
            if($intent !== "login") {
                $me = Session::user();
                if(!$me) functions::redirectTo("Compte/Connexion?retour=Compte");
                $meId = (int) $me["id"];
                if($intent === "delete") {
                    $user = $um->getUser($meId);
                    $row = $mgr->forUser($meId);
                    if(!$user || !$row || (string) $row["discord_id"] !== $profile["id"]) $fail("Ce n'est pas le compte Discord lié à ton compte du site.");
                    if(!$this->closeAccount($user)) $fail("La suppression n'a pas marché. Réessaie dans un instant.");
                }
                $res = $mgr->link($meId, $profile["id"], $profile["name"], $profile["avatar"]);
                $merged = false;
                if($res === "taken") {
                    // Ce Discord a déjà un compte créé avec Discord seulement (sans mot de passe) : on le combine avec celui-ci
                    $other = $mgr->byDiscordId($profile["id"]);
                    $otherUser = $other ? $um->getUser((int) $other["user_id"]) : null;
                    if($otherUser && (int) $otherUser->get_id() !== $meId && !$otherUser->hasPassword() && $um->mergeInto((int) $otherUser->get_id(), $meId)) { $res = "ok"; $merged = true; }
                }
                if($res === "taken") $fail("Ce compte Discord est déjà lié à un autre compte du site. Écris-nous pour les combiner.");
                if($res === "locked") $fail("Ton compte est déjà vérifié avec un autre compte Discord. Écris-nous si tu dois le changer.");
                $mgr->saveProfile($meId, $profile);
                Session::flash("success", $merged ? "Ton compte créé avec Discord a été combiné avec celui-ci : tes demandes sont réunies." : "Compte Discord lié et mis à jour.");
                functions::redirectTo("Compte");
            }

            [$user, $state, $error] = DiscordLogin::loginOrRegister($profile);
            if(!$user) $fail($error ?: "Connexion impossible pour le moment.");
            if((new Ban())->userBanned((int) $user->get_id())) $fail("Ce compte a été suspendu. Écris-nous si tu penses que c'est une erreur.");

            Session::remove("user_tries");
            Session::setUser($user);
            if(!empty($ctx["remember"])) RememberMe::issue((int) $user->get_id());
            $um->touch((int) $user->get_id(), functions::lang());
            if($state === "created") {
                if(class_exists("Discord")) Defer::add(fn() => Discord::logNewAccount($user));
                Session::flash("success", "Compte créé avec Discord, bienvenue !");
            } elseif($state === "merged") {
                Session::flash("success", "Ton compte Discord a été combiné avec ton compte existant (même courriel).");
            } else {
                Session::flash("success", "Connecté avec Discord.");
            }
            functions::redirectTo($retour);
        }

        /** Ferme le compte (suppression « douce ») et retire son avis. Redirige vers la page de confirmation si ça marche. */
        private function closeAccount(User $user) : bool {
            $um = new UserManager();
            try { $review = (new ReviewManager())->byUser((int) $user->get_id()); } catch(Throwable $e) { $review = null; }
            if(!$um->softDelete((int) $user->get_id())) return false;
            if($review && $review["status"] === "visible") Defer::add(fn() => Discord::deleteReviewMessage($review));
            Session::logoutUser();
            Session::set("account_deleted", 1);
            functions::redirectTo("Compte/Supprime");
            return true;
        }

        /** Bouton « Actualiser » de Mon compte : relit le profil Discord (nom, avatar, bannière) via le bot */
        private function discordRefresh() {
            $me = Session::user();
            if(!$me) functions::redirectTo("Compte/Connexion?retour=Compte");
            if($this->isPost() && Session::checkCsrf($_POST["csrf"] ?? null)) {
                $mgr = new DiscordVerificationManager();
                $row = $mgr->forUser((int) $me["id"]);
                $p = $row ? DiscordLogin::profileFromBot((string) $row["discord_id"]) : null;
                if($p && $mgr->saveProfile((int) $me["id"], $p)) Session::flash("success", "Profil Discord actualisé.");
                else Session::flash("error", "Impossible d'actualiser pour le moment. Reconnecte-toi avec Discord.");
            }
            functions::redirectTo("Compte");
        }

        // ─── Inscription ───
        private function register() {
            $retour = self::safeReturn($_GET["retour"] ?? $_POST["retour"] ?? "Contact");
            if(Session::user()) functions::redirectTo($retour);
            $errors = [];
            $old = ["name" => "", "email" => ""];
            if($this->isPost()) {
                $old = ["name" => trim((string) ($_POST["name"] ?? "")), "email" => trim((string) ($_POST["email"] ?? ""))];
                [$user, $errors] = self::createFromPost($_POST);
                if($user) {
                    Session::setUser($user);
                    Session::set("after_verify", $retour);
                    (new UserManager())->sendVerification($user);
                    functions::redirectTo("Compte/Verification");
                }
            }
            $this->page("CompteInscription", ["errors" => $errors, "old" => $old, "retour" => $retour], "Créer un compte");
        }

        /**
         * Crée un compte à partir d'un formulaire (utilisé aussi par la page Contact).
         * @return array [User|null, string[] erreurs]
         */
        public static function createFromPost(array $post) : array {
            $errors = [];
            if(!Session::checkCsrf($post["csrf"] ?? null)) return [null, ["La page a expiré, réessaie."]];
            if(trim((string) ($post["website"] ?? "")) !== "") return [null, ["La page a expiré, réessaie."]]; // pot de miel
            $name = trim((string) ($post["name"] ?? ""));
            $email = mb_strtolower(trim((string) ($post["email"] ?? "")));
            $password = (string) ($post["password"] ?? "");
            $um = new UserManager();
            if($name === "" || mb_strlen($name) > 120) $errors[] = "Indique ton nom ou celui de ton équipe.";
            if(!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) $errors[] = "Indique un courriel valide.";
            elseif($um->getByEmail($email)) $errors[] = "Ce courriel a déjà un compte. Connecte-toi.";
            if(strlen($password) < 8) $errors[] = "Le mot de passe doit faire au moins 8 caractères.";
            if($errors) return [null, $errors];
            $id = $um->create($name, $email, $password, functions::lang());
            return [$um->getUser($id), []];
        }

        private function logout() {
            if($this->isPost() && Session::checkCsrf($_POST["csrf"] ?? null)) Session::logoutUser();
            functions::redirectTo("");
        }

        // ─── Mon compte ───
        private function profile() {
            $me = Session::user();
            if(!$me) functions::redirectTo("Compte/Connexion?retour=Compte");
            $um = new UserManager();
            $user = $um->getUser((int) $me["id"]);
            if(!$user) { Session::logoutUser(); functions::redirectTo("Compte/Connexion"); }
            $errors = []; $done = Session::flash();
            if($done && $done["type"] === "error") { $errors[] = $done["message"]; $done = null; }
            if($this->isPost()) {
                if(!Session::checkCsrf($_POST["csrf"] ?? null)) $errors[] = "La page a expiré, réessaie.";
                elseif(($_POST["action"] ?? "") === "name") {
                    $name = trim((string) ($_POST["name"] ?? ""));
                    if($name === "" || mb_strlen($name) > 120) $errors[] = "Indique ton nom ou celui de ton équipe.";
                    else { $um->update((int) $user->get_id(), ["name" => $name]); Session::setUser($um->getUser((int) $user->get_id())); Session::flash("success", "Modifications enregistrées."); functions::redirectTo("Compte"); }
                } elseif(($_POST["action"] ?? "") === "password") {
                    if(!password_verify((string) ($_POST["current"] ?? ""), (string) $user->get_password_hash())) $errors[] = "Le mot de passe actuel est incorrect.";
                    elseif(strlen((string) ($_POST["new"] ?? "")) < 8) $errors[] = "Le mot de passe doit faire au moins 8 caractères.";
                    else { $um->setPassword((int) $user->get_id(), (string) $_POST["new"]); Session::flash("success", "Mot de passe changé."); functions::redirectTo("Compte"); }
                } elseif(($_POST["action"] ?? "") === "setpassword") {
                    // Compte créé avec Discord : choisir un mot de passe
                    $pw = (string) ($_POST["new"] ?? "");
                    if($user->hasPassword()) $errors[] = "Tu as déjà un mot de passe : utilise « Changer le mot de passe ».";
                    elseif(strlen($pw) < 8) $errors[] = "Le mot de passe doit faire au moins 8 caractères.";
                    elseif($pw !== (string) ($_POST["new_confirm"] ?? "")) $errors[] = "Les deux mots de passe ne sont pas pareils.";
                    else { $um->setPassword((int) $user->get_id(), $pw); Session::flash("success", "Mot de passe défini. Tu peux maintenant te connecter avec ton courriel."); functions::redirectTo("Compte"); }
                } elseif(($_POST["action"] ?? "") === "unlinkdiscord") {
                    $mgr = new DiscordVerificationManager();
                    if(!$user->hasPassword()) $errors[] = "Définis d'abord un mot de passe : sinon tu ne pourrais plus te connecter.";
                    elseif($mgr->unlink((int) $user->get_id())) { Session::flash("success", "Compte Discord retiré."); functions::redirectTo("Compte"); }
                    else $errors[] = "Impossible de retirer un compte déjà vérifié. Écris-nous si tu dois le changer.";
                } elseif(($_POST["action"] ?? "") === "logoutothers") {
                    RememberMe::forgetAll((int) $user->get_id(), true);
                    Session::flash("success", "Tes autres appareils sont déconnectés.");
                    functions::redirectTo("Compte");
                } elseif(($_POST["action"] ?? "") === "delete") {
                    // Suppression « douce » : voir UserManager::softDelete (le compte reste en base)
                    if(($_POST["confirm"] ?? "") !== "1") $errors[] = "Coche la case pour confirmer la suppression.";
                    elseif($user->hasPassword()) {
                        if(!password_verify((string) ($_POST["current"] ?? ""), (string) $user->get_password_hash())) $errors[] = "Le mot de passe est incorrect.";
                        elseif(!$this->closeAccount($user)) $errors[] = "La suppression n'a pas marché. Réessaie dans un instant.";
                    } elseif(!DiscordLogin::configured() || !(new DiscordVerificationManager())->forUser((int) $user->get_id())) {
                        $errors[] = "Pour supprimer ton compte, lie ton Discord ou définis un mot de passe.";
                    } else {
                        // Pas de mot de passe : on confirme en repassant par Discord
                        $this->discordRedirect(["retour" => "Compte", "intent" => "delete"]);
                    }
                }
            }
            if(!$user->isVerified()) functions::redirectTo("Compte/Verification");
            $this->renderClient("Compte", ["user" => $user, "errors" => $errors, "done" => $done, "discord" => DiscordLogin::cardFor((int) $user->get_id()), "discordOk" => DiscordLogin::configured(), "devices" => RememberMe::count((int) $user->get_id())], functions::t("Mon compte"), "compte");
        }

        // ─── Mon avis (espace client) ───
        private function reviews() {
            $me = Session::user();
            if(!$me) functions::redirectTo("Compte/Connexion?retour=Compte/Avis");
            $um = new UserManager();
            $user = $um->getUser((int) $me["id"]);
            if(!$user) { Session::logoutUser(); functions::redirectTo("Compte/Connexion"); }
            if(!$user->isVerified()) functions::redirectTo("Compte/Verification");
            $rm = new ReviewManager();
            $uid = (int) $user->get_id();
            $canReview = true;   // tout compte confirmé peut laisser un avis ; « Client vérifié » reste pour ceux qui ont une commande terminée
            $mine = $rm->byUser($uid);
            $error = null; $old = [];
            if($this->isPost()) {
                if(!Session::checkCsrf($_POST["csrf"] ?? null)) $error = "La page a expiré, réessaie.";
                elseif(($_POST["action"] ?? "") === "delete") {
                    if($mine) { Defer::add(fn() => Discord::deleteReviewMessage($mine)); $rm->delete((int) $mine["id"]); Session::flash("success", "Ton avis a été retiré."); }
                    functions::redirectTo("Compte/Avis");
                } else {
                    $old = ["stars" => (int) ($_POST["stars"] ?? 0), "body" => trim((string) ($_POST["body"] ?? "")), "product" => trim((string) ($_POST["product"] ?? ""))];
                    if(!$canReview) $error = "Connecte-toi avec un compte confirmé pour laisser un avis.";
                    elseif(!empty($_POST["website"])) $error = "Envoi impossible.";
                        elseif($old["stars"] < 1 || $old["stars"] > 5) $error = "Choisis une note de 1 à 5 étoiles.";
                    elseif(mb_strlen($old["body"]) < 10) $error = "Écris au moins quelques mots (10 caractères).";
                    elseif(mb_strlen($old["body"]) > 700) $error = "Ton avis est trop long (700 caractères maximum).";
                    if(!$error) {
                        $v = (new DiscordVerificationManager())->forUser($uid);
                        $avatar = $v ? DiscordVerificationManager::avatarUrl($v) : null;
                        $r = $rm->save(["user_id" => $uid], (string) $user->get_name(), $avatar, $old["stars"], mb_substr($old["body"], 0, 700), mb_substr($old["product"], 0, 80), "site");
                        if($r["status"] === "visible") Defer::add(fn() => Discord::postReview($r));
                        Session::flash("success", $mine ? "Ton avis a été mis à jour. Merci !" : "Merci pour ton avis ! Il est en ligne.");
                        functions::redirectTo("Compte/Avis");
                    }
                }
            }
            $others = array_values(array_filter($rm->visible(40), fn($x) => (int) ($x["user_id"] ?? 0) !== $uid));
            $this->renderClient("Avis", [
                "user" => $user, "canReview" => $canReview, "mine" => $mine, "error" => $error, "others" => $others, "summary" => $rm->summary(),
                "old" => $old ?: ($mine ? ["stars" => (int) $mine["stars"], "body" => $mine["body"], "product" => $mine["product"]] : ["stars" => 0, "body" => "", "product" => ""]),
            ], functions::t("Mon avis"), "avis");
        }

        // ─── Compte supprimé (page de confirmation, une seule fois) ───
        private function deleted() {
            if(!Session::get("account_deleted")) functions::redirectTo("");
            Session::remove("account_deleted");
            $this->page("CompteSupprime", [], "Compte supprimé");
        }

        // ─── Vérification du courriel ───
        private function verification() {
            $me = Session::user();
            if(!$me) functions::redirectTo("Compte/Connexion");
            $um = new UserManager();
            $user = $um->getUser((int) $me["id"]);
            if(!$user) { Session::logoutUser(); functions::redirectTo("Compte/Connexion"); }
            if($user->isVerified()) { Session::setUser($user); functions::redirectTo("Contact"); }
            $notice = null; $error = null;
            if($this->isPost()) {
                if(!Session::checkCsrf($_POST["csrf"] ?? null)) $error = "La page a expiré, réessaie.";
                elseif(($wait = $um->resendWait($user)) > 0) $error = functions::t("Attends encore {n} secondes avant de renvoyer le lien.", ["n" => $wait]);
                else { $um->sendVerification($user); $notice = "Nouveau lien envoyé ! Regarde ta boîte courriel (et tes spams)."; }
            }
            $this->page("CompteVerification", ["user" => $user, "notice" => $notice, "error" => $error], "Vérifie ton courriel");
        }

        private function verify(string $token) {
            $um = new UserManager();
            $id = $um->verifyEmail($token);
            if(!$id) return $this->page("CompteVerifie", ["ok" => false], "Vérifie ton courriel");
            $user = $um->getUser($id);
            Session::setUser($user);
            $retour = self::safeReturn(Session::get("after_verify") ?? "Contact");
            Session::remove("after_verify");
            Session::flash("success", "Ton courriel est confirmé, bienvenue !");
            if(class_exists("Discord")) Defer::add(fn() => Discord::logNewAccount($user));
            functions::redirectTo($retour);
        }

        // ─── Mot de passe oublié ───
        private function forgot() {
            $sent = false; $error = null;
            if($this->isPost()) {
                if(!Session::checkCsrf($_POST["csrf"] ?? null)) $error = "La page a expiré, réessaie.";
                elseif(RateLimit::blocked("reset", RateLimit::key(functions::ip()), 5, 15)) $error = "Trop de demandes. Réessaie dans quelques minutes.";
                else {
                    RateLimit::hit("reset", RateLimit::key(functions::ip()));
                    $um = new UserManager();
                    $user = $um->getByEmail((string) ($_POST["email"] ?? ""));
                    // Même réponse que le compte existe ou non (on ne révèle pas qui est inscrit)
                    if($user && $um->recentResets((int) $user->get_id()) < 3) {
                        $token = $um->createResetToken((int) $user->get_id());
                        $lang = functions::lang();
                        $link = SITE_URL."/".$lang."/Compte/Reinitialiser/".$token;
                        [$html, $text] = Mailer::template($lang,
                            functions::t("Réinitialise ton mot de passe"),
                            [functions::t("Salut {name},", ["name" => $user->get_name()]), functions::t("Clique sur le bouton pour choisir un nouveau mot de passe. Le lien marche pendant 1 heure. Si tu n'as rien demandé, ignore ce courriel.")],
                            functions::t("Choisir un nouveau mot de passe"), $link);
                        Mailer::send((string) $user->get_email(), functions::t("Réinitialise ton mot de passe")." — SpxrxDesign", $html, $text);
                    }
                    $sent = true;
                }
            }
            $this->page("CompteOubli", ["sent" => $sent, "error" => $error], "Mot de passe oublié");
        }

        private function reset(string $token) {
            $um = new UserManager();
            $userId = $um->checkResetToken($token);
            $error = null;
            if($userId && $this->isPost()) {
                $pw = (string) ($_POST["password"] ?? "");
                if(!Session::checkCsrf($_POST["csrf"] ?? null)) $error = "La page a expiré, réessaie.";
                elseif(strlen($pw) < 8) $error = "Le mot de passe doit faire au moins 8 caractères.";
                elseif($pw !== ($_POST["password_confirm"] ?? "")) $error = "Les deux mots de passe ne sont pas pareils.";
                else {
                    $um->setPassword($userId, $pw);
                    $um->useResetToken($token);
                    // Le lien est arrivé dans sa boîte : le courriel est donc bien le sien
                    $u = $um->getUser($userId);
                    if($u && !$u->isVerified()) $um->update($userId, ["email_verified_at" => date("Y-m-d H:i:s"), "verify_token_hash" => null]);
                    Session::setUser($um->getUser($userId));
                    functions::redirectTo("Messages");
                }
            }
            $this->page("CompteReinit", ["valid" => (bool) $userId, "token" => $token, "error" => $error], "Nouveau mot de passe");
        }
    }
