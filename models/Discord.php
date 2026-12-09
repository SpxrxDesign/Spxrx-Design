<?php
/**
 * Lien site → Discord avec le bot (API REST v10). Le sens Discord → site passe par le bot Node (discord-bot/).
 *  - openTicket()          nouvelle demande : salon dans la catégorie tickets + annonce dans le salon des demandes
 *  - relayClientMessage()  message du client → embed dans son salon
 *  - relaySiteReply()      réponse écrite depuis l'admin du site → copie dans le salon
 *  - statusChanged()       statut changé → message + déplacement vers la catégorie archives (optionnel)
 *  - deleteTicket()        conversation supprimée → salon supprimé
 * Tout est « best effort » : si Discord ne répond pas, le site continue de marcher.
 */
class Discord {
    private const API = "https://discord.com/api/v10";
    private const PINK = 0xFF4DA6;
    private const GREY = 0x45454F;
    /** Adresse de l'API (modifiable pour les tests) */
    public static $base = self::API;

    public static function enabled() : bool {
        return DiscordConfig::token() !== "" && DiscordConfig::ticketCategory() !== "";
    }

    // ─── Appels HTTP ─────────────────────────────────────────

    /** @return array [code HTTP, réponse décodée] */
    public static function api(string $method, string $path, ?array $json = null, array $files = []) : array {
        return self::request($method, $path, $json, $files);
    }

    /** Comme api(), avec un token précis (utilisé pour tester un token avant de l'enregistrer) */
    public static function request(string $method, string $path, ?array $json = null, array $files = [], ?string $token = null) : array {
        if(!function_exists("curl_init")) return [0, null];
        $token = $token ?? DiscordConfig::token();
        for($try = 0; $try < 2; $try++) {
            $ch = curl_init(self::$base.$path);
            $headers = ["Authorization: Bot ".$token, "User-Agent: DiscordBot (".SITE_URL.", 1.0)"];
            $opts = [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 5];
            if($files) {
                $post = ["payload_json" => json_encode($json ?? new stdClass())];
                foreach(array_values($files) as $i => [$path2, $name, $mime]) $post["files[$i]"] = new CURLFile($path2, $mime, $name);
                $opts[CURLOPT_POSTFIELDS] = $post;
            } elseif($json !== null) {
                $headers[] = "Content-Type: application/json";
                $opts[CURLOPT_POSTFIELDS] = json_encode($json);
            }
            $opts[CURLOPT_HTTPHEADER] = $headers;
            curl_setopt_array($ch, $opts);
            $raw = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $data = is_string($raw) ? json_decode($raw, true) : null;
            if($code === 429 && $try === 0) { usleep((int) min(5, (float) ($data["retry_after"] ?? 1)) * 1000000 + 200000); continue; }
            if($code >= 400 || $code === 0) error_log("SpxrxDesign Discord $method $path → $code ".substr((string) $raw, 0, 300));
            return [$code, $data];
        }
        return [0, null];
    }

    /** Infos de la catégorie des tickets (serveur + permissions), gardées en cache 1 h */
    private static function category() : ?array {
        $cache = PATH_STORAGE."/.discord-category.json";
        if(is_file($cache) && filemtime($cache) > time() - 3600) {
            $c = json_decode((string) file_get_contents($cache), true);
            if(($c["id"] ?? "") === DiscordConfig::ticketCategory()) return $c;
        }
        [$code, $data] = self::api("GET", "/channels/".DiscordConfig::ticketCategory());
        if($code !== 200 || empty($data["guild_id"])) return null;
        @file_put_contents($cache, json_encode($data));
        return $data;
    }

    private static function send(string $channelId, array $payload, array $files = []) : ?array {
        $payload["allowed_mentions"] = $payload["allowed_mentions"] ?? ["parse" => []];
        [$code, $data] = self::api("POST", "/channels/$channelId/messages", $payload, $files);
        return $code >= 200 && $code < 300 ? $data : null;
    }

    private static function cut(string $s, int $max) : string {
        return mb_strlen($s) > $max ? mb_substr($s, 0, $max - 1)."…" : $s;
    }

    private static function clean(?string $s) : string {
        return str_replace(["@everyone", "@here"], ["@\u{200B}everyone", "@\u{200B}here"], (string) $s);
    }

    /** Pièce jointe d'un message du site, prête pour l'envoi (fichier local) */
    private static function fileOf(?Message $m) : array {
        if(!$m || !$m->hasAttachment()) return [];
        $path = (new MessageManager())->filePath($m);
        if(!$path || filesize($path) > 10 * 1024 * 1024) return []; // limite Discord sans boost
        return [[$path, (string) $m->get_attachment_name(), (string) $m->get_attachment_mime()]];
    }

    private static function adminButton(Conversation $conv) : array {
        return [["type" => 1, "components" => [[
            "type" => 2, "style" => 5, "label" => "Ouvrir sur le site",
            "url" => SITE_URL."/fr/Admin/Messages/".$conv->get_id(),
        ]]]];
    }

    // ─── Actions ─────────────────────────────────────────────

