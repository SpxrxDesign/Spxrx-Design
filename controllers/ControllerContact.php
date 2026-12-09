<?php
    /**
     * Contact = démarrer une conversation.
     * Il faut un compte vérifié : sinon la page invite à créer un compte (ou à se connecter).
     */
    class ControllerContact extends Controller {
        public function __construct(array $url) {
            if(count($url) > 1) return $this->notFound();
            Session::start();
            $me = Session::user();

            // Forfait, réponses du simulateur ou pack personnalisé choisis sur Services : gardés le temps de créer son compte
            $pre = null;
            $pick = (int) ($_GET["forfait"] ?? 0);
            if($pick >= 1 && $pick <= 4) $pre = ["pack" => $pick, "express" => !empty($_GET["express"])];
            if(!empty($_GET["mensuel"])) $pre = ["pack" => 0, "express" => false, "monthly" => true];
            if(!empty($_GET["sur_mesure"])) $pre = ["pack" => 0, "express" => false, "big" => true];
            if(!empty($_GET["sim"])) {
                $sim = Brief::cleanSim(["type" => $_GET["st"] ?? "", "identity" => $_GET["si"] ?? "", "networks" => (string) ($_GET["sn"] ?? ""),
                    "members" => $_GET["sm"] ?? 1, "views" => $_GET["sv"] ?? 50, "express" => !empty($_GET["express"])]);
                if($sim) $pre = ($pre ?? ["pack" => 0, "express" => false]) + ["sim" => $sim];
            }
            if(($_GET["pack"] ?? "") === "perso") {
                [$q, $o] = Configurator::clean(is_array($_GET["q"] ?? null) ? $_GET["q"] : [], is_array($_GET["o"] ?? null) ? $_GET["o"] : []);
                if($q) $pre = ["pack" => 0, "express" => $o["express"], "cpack" => ["q" => $q, "o" => $o]];
            }
            if($pre) Session::set("brief_prefill", $pre);

            if(!$me) {
                header('Cache-Control: no-store');
                $data=['showCta'=>false,'errors'=>[],'old'=>[],'flash'=>Session::flash(),
                    'metaDescription'=>functions::lang()==='en'?'Tell SpxrxDesign about your graphics project. Send an initial request without creating an account.':'Décris ton projet à SpxrxDesign : une première demande sans compte pour tes logos, bannières et affiches.'];
                if($this->isPost()) {
                    try { $data['errors']=GuestLead::submit($_POST); }
                    catch(InvalidArgumentException $e) { $data['errors']=[$e->getMessage()]; }
                    catch(Throwable $e) { error_log('Guest request failed: '.$e->getMessage()); $data['errors']=['Envoi impossible. Réessaie dans quelques minutes.']; }
                    if(!$data['errors']) { Session::flash('success','Ta demande est enregistrée. Je te répondrai au courriel indiqué.'); functions::redirectTo('Contact?envoye=1'); }
                    foreach(['name','email','message','deadline'] as $key) $data['old'][$key]=is_string($_POST[$key]??null)?$_POST[$key]:'';
                }
                if(!Session::get('guest_started')) Session::set('guest_started',time());
                if(empty($data['old']['message']) && !empty($_GET['projet']) && is_string($_GET['projet'])) $data['old']['message']='Projet de référence : '.mb_substr($_GET['projet'],0,150)."\n\n";
                $data['prefill']=Session::get('brief_prefill');
                return $this->render('GuestContact',$data,functions::lang()==='en'?'Tell me about your project':'Parlons de ton projet','Contact');
            }

            $user = $this->requireVerifiedUser("Contact");
            $data = ["errors" => [], "old" => [], "needAccount" => false, "flash" => Session::flash()];

            if($this->isPost()) {
                $result = $this->submit($user);
                if(is_int($result)) functions::redirectTo("Messages/".$result);
                $data["errors"] = $result;
                $data["old"] = array_map(fn($v) => is_string($v) ? $v : "", $_POST);
                $data["old"]["types"] = array_values(array_intersect((array) ($_POST["types"] ?? []), ConversationManager::TYPES));
                $data["old"]["brief"] = Brief::fromPost($_POST);
            }
            $this->renderClient("Nouvelle", $data, functions::t("Nouvelle demande"), "nouvelle");
        }

        /** @return int id de la conversation créée, ou string[] erreurs */
        private function submit(User $user) {
            if(!Session::checkCsrf($_POST["csrf"] ?? null)) return ["La page a expiré, réessaie."];
            if(trim((string) ($_POST["website"] ?? "")) !== "") return ["La page a expiré, réessaie."];
            if(!Turnstile::check()) return [Turnstile::ERROR];

            $message = trim((string) ($_POST["message"] ?? ""));
            $deadline = trim((string) ($_POST["deadline"] ?? ""));
            $types = array_values(array_intersect((array) ($_POST["types"] ?? []), ConversationManager::TYPES));
            $brief = Brief::fromPost($_POST);
            $files = array_slice(Brief::uploadedFiles(), 0, Brief::MAX_FILES + 1);
            $errors = [];
            if(mb_strlen($message) < 10) $errors[] = "Décris ton projet en quelques mots (10 caractères minimum).";
            if(mb_strlen($message) > 5000) $errors[] = "Ton message est trop long (5000 caractères max).";
            if(mb_strlen($deadline) > 120) $errors[] = "La date souhaitée est trop longue.";
            if(count($files) > Brief::MAX_FILES) $errors[] = "5 fichiers maximum par demande.";
            $promo = null;
            $promoCode = trim((string) ($_POST["promo"] ?? ""));
            if($promoCode !== "") {
                $promo = (new Suivi())->checkPromo($promoCode);
                if(is_string($promo)) { $errors[] = $promo; $promo = null; }
            }
            if($errors) return $errors;
            if($promo) $message .= "\n\n🏷 ".functions::t("Code promo : {code} (-{p} %)", ["code" => $promo["code"], "p" => (int) $promo["percent"]]);

            $cm = new ConversationManager();
            if($cm->tooManyFrom((int) $user->get_id())) return ["Tu as déjà envoyé plusieurs demandes. Réessaie dans quelques minutes."];

            $convId = $cm->create((int) $user->get_id(), $types, $deadline !== "" ? $deadline : null);
            if($promo) (new Suivi())->usePromo($convId, $promo);
            $mm = new MessageManager();
            // 1er message = la description (+ le 1er fichier, qui part aussi dans le ticket Discord)
            [$msgId, $fileError] = $mm->send($convId, "client", null, $message, $files[0] ?? null);
            $fileErrors = [];
            if(!$msgId) {
                // Fichier refusé : on garde quand même le message, et on prévient le client dans la conversation
                [$msgId] = $mm->send($convId, "client", null, $message, null);
                $fileErrors[] = $fileError;
            } elseif(!empty($files[0])) {
                $brief["files"][] = ["id" => (int) $msgId, "name" => (string) $mm->getMessage((int) $msgId)->get_attachment_name()];
            }
            // Les autres fichiers : un message chacun
            $extra = [];
            foreach(array_slice($files, 1) as $f) {
                [$fid, $err] = $mm->send($convId, "client", null, "", $f);
                if(!$fid) { $fileErrors[] = $err; continue; }
                $extra[] = (int) $fid;
                $brief["files"][] = ["id" => (int) $fid, "name" => (string) $mm->getMessage((int) $fid)->get_attachment_name()];
            }
            if($fileErrors) Session::flash("error", count($fileErrors) > 1 ? "Certains fichiers n'ont pas été acceptés (images, PDF ou ZIP, 15 Mo max)." : (string) $fileErrors[0]);
            // L'admin est prévenu tout de suite (courriel + Discord) : pas besoin du rappel de 5 min pour ces messages
            $mm->markNotified(array_merge([(int) $msgId], $extra));
            if(Brief::hasContent($brief)) {
                try { (new Brief())->save($convId, $brief); } catch(Throwable $e) { error_log("SpxrxDesign récap : ".$e->getMessage()); }
            }
            $conv = $cm->getConversation($convId);
            $first = $mm->getMessage((int) $msgId);
            $recap = Brief::toText($brief, $conv);
            Notifier::newConversation($conv, $user, $message.($recap !== "" ? "\n\n".$recap : ""));
            Defer::add(fn() => Discord::openTicket($conv, $user, $first));
            // Seulement si le ticket a bien été créé (sinon chaque fichier ouvrirait un nouveau ticket)
            foreach($extra as $fid) Defer::add(function() use ($cm, $mm, $convId, $fid) {
                $c = $cm->getConversation($convId);
                if($c && $c->get_discord_channel_id()) Discord::relayClientMessage($c, $mm->getMessage($fid));
            });
            return $convId;
        }
    }
