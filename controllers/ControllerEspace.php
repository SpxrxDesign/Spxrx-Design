<?php
    /** Espace client — /fr/Espace : tableau de bord (demandes, non-lus, raccourcis) */
    class ControllerEspace extends Controller {
        public function __construct(array $url) {
            if(count($url) > 1) return $this->notFound();
            Session::start();
            $user = $this->requireVerifiedUser("Espace");
            (new UserManager())->touch((int) $user->get_id(), functions::lang());
            $list = (new ConversationManager())->listForUser((int) $user->get_id());
            $open = count(array_filter($list, fn($c) => in_array($c->get_status(), ["nouveau", "en_cours"], true)));
            $done = count(array_filter($list, fn($c) => $c->get_status() === "termine"));
            $unread = array_sum(array_map(fn($c) => (int) $c->unread, $list));
            $this->renderClient("Dashboard", [
                "user" => $user, "discord" => DiscordLogin::cardFor((int) $user->get_id()), "list" => array_slice($list, 0, 6), "total" => count($list),
                "open" => $open, "done" => $done, "unread" => $unread,
            ], functions::t("Mon espace"), "espace");
        }
    }