    /** Nouvelle demande : crée le salon du client + l'annonce. Renvoie l'id du salon. */
    public static function openTicket(Conversation $conv, User $user, ?Message $first) : ?string {
        if(!self::enabled()) return null;
        $cat = self::category();
        if(!$cat) return null;

        $name = functions::slugify((string) $user->get_name());
        $name = substr($name, 0, 80)."-".$conv->get_id();
        $overwrites = array_map(fn($o) => ["id" => $o["id"], "type" => $o["type"], "allow" => (string) $o["allow"], "deny" => (string) $o["deny"]], $cat["permission_overwrites"] ?? []);
        [$code, $channel] = self::api("POST", "/guilds/".$cat["guild_id"]."/channels", [
            "name" => $name,
            "type" => 0,
            "parent_id" => DiscordConfig::ticketCategory(),
            "topic" => self::cut("Demande #".$conv->get_id()." · ".$user->get_name()." · ".$user->get_email(), 1024),
            "permission_overwrites" => $overwrites,
        ]);
        if($code !== 201 || empty($channel["id"])) return null;
        $channelId = (string) $channel["id"];
        (new ConversationManager())->setDiscordChannel((int) $conv->get_id(), $channelId);
        $conv->set_discord_channel_id($channelId);

        $types = implode(", ", $conv->typesList()) ?: "Non précisé";
        $fields = [
            ["name" => "Client", "value" => self::cut(self::clean($user->get_name()), 1024), "inline" => true],
            ["name" => "Courriel", "value" => self::cut((string) $user->get_email(), 1024), "inline" => true],
            ["name" => "Langue", "value" => $user->get_lang() === "en" ? "Anglais" : "Français", "inline" => true],
            ["name" => "Type", "value" => self::cut($types, 1024), "inline" => true],
        ];
        if($conv->get_deadline()) $fields[] = ["name" => "Pour quand", "value" => self::cut(self::clean($conv->get_deadline()), 1024), "inline" => true];
        // Récap de la commande (forfait, texte, couleurs, ambiance, formats, inspirations, fichiers)
        $brief = Brief::forConversation((int) $conv->get_id());
        if($brief) foreach(Brief::lines($brief) as [$k, $v]) {
            if(count($fields) >= 24) break;
            $fields[] = ["name" => $k, "value" => self::cut(self::clean($v), 1024), "inline" => !in_array($k, ["Texte à écrire", "Inspirations", "Fichiers joints", "Pack personnalisé", "Simulateur", "Recommandé"], true)];
        }

        // 1) Dans le salon du client : la demande complète
        self::send($channelId, [
            "content" => "**Nouvelle demande de ".self::clean($user->get_name())."**\nÉcris dans ce salon pour lui répondre : tes messages arrivent dans sa conversation sur le site (il reçoit un courriel s'il ne les lit pas).",
            "embeds" => [[
                "title" => "Demande #".$conv->get_id(),
                "description" => self::cut(self::clean($first ? (string) $first->get_body() : ""), 4000),
                "color" => self::PINK,
                "fields" => $fields,
                "timestamp" => date("c"),
            ]],
            "components" => self::adminButton($conv),
        ], self::fileOf($first));

        // 2) Dans le salon des demandes : l'annonce
        if(DiscordConfig::requestsChannel() !== "") {
            $payload = [
                "content" => trim(DISCORD_MENTION." Nouvelle demande → <#$channelId>"),
                "embeds" => [[
                    "title" => "Nouvelle demande — ".self::cut(self::clean($user->get_name()), 200),
                    "description" => self::cut(self::clean($first ? (string) $first->get_body() : ""), 600),
                    "color" => self::PINK,
                    "fields" => $fields,
                    "timestamp" => date("c"),
                ]],
                "components" => self::adminButton($conv),
            ];
            if(DISCORD_MENTION !== "") $payload["allowed_mentions"] = ["parse" => ["users", "roles"]];
            self::send(DiscordConfig::requestsChannel(), $payload);
        }
        return $channelId;
    }

    /** Message du client → son salon (crée le salon s'il n'existe pas encore) */
    public static function relayClientMessage(Conversation $conv, ?Message $m) : void {
        if(!self::enabled() || !$m) return;
        $conv = (new ConversationManager())->getConversation((int) $conv->get_id());
        if(!$conv) return;
        $user = (new UserManager())->getUser((int) $conv->get_user_id());
        if(!$user) return;
        $channelId = $conv->get_discord_channel_id();
        if(!$channelId) { self::openTicket($conv, $user, $m); return; } // le ticket inclut déjà ce message
        $embed = [
            "author" => ["name" => self::cut((string) $user->get_name(), 256)],
            "description" => self::cut(self::clean((string) $m->get_body()), 4000) ?: "*(fichier joint)*",
            "color" => self::PINK,
            "timestamp" => date("c"),
        ];
        $files = self::fileOf($m);
        if($files && $m->isImage()) $embed["image"] = ["url" => "attachment://".$files[0][1]];
        $sent = self::send($channelId, ["embeds" => [$embed]], $files);
        if($sent === null) {
            // Salon supprimé à la main ? On en recrée un.
            [$code] = self::api("GET", "/channels/$channelId");
            if($code === 404) { (new ConversationManager())->setDiscordChannel((int) $conv->get_id(), null); $conv->set_discord_channel_id(null); self::openTicket($conv, $user, $m); }
        }
    }

