<?php
class ConversationManager extends Model {
    protected $_table = "conversations";
    protected $_obj = "Conversation";
    protected $_order = "`last_message_at` DESC, `id` DESC";

    /** Types proposés dans le formulaire de contact (texte français = clé de traduction) */
    public const TYPES = ["Logo", "Bannière", "Affiche", "Autre"];

    public function getConversation(int $id) : ?Conversation { return $this->getById($id); }

    /** Conversation d'un client (null si elle n'est pas à lui) */
    public function getForUser(int $id, int $userId) : ?Conversation {
        $r = $this->getBy(["id" => $id, "user_id" => $userId], 1);
        return $r[0] ?? null;
    }

    public function create(int $userId, array $types, ?string $deadline) : int {
        return $this->insert([
            "user_id" => $userId,
            "types" => implode(", ", $types),
            "deadline" => $deadline,
        ]);
    }

    /** Liste enrichie : dernier message + nombre de messages non lus pour $viewer ('client' ou 'admin') */
    private function listQuery(string $where, array $params, string $viewer, ?int $limit = null) : array {
        $other = $viewer === "admin" ? "client" : "admin";
        $sql = $this->getDb()->prepare("
            SELECT c.*, u.`name` AS user_name, IF(u.`deleted_at` IS NULL, u.`email`, u.`deleted_email`) AS user_email, u.`deleted_at` AS user_deleted_at,
                (SELECT m.`body` FROM `messages` m WHERE m.`conversation_id` = c.`id` ORDER BY m.`id` DESC LIMIT 1) AS last_body,
                (SELECT m.`sender` FROM `messages` m WHERE m.`conversation_id` = c.`id` ORDER BY m.`id` DESC LIMIT 1) AS last_sender,
                (SELECT COUNT(*) FROM `messages` m WHERE m.`conversation_id` = c.`id` AND m.`sender` = ? AND m.`read_at` IS NULL) AS unread
            FROM `conversations` c
            JOIN `users` u ON u.`id` = c.`user_id`
            WHERE $where
            ORDER BY c.`last_message_at` DESC, c.`id` DESC".($limit ? " LIMIT ".(int) $limit : ""));
        $sql->execute(array_merge([$other], $params));
        $out = [];
        while($row = $sql->fetch()) $out[] = new Conversation($row);
        return $out;
    }

    public function listForUser(int $userId) : array {
        return $this->listQuery("c.`user_id` = ?", [$userId], "client");
    }

    public function listForAdmin(bool $archived = false, ?int $limit = null) : array {
        return $this->listQuery("c.`status` ".($archived ? "=" : "<>")." 'archive'", [], "admin", $limit);
    }

    /** Une conversation avec les infos du client (pour l'admin) */
    public function getWithUser(int $id) : ?Conversation {
        $r = $this->listQuery("c.`id` = ?", [$id], "admin", 1);
        return $r[0] ?? null;
    }

    /** Nombre de conversations avec des messages non lus */
    public function countUnreadFor(string $viewer, ?int $userId = null) : int {
        $other = $viewer === "admin" ? "client" : "admin";
        $q = "SELECT COUNT(DISTINCT m.`conversation_id`) FROM `messages` m JOIN `conversations` c ON c.`id` = m.`conversation_id`
              WHERE m.`sender` = ? AND m.`read_at` IS NULL";
        $p = [$other];
        if($userId !== null) { $q .= " AND c.`user_id` = ?"; $p[] = $userId; }
        $sql = $this->getDb()->prepare($q);
        $sql->execute($p);
        return (int) $sql->fetchColumn();
    }

    public function countThisMonth() : int {
        return (int) $this->getDb()->query("SELECT COUNT(*) FROM `conversations` WHERE `created_at` >= DATE_FORMAT(NOW(), '%Y-%m-01')")->fetchColumn();
    }

    public function countOpen() : int {
        return (int) $this->getDb()->query("SELECT COUNT(*) FROM `conversations` WHERE `status` IN ('nouveau', 'en_cours')")->fetchColumn();
    }

    /** Anti-spam : max 3 nouvelles conversations par client sur 10 minutes */
    public function tooManyFrom(int $userId) : bool {
        $sql = $this->getDb()->prepare("SELECT COUNT(*) FROM `conversations` WHERE `user_id` = ? AND `created_at` > NOW() - INTERVAL 10 MINUTE");
        $sql->execute([$userId]);
        return (int) $sql->fetchColumn() >= 3;
    }

    public function touch(int $id) : void {
        $this->getDb()->prepare("UPDATE `conversations` SET `last_message_at` = NOW() WHERE `id` = ?")->execute([$id]);
    }

    /** Livraison prévue : « AAAA-MM-JJ » ou null pour l'enlever */
    public function setDueDate(int $id, ?string $date) : bool {
        if($date !== null && !Planning::validDate($date)) return false;
        $this->getDb()->prepare("UPDATE `conversations` SET `due_date` = ? WHERE `id` = ?")->execute([$date, $id]);
        return true;
    }

    public function setDiscordChannel(int $id, ?string $channelId) : void {
        $this->getDb()->prepare("UPDATE `conversations` SET `discord_channel_id` = ? WHERE `id` = ?")->execute([$channelId, $id]);
    }

    public function getByDiscordChannel(string $channelId) : ?Conversation {
        if(!preg_match('/^\d{5,25}$/', $channelId)) return null;
        $r = $this->getBy(["discord_channel_id" => $channelId], 1);
        return $r[0] ?? null;
    }

    public function setStatus(int $id, string $status) : bool {
        if(!isset(Conversation::STATUSES[$status])) return false;
        $before = $this->getConversation($id);
        $ok = $this->updateById($id, ["status" => $status]);
        // Demande qui vient d'être terminée → le bot donnera le rôle Client et demandera un avis
        if($status === "termine" && $before && $before->get_status() !== "termine") {
            try { $this->getDb()->prepare("UPDATE `conversations` SET `review_asked` = 0 WHERE `id` = ?")->execute([$id]); }
            catch(Throwable $e) { error_log("SpxrxDesign review_asked: ".$e->getMessage()); }
        }
        return $ok;
    }

    /**
     * Demandes terminées que le bot n'a pas encore traitées (rôle Client + demande d'avis).
     * Celles d'un client sans Discord lié sont marquées traitées tout de suite.
     */
    public function closedForBot(int $limit = 20) : array {
        $db = $this->getDb();
        $db->exec("UPDATE `conversations` c LEFT JOIN `discord_verifications` v ON v.user_id = c.user_id AND v.status IN ('pending','done')
            SET c.`review_asked` = 1 WHERE c.`review_asked` = 0 AND c.`status` = 'termine' AND v.id IS NULL");
        $s = $db->prepare("SELECT c.`id`, c.`user_id`, c.`discord_channel_id`, v.`discord_id`, u.`name` AS user_name, u.`lang`,
                (SELECT r.id FROM `reviews` r WHERE r.user_id = c.user_id OR r.discord_id = v.discord_id LIMIT 1) AS review_id
            FROM `conversations` c JOIN `discord_verifications` v ON v.user_id = c.user_id AND v.status IN ('pending','done')
            LEFT JOIN `users` u ON u.id = c.user_id
            WHERE c.`review_asked` = 0 AND c.`status` = 'termine' ORDER BY c.`id` ASC LIMIT ".(int) $limit);
        $s->execute();
        return $s->fetchAll();
    }

    public function markClosedHandled(int $id) : void {
        $this->getDb()->prepare("UPDATE `conversations` SET `review_asked` = 1 WHERE `id` = ?")->execute([$id]);
    }

    /** Supprime la conversation, ses messages et leurs fichiers */
    public function delete(int $id) : bool {
        (new MessageManager())->deleteFilesForConversation($id);
        return $this->deleteById($id);
    }
}
