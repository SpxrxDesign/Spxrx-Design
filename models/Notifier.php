<?php
/**
 * Rappels par courriel de la messagerie.
 * - Le client reçoit « On vient de te répondre » si un message de l'équipe n'est pas lu après NOTIFY_DELAY_MIN minutes.
 * - L'admin reçoit les messages des clients pas lus après NOTIFY_DELAY_MIN minutes (adresse « notify_email »).
 * Lancé par cron.php (tâche planifiée Plesk, chaque minute) et aussi automatiquement à la fin des visites (au plus 1×/min).
 */
class Notifier {
    public static function run() : array {
        $sent = ["clients" => 0, "admin" => 0];
        $mm = new MessageManager();
        $cm = new ConversationManager();
        $um = new UserManager();
        $delay = max(1, (int) NOTIFY_DELAY_MIN);

        // 1) Réponses de l'équipe pas lues par le client → un courriel par conversation
        $byConv = [];
        foreach($mm->pendingNotifications("admin", $delay) as $m) $byConv[(int) $m->get_conversation_id()][] = $m;
        foreach($byConv as $convId => $msgs) {
            $conv = $cm->getConversation($convId);
            $user = $conv ? $um->getUser((int) $conv->get_user_id()) : null;
            if($user) {
                $lang = $user->get_lang() === "en" ? "en" : "fr";
                $url = SITE_URL."/".$lang."/Messages/".$convId;
                $last = end($msgs);
                $preview = (string) $last->get_body() !== "" ? (string) $last->get_body() : ($lang === "en" ? "(file attached)" : "(fichier joint)");
                if($lang === "en") {
                    [$html, $text] = Mailer::template("en", "Someone from the SpxrxDesign team just replied!",
                        ["Hi ".$user->get_name().",", "You have ".(count($msgs) > 1 ? count($msgs)." new messages" : "a new message")." about your request. Go check it out:"],
                        "View the conversation", $url, $preview);
                    $subject = "SpxrxDesign replied to your request";
                } else {
                    [$html, $text] = Mailer::template("fr", "Une personne de l'équipe SpxrxDesign vient de te répondre, va voir !",
                        ["Salut ".$user->get_name().",", "Tu as ".(count($msgs) > 1 ? count($msgs)." nouveaux messages" : "un nouveau message")." au sujet de ta demande. Va voir :"],
                        "Voir la conversation", $url, $preview);
                    $subject = "SpxrxDesign a répondu à ta demande";
                }
                Mailer::send((string) $user->get_email(), $subject, $html, $text);
                $sent["clients"]++;
            }
            // Marqué même si l'envoi échoue : on ne veut pas renvoyer en boucle
            $mm->markNotified(array_map(fn($m) => (int) $m->get_id(), $msgs));
        }

        // 2) Messages des clients pas lus dans l'admin → un courriel récapitulatif
        $pending = $mm->pendingNotifications("client", $delay);
        if($pending) {
            $to = trim((string) ((new SettingManager())->getAllSafe()["notify_email"] ?? ""));
            $groups = [];
            foreach($pending as $m) $groups[(int) $m->get_conversation_id()][] = $m;
            if(filter_var($to, FILTER_VALIDATE_EMAIL)) {
                foreach($groups as $convId => $msgs) {
                    $conv = $cm->getWithUser($convId);
                    if(!$conv) continue;
                    $last = end($msgs);
                    $preview = (string) $last->get_body() !== "" ? (string) $last->get_body() : "(fichier joint)";
                    [$html, $text] = Mailer::template("fr", "Nouveau message de ".$conv->user_name,
                        [count($msgs) > 1 ? count($msgs)." messages pas encore lus dans la conversation « ".$conv->title()." »." : "Un message pas encore lu dans la conversation « ".$conv->title()." »."],
                        "Répondre dans l'admin", SITE_URL."/fr/Admin/Messages/".$convId, $preview);
                    Mailer::send($to, "Nouveau message de ".$conv->user_name." — SpxrxDesign", $html, $text, (string) $conv->user_email);
                    $sent["admin"]++;
                }
            }
            $mm->markNotified(array_map(fn($m) => (int) $m->get_id(), $pending));
        }

        // 3) Liste d'attente : une place est libre → courriel aux personnes inscrites
        $sent["attente"] = Waitlist::notifyIfFree();
        return $sent;
    }

    /** Lancement « automatique » : au plus une fois par minute, après l'envoi de la page */
    public static function maybeRun() : void {
        $stamp = PATH_STORAGE."/.notifier";
        $last = @filemtime($stamp) ?: 0;
        if(time() - $last < 60) return;
        $fp = @fopen($stamp, "c");
        if(!$fp || !flock($fp, LOCK_EX | LOCK_NB)) return;
        @touch($stamp);
        try { self::run(); } catch(\Throwable $e) { error_log("SpxrxDesign notifier: ".$e->getMessage()); }
        flock($fp, LOCK_UN);
        fclose($fp);
    }

    /** Prévient l'admin tout de suite d'une NOUVELLE demande (courriel + Discord si configuré) */
    public static function newConversation(Conversation $conv, User $user, string $message) : void {
        $to = trim((string) ((new SettingManager())->getAllSafe()["notify_email"] ?? ""));
        $types = $conv->typesList();
        $url = SITE_URL."/fr/Admin/Messages/".$conv->get_id();
        if(filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $lines = ["De : ".$user->get_name()." (".$user->get_email().")"];
            if($types) $lines[] = "Type : ".implode(", ", $types);
            if($conv->get_deadline()) $lines[] = "Pour quand : ".$conv->get_deadline();
            [$html, $text] = Mailer::template("fr", "Nouvelle demande de ".$user->get_name(), $lines, "Répondre dans l'admin", $url, $message);
            Mailer::send($to, "Nouvelle demande — ".$user->get_name(), $html, $text, (string) $user->get_email());
        }
        if(!Discord::enabled() && DISCORD_WEBHOOK && function_exists("curl_init")) {
            $clean = fn($t) => str_replace(["@everyone", "@here"], ["@\u{200B}everyone", "@\u{200B}here"], (string) $t);
            $payload = json_encode([
                "allowed_mentions" => ["parse" => []],
                "embeds" => [[
                    "title" => "Nouvelle demande — ".$clean(mb_substr((string) $user->get_name(), 0, 100)),
                    "color" => 0xFF4DA6,
                    "description" => $clean(mb_substr($message, 0, 1500)),
                    "fields" => array_values(array_filter([
                        ["name" => "Courriel", "value" => $clean($user->get_email()), "inline" => true],
                        $types ? ["name" => "Type", "value" => implode(", ", $types), "inline" => true] : null,
                        $conv->get_deadline() ? ["name" => "Pour quand", "value" => $clean($conv->get_deadline()), "inline" => true] : null,
                    ])),
                    "url" => $url,
                ]]
            ]);
            $ch = curl_init(DISCORD_WEBHOOK);
            curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_HTTPHEADER => ["Content-Type: application/json"], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 4]);
            @curl_exec($ch);
            curl_close($ch);
        }
    }
}