    /** Réponse écrite depuis l'admin du site → copie dans le salon (pour garder tout l'historique sur Discord) */
    public static function relaySiteReply(Conversation $conv, ?Message $m, string $adminName) : void {
        if(!self::enabled() || !$m) return;
        $conv = (new ConversationManager())->getConversation((int) $conv->get_id());
        if(!$conv || !$conv->get_discord_channel_id()) return;
        $embed = [
            "author" => ["name" => self::cut($adminName." (depuis le site)", 256)],
            "description" => self::cut(self::clean((string) $m->get_body()), 4000) ?: "*(fichier joint)*",
            "color" => self::GREY,
            "timestamp" => date("c"),
        ];
        $files = self::fileOf($m);
        if($files && $m->isImage()) $embed["image"] = ["url" => "attachment://".$files[0][1]];
        self::send($conv->get_discord_channel_id(), ["embeds" => [$embed]], $files);
    }

    /** Statut changé (depuis le site ou /statut) : message + déplacement dans les archives si configuré */
    public static function statusChanged(Conversation $conv, string $status, string $by) : void {
        if(!self::enabled()) return;
        $conv = (new ConversationManager())->getConversation((int) $conv->get_id());
        if(!$conv || !$conv->get_discord_channel_id()) return;
        $label = Conversation::STATUSES[$status] ?? $status;
        self::send($conv->get_discord_channel_id(), ["content" => "Statut → **$label** (par ".self::clean($by).")"]);
        if(DiscordConfig::archiveCategory() !== "") {
            $parent = in_array($status, ["termine", "archive"], true) ? DiscordConfig::archiveCategory() : DiscordConfig::ticketCategory();
            self::api("PATCH", "/channels/".$conv->get_discord_channel_id(), ["parent_id" => $parent, "lock_permissions" => true]);
        }
    }

    public static function deleteTicket(?string $channelId) : void {
        if(!self::enabled() || !$channelId) return;
        self::api("DELETE", "/channels/$channelId");
    }

    /**
     * Avis laissé sur le site → carte dans le salon des avis (synchronisé par le bot).
     * Si l'avis avait déjà une carte, elle est remplacée. Renvoie true si publié.
     */
    public static function postReview(array $r) : bool {
        $ch = DiscordConfig::reviewsChannel();
        if(DiscordConfig::token() === "" || $ch === "") return false;
        $rm = new ReviewManager();
        if(!empty($r["discord_message_id"]) && !empty($r["discord_channel_id"])) self::api("DELETE", "/channels/".$r["discord_channel_id"]."/messages/".$r["discord_message_id"]);
        $colors = [5 => self::PINK, 4 => 0xFF7DBE, 3 => 0xF5A524, 2 => 0x8A8A96, 1 => self::GREY];
        $who = $r["discord_id"] ? "<@".$r["discord_id"].">" : self::clean($r["name"]);
        $embed = [
            "author" => ["name" => self::cut((string) $r["name"], 200)] + ($r["avatar"] ? ["icon_url" => $r["avatar"]] : []),
            "title" => str_repeat("⭐", (int) $r["stars"]),
            "description" => self::cut("> ".str_replace("\n", "\n> ", self::clean((string) $r["body"])), 4000),
            "color" => $colors[(int) $r["stars"]] ?? self::PINK,
            "footer" => ["text" => trim(($r["verified"] ? "✅ Client vérifié · " : "")."Avis laissé sur le site".($r["product"] ? " · ".$r["product"] : ""))],
            "timestamp" => date("c"),
        ];
        $sent = self::send($ch, ["content" => "Nouvel avis de $who", "embeds" => [$embed]]);
        if(!$sent) return false;
        $rm->setDiscordMessage((int) $r["id"], $ch, (string) $sent["id"]);
        return true;
    }

    /** Avis masqué/supprimé sur le site → sa carte disparaît de Discord */
    public static function deleteReviewMessage(array $r) : void {
        if(DiscordConfig::token() === "" || empty($r["discord_message_id"]) || empty($r["discord_channel_id"])) return;
        self::api("DELETE", "/channels/".$r["discord_channel_id"]."/messages/".$r["discord_message_id"]);
    }

    /** Nouveau compte vérifié → salon de logs (si configuré) */
    public static function logNewAccount(User $u) : void {
        if(!self::enabled() || DiscordConfig::logChannel() === "") return;
        self::send(DiscordConfig::logChannel(), ["embeds" => [[
            "title" => "Nouveau compte vérifié",
            "description" => self::cut(self::clean($u->get_name()), 200)." · ".$u->get_email(),
            "color" => self::GREY,
            "timestamp" => date("c"),
        ]]]);
    }
}
