<?php
class MessageManager extends Model {
    protected $_table = "messages";
    protected $_obj = "Message";
    protected $_order = "`id` ASC";

    /** Pièces jointes acceptées */
    private const MIME = [
        "image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp", "image/gif" => "gif",
        "application/pdf" => "pdf", "application/zip" => "zip", "application/x-zip-compressed" => "zip",
    ];

    public function getMessage(int $id) : ?Message { return $this->getById($id); }

    /** Messages d'une conversation, éventuellement seulement ceux après $afterId */
    public function getForConversation(int $conversationId, int $afterId = 0) : array {
        $sql = $this->getDb()->prepare("SELECT * FROM `messages` WHERE `conversation_id` = ? AND `id` > ? ORDER BY `id` ASC");
        $sql->execute([$conversationId, $afterId]);
        $out = [];
        while($row = $sql->fetch()) $out[] = new Message($row);
        return $out;
    }

    /** Ids des messages de $sender déjà lus (pour mettre à jour les « Vu ») */
    public function readIds(int $conversationId, string $sender) : array {
        $sql = $this->getDb()->prepare("SELECT `id` FROM `messages` WHERE `conversation_id` = ? AND `sender` = ? AND `read_at` IS NOT NULL");
        $sql->execute([$conversationId, $sender]);
        return array_map("intval", $sql->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Ajoute un message. $file = une entrée de $_FILES (optionnelle).
     * @return array [id du message ou 0, message d'erreur ou null]
     */
    public function send(int $conversationId, string $sender, ?int $adminId, string $body, ?array $file = null) : array {
        $body = trim(str_replace("\r\n", "\n", $body));
        if(mb_strlen($body) > 5000) return [0, "Ton message est trop long (5000 caractères max)."];
        $attach = null;
        if($file && ($file["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            [$attach, $err] = $this->storeAttachment($file);
            if($err) return [0, $err];
        }
        if($body === "" && !$attach) return [0, "Écris un message ou ajoute un fichier."];

        $id = $this->insert(array_merge([
            "conversation_id" => $conversationId,
            "sender" => $sender,
            "admin_id" => $adminId,
            "body" => $body !== "" ? $body : null,
        ], $attach ?? []));
        (new ConversationManager())->touch($conversationId);
        return [$id, null];
    }

    private function storeAttachment(array $file, bool $uploaded = true) : array {
        if(($file["error"] ?? 0) !== UPLOAD_ERR_OK) return [null, "Le fichier n'a pas pu être envoyé (trop lourd ?)."];
        if($file["size"] > ATTACH_MAX_BYTES) return [null, "Le fichier dépasse 15 Mo."];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file["tmp_name"]);
        if(!isset(self::MIME[$mime])) return [null, "Format non accepté (images, PDF ou ZIP)."];
        if(strpos($mime, "image/") === 0 && @getimagesize($file["tmp_name"]) === false) return [null, "Format non accepté (images, PDF ou ZIP)."];
        $dir = PATH_STORAGE."/messages/".date("Y-m");
        if(!is_dir($dir)) @mkdir($dir, 0750, true);
        $rel = "messages/".date("Y-m")."/".bin2hex(random_bytes(16)).".".self::MIME[$mime];
        $moved = $uploaded ? move_uploaded_file($file["tmp_name"], PATH_STORAGE."/".$rel) : rename($file["tmp_name"], PATH_STORAGE."/".$rel);
        if(!$moved) return [null, "Le fichier n'a pas pu être enregistré."];
        $name = preg_replace('/[^\p{L}\p{N} ._()-]+/u', "_", basename((string) $file["name"]));
        return [[
            "attachment_path" => $rel,
            "attachment_name" => mb_substr($name ?: "fichier", 0, 190),
            "attachment_mime" => $mime,
            "attachment_size" => (int) $file["size"],
        ], null];
    }

    /**
     * Message écrit sur Discord (relayé par le bot) → conversation sur le site, côté équipe.
     * $attachments = [[url, nom], …] (seulement depuis le CDN de Discord). Renvoie les ids créés.
     */
    public function addFromDiscord(int $conversationId, string $author, string $body, string $discordMessageId, array $attachments) : array {
        $ids = [];
        $sql = $this->getDb()->prepare("SELECT COUNT(*) FROM `messages` WHERE `discord_message_id` = ? OR `discord_message_id` LIKE ?");
        $sql->execute([$discordMessageId, $discordMessageId."-%"]);
        if((int) $sql->fetchColumn() > 0) return []; // déjà reçu
        $body = trim(mb_substr($body, 0, 5000));
        $files = [];
        foreach(array_slice($attachments, 0, 5) as [$url, $name]) {
            if($f = $this->download((string) $url, (string) $name)) $files[] = $f;
        }
        if($body === "" && !$files) return [];
        $parts = $files ?: [null];
        foreach($parts as $i => $file) {
            $attach = null;
            if($file) { [$attach] = $this->storeAttachment($file, false); @unlink($file["tmp_name"]); }
            $text = $i === 0 ? $body : "";
            if($text === "" && !$attach) continue;
            $ids[] = $this->insert(array_merge([
                "conversation_id" => $conversationId,
                "sender" => "admin",
                "body" => $text !== "" ? $text : null,
                "author_name" => mb_substr($author, 0, 100),
                "discord_message_id" => $i === 0 ? $discordMessageId : $discordMessageId."-".$i,
            ], $attach ?? []));
        }
        if($ids) (new ConversationManager())->touch($conversationId);
        return $ids;
    }

    /** Télécharge une pièce jointe Discord dans un fichier temporaire (CDN Discord uniquement) */
    private function download(string $url, string $name) : ?array {
        $host = parse_url($url, PHP_URL_HOST);
        if(parse_url($url, PHP_URL_SCHEME) !== "https" || !in_array($host, ["cdn.discordapp.com", "media.discordapp.net"], true)) return null;
        $tmp = tempnam(sys_get_temp_dir(), "dsc");
        $fp = fopen($tmp, "wb");
        $ch = curl_init($url);
        $size = 0;
        curl_setopt_array($ch, [
            CURLOPT_FILE => $fp, CURLOPT_TIMEOUT => 30, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_NOPROGRESS => false,
            CURLOPT_PROGRESSFUNCTION => function($c, $dlTotal, $dl) use (&$size) { $size = $dl; return $dl > ATTACH_MAX_BYTES ? 1 : 0; },
        ]);
        $ok = curl_exec($ch) && curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200;
        curl_close($ch);
        fclose($fp);
        if(!$ok || filesize($tmp) === 0) { @unlink($tmp); return null; }
        return ["tmp_name" => $tmp, "name" => $name ?: "fichier", "size" => filesize($tmp), "error" => UPLOAD_ERR_OK];
    }

    /** Chemin du fichier sur le disque (null si absent) */
    public function filePath(Message $m) : ?string {
        if(!$m->hasAttachment()) return null;
        $path = realpath(PATH_STORAGE."/".$m->get_attachment_path());
        $root = realpath(PATH_STORAGE);
        return ($path && $root && strpos($path, $root) === 0 && is_file($path)) ? $path : null;
    }

    /** Envoie le fichier au navigateur (images affichées, le reste téléchargé) */
    public function output(Message $m) : void {
        $path = $this->filePath($m);
        if(!$path) { http_response_code(404); die("Fichier introuvable"); }
        $inline = $m->isImage();
        header("Content-Type: ".$m->get_attachment_mime());
        header("Content-Length: ".filesize($path));
        header("X-Content-Type-Options: nosniff");
        header("Cache-Control: private, max-age=86400");
        header("Content-Disposition: ".($inline ? "inline" : "attachment")."; filename*=UTF-8''".rawurlencode((string) $m->get_attachment_name()));
        readfile($path);
        die();
    }

    /** Marque comme lus les messages de $sender dans une conversation (l'autre personne les a vus) */
    public function markRead(int $conversationId, string $sender) : void {
        $this->getDb()->prepare("UPDATE `messages` SET `read_at` = NOW() WHERE `conversation_id` = ? AND `sender` = ? AND `read_at` IS NULL")
            ->execute([$conversationId, $sender]);
    }

    public function deleteFilesForConversation(int $conversationId) : void {
        foreach($this->getForConversation($conversationId) as $m) {
            if($p = $this->filePath($m)) @unlink($p);
        }
    }

    /** Messages pas lus ni signalés depuis plus de $minutes, pour les rappels */
    public function pendingNotifications(string $sender, int $minutes) : array {
        $sql = $this->getDb()->prepare("SELECT * FROM `messages` WHERE `sender` = ? AND `read_at` IS NULL AND `notified_at` IS NULL
                                        AND `created_at` <= NOW() - INTERVAL ? MINUTE ORDER BY `id` ASC LIMIT 200");
        $sql->execute([$sender, $minutes]);
        $out = [];
        while($row = $sql->fetch()) $out[] = new Message($row);
        return $out;
    }

    public function markNotified(array $ids) : void {
        if(!$ids) return;
        $in = implode(",", array_fill(0, count($ids), "?"));
        $this->getDb()->prepare("UPDATE `messages` SET `notified_at` = NOW() WHERE `id` IN ($in)")->execute(array_values($ids));
    }
}
