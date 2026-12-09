<?php
    /**
     * Espace admin — /fr/Admin/...
     *   /Admin                         Tableau de bord
     *   /Admin/Connexion               Connexion (ou création du 1er compte)
     *   /Admin/Deconnexion
     *   /Admin/Projets                 Liste
     *   /Admin/Projets/Nouveau         Création
     *   /Admin/Projets/{id}            Modification
     *   /Admin/Projets/{id}/Supprimer  (POST)
     *   /Admin/Projets/Ordre           (POST JSON) ordre glissé-déposé
     *   /Admin/Images/{id}/Supprimer   (POST)
     *   /Admin/Messages[/{id}]              Conversations avec les clients
     *   /Admin/Messages/{id}/Envoyer        (POST) répondre (+ fichier)
     *   /Admin/Messages/{id}/Nouveaux       (GET JSON) mise à jour en direct
     *   /Admin/Messages/{id}/Statut         (POST)
     *   /Admin/Messages/{id}/Supprimer      (POST)
     *   /Admin/Messages/{id}/Etape          (POST) étape de la commande
     *   /Admin/Messages/{id}/Livraison      (POST) date de livraison prévue (planning public)
     *   /Admin/Messages/{id}/Apercu         (POST) envoyer un aperçu à valider (image)
     *   /Admin/Messages/{id}/Paiement       (POST) demander un paiement / acompte / devis (facture)
     *   /Admin/Messages/{id}/PaiementStatut (POST) payé / annulé
     *   /Admin/Paiements                    Tous les paiements + codes promo
     *   /Admin/Planning                     Capacité, délai, jours fermés + livraisons prévues (planning public)
     *   /Admin/Messages/Fichier/{msgId}     Pièce jointe
     *   /Admin/Stats                   Lien de l'écran TV + aperçu
     *   /Admin/Stats/NouveauLien       (POST) change le lien secret de l'écran TV
     *   /Admin/Textes
     *   /Admin/Avis                    Avis clients (masquer / afficher / supprimer)
     *   /Admin/Avis/{id}/Statut        (POST) visible | hidden
     *   /Admin/Avis/{id}/Supprimer     (POST)
     *   /Admin/Verifications           Vérifications Discord des clients (+ POST : vérifier, réessayer, retirer le lien)
     *   /Admin/Compte                  Changer le mot de passe
     *   /Admin/Admins                  Liste + ajout d'admins (POST)
     *   /Admin/Admins/{id}/Supprimer   (POST)
     */
    class ControllerAdmin extends Controller {
        private $url;
        private $adminRow;
        private $mode = "super";

        public function __construct(array $url) {
            header("Cache-Control: private, no-store");
            Session::start();
            header("X-Robots-Tag: noindex, nofollow");
            $this->url = array_values(array_slice($url, 1));
            $section = strtolower($this->url[0] ?? "");

            if($section === "connexion") return $this->login();
            if($section === "deconnexion") return $this->logout();

            if(!Session::admin()) functions::redirectTo("Admin/Connexion");
            // Compte supprimé entre-temps par un autre admin → on le déconnecte
            $this->adminRow = (new AdminManager())->getAdmin((int) Session::admin()["id"]);
            if(!$this->adminRow) {
                Session::logout();
                functions::redirectTo("Admin/Connexion");
            }
            $this->mode = AdminRoles::modeFor($this->adminRow);
            if($this->isPost() && !Session::checkCsrf($_POST["csrf"] ?? ($_SERVER["HTTP_X_CSRF"] ?? null))) {
                $this->flash("error", "La session a expiré, réessaie.");
                $this->back();
            }

            // Pages réservées au Super Admin : un graphiste (ou un Super Admin en mode Graphiste) retourne à l'accueil
            if($section !== "mode" && !AdminRoles::allowed($this->mode, $section)) {
                $this->flash("error", "Cette page est réservée au mode Super Admin.");
                functions::redirectTo("Admin");
            }

            switch($section) {
                case "mode": return $this->switchMode();
                case "": return $this->dashboard();
                case "projets": return $this->projects();
                case "collaborations": return $this->collaborations();
                case "premieresdemandes": return $this->guestInbox();
                case "publication": return $this->publication();
                case "images": return $this->images();
                case "messages": return $this->conversations();
                case "demandes": functions::redirectTo("Admin/Messages");
                case "stats": return $this->stats();
                case "textes": return $this->texts();
                case "avis": return $this->reviews();
                case "compte": return $this->account();
                case "admins": return $this->admins();
                case "profils": return $this->profiles();
                case "paiements": return $this->paymentsPage();
                case "planning": return $this->planning();
                case "verifications": return $this->verifications();
                case "miseajour": return $this->siteUpdates();
                case "sauvegardes": return $this->backups();
                default: return $this->adminNotFound();
            }
        }

        private function collaborations() {
            $errors=[];
            if($this->isPost()) {
                try {
                    $action=$_POST['action']??'';
                    if($action==='team') Showcase::saveTeam($_POST,$_FILES['logo']??null);
                    elseif($action==='delete') Showcase::deleteTeam(Showcase::text($_POST,'id',40));
                    elseif($action==='story') {
                        $id=(int)($_POST['project_id']??0);
                        if(!(new ProjectManager())->getProject($id)) throw new InvalidArgumentException('Projet introuvable.');
                        Showcase::saveStory($id,$_POST);
                    } else throw new InvalidArgumentException('Action inconnue.');
                    $this->flash('success','Modifications enregistrées.');
                    functions::redirectTo('Admin/Collaborations');
                } catch(InvalidArgumentException $e) { $errors[]=$e->getMessage(); }
                  catch(Throwable $e) { error_log('Showcase save failed: '.$e->getMessage()); $errors[]='Enregistrement impossible. Réessaie.'; }
            }
            $teams=Showcase::teams(false); $editing=null;
            foreach($teams as $team) if($team['id']===($_GET['edit']??'')) $editing=$team;
            if($errors && ($_POST['action']??'')==='team') $editing=array_merge($_POST,['published'=>!empty($_POST['published']),'featured'=>!empty($_POST['featured'])]);
            $this->view('Collaborations',['teams'=>$teams,'editing'=>$editing,'errors'=>$errors,'projects'=>(new ProjectManager())->getAllProjects(),'reviewOptions'=>(new ReviewManager())->all()], 'Équipes & projets','collaborations');
        }
        private function guestInbox() {
            $errors=[];
            if($this->isPost()) {
                try {
                    GuestLead::manage(Showcase::text($_POST,'id',40),Showcase::text($_POST,'action',20));
                    $this->flash('success','Demande mise à jour.'); functions::redirectTo('Admin/PremieresDemandes');
                } catch(Throwable $e) { $errors[]='Mise à jour impossible.'; }
            }
            $this->view('GuestInbox',['leads'=>GuestLead::all(),'errors'=>$errors],'Premières demandes','premieresdemandes');
        }
        private function publication() {
            $errors=[];
            if($this->isPost()) {
                try { Publication::save($_POST); $this->flash('success','Informations enregistrées.'); functions::redirectTo('Admin/Publication'); }
                catch(InvalidArgumentException $e) { $errors[]=$e->getMessage(); }
                catch(Throwable $e) { $errors[]='Enregistrement impossible.'; }
            }
            $this->view('Publication',['config'=>Publication::config(),'errors'=>$errors], 'Publication & confidentialité','publication');
        }

        // ─── Outils ─────────────────────────────────────────────

        private function view(string $view, array $data = [], string $title = "Admin", string $active = "") {
            $v = new View($view, "admin");
            $v->generate(array_merge([
                "active" => $active,
                "unread" => (new ConversationManager())->countUnreadFor("admin"),
                "verifWaiting" => $this->verifWaiting(),
                "flash" => Session::flash(),
                "admin" => Session::admin(),
                "mode" => $this->mode,
                "isSuper" => $this->adminRow ? $this->adminRow->isSuper() : false,
            ], $data), true, $title);
        }

        private function flash(string $type, string $message) : void { Session::flash($type, $message); }

        /** Pastille du menu : clients qui ont lié Discord mais pas encore fini la vérification */
        private function verifWaiting() : int {
            try { return (new DiscordVerificationManager())->countByStatus()["linked"]; } catch(Throwable $e) { return 0; }
        }

        private function back(string $fallback = "Admin") {
            $ref = $_SERVER["HTTP_REFERER"] ?? "";
            if($ref && strpos($ref, SITE_URL."/") === 0) { header("Location: ".$ref); die(); }
            functions::redirectTo($fallback);
        }

        private function adminNotFound() {
            http_response_code(404);
            $this->view("NotFound", [], "Introuvable");
        }

        private function requirePost() : void {
            if(!$this->isPost()) { http_response_code(405); die("Méthode non autorisée"); }
        }

        // ─── Connexion ──────────────────────────────────────────

        private function login() {
            $am = new AdminManager();
            $firstRun = $am->countAdmins() === 0;
            if(Session::admin() && !$firstRun) functions::redirectTo("Admin");
            $error = null;

            if($this->isPost()) {
                $username = trim((string) ($_POST["username"] ?? ""));
                $password = (string) ($_POST["password"] ?? "");
                if(!Session::checkCsrf($_POST["csrf"] ?? null)) {
                    $error = "La session a expiré, réessaie.";
                } elseif($firstRun) {
                    $confirm = (string) ($_POST["password_confirm"] ?? "");
                    if(!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) $error = "L'identifiant doit faire 3 à 50 caractères (lettres, chiffres, _ . -).";
                    elseif(strlen($password) < 10) $error = "Le mot de passe doit faire au moins 10 caractères.";
                    elseif($password !== $confirm) $error = "Les deux mots de passe ne sont pas pareils.";
                    else {
                        $am->create($username, $password);
                        Session::setAdmin($am->getByUsername($username));
                        $this->flash("success", "Compte admin créé. Bienvenue !");
                        functions::redirectTo("Admin");
                    }
                } else {
                    // Petite protection contre les essais en boucle
                    $tries = (int) Session::get("login_tries");
                    $lockUntil = (int) Session::get("login_lock");
                    if($lockUntil > time()) {
                        $error = "Trop d'essais. Réessaie dans ".ceil(($lockUntil - time()) / 60)." min.";
                    } elseif($admin = $am->attempt($username, $password)) {
                        Session::remove("login_tries");
                        Session::remove("login_lock");
                        Session::setAdmin($admin);
                        functions::redirectTo("Admin");
                    } else {
                        $tries++;
                        Session::set("login_tries", $tries);
                        if($tries >= 5) { Session::set("login_lock", time() + 300); Session::set("login_tries", 0); }
                        usleep(400000);
                        $error = "Identifiant ou mot de passe incorrect.";
                    }
                }
            }
            $v = new View("Login", "admin");
            $v->generate(["firstRun" => $firstRun, "error" => $error, "username" => $_POST["username"] ?? ""], false);
        }

        private function logout() {
            Session::logout();
            functions::redirectTo("Admin/Connexion");
        }

        // ─── Tableau de bord ────────────────────────────────────

        /** Rectangle du menu : un Super Admin passe de Graphiste à Super Admin (et inversement) */
        private function switchMode() {
            $this->requirePost();
            if(!$this->adminRow || !$this->adminRow->isSuper()) return $this->adminNotFound();
            $to = ($_POST["to"] ?? "") === "graphiste" ? "graphiste" : "super";
            Session::set("admin_mode", $to);
            (new AdminManager())->setLastMode((int) $this->adminRow->get_id(), $to);
            $this->flash("success", $to === "graphiste" ? "Mode Graphiste : seulement le travail de tous les jours." : "Mode Super Admin : tout est accessible.");
            functions::redirectTo("Admin");
        }

        private function dashboard() {
            $cm = new ConversationManager();
            $today = date("Y-m-d"); $in7 = date("Y-m-d", strtotime("+7 days"));
            try { $week = array_values(array_filter((new Planning())->activeOrders(), fn($o) => !empty($o["due_date"]) && $o["due_date"] >= $today && $o["due_date"] <= $in7)); } catch(Throwable $e) { $week = []; }
            $latest = $cm->listForAdmin(false, 12);
            $toAnswer = array_slice(array_values(array_filter($latest, fn($c) => $c->unread > 0)), 0, 5);
            $data = [
                "unreadCount" => $cm->countUnreadFor("admin"), "openCount" => $cm->countOpen(),
                "week" => $week, "toAnswer" => $toAnswer, "recent" => array_slice($latest, 0, 5),
            ];
            if($this->mode === "super") {
                try { $data["pay"] = (new Suivi())->paymentTotals(); } catch(Throwable $e) { $data["pay"] = null; }
                try { $data["drafts"] = (new SiteUpdateManager())->draftCount(); } catch(Throwable $e) { $data["drafts"] = 0; }
                try { $data["reviewSummary"] = (new ReviewManager())->summary(); } catch(Throwable $e) { $data["reviewSummary"] = ["count" => 0, "avg" => 0]; }
                $data["lastBackup"] = Backup::lastRun();
                $data["backupOk"] = Backup::configured();
            }
            $this->view("Dashboard", $data, "Accueil", "dashboard");
        }

        // ─── Projets ────────────────────────────────────────────

        private function projects() {
            $pm = new ProjectManager();
            $arg = $this->url[1] ?? null;
            $action = strtolower($this->url[2] ?? "");

            if($arg === null) {
                return $this->view("Projets", ["projects" => $pm->getAllProjects(), "imageCounts" => $this->imageCounts($pm)], "Projets", "projets");
            }
            if(strtolower($arg) === "ordre") {
                $this->requirePost();
                $ids = json_decode((string) ($_POST["order"] ?? "[]"), true);
                header("Content-Type: application/json");
                if(!is_array($ids)) die(json_encode(["ok" => false]));
                $pm->reorder(array_map("intval", $ids));
                die(json_encode(["ok" => true]));
            }
            if(strtolower($arg) === "nouveau") return $this->projectForm($pm, null);

            if(!ctype_digit((string) $arg) || !($project = $pm->getProject((int) $arg))) return $this->adminNotFound();
            if($action === "supprimer") {
                $this->requirePost();
                (new ProjectImageManager())->deleteFilesForProject((int) $project->get_id());
                ProjectImageManager::deleteFile($project->get_cover_path());
                if($project->get_before_path()) ProjectImageManager::deleteFile($project->get_before_path());
                ProjectFiles::removeDir((string) $project->get_slug());
                $pm->delete((int) $project->get_id());
                $this->flash("success", "Projet « ".$project->get_title()." » supprimé.");
                functions::redirectTo("Admin/Projets");
            }
            if($action !== "") return $this->adminNotFound();
            return $this->projectForm($pm, $project);
        }

        private function imageCounts(ProjectManager $pm) : array {
            $ids = array_map(fn($p) => (int) $p->get_id(), $pm->getAllProjects());
            $out = [];
            foreach((new ProjectImageManager())->getForProjects($ids) as $pid => $imgs) $out[$pid] = $imgs;
            return $out;
        }

        private function projectForm(ProjectManager $pm, ?Project $project) {
            $errors = [];
            $values = $project ? [
                "title" => $project->get_title(), "category" => $project->get_category(), "client" => $project->get_client(),
                "year" => $project->get_year(), "description" => $project->get_description(), "behance_url" => $project->get_behance_url(),
                "title_en" => $project->get_title_en(), "description_en" => $project->get_description_en(),
                "is_online" => (int) $project->get_is_online(), "is_featured" => (int) $project->get_is_featured(),
            ] : ["title" => "", "title_en" => "", "category" => ProjectManager::CATEGORIES[0], "client" => "", "year" => date("Y"), "description" => "", "description_en" => "", "behance_url" => "", "is_online" => 1, "is_featured" => 0];

            if($this->isPost()) {
                $values = [
                    "title" => trim((string) ($_POST["title"] ?? "")),
                    "category" => (string) ($_POST["category"] ?? ""),
                    "client" => trim((string) ($_POST["client"] ?? "")),
                    "year" => trim((string) ($_POST["year"] ?? "")),
                    "description" => trim((string) ($_POST["description"] ?? "")),
                    "title_en" => trim((string) ($_POST["title_en"] ?? "")),
                    "description_en" => trim((string) ($_POST["description_en"] ?? "")),
                    "behance_url" => trim((string) ($_POST["behance_url"] ?? "")),
                    "is_online" => isset($_POST["is_online"]) ? 1 : 0,
                    "is_featured" => isset($_POST["is_featured"]) ? 1 : 0,
                ];
                if($values["title"] === "" || mb_strlen($values["title"]) > 160) $errors[] = "Le titre est obligatoire (160 caractères max).";
                if(mb_strlen($values["title_en"]) > 160) $errors[] = "Le titre anglais est trop long (160 caractères max).";
                if(!in_array($values["category"], ProjectManager::CATEGORIES, true)) $errors[] = "Choisis une catégorie.";
                if($values["year"] !== "" && !preg_match('/^\d{4}$/', $values["year"])) $errors[] = "L'année doit faire 4 chiffres.";
                if($values["behance_url"] !== "" && !preg_match('#^https?://#i', $values["behance_url"])) $errors[] = "Le lien Behance doit commencer par https://";
                if(mb_strlen($values["client"]) > 120) $errors[] = "Le nom du client est trop long.";

                if(!$project && empty($_FILES["cover"]["name"])) $errors[] = "Ajoute le visuel de couverture du projet.";
                if(!$errors) {
                    $row = $values;
                    foreach(["client", "year", "description", "behance_url", "title_en", "description_en"] as $k) if($row[$k] === "") $row[$k] = null;
                    $row["slug"] = $pm->uniqueSlug($values["title"], $project ? (int) $project->get_id() : null);
                    if($project) {
                        $pm->update((int) $project->get_id(), $row);
                        $id = (int) $project->get_id();
                        // Titre changé → dossier et fichiers renommés (nouveau-nom/cover_nouveau-nom.png…)
                        if($row["slug"] !== $project->get_slug()) ProjectFiles::organize($pm->getProject($id));
                    } else {
                        $id = $pm->create($row);
                    }
                    $slug = $row["slug"];
                    $im = new ProjectImageManager();
                    $fresh = $project ? $pm->getProject($id) : null;
                    $oldCover = $fresh ? (string) $fresh->get_cover_path() : "";
                    [$coverPath, $coverError] = $im->storeCover($_FILES["cover"] ?? [], $slug);
                    $upErrors = $coverError ? ["Couverture — ".$coverError] : [];
                    if($coverPath) {
                        // l'ancienne couverture (autre format) est supprimée ; même nom = déjà remplacée
                        if($oldCover !== "" && $oldCover !== $coverPath) ProjectImageManager::deleteFile($oldCover);
                        $pm->update($id, ["cover_path" => $coverPath]);
                    }
                    // Version « avant » (refonte)
                    $oldBefore = $fresh ? (string) $fresh->get_before_path() : "";
                    [$beforePath, $beforeError] = $im->storeBefore($_FILES["before"] ?? [], $slug);
                    if($beforeError) $upErrors[] = "Avant — ".$beforeError;
                    if($beforePath) {
                        if($oldBefore !== "" && $oldBefore !== $beforePath) ProjectImageManager::deleteFile($oldBefore);
                        $pm->update($id, ["before_path" => $beforePath]);
                    } elseif(!empty($_POST["remove_before"]) && $oldBefore !== "") {
                        ProjectImageManager::deleteFile($oldBefore);
                        $pm->update($id, ["before_path" => null]);
                    }
                    [$added, $imgErrors] = $im->storeUploads($id, $_FILES["images"] ?? [], $slug);
                    $upErrors = array_merge($upErrors, $imgErrors);
                    $msg = $project ? "Projet enregistré." : "Projet créé.";
                    if($coverPath) $msg .= " Couverture changée.";
                    if($added) $msg .= " $added réalisation".($added > 1 ? "s" : "")." ajoutée".($added > 1 ? "s" : "").".";
                    if($upErrors) $this->flash("error", $msg." Images refusées : ".implode(" · ", $upErrors));
                    else $this->flash("success", $msg);
                    functions::redirectTo("Admin/Projets/".$id);
                }
            }

            $this->view("ProjetForm", [
                "project" => $project,
                "values" => $values,
                "errors" => $errors,
                "images" => $project ? $project->images() : [],
                "categories" => ProjectManager::CATEGORIES,
            ], $project ? "Modifier le projet" : "Nouveau projet", "projets");
        }

        private function images() {
            $this->requirePost();
            $im = new ProjectImageManager();
            $id = $this->url[1] ?? "";
            $action = strtolower($this->url[2] ?? "");
            if(!ctype_digit((string) $id) || !($img = $im->getImage((int) $id))) return $this->adminNotFound();
            if($action === "supprimer") {
                $im->deleteImage($img);
                $this->flash("success", "Réalisation supprimée.");
            } else return $this->adminNotFound();
            functions::redirectTo("Admin/Projets/".$img->get_project_id());
        }

        // ─── Messages (conversations avec les clients) ─────────

        private function conversations() {
            $cm = new ConversationManager();
            $mm = new MessageManager();
            $me = Session::admin();
            $arg = $this->url[1] ?? null;
            $action = strtolower($this->url[2] ?? "");
            $ajax = ($_SERVER["HTTP_X_REQUESTED_WITH"] ?? "") === "fetch";

            if($arg !== null && strtolower($arg) === "fichier") {
                $m = ctype_digit((string) ($this->url[2] ?? "")) ? $mm->getMessage((int) $this->url[2]) : null;
                if(!$m) return $this->adminNotFound();
                $mm->output($m);
            }

            $current = null;
            if($arg !== null) {
                if(!ctype_digit((string) $arg) || !($current = $cm->getWithUser((int) $arg))) return $this->adminNotFound();
                $id = (int) $current->get_id();
                switch($action) {
                    case "envoyer":
                        $this->requirePost();
                        [$msgId, $error] = $mm->send($id, "admin", (int) $me["id"], (string) ($_POST["body"] ?? ""), $_FILES["file"] ?? null);
                        if(!$error) {
                            if($current->get_status() === "nouveau") $cm->setStatus($id, "en_cours");
                            $sentMsg = $mm->getMessage((int) $msgId);
                            Defer::add(fn() => Discord::relaySiteReply($current, $sentMsg, (string) $me["username"]));
                        }
                        if($ajax) { header("Content-Type: application/json"); die(json_encode($error ? ["ok" => false, "error" => $error] : ["ok" => true, "id" => $msgId])); }
                        if($error) $this->flash("error", $error);
                        functions::redirectTo("Admin/Messages/".$id."#bas");
                    case "nouveaux":
                        $mm->markRead($id, "client");
                        header("Content-Type: application/json");
                        header("Cache-Control: no-store");
                        $base = functions::url("Admin/Messages/Fichier");
                        die(json_encode([
                            "ok" => true,
                            "messages" => array_map(fn($m) => $m->toArray($base), $mm->getForConversation($id, max(0, (int) ($_GET["apres"] ?? 0)))),
                            "read" => $mm->readIds($id, "admin"),
                        ]));
                    case "statut":
                        $this->requirePost();
                        $newStatus = (string) ($_POST["status"] ?? "");
                        if($cm->setStatus($id, $newStatus) && $newStatus !== $current->get_status()) {
                            Defer::add(fn() => Discord::statusChanged($current, $newStatus, (string) $me["username"]." (site)"));
                        }
                        $this->flash("success", "Statut mis à jour.");
                        functions::redirectTo("Admin/Messages/".$id);
                    case "livraison":
                        $this->requirePost();
                        $due = trim((string) ($_POST["due_date"] ?? ""));
                        if($cm->setDueDate($id, $due === "" ? null : $due)) $this->flash("success", $due === "" ? "Date de livraison retirée." : "Livraison prévue le ".date("d/m/Y", strtotime($due)).". Le planning public est à jour.");
                        else $this->flash("error", "Date invalide.");
                        $this->back("Admin/Messages/".$id);
                    case "etape":
                        $this->requirePost();
                        if((new Suivi())->setStep($current, (string) ($_POST["step"] ?? ""), (string) $me["username"])) $this->flash("success", "Étape mise à jour : le client est prévenu.");
                        functions::redirectTo("Admin/Messages/".$id);
                    case "apercu":
                        $this->requirePost();
                        $note = trim(mb_substr((string) ($_POST["note"] ?? ""), 0, 500));
                        $file = $_FILES["file"] ?? null;
                        if(!$file || ($file["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !preg_match('/^image\//', (string) @mime_content_type($file["tmp_name"]))) {
                            $this->flash("error", "Choisis une image pour l'aperçu.");
                            functions::redirectTo("Admin/Messages/".$id);
                        }
                        $body = "👀 ".functions::t("Nouvel aperçu à valider").($note !== "" ? "\n".$note : "");
                        [$msgId, $error] = $mm->send($id, "admin", (int) $me["id"], $body, $file);
                        if($error) { $this->flash("error", $error); functions::redirectTo("Admin/Messages/".$id); }
                        $su = new Suivi();
                        $pid = $su->addPreview($id, (int) $msgId, $note);
                        $su->setStep($current, "apercu", (string) $me["username"], true);
                        $su->event($id, "preview_site", ["preview_id" => $pid, "note" => $note, "image" => functions::url("Admin/Messages/Fichier/".$msgId), "message_id" => (int) $msgId, "by" => (string) $me["username"]]);
                        $this->flash("success", "Aperçu envoyé : le client peut l'approuver ou demander une retouche.");
                        functions::redirectTo("Admin/Messages/".$id."#bas");
                    case "paiement":
                        $this->requirePost();
                        $amount = round((float) str_replace(",", ".", (string) ($_POST["amount"] ?? "0")), 2);
                        if($amount <= 0) { $this->flash("error", "Montant invalide."); functions::redirectTo("Admin/Messages/".$id); }
                        $su = new Suivi();
                        $discount = $current->get_promo_code() ? $current->get_promo_code()." (-".(int) $current->get_promo_percent()." %)" : null;
                        $p = $su->createPayment($id, $amount, (string) ($_POST["label"] ?? ""), (string) ($_POST["kind"] ?? "paiement"), null, (string) $me["username"], null, $discount);
                        $kindLabel = ["paiement" => "Paiement", "acompte" => "Acompte", "devis" => "Devis"][$p["kind"]];
                        $txt = "💳 ".functions::t("{kind} : {amount}", ["kind" => functions::t($kindLabel), "amount" => Suivi::money($p["amount"], $p["currency"])]).($p["label"] !== "" ? " — ".$p["label"] : "")."\n"
                            .($p["kind"] === "devis" ? functions::t("Voir le devis :") : functions::t("Facture et paiement PayPal :"))." ".Suivi::invoiceUrl($p);
                        $mm->send($id, "admin", (int) $me["id"], $txt, null);
                        $su->event($id, "payment_site", ["number" => $p["number"], "amount" => (float) $p["amount"], "currency" => $p["currency"], "kind" => $p["kind"], "label" => $p["label"],
                            "invoice_url" => Suivi::invoiceUrl($p), "pay_url" => Suivi::payUrl($p), "by" => (string) $me["username"]]);
                        $this->flash("success", $kindLabel." ".$p["number"]." créé : le client a le lien.");
                        functions::redirectTo("Admin/Messages/".$id);
                    case "paiementstatut":
                        $this->requirePost();
                        $su = new Suivi();
                        $p = $su->payment((int) ($_POST["payment"] ?? 0));
                        if($p && (int) $p["conversation_id"] === $id) $su->setPaymentStatus((int) $p["id"], (string) ($_POST["status"] ?? ""), (string) $me["username"]);
                        $this->flash("success", "Paiement mis à jour.");
                        functions::redirectTo("Admin/Messages/".$id);
                    case "supprimer":
                        $this->requirePost();
                        $channel = $current->get_discord_channel_id();
                        $cm->delete($id);
                        Defer::add(fn() => Discord::deleteTicket($channel));
                        $this->flash("success", "Conversation supprimée.");
                        functions::redirectTo("Admin/Messages");
                    case "":
                        $mm->markRead($id, "client");
                        break;
                    default:
                        return $this->adminNotFound();
                }
            }

            $archived = $current ? $current->get_status() === "archive" : isset($_GET["archives"]);
            $this->view("Messages", [
                "list" => $cm->listForAdmin($archived),
                "current" => $current,
                "messages" => $current ? $mm->getForConversation((int) $current->get_id()) : [],
                "archived" => $archived,
                "suivi" => $current ? Suivi::forConversation($current) : [],
                "brief" => $current ? Brief::forConversation((int) $current->get_id()) : null,
            ], $current ? "Messages — ".$current->user_name : "Messages", "messages");
        }

        // ─── Paiements + codes promo ────────────────────────────

        private function paymentsPage() {
            $su = new Suivi();
            if($this->isPost()) {
                $this->requirePost();
                $do = (string) ($_POST["do"] ?? "");
                if($do === "promo") {
                    $r = $su->createPromo((string) ($_POST["code"] ?? ""), (int) ($_POST["percent"] ?? 0), (int) ($_POST["max_uses"] ?? 0), (int) ($_POST["days"] ?? 0), (string) ($_POST["note"] ?? ""));
                    $this->flash(is_string($r) ? "error" : "success", is_string($r) ? $r : "Code ".$r["code"]." créé. Le bot l'annonce sur Discord dans la minute.");
                } elseif(in_array($do, ["on", "off", "delete"], true)) {
                    $do === "delete" ? $su->deletePromo((string) ($_POST["code"] ?? "")) : $su->setPromoActive((string) ($_POST["code"] ?? ""), $do === "on");
                    $this->flash("success", "Code promo mis à jour.");
                } elseif($do === "status") {
                    $su->setPaymentStatus((int) ($_POST["payment"] ?? 0), (string) ($_POST["status"] ?? ""), (string) (Session::admin()["username"] ?? ""));
                    $this->flash("success", "Paiement mis à jour.");
                }
                functions::redirectTo("Admin/Paiements");
            }
            $this->view("Paiements", ["payments" => $su->recentPayments(100), "totals" => $su->paymentTotals(), "promos" => $su->promos()], "Paiements", "paiements");
        }

        // ─── Vérifications Discord ──────────────────────────────

        private function verifications() {
            $vm = new DiscordVerificationManager();
            if($this->isPost()) {
                $this->verificationAction($vm);
                functions::redirectTo("Admin/Verifications".(isset($_GET["f"]) ? "?f=".rawurlencode((string) $_GET["f"]) : ""));
            }
            $filter = (string) ($_GET["f"] ?? "");
            if(!in_array($filter, ["linked", "pending", "done"], true)) $filter = "";
            $ban = new Ban();
            $this->view("Verifications", [
                "rows" => $vm->adminList($filter), "counts" => $vm->countByStatus(), "filter" => $filter,
                "configured" => DiscordVerificationManager::configured(),
                "discordBans" => Ban::discordBans(), "ipBans" => $ban->bannedIps(), "ipSet" => $ban->bannedIpSet(),
            ], "Vérifications", "verifications");
        }

        /** Boutons de la page Vérifications : vérifier, retirer la vérif, bans Discord / site / IP */
        private function verificationAction(DiscordVerificationManager $vm) : void {
            $ban = new Ban();
            $do = (string) ($_POST["do"] ?? "");
            $by = (string) (Session::admin()["username"] ?? "admin");
            $reason = mb_substr(trim((string) ($_POST["reason"] ?? "")), 0, 190);
            // Actions sur une IP seule (liste des IP bannies)
            if($do === "ip_ajouter") {
                $ip = trim((string) ($_POST["ip"] ?? ""));
                if($ip === StatsManager::ip()) { $this->flash("error", "C'est ta propre IP : tu te bloquerais le site."); return; }
                $ban->banIp($ip, null, $reason, $by) ? $this->flash("success", "IP $ip bannie.") : $this->flash("error", "Adresse IP invalide.");
                return;
            }
            if($do === "ip_lever") {
                $ip = (string) ($_POST["ip"] ?? "");
                $ban->unbanIp($ip) ? $this->flash("success", "IP $ip débannie.") : $this->flash("error", "Cette IP n'était pas bannie.");
                return;
            }
            $id = (int) ($_POST["id"] ?? 0);
            $row = $id > 0 ? $vm->find($id) : null;
            if(!$row) { $this->flash("error", "Vérification introuvable."); return; }
            $who = $row["discord_name"] ?: ($row["user_name"] ?? "ce client");
            $uid = (int) $row["user_id"];
            $did = (string) $row["discord_id"];
            $ip = (string) ($row["user_ip"] ?? "");
            switch($do) {
                case "verifier":
                    $vm->adminAccept($id) ? $this->flash("success", "$who est vérifié. Le bot lui donne le rôle dans quelques secondes.") : $this->flash("error", "$who est déjà vérifié.");
                    return;
                case "reessayer":
                    $vm->adminAccept($id) ? $this->flash("success", "Le bot va réessayer de donner le rôle à $who.") : $this->flash("error", "Action impossible pour ce statut.");
                    return;
                case "deverifier":
                    if(!$vm->unverify($id)) { $this->flash("error", "$who n'est pas vérifié."); return; }
                    $err = Ban::discordRemoveVerifiedRole($did);
                    $err ? $this->flash("error", "Vérification retirée sur le site, mais le rôle Discord n'a pas pu être enlevé : $err.") : $this->flash("success", "Vérification de $who retirée (rôle enlevé sur Discord).");
                    return;
                case "retirer":
                    $vm->removeLink($id) ? $this->flash("success", "Lien Discord de $who retiré.") : $this->flash("error", "Retire d'abord la vérification avant d'enlever le lien.");
                    return;
                case "ban_discord":
                case "unban_discord":
                    $err = Ban::discordBan($did, $do === "ban_discord");
                    $err ? $this->flash("error", "Discord : $err.") : $this->flash("success", $do === "ban_discord" ? "$who est banni du Discord." : "$who est débanni du Discord. Il peut revenir avec une invitation.");
                    return;
                case "ban_site":
                    $ban->banUser($uid, $reason !== "" ? $reason : "Banni par $by") ? $this->flash("success", "Compte de $who suspendu : il est déconnecté et ne peut plus se connecter.") : $this->flash("error", "Ce compte est déjà suspendu.");
                    return;
                case "unban_site":
                    $ban->unbanUser($uid) ? $this->flash("success", "Compte de $who réactivé.") : $this->flash("error", "Ce compte n'était pas suspendu.");
                    return;
                case "ban_ip":
                    if($ip === "") { $this->flash("error", "Aucune IP connue pour $who (elle est notée à sa prochaine visite connectée)."); return; }
                    if($ip === StatsManager::ip()) { $this->flash("error", "C'est ta propre IP : tu te bloquerais le site."); return; }
                    $ban->banIp($ip, $uid, $reason !== "" ? $reason : "Compte de $who", $by) ? $this->flash("success", "IP de $who ($ip) bannie : le site est bloqué pour cette connexion.") : $this->flash("error", "IP invalide.");
                    return;
                case "unban_ip":
                    $ip !== "" && $ban->unbanIp($ip) ? $this->flash("success", "IP de $who ($ip) débannie.") : $this->flash("error", "Cette IP n'était pas bannie.");
                    return;
            }
            $this->flash("error", "Action inconnue.");
        }

        // ─── Textes du site ─────────────────────────────────────

        // ─── Planning public ────────────────────────────────────

        private function profiles() {
            $manager = new ProfileManager();
            if($this->isPost()) {
                $this->requirePost();
                $action = (string) ($_POST["action"] ?? "");
                if($action === "feature") {
                    $enabled = (($_POST["enabled"] ?? "") === "1") ? "1" : "0";
                    (new SettingManager())->saveMany(["profiles_enabled" => $enabled]);
                    $this->flash("success", $enabled === "1" ? "Les profils personnels sont activés." : "Les profils personnels sont désactivés pour les membres.");
                    functions::redirectTo("Admin/Profils");
                    return;
                }
                try {
                    $id = filter_var($_POST["id"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
                    if(!$id) throw new InvalidArgumentException("Profil introuvable.");
                    if(in_array($action, ["report_review", "report_dismiss"], true)) {
                        if(!$manager->updateReport((int) $id, $action === "report_review" ? "reviewed" : "dismissed")) throw new InvalidArgumentException("Signalement introuvable ou déjà traité.");
                        $this->flash("success", "Signalement traité.");
                    } else {
                        if(!$manager->moderate((int) $id, $action)) throw new InvalidArgumentException("Profil introuvable ou déjà traité.");
                        $this->flash("success", $action === "hide" ? "Profil masqué." : ($action === "restore" ? "Profil réactivé." : "Profil supprimé."));
                    }
                } catch(InvalidArgumentException $e) { $this->flash("error", $e->getMessage()); }
                  catch(Throwable $e) { error_log("SpxrxDesign profile moderation: ".$e->getMessage()); $this->flash("error", "Action de modération impossible."); }
                functions::redirectTo("Admin/Profils");
            }
            $query = trim(mb_substr((string) ($_GET["q"] ?? ""), 0, 120));
            $settings = (new SettingManager())->getAllSettings();
            $this->view("Profils", ["profiles" => $manager->adminList($query), "reports" => $manager->reportList(), "query" => $query, "profilesEnabled" => ($settings["profiles_enabled"] ?? "1") === "1"], "Profils des membres", "profils");
        }

        private function planning() {
            $sm = new SettingManager();
            if($this->isPost()) {
                $do = (string) ($_POST["do"] ?? "");
                if($do === "reglages") {
                    $num = fn($k, $max) => ($v = trim((string) ($_POST[$k] ?? ""))) === "" ? "" : (string) max(1, min($max, (int) $v));
                    $off = array_values(array_filter(array_map("intval", (array) ($_POST["planning_off"] ?? [])), fn($d) => $d >= 1 && $d <= 7));
                    $closed = [];
                    foreach(Planning::closedRanges(["planning_closed" => (string) ($_POST["planning_closed"] ?? "")]) as [$a, $b]) $closed[] = $a === $b ? $a : "$a > $b";
                    $sm->saveMany([
                        "planning_auto" => !empty($_POST["planning_auto"]) ? "1" : "0",
                        "planning_public" => !empty($_POST["planning_public"]) ? "1" : "0",
                        "planning_capacity" => $num("planning_capacity", 99),
                        "planning_days" => $num("planning_days", 90),
                        "planning_off" => implode(",", $off),
                        "planning_closed" => implode("\n", array_slice($closed, 0, 30)),
                    ]);
                    $this->flash("success", "Planning enregistré. Il est déjà en ligne.");
                } elseif($do === "attente_suppr") {
                    (new Waitlist())->remove((int) ($_POST["id"] ?? 0));
                    $this->flash("success", "Retiré de la liste d'attente.");
                } elseif($do === "dates") {
                    $cm = new ConversationManager();
                    $bad = 0;
                    foreach((array) ($_POST["due"] ?? []) as $id => $date) {
                        $date = trim((string) $date);
                        if(!ctype_digit((string) $id)) continue;
                        if(!$cm->setDueDate((int) $id, $date === "" ? null : $date)) $bad++;
                    }
                    $this->flash($bad ? "error" : "success", $bad ? "$bad date(s) invalide(s) ignorée(s), le reste est enregistré." : "Dates de livraison enregistrées.");
                }
                functions::redirectTo("Admin/Planning");
            }
            $s = $sm->getAllSettings();
            Planning::reset();
            try { $waitlist = (new Waitlist())->all(); } catch(Throwable $e) { $waitlist = []; }
            $this->view("Planning", ["s" => $s, "orders" => (new Planning())->activeOrders(), "summary" => Planning::summary($s), "waitlist" => $waitlist], "Planning", "planning");
        }

        private function texts() {
            $sm = new SettingManager();
            if($this->isPost()) {
                $values = array_intersect_key($_POST, SettingManager::DEFAULTS);
                unset($values["stats_salt"], $values["stats_tv_key"]);
                foreach($values as $k => $v) $values[$k] = mb_substr((string) $v, 0, 3000);
                if(isset($values["notify_email"]) && trim($values["notify_email"]) !== "" && !filter_var(trim($values["notify_email"]), FILTER_VALIDATE_EMAIL)) {
                    $this->flash("error", "Le courriel de notification n'est pas valide : rien n'a été enregistré.");
                    functions::redirectTo("Admin/Textes");
                }
                if(isset($values["availability"]) && !isset(functions::AVAILABILITY[$values["availability"]])) unset($values["availability"]);
                if(isset($values["currency"]) && !in_array($values["currency"], ["EUR", "CAD", "USD", "CHF", "GBP"], true)) unset($values["currency"]);
                if(isset($values["express_pct"])) $values["express_pct"] = trim($values["express_pct"]) === "" ? "" : (string) max(0, min(200, (int) $values["express_pct"]));
                if(isset($values["config_remises"])) $values["config_remises"] = implode(",", array_slice(array_map(fn($p) => (string) max(0, min(90, (int) trim($p))), array_filter(explode(",", $values["config_remises"]), fn($p) => trim($p) !== "")), 0, 10)) ?: "0";
                if(isset($values["retouches_incluses"])) $values["retouches_incluses"] = (string) max(0, min(20, (int) $values["retouches_incluses"]));
                if(isset($values["paypal_me"])) $values["paypal_me"] = preg_replace('#^https?://(www\.)?paypal\.me/#i', "", trim(rtrim($values["paypal_me"], "/")));
                $sm->saveMany($values);
                $this->flash("success", "Textes enregistrés. Ils sont déjà en ligne.");
                functions::redirectTo("Admin/Textes");
            }
            $this->view("Textes", ["s" => $sm->getAllSettings()], "Textes du site", "textes");
        }

        // ─── Avis clients ───────────────────────────────────────

        private function reviews() {
            $rm = new ReviewManager();
            $id = (int) ($this->url[1] ?? 0);
            $action = strtolower($this->url[2] ?? "");
            if($id > 0) {
                $this->requirePost();
                $r = $rm->find($id);
                if(!$r) { $this->flash("error", "Avis introuvable."); functions::redirectTo("Admin/Avis"); }
                if($action === "statut") {
                    $status = ($_POST["status"] ?? "") === "hidden" ? "hidden" : "visible";
                    $rm->setStatus($id, $status);
                    if($status === "hidden") Defer::add(fn() => Discord::deleteReviewMessage($r));
                    elseif($r["source"] === "site") Defer::add(fn() => Discord::postReview($rm->find($id)));
                    $this->flash("success", $status === "hidden" ? "Avis masqué (retiré du site et de Discord)." : "Avis de nouveau visible.");
                } elseif($action === "supprimer") {
                    $rm->delete($id);
                    Defer::add(fn() => Discord::deleteReviewMessage($r));
                    $this->flash("success", "Avis supprimé.");
                }
                functions::redirectTo("Admin/Avis");
            }
            $this->view("Avis", ["reviews" => $rm->all(), "summary" => $rm->summary()], "Avis clients", "avis");
        }

        // ─── Stats (écran TV) ────────────────────────────────────

        private function stats() {
            if(strtolower($this->url[1] ?? "") === "nouveaulien") {
                $this->requirePost();
                StatsManager::tvKey(true);
                $this->flash("success", "Nouveau lien créé. L'ancien ne marche plus : mets le nouveau sur la TV.");
                functions::redirectTo("Admin/Stats");
            }
            $tvUrl = functions::url("Stats/Tv/".StatsManager::tvKey());
            $this->view("Stats", ["tvUrl" => $tvUrl], "Stats", "stats");
        }

        // ─── Mises à jour du site : brouillons à valider, puis page publique + annonce Discord ───────

        /** Annonce dans Discord et retient que c'est fait. Retourne le message à afficher. */
        private function announceUpdate(SiteUpdateManager $mgr, int $id) : array {
            $u = $mgr->find($id);
            if(!$u || $u["status"] !== "publie") return ["error", "Publie d'abord la mise à jour : un brouillon ne part pas dans Discord."];
            if(SiteUpdateManager::announce($u)) { $mgr->markPosted($id); return ["success", "Annonce envoyée dans le salon Discord."]; }
            return ["error", "Envoi impossible : vérifie DISCORD_UPDATES_WEBHOOK dans defines.php."];
        }

        /** Contrôle commun du formulaire (nouvelle mise à jour / modification) */
        private function checkUpdate(array $in) : ?string {
            if($in["title"] === "" || mb_strlen($in["title"]) > 150) return "Indique un titre (150 caractères maximum).";
            if($in["body"] === "" || mb_strlen($in["body"]) > 3500) return "Décris la mise à jour (3 500 caractères maximum).";
            if($in["version"] !== "" && !preg_match('/^[0-9A-Za-z.\\-]{1,20}$/', $in["version"])) return "Numéro de version : lettres, chiffres, points et tirets seulement.";
            return null;
        }

        private function siteUpdates() {
            $mgr = new SiteUpdateManager();
            $action = strtolower($this->url[1] ?? "");
            $id = (int) ($this->url[2] ?? 0);

            if(in_array($action, ["publier", "brouillon", "envoyer", "supprimer"], true)) {
                $this->requirePost();
                $u = $id ? $mgr->find($id) : null;
                if(!$u) return $this->adminNotFound();
                if($action === "supprimer") { $mgr->remove($id); $this->flash("success", "Mise à jour supprimée."); }
                elseif($action === "brouillon") { $mgr->unpublish($id); $this->flash("success", "Remise en brouillon : elle n'est plus sur la page publique."); }
                elseif($action === "publier") {
                    $mgr->publish($id);
                    if(!empty($_POST["annoncer"])) { [$t, $m] = $this->announceUpdate($mgr, $id); $this->flash($t, $t === "success" ? "Publiée sur la page Mises à jour. ".$m : "Publiée sur la page Mises à jour, mais : ".$m); }
                    else $this->flash("success", "Publiée sur la page Mises à jour.");
                } else { [$t, $m] = $this->announceUpdate($mgr, $id); $this->flash($t, $m); }
                functions::redirectTo("Admin/MiseAJour");
            }

            // Modifier une mise à jour (brouillon ou déjà publiée)
            if($action === "modifier") {
                $u = $id ? $mgr->find($id) : null;
                if(!$u) return $this->adminNotFound();
                $error = null; $old = ["version" => $u["version"], "title" => $u["title"], "body" => $u["body"]];
                if($this->isPost()) {
                    $this->requirePost();
                    $old = ["version" => trim((string) ($_POST["version"] ?? "")), "title" => trim((string) ($_POST["title"] ?? "")), "body" => trim((string) ($_POST["body"] ?? ""))];
                    $error = $this->checkUpdate($old);
                    if(!$error) {
                        $mgr->edit($id, $old["version"], $old["title"], $old["body"]);
                        if(($_POST["do"] ?? "") === "publish") {
                            $mgr->publish($id);
                            if(!empty($_POST["annoncer"])) { [$t, $m] = $this->announceUpdate($mgr, $id); $this->flash($t, $t === "success" ? "Modifiée et publiée. ".$m : "Modifiée et publiée, mais : ".$m); }
                            else $this->flash("success", "Modifiée et publiée sur la page Mises à jour.");
                        } else $this->flash("success", "Modifications enregistrées.");
                        functions::redirectTo("Admin/MiseAJour");
                    }
                }
                return $this->view("MiseAJourEdit", ["u" => $u, "old" => $old, "error" => $error, "webhook" => SiteUpdateManager::webhookConfigured()], "Modifier la mise à jour", "miseajour");
            }
            if($action !== "") return $this->adminNotFound();

            // Nouvelle mise à jour écrite à la main
            $error = null; $old = ["version" => "", "title" => "", "body" => ""];
            if($this->isPost()) {
                $old = ["version" => trim((string) ($_POST["version"] ?? "")), "title" => trim((string) ($_POST["title"] ?? "")), "body" => trim((string) ($_POST["body"] ?? ""))];
                $error = $this->checkUpdate($old);
                if(!$error) {
                    $publish = ($_POST["do"] ?? "") === "publish";
                    $newId = $mgr->add($old["version"], $old["title"], $old["body"], $publish ? "publie" : "brouillon");
                    if($publish && !empty($_POST["annoncer"])) { [$t, $m] = $this->announceUpdate($mgr, $newId); $this->flash($t, $t === "success" ? "Publiée sur la page. ".$m : "Publiée sur la page, mais : ".$m); }
                    else $this->flash("success", $publish ? "Publiée sur la page Mises à jour." : "Brouillon enregistré : valide-le quand tu veux.");
                    functions::redirectTo("Admin/MiseAJour");
                }
            }
            $this->view("MiseAJour", ["list" => $mgr->all(100), "error" => $error, "old" => $old, "webhook" => SiteUpdateManager::webhookConfigured(), "nextVersion" => $mgr->nextVersion()], "Mises à jour", "miseajour");
        }

        // ─── Sauvegardes (envoyées dans un salon Discord privé) ─────

        private function backups() {
            if($this->isPost()) {
                [$ok, $msg] = Backup::run();
                $this->flash($ok ? "success" : "error", $msg);
                functions::redirectTo("Admin/Sauvegardes");
            }
            $this->view("Sauvegardes", ["configured" => Backup::configured(), "last" => Backup::lastRun()], "Sauvegardes", "sauvegardes");
        }

        // ─── Admins ─────────────────────────────────────────────

        private function admins() {
            $am = new AdminManager();
            $me = Session::admin();
            $id = $this->url[1] ?? null;
            $action = strtolower($this->url[2] ?? "");

            if($id !== null) {
                $this->requirePost();
                if(!in_array($action, ["supprimer", "role"], true) || !ctype_digit((string) $id) || !($target = $am->getAdmin((int) $id))) return $this->adminNotFound();
                if($action === "role") {
                    $role = ($_POST["role"] ?? "") === "graphiste" ? "graphiste" : "super";
                    if((int) $target->get_id() === (int) $me["id"]) $this->flash("error", "Tu ne peux pas changer ton propre rôle.");
                    elseif($role === "graphiste" && $target->isSuper() && $am->countSupers() <= 1) $this->flash("error", "Il doit rester au moins un Super Admin.");
                    else { $am->setRole((int) $target->get_id(), $role); $this->flash("success", "« ".$target->get_username()." » est maintenant ".($role === "super" ? "Super Admin." : "Graphiste.")); }
                    functions::redirectTo("Admin/Admins");
                }
                if((int) $target->get_id() === (int) $me["id"]) $this->flash("error", "Tu ne peux pas supprimer ton propre compte.");
                elseif($am->countAdmins() <= 1) $this->flash("error", "Il doit rester au moins un admin.");
                elseif($target->isSuper() && $am->countSupers() <= 1) $this->flash("error", "Il doit rester au moins un Super Admin.");
                else {
                    $am->delete((int) $target->get_id());
                    $this->flash("success", "Admin « ".$target->get_username()." » supprimé.");
                }
                functions::redirectTo("Admin/Admins");
            }

            $error = null;
            $username = "";
            if($this->isPost()) {
                $username = trim((string) ($_POST["username"] ?? ""));
                $password = (string) ($_POST["password"] ?? "");
                if(!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) $error = "L'identifiant doit faire 3 à 50 caractères (lettres, chiffres, _ . -).";
                elseif($am->getByUsername($username)) $error = "Cet identifiant est déjà pris.";
                elseif(strlen($password) < 10) $error = "Le mot de passe doit faire au moins 10 caractères.";
                elseif($password !== ($_POST["password_confirm"] ?? "")) $error = "Les deux mots de passe ne sont pas pareils.";
                else {
                    $role = ($_POST["role"] ?? "graphiste") === "super" ? "super" : "graphiste";
                    $am->create($username, $password, $role);
                    $this->flash("success", "Admin « $username » créé en ".($role === "super" ? "Super Admin" : "Graphiste").". Donne-lui son identifiant et son mot de passe.");
                    functions::redirectTo("Admin/Admins");
                }
            }
            $this->view("Admins", ["admins" => $am->getAllAdmins(), "me" => $me, "error" => $error, "newUsername" => $username], "Admins", "admins");
        }

        // ─── Compte ─────────────────────────────────────────────

        private function account() {
            $error = null;
            if($this->isPost()) {
                $am = new AdminManager();
                $me = Session::admin();
                $current = (string) ($_POST["current"] ?? "");
                $new = (string) ($_POST["new"] ?? "");
                if(!$am->attempt($me["username"], $current)) $error = "Le mot de passe actuel est incorrect.";
                elseif(strlen($new) < 10) $error = "Le nouveau mot de passe doit faire au moins 10 caractères.";
                elseif($new !== ($_POST["confirm"] ?? "")) $error = "Les deux nouveaux mots de passe ne sont pas pareils.";
                else {
                    $am->changePassword((int) $me["id"], $new);
                    $this->flash("success", "Mot de passe changé.");
                    functions::redirectTo("Admin/Compte");
                }
            }
            $this->view("Compte", ["error" => $error], "Mon compte", "compte");
        }
    }
