<?php
    /**
     * API pour le bot Discord (discord-bot/) — /fr/Api/Discord/...
     *   POST /Api/Discord/Message   message écrit dans un salon ticket → conversation du client
     *   POST /Api/Discord/Statut    commande /statut → statut de la conversation
     *   POST /Api/Discord/Verifications      vérifications acceptées par le site, à traiter par le bot (rôle à donner)
     *   POST /Api/Discord/VerificationDone   le bot a donné le rôle (ok) ou n'a pas pu (error)
     *   POST /Api/Discord/MemberCheck        un membre rejoint le serveur : doit-il recevoir le rôle ?
     *   POST /Api/Discord/VerificationForcer { discord_id } /verification donner : vérifié à la main par l'équipe
     *   POST /Api/Discord/VerificationsListe /verification liste : clients qui attendent (lié, pas encore vérifié)
     *   POST /Api/Discord/Sync               le bot envoie ses réglages (token, catégories, salons) → plus besoin de les recopier
     *   POST /Api/Discord/Ping               diagnostic complet du lien (vu depuis le site)
     *   POST /Api/Discord/Avis               avis laissé avec /avis → enregistré, affiché sur le site
     *   POST /Api/Discord/AvisMessage        le bot a publié la carte de l'avis (id du message)
     *   POST /Api/Discord/AvisSupprimer      avis retiré par l'équipe
     *   POST /Api/Discord/Termines           demandes terminées à traiter (rôle Client + demande d'avis)
     *   POST /Api/Discord/TermineFait        le bot a traité une demande terminée
     *   POST /Api/Discord/Dispo              /dispo → disponibilité affichée sur le site
 *   POST /Api/Discord/StatsDiscord       photo du serveur (membres, messages, vocal…) pour l'écran Stats, chaque minute
 *   POST /Api/Discord/Commande           /commander : demande créée depuis Discord (compte créé si besoin)
 *   POST /Api/Discord/MesDemandes        /macommande : demandes du client relié à ce Discord
 *   POST /Api/Discord/ComptesSupprimes   comptes supprimés sur le site : le bot retire les rôles Vérifié et Client
 *   POST /Api/Discord/CompteSupprimeFait le bot a retiré les rôles (ou la personne n'est plus sur le serveur)
 *   ── Suivi des commandes (v11) ──
 *   POST /Api/Discord/Evenements         ce qui s'est passé sur le site (étape, aperçu validé, paiement…) → à poster sur Discord
 *   POST /Api/Discord/EvenementsVus      { ids } traités par le bot
 *   POST /Api/Discord/Suivi              { channel_id } étape, aperçus, paiements de la demande
 *   POST /Api/Discord/Etape              { channel_id, step, author } /etape
 *   POST /Api/Discord/Apercu             { channel_id, message_id, image_url, filename, note, author } /apercu
 *   POST /Api/Discord/ApercuReponse      { preview_id, discord_id, answer, note } boutons du MP au client
 *   POST /Api/Discord/Paiement           { channel_id, amount, label, kind, bot_id, author } /paiement → facture
 *   POST /Api/Discord/PaiementStatut     { bot_id, status, author } « Marquer payé » / « Annuler »
 *   POST /Api/Discord/Promos             liste des codes promo
 *   POST /Api/Discord/Promo              { code, percent, max_uses, days, note } /promo creer
 *   POST /Api/Discord/PromoEtat          { code, action: off|on|delete }
 *   POST /Api/Discord/PromosAnnonce      codes créés sur le site pas encore annoncés (et marque annoncés)
     *   GET  /Api/Public/Avis                note moyenne + derniers avis (public)
     * Authentification : en-tête X-Bot-Secret = DISCORD_BOT_SECRET.
     */
    class ControllerApi extends Controller {
        public function __construct(array $url) {
            header("Content-Type: application/json");
            header("Cache-Control: no-store");
            $parts = array_map("strtolower", array_slice($url, 1));
            if(($parts[0] ?? "") === "public") return $this->publicApi($parts[1] ?? "", $url[3] ?? "");
            if(($parts[0] ?? "") !== "discord") $this->out(404, ["ok" => false, "error" => "not_found"]);
            if(($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") $this->out(405, ["ok" => false, "error" => "method"]);
            $secret = (string) ($_SERVER["HTTP_X_BOT_SECRET"] ?? "");
            if(DISCORD_BOT_SECRET === "" || !hash_equals(DISCORD_BOT_SECRET, $secret)) $this->out(401, ["ok" => false, "error" => "unauthorized"]);
            $in = json_decode((string) file_get_contents("php://input"), true);
            if(!is_array($in)) $this->out(400, ["ok" => false, "error" => "bad_json"]);

            if(($parts[1] ?? "") === "stats") $this->out(200, ["ok" => true] + $this->statsSummary());
            if(($parts[1] ?? "") === "statsdiscord") $this->out(StatsManager::saveDiscordStats($in) ? 200 : 500, ["ok" => true]);
            if(in_array($parts[1] ?? "", ["verifications", "verificationdone", "membercheck", "verificationforcer", "verificationsliste"], true)) return $this->verification($parts[1], $in);
            switch($parts[1] ?? "") {
                case "sync": return $this->sync($in);
                case "ping": return $this->ping();
                case "avis": return $this->review($in);
                case "avismessage": return $this->reviewMessage($in);
                case "avissupprimer": return $this->reviewDelete($in);
                case "termines": return $this->closed();
                case "terminefait": return $this->closedDone($in);
                case "dispo": return $this->availability($in);
                case "commande": return $this->order($in);
                case "mesdemandes": return $this->myRequests($in);
                case "comptessupprimes": return $this->deletedAccounts();
                case "comptesupprimefait": return $this->deletedAccountDone($in);
                case "evenements": $this->out(200, ["ok" => true, "items" => (new Suivi())->pendingEvents()]);
                case "evenementsvus": (new Suivi())->markEvents((array) ($in["ids"] ?? [])); $this->out(200, ["ok" => true]);
                case "apercureponse": return $this->previewAnswer($in);
                case "paiementstatut": return $this->paymentStatus($in);
                case "promos": $this->out(200, ["ok" => true, "items" => array_map([Suivi::class, "promoExport"], (new Suivi())->promos()), "order_url" => functions::url("Contact")]);
                case "promo": return $this->promoCreate($in);
                case "promoetat": return $this->promoState($in);
                case "promosannonce": return $this->promosToAnnounce();
            }

            $cm = new ConversationManager();
            $conv = $cm->getByDiscordChannel((string) ($in["channel_id"] ?? ""));
            if(!$conv) $this->out(404, ["ok" => false, "error" => "no_ticket"]);

            switch($parts[1] ?? "") {
                case "message": return $this->message($cm, $conv, $in);
                case "statut": return $this->status($cm, $conv, $in);
                case "suivi": $this->out(200, ["ok" => true] + $this->followUp($conv));
                case "etape": return $this->step($conv, $in);
                case "apercu": return $this->preview($conv, $in);
                case "paiement": return $this->payment($conv, $in);
                default: $this->out(404, ["ok" => false, "error" => "not_found"]);
            }
        }

        // ─── Liaison automatique ────────────────────────────────

        private function sync(array $in) {
            [$saved, $errors] = DiscordConfig::save($in);
            $this->out(200, ["ok" => !$errors, "saved" => $saved, "errors" => $errors, "config" => DiscordConfig::summary()]);
        }

        private function ping() {
            $cat = DiscordConfig::ticketCategory();
            $check = null;
            if(Discord::enabled()) {
                [$code, $data] = Discord::api("GET", "/channels/".$cat);
                $check = ["code" => $code, "name" => $data["name"] ?? null, "type" => $data["type"] ?? null];
            }
            $this->out(200, ["ok" => true, "site_to_discord" => Discord::enabled(), "category_check" => $check,
                "curl" => function_exists("curl_init"), "oauth" => DiscordVerificationManager::configured(),
                "storage_writable" => is_writable(PATH_STORAGE)] + DiscordConfig::summary());
        }

        // ─── Avis ───────────────────────────────────────────────

        private function review(array $in) {
            $did = (string) ($in["discord_id"] ?? "");
            $stars = (int) ($in["stars"] ?? 0);
            $text = trim((string) ($in["text"] ?? ""));
            if(!preg_match('/^\d{5,25}$/', $did) || $stars < 1 || $stars > 5 || mb_strlen($text) < 3) $this->out(400, ["ok" => false, "error" => "bad_review"]);
            $rm = new ReviewManager();
            $r = $rm->save(["discord_id" => $did], (string) ($in["name"] ?? "Client"), isset($in["avatar"]) ? (string) $in["avatar"] : null,
                $stars, $text, (string) ($in["product"] ?? ""), "discord");
            $this->out(200, ["ok" => true, "review" => ReviewManager::export($r, true), "summary" => $rm->summary()]);
        }

        private function reviewMessage(array $in) {
            $id = (int) ($in["id"] ?? 0);
            $ch = preg_replace('/\D/', '', (string) ($in["channel_id"] ?? "")) ?: null;
            $msg = preg_replace('/\D/', '', (string) ($in["message_id"] ?? "")) ?: null;
            if($id <= 0) $this->out(400, ["ok" => false, "error" => "bad_id"]);
            (new ReviewManager())->setDiscordMessage($id, $ch, $msg);
            $this->out(200, ["ok" => true]);
        }

        private function reviewDelete(array $in) {
            $rm = new ReviewManager();
            $r = $rm->byDiscord((string) ($in["discord_id"] ?? ""));
            if(!$r) $this->out(404, ["ok" => false, "error" => "no_review"]);
            $rm->delete((int) $r["id"]);
            $this->out(200, ["ok" => true, "review" => ReviewManager::export($r, true), "summary" => $rm->summary()]);
        }

        // ─── Demandes terminées (rôle Client + demande d'avis) ──

        private function closed() {
            $items = array_map(fn($r) => ["id" => (int) $r["id"], "discord_id" => (string) $r["discord_id"], "user_name" => (string) ($r["user_name"] ?? ""),
                "lang" => (string) ($r["lang"] ?? "fr"), "channel_id" => (string) ($r["discord_channel_id"] ?? ""), "has_review" => !empty($r["review_id"])],
                (new ConversationManager())->closedForBot());
            $this->out(200, ["ok" => true, "items" => $items, "review_url" => functions::url("Avis")]);
        }

        private function closedDone(array $in) {
            $id = (int) ($in["id"] ?? 0);
            if($id <= 0) $this->out(400, ["ok" => false, "error" => "bad_id"]);
            (new ConversationManager())->markClosedHandled($id);
            $this->out(200, ["ok" => true]);
        }

        // ─── Disponibilité ──────────────────────────────────────

        private function availability(array $in) {
            $state = (string) ($in["state"] ?? "");
            if(!isset(functions::AVAILABILITY[$state])) $this->out(400, ["ok" => false, "error" => "bad_state"]);
            // Réglée à la main depuis Discord : le mode automatique (Admin → Planning) se met en pause
            (new SettingManager())->saveMany(["availability" => $state, "availability_note" => mb_substr((string) ($in["note"] ?? ""), 0, 120), "availability_note_en" => "", "planning_auto" => "0"]);
            $this->out(200, ["ok" => true, "state" => $state, "label" => functions::AVAILABILITY[$state]]);
        }

        // ─── Commande depuis Discord ────────────────────────────

        /** Client du site relié à ce Discord (compte actif), ou null */
        private function userForDiscord(string $did) : ?User {
            if(!preg_match('/^\d{15,25}$/', $did)) return null;
            $row = (new DiscordVerificationManager())->byDiscordId($did);
            return $row ? (new UserManager())->getUser((int) $row["user_id"]) : null;
        }

        /**
         * { discord_id, discord_name, name, email?, types[], message, deadline? }
         * → { ok, conversation_id, channel_id, url, created_account }
         * Erreurs : need_email (Discord pas relié : demander le courriel), email_exists (compte existant : se connecter et relier Discord),
         *           bad_email, too_short, too_many
         */
        private function order(array $in) {
            $did = (string) ($in["discord_id"] ?? "");
            if(!preg_match('/^\d{15,25}$/', $did)) $this->out(400, ["ok" => false, "error" => "bad_discord_id"]);
            $message = trim(str_replace("\r\n", "\n", (string) ($in["message"] ?? "")));
            $deadline = mb_substr(trim((string) ($in["deadline"] ?? "")), 0, 120);
            $types = array_values(array_intersect((array) ($in["types"] ?? []), ConversationManager::TYPES));
            if(mb_strlen($message) < 10) $this->out(400, ["ok" => false, "error" => "too_short"]);
            $message = mb_substr($message, 0, 5000);
            $promo = null;
            if(trim((string) ($in["promo"] ?? "")) !== "") {
                $promo = (new Suivi())->checkPromo((string) $in["promo"]);
                if(is_string($promo)) $this->out(400, ["ok" => false, "error" => "bad_promo", "message" => $promo]);
                $message .= "\n\n🏷 Code promo : ".$promo["code"]." (-".(int) $promo["percent"]." %)";
            }

            $um = new UserManager();
            $user = $this->userForDiscord($did);
            $created = false;
            if(!$user) {
                $email = mb_strtolower(trim((string) ($in["email"] ?? "")));
                if($email === "") $this->out(409, ["ok" => false, "error" => "need_email"]);
                if(!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) $this->out(400, ["ok" => false, "error" => "bad_email"]);
                if($um->getByEmail($email)) $this->out(409, ["ok" => false, "error" => "email_exists", "login_url" => functions::url("Compte/Connexion?retour=Verification"), "verify_url" => functions::url("Verification")]);
                $name = trim((string) ($in["name"] ?? "")) ?: trim((string) ($in["discord_name"] ?? "")) ?: "Client Discord";
                $userId = $um->createFromDiscord($name, $email);
                $vm = new DiscordVerificationManager();
                if($vm->link($userId, $did, (string) ($in["discord_name"] ?? $name), null) !== "ok") error_log("SpxrxDesign commande : Discord $did déjà relié ailleurs");
                $user = $um->getUser($userId);
                $created = true;
            }
            if(!$user) $this->out(500, ["ok" => false, "error" => "user"]);

            $cm = new ConversationManager();
            if($cm->tooManyFrom((int) $user->get_id())) $this->out(429, ["ok" => false, "error" => "too_many"]);
            $convId = $cm->create((int) $user->get_id(), $types, $deadline !== "" ? $deadline : null);
            if($promo) (new Suivi())->usePromo($convId, $promo);
            $mm = new MessageManager();
            [$msgId] = $mm->send($convId, "client", null, $message, null);
            $mm->markNotified([(int) $msgId]);
            $conv = $cm->getConversation($convId);
            Notifier::newConversation($conv, $user, $message);
            $channelId = Discord::openTicket($conv, $user, $mm->getMessage((int) $msgId)); // tout de suite : le bot renvoie le lien du salon
            $this->out(200, ["ok" => true, "conversation_id" => $convId, "channel_id" => (string) ($channelId ?? ""),
                "url" => functions::url("Messages/".$convId), "created_account" => $created, "email" => $created ? $user->get_email() : null]);
        }

        /** { discord_id } → demandes du client relié (pour /macommande) */
        private function myRequests(array $in) {
            $user = $this->userForDiscord((string) ($in["discord_id"] ?? ""));
            if(!$user) $this->out(200, ["ok" => true, "linked" => false, "items" => [], "contact_url" => functions::url("Contact")]);
            $items = array_map(fn($c) => [
                "id" => (int) $c->get_id(), "title" => $c->title(), "status" => $c->get_status(), "status_label" => $c->statusLabel(),
                "step" => $c->get_step(), "step_label" => $c->stepLabel(),
                "deadline" => (string) ($c->get_deadline() ?? ""), "created_at" => strtotime((string) $c->get_created_at()),
                "last_message_at" => strtotime((string) $c->get_last_message_at()), "unread" => (int) $c->unread,
                "last_sender" => (string) ($c->last_sender ?? ""), "url" => functions::url("Messages/".$c->get_id()),
            ], array_slice((new ConversationManager())->listForUser((int) $user->get_id()), 0, 10));
            $this->out(200, ["ok" => true, "linked" => true, "name" => $user->get_name(), "verified" => $user->isVerified(), "items" => $items,
                "space_url" => functions::url("Espace"), "contact_url" => functions::url("Contact")]);
        }

        // ─── Comptes supprimés (rôles à retirer sur Discord) ────

        private function deletedAccounts() {
            try { $rows = (new DiscordVerificationManager())->deletedToClean(); } catch(Throwable $e) { $rows = []; } // colonnes pas encore créées
            $this->out(200, ["ok" => true, "items" => array_map(fn($r) => ["id" => (int) $r["id"], "discord_id" => (string) $r["discord_id"],
                "discord_name" => (string) $r["discord_name"], "user_name" => (string) ($r["user_name"] ?? "")], $rows)]);
        }

        private function deletedAccountDone(array $in) {
            $id = (int) ($in["id"] ?? 0);
            if($id <= 0) $this->out(400, ["ok" => false, "error" => "bad_id"]);
            (new DiscordVerificationManager())->markRolesRemoved($id);
            $this->out(200, ["ok" => true]);
        }

        /** Vérification Discord : le bot vient chercher les acceptations et confirme le rôle donné */
        private function verification(string $what, array $in) {
            $vm = new DiscordVerificationManager();
            if($what === "verifications") {
                $this->out(200, ["ok" => true, "items" => array_map(fn($r) => [
                    "id" => (int) $r["id"], "discord_id" => (string) $r["discord_id"],
                    "discord_name" => (string) $r["discord_name"], "user_name" => (string) ($r["user_name"] ?? ""),
                ], $vm->pending())]);
            }
            if($what === "verificationdone") {
                $id = (int) ($in["id"] ?? 0);
                if($id <= 0) $this->out(400, ["ok" => false, "error" => "bad_id"]);
                $vm->report($id, !empty($in["ok"]), isset($in["error"]) ? (string) $in["error"] : null);
                $this->out(200, ["ok" => true]);
            }
            if($what === "verificationsliste") {
                $rows = array_merge($vm->adminList("linked"), $vm->adminList("pending"));
                $this->out(200, ["ok" => true, "counts" => $vm->countByStatus(), "items" => array_map(fn($r) => [
                    "id" => (int) $r["id"], "discord_id" => (string) $r["discord_id"], "discord_name" => (string) $r["discord_name"],
                    "user_name" => (string) ($r["user_name"] ?? ""), "status" => (string) $r["status"],
                    "last_error" => (string) ($r["last_error"] ?? ""), "since" => strtotime((string) $r["updated_at"]) ?: null,
                ], array_slice($rows, 0, 50))]);
            }
            if($what === "verificationforcer") {
                // Le bot a déjà donné le rôle : on note « vérifié » sur le site si ce Discord est lié à un compte
                $did = (string) ($in["discord_id"] ?? "");
                $row = preg_match('/^\d{5,25}$/', $did) ? $vm->byDiscordId($did) : null;
                if(!$row) $this->out(200, ["ok" => true, "linked" => false]);
                $was = (string) $row["status"];
                $vm->markDone((int) $row["id"]);
                $this->out(200, ["ok" => true, "linked" => true, "id" => (int) $row["id"], "user_name" => (string) ($row["user_name"] ?? ""), "was" => $was]);
            }
            // membercheck : { discord_id } → { give_role, id, user_name } (acceptée par le site, ou déjà vérifiée)
            $did = (string) ($in["discord_id"] ?? "");
            $row = preg_match('/^\d{5,25}$/', $did) ? $vm->byDiscordId($did) : null;
            $give = $row && in_array($row["status"], ["pending", "done"], true);
            $this->out(200, ["ok" => true, "give_role" => (bool) $give, "id" => $give ? (int) $row["id"] : null,
                "pending" => $give && $row["status"] === "pending", "user_name" => $give ? (string) ($row["user_name"] ?? "") : ""]);
        }

        /** Infos publiques pour le bot (portfolio, tarifs, réseaux) — GET /fr/Api/Public/Projets et /Infos */
        private function publicApi(string $what, string $arg = "") {
            header("Access-Control-Allow-Origin: *");
            if($what === "couverture") return $this->flatCover($arg);
            if($what === "projets") {
                $list = [];
                foreach((new ProjectManager())->getOnline() as $p) {
                    $list[] = ["title" => $p->title(), "slug" => $p->get_slug(), "category" => $p->categoryLabel(), "client" => $p->get_client(),
                               "year" => $p->get_year(), "description" => $p->description(), "url" => $p->url(), "cover" => $p->cover() ? functions::url("Api/Public/Couverture/".$p->get_slug())."?v=".self::coverVersion($p) : null,
                               "works" => count($p->images()), "behance" => $p->get_behance_url()];
                }
                $this->out(200, ["ok" => true, "projects" => $list]);
            }
            if($what === "avis") {
                $rm = new ReviewManager();
                $this->out(200, ["ok" => true, "summary" => $rm->summary(), "latest" => array_map(fn($r) => ReviewManager::export($r), $rm->latest(5)), "url" => functions::url("Avis")]);
            }
            if($what === "infos") {
                $s = (new SettingManager())->getAllSafe();
                $socials = [];
                foreach(["instagram", "tiktok", "x", "behance"] as $k) if($u = functions::socialUrl($k, $s[$k] ?? "")) $socials[$k] = $u;
                $this->out(200, ["ok" => true, "site" => SITE_URL, "contact" => functions::url("Contact"), "projects" => functions::url("Projets"),
                    "services" => functions::url("Services"),
                    "prices" => ["Logos" => $s["price_logos"] ?? "", "Bannières" => $s["price_bannieres"] ?? "", "Affiches" => $s["price_affiches"] ?? ""],
                    "faq" => ["Délai" => $s["faq_delai"] ?? "", "Retouches" => $s["faq_retouches"] ?? "", "Paiement" => $s["faq_paiement"] ?? "", "Étranger" => $s["faq_etranger"] ?? ""],
                    "socials" => $socials, "tagline" => $s["hero_text"] ?? "",
                    "availability" => functions::availability($s)[0], "availability_note" => functions::availability($s)[2],
                    "planning" => self::planningExport($s)]);
            }
            $this->out(404, ["ok" => false, "error" => "not_found"]);
        }

        /** Planning public pour le bot (nombres et dates seulement, aucun client) */
        private static function planningExport(array $s) : array {
            $p = Planning::summary($s);
            return ["auto" => ($s["planning_auto"] ?? "1") === "1", "active" => $p["active"], "capacity" => $p["capacity"],
                "next_free" => $p["next"], "eta" => $p["eta"], "days" => array_map(fn($d) => ["date" => $d["date"], "state" => $d["state"]], $p["calendar"])];
        }

        /** Change dès que la couverture change (le bot redessine alors la carte du projet) */
        private static function coverVersion(Project $p) : string {
            $src = $p->get_cover_path() ?: ($p->images() ? $p->images()[0]->get_path() : "");
            $file = $src ? __DIR__."/../".ltrim($src, "/") : "";
            return $file && is_file($file) ? (string) filemtime($file) : "0";
        }

        /**
         * Couverture sur fond rose clair (PNG) pour Discord : les visuels transparents à texte noir
         * seraient illisibles sur le thème sombre. Mise en cache dans uploads/projects/flat/.
         */
        private function flatCover(string $slug) {
            $slug = preg_replace('/[^a-z0-9-]/', '', strtolower(preg_replace('/\.png$/i', '', $slug)));
            $p = $slug !== "" ? (new ProjectManager())->getBySlug($slug) : null;
            $src = $p ? ($p->get_cover_path() ?: ($p->images() ? $p->images()[0]->get_path() : null)) : null;
            $file = $src ? __DIR__."/../".ltrim($src, "/") : null;
            if(!$file || !is_file($file)) $this->out(404, ["ok" => false, "error" => "not_found"]);
            $dir = PATH_UPLOADS."/flat";
            $name = $slug."-".filemtime($file).".png";
            if(!is_file("$dir/$name")) {
                if(!function_exists("imagecreatetruecolor")) { header("Location: ".SITE_URL."/".ltrim($src, "/")); die(); }
                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                $img = @($ext === "webp" ? imagecreatefromwebp($file) : ($ext === "png" ? imagecreatefrompng($file) : ($ext === "gif" ? imagecreatefromgif($file) : imagecreatefromjpeg($file))));
                if(!$img) { header("Location: ".SITE_URL."/".ltrim($src, "/")); die(); }
                $w = imagesx($img); $h = imagesy($img);
                $scale = min(1, 1200 / $w);
                $nw = (int) round($w * $scale); $nh = (int) round($h * $scale);
                $out = imagecreatetruecolor($nw, $nh);
                imagefill($out, 0, 0, imagecolorallocate($out, 0xFF, 0xE3, 0xF1));
                imagealphablending($out, true);
                imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                if(!is_dir($dir)) @mkdir($dir, 0755, true);
                foreach(glob("$dir/$slug-*.png") ?: [] as $old) @unlink($old);
                imagepng($out, "$dir/$name", 8);
            }
            header("Content-Type: image/png");
            header("Cache-Control: public, max-age=86400");
            header("Content-Length: ".filesize("$dir/$name"));
            readfile("$dir/$name");
            die();
        }

        /** Résumé des stats pour la commande /stats-site du bot */
        private function statsSummary() : array {
            $d = (new StatsManager())->dashboard();
            return [
                "live" => $d["live"]["count"], "today" => (int) $d["today"]["visitors"], "views" => (int) $d["today"]["views"],
                "week" => $d["visitors7"], "month" => $d["visitors30"], "all" => $d["visitorsAll"],
                "topProject" => $d["topProjects"][0]["title"] ?? null, "topSource" => $d["sources"][0]["label"] ?? null,
                "open" => $d["business"]["open"], "unread" => $d["business"]["unread"], "users" => $d["business"]["users"],
                "requests30" => $d["business"]["requests30"],
            ];
        }

        private function out(int $code, array $data) {
            http_response_code($code);
            die(json_encode($data));
        }

        private function message(ConversationManager $cm, Conversation $conv, array $in) {
            $mm = new MessageManager();
            $atts = [];
            foreach((array) ($in["attachments"] ?? []) as $a) {
                if(is_array($a) && !empty($a["url"])) $atts[] = [(string) $a["url"], (string) ($a["filename"] ?? "fichier")];
            }
            $ids = $mm->addFromDiscord(
                (int) $conv->get_id(),
                (string) ($in["author"] ?? "SpxrxDesign"),
                (string) ($in["content"] ?? ""),
                preg_replace('/\D/', '', (string) ($in["message_id"] ?? "")) ?: (string) microtime(true),
                $atts
            );
            if(!$ids) $this->out(200, ["ok" => true, "ids" => [], "note" => "rien à ajouter (vide ou déjà reçu)"]);
            // L'équipe a répondu sur Discord : les messages du client sont vus, et la demande passe « en cours »
            $mm->markRead((int) $conv->get_id(), "client");
            if($conv->get_status() === "nouveau") $cm->setStatus((int) $conv->get_id(), "en_cours");
            $link = (new DiscordVerificationManager())->forUser((int) $conv->get_user_id());
            $this->out(200, ["ok" => true, "ids" => $ids, "client_discord_id" => $link ? (string) $link["discord_id"] : "",
                "conversation_url" => functions::url("Messages/".$conv->get_id())]);
        }

        private function status(ConversationManager $cm, Conversation $conv, array $in) {
            $status = (string) ($in["status"] ?? "");
            if(!isset(Conversation::STATUSES[$status])) $this->out(400, ["ok" => false, "error" => "bad_status"]);
            $cm->setStatus((int) $conv->get_id(), $status);
            $by = (string) ($in["author"] ?? "Discord");
            Defer::add(fn() => Discord::statusChanged($conv, $status, $by));
            $this->out(200, ["ok" => true, "status" => $status, "label" => Conversation::STATUSES[$status]]);
        }
    
        // ─── Suivi des commandes (étapes, aperçus, paiements, promos) ──

        private function followUp(Conversation $conv) : array {
            $su = new Suivi();
            $last = $su->latestPreview((int) $conv->get_id());
            return ["conversation_id" => (int) $conv->get_id(), "title" => $conv->title(), "step" => $conv->get_step(), "step_label" => $conv->stepLabel(),
                "steps" => Suivi::STEPS, "status" => $conv->get_status(), "url" => functions::url("Messages/".$conv->get_id()),
                "promo" => $conv->get_promo_code() ? ["code" => $conv->get_promo_code(), "percent" => (int) $conv->get_promo_percent()] : null,
                "retouches" => ["used" => $su->retouchesUsed((int) $conv->get_id()), "included" => Suivi::retouchesIncluded()],
                "preview" => $last ? ["id" => (int) $last["id"], "status" => $last["status"], "note" => (string) ($last["client_note"] ?? "")] : null,
                "payments" => array_map(fn($p) => ["number" => $p["number"], "amount" => (float) $p["amount"], "currency" => $p["currency"], "status" => $p["status"],
                    "kind" => $p["kind"], "label" => $p["label"], "url" => Suivi::invoiceUrl($p)], $su->payments((int) $conv->get_id()))];
        }

        private function clientDiscord(Conversation $conv) : string {
            $link = (new DiscordVerificationManager())->forUser((int) $conv->get_user_id());
            return $link ? (string) $link["discord_id"] : "";
        }

        private function step(Conversation $conv, array $in) {
            $step = (string) ($in["step"] ?? "");
            if(!isset(Suivi::STEPS[$step])) $this->out(400, ["ok" => false, "error" => "bad_step"]);
            $changed = (new Suivi())->setStep($conv, $step, (string) ($in["author"] ?? "Discord"), true);
            $this->out(200, ["ok" => true, "changed" => $changed, "step" => $step, "label" => Suivi::STEPS[$step], "client_discord_id" => $this->clientDiscord($conv),
                "conversation_url" => functions::url("Messages/".$conv->get_id())]);
        }

        private function preview(Conversation $conv, array $in) {
            $url = (string) ($in["image_url"] ?? "");
            $note = trim(mb_substr((string) ($in["note"] ?? ""), 0, 500));
            $msgId = preg_replace('/\D/', '', (string) ($in["message_id"] ?? "")) ?: (string) microtime(true);
            $body = "👀 ".functions::t("Nouvel aperçu à valider").($note !== "" ? "\n".$note : "")."\n".functions::t("Réponds avec les boutons « J'approuve » ou « Demander une retouche » au-dessus de la conversation.");
            $ids = (new MessageManager())->addFromDiscord((int) $conv->get_id(), (string) ($in["author"] ?? "SpxrxDesign"), $body, "apercu-".$msgId, [[$url, (string) ($in["filename"] ?? "apercu.png")]]);
            if(!$ids) $this->out(400, ["ok" => false, "error" => "image"]);
            $att = null;
            $mm = new MessageManager();
            foreach($ids as $id) { $m = $mm->getMessage((int) $id); if($m && $m->get_attachment_path()) { $att = (int) $id; break; } }
            if(!$att) $this->out(400, ["ok" => false, "error" => "image"]);
            $su = new Suivi();
            $pid = $su->addPreview((int) $conv->get_id(), $att, $note);
            $su->setStep($conv, "apercu", (string) ($in["author"] ?? ""), true);
            $this->out(200, ["ok" => true, "preview_id" => $pid, "client_discord_id" => $this->clientDiscord($conv), "conversation_url" => functions::url("Messages/".$conv->get_id()),
                "retouches" => ["used" => $su->retouchesUsed((int) $conv->get_id()), "included" => Suivi::retouchesIncluded()]]);
        }

        private function previewAnswer(array $in) {
            $su = new Suivi();
            $p = $su->preview((int) ($in["preview_id"] ?? 0));
            $user = $this->userForDiscord((string) ($in["discord_id"] ?? ""));
            $conv = $p && $user ? (new ConversationManager())->getForUser((int) $p["conversation_id"], (int) $user->get_id()) : null;
            if(!$conv) $this->out(404, ["ok" => false, "error" => "not_found"]);
            $err = $su->answerPreview($conv, (int) $p["id"], (string) ($in["answer"] ?? ""), (string) ($in["note"] ?? ""), "discord");
            if($err) $this->out(400, ["ok" => false, "error" => $err]);
            $this->out(200, ["ok" => true, "channel_id" => (string) ($conv->get_discord_channel_id() ?? ""), "url" => functions::url("Messages/".$conv->get_id())]);
        }

        private function payment(Conversation $conv, array $in) {
            $amount = round((float) ($in["amount"] ?? 0), 2);
            if($amount <= 0 || $amount > 100000) $this->out(400, ["ok" => false, "error" => "bad_amount"]);
            $su = new Suivi();
            $discount = $conv->get_promo_code() ? $conv->get_promo_code()." (-".(int) $conv->get_promo_percent()." %)" : null;
            $p = $su->createPayment((int) $conv->get_id(), $amount, (string) ($in["label"] ?? ""), (string) ($in["kind"] ?? "paiement"),
                isset($in["bot_id"]) ? (int) $in["bot_id"] : null, (string) ($in["author"] ?? ""), isset($in["currency"]) ? strtoupper((string) $in["currency"]) : null, $discount);
            $this->out(200, ["ok" => true, "number" => $p["number"], "invoice_url" => Suivi::invoiceUrl($p), "pay_url" => Suivi::payUrl($p),
                "client_discord_id" => $this->clientDiscord($conv), "conversation_url" => functions::url("Messages/".$conv->get_id())]);
        }

        private function paymentStatus(array $in) {
            $su = new Suivi();
            $p = $su->paymentByBot((int) ($in["bot_id"] ?? 0));
            if(!$p) $this->out(404, ["ok" => false, "error" => "not_found"]);
            $su->setPaymentStatus((int) $p["id"], (string) ($in["status"] ?? ""), (string) ($in["author"] ?? ""), true);
            $this->out(200, ["ok" => true, "number" => $p["number"]]);
        }

        private function promoCreate(array $in) {
            $r = (new Suivi())->createPromo((string) ($in["code"] ?? ""), (int) ($in["percent"] ?? 0), (int) ($in["max_uses"] ?? 0), (int) ($in["days"] ?? 0), (string) ($in["note"] ?? ""));
            if(is_string($r)) $this->out(400, ["ok" => false, "error" => $r]);
            $this->getDbFlag($r["code"]);
            $this->out(200, ["ok" => true, "promo" => Suivi::promoExport($r), "order_url" => functions::url("Contact")]);
        }

        /** Code créé depuis Discord : déjà annoncé par le bot */
        private function getDbFlag(string $code) : void {
            try { (new Suivi())->markAnnounced($code); } catch(Throwable $e) {}
        }

        private function promoState(array $in) {
            $su = new Suivi();
            $code = (string) ($in["code"] ?? "");
            $action = (string) ($in["action"] ?? "");
            $ok = $action === "delete" ? $su->deletePromo($code) : $su->setPromoActive($code, $action === "on");
            $this->out($ok ? 200 : 404, ["ok" => $ok]);
        }

        private function promosToAnnounce() {
            $su = new Suivi();
            $items = $su->promosToAnnounce();
            foreach($items as $p) $su->markAnnounced($p["code"]);
            $this->out(200, ["ok" => true, "items" => array_map([Suivi::class, "promoExport"], $items), "order_url" => functions::url("Contact")]);
        }
    }
