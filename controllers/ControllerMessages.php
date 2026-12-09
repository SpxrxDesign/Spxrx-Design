<?php
    /**
     * Messagerie côté client — /fr/Messages/...
     *   /Messages                    Mes conversations
     *   /Messages/{id}               Une conversation
     *   /Messages/{id}/Envoyer       (POST) nouveau message (+ fichier)
     *   /Messages/{id}/Nouveaux      (GET JSON ?apres=ID) mise à jour en direct
     *   /Messages/{id}/Apercu        (POST) J'approuve / Demander une retouche
     *   /Messages/Fichier/{msgId}    Pièce jointe (seulement pour le propriétaire)
     */
    class ControllerMessages extends Controller {
        public function __construct(array $url) {
            Session::start();
            header("X-Robots-Tag: noindex");
            $url = array_values(array_slice($url, 1));
            $me = Session::user();
            $ajax = ($_SERVER["HTTP_X_REQUESTED_WITH"] ?? "") === "fetch";
            if($ajax && (!$me || empty($me["verified"]))) { http_response_code(401); die(json_encode(["ok" => false, "login" => true])); }
            $user = $this->requireVerifiedUser(implode("/", array_merge(["Messages"], $url)));
            $userId = (int) $user->get_id();
            (new UserManager())->touch($userId, functions::lang());
            $cm = new ConversationManager();

            // /Messages : on ouvre directement la dernière conversation (les messages sont dans l'espace client)
            if(empty($url)) {
                $list = $cm->listForUser($userId);
                if(!$list) return $this->renderClient("Messages", ["list" => []], functions::t("Mes demandes"), "messages");
                return $this->thread($cm, $cm->getForUser((int) $list[0]->get_id(), $userId), $userId, $list);
            }

            if(strtolower($url[0]) === "fichier") {
                $mm = new MessageManager();
                $m = ctype_digit((string) ($url[1] ?? "")) ? $mm->getMessage((int) $url[1]) : null;
                if(!$m || !$cm->getForUser((int) $m->get_conversation_id(), $userId)) return $this->notFound();
                $mm->output($m);
            }

            if(!ctype_digit((string) $url[0]) || !($conv = $cm->getForUser((int) $url[0], $userId))) return $this->notFound();
            $action = strtolower($url[1] ?? "");
            if($action === "envoyer") return $this->send($conv, $ajax);
            if($action === "nouveaux") return $this->poll($conv);
            if($action === "apercu") return $this->answerPreview($conv);
            if($action !== "") return $this->notFound();
            return $this->thread($cm, $conv, $userId);
        }

        private function thread(ConversationManager $cm, Conversation $conv, int $userId, ?array $list = null) {
            $mm = new MessageManager();
            $mm->markRead((int) $conv->get_id(), "admin");
            $list = $list ?? $cm->listForUser($userId);
            foreach($list as $c) if((int) $c->get_id() === (int) $conv->get_id()) $c->unread = 0;
            $this->renderClient("Messages", [
                "conv" => $conv,
                "messages" => $mm->getForConversation((int) $conv->get_id()),
                "list" => $list,
                "error" => Session::flash(),
                "suivi" => Suivi::forConversation($conv),
                "brief" => Brief::forConversation((int) $conv->get_id()),
            ], $conv->title(), "messages");
        }

        private function answerPreview(Conversation $conv) {
            if(!$this->isPost()) { http_response_code(405); die(); }
            if(!Session::checkCsrf($_POST["csrf"] ?? null)) Session::flash("error", "La page a expiré, réessaie.");
            else {
                $answer = (string) ($_POST["answer"] ?? "");
                $err = (new Suivi())->answerPreview($conv, (int) ($_POST["preview"] ?? 0), $answer, (string) ($_POST["note"] ?? ""), "site");
                Session::flash($err ? "error" : "success", $err ?: ($answer === "approuve" ? "Merci ! Spxrx prépare tes fichiers finaux." : "Retouche envoyée à Spxrx."));
            }
            functions::redirectTo("Messages/".$conv->get_id());
        }

        private function send(Conversation $conv, bool $ajax) {
            if(!$this->isPost()) { http_response_code(405); die(); }
            $error = null; $id = 0;
            if(!Session::checkCsrf($_POST["csrf"] ?? null)) $error = "La page a expiré, réessaie.";
            else [$id, $error] = (new MessageManager())->send((int) $conv->get_id(), "client", null, (string) ($_POST["body"] ?? ""), $_FILES["file"] ?? null);
            if(!$error) {
                $msg = (new MessageManager())->getMessage((int) $id);
                Defer::add(fn() => Discord::relayClientMessage($conv, $msg));
            }
            if($ajax) {
                header("Content-Type: application/json");
                die(json_encode($error ? ["ok" => false, "error" => functions::t($error)] : ["ok" => true, "id" => $id]));
            }
            if($error) Session::flash("error", $error);
            functions::redirectTo("Messages/".$conv->get_id()."#bas");
        }

        private function poll(Conversation $conv) {
            $mm = new MessageManager();
            $after = max(0, (int) ($_GET["apres"] ?? 0));
            $mm->markRead((int) $conv->get_id(), "admin");
            $base = functions::url("Messages/Fichier");
            header("Content-Type: application/json");
            header("Cache-Control: no-store");
            die(json_encode([
                "ok" => true,
                "messages" => array_map(fn($m) => array_merge($m->toArray($base), ["author" => null]), $mm->getForConversation((int) $conv->get_id(), $after)),
                "read" => $mm->readIds((int) $conv->get_id(), "client"),
            ]));
        }
    }
