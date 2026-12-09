<?php
    /**
     * Vérification Discord des clients : lien compte du site ↔ compte Discord (OAuth) puis acceptation.
     * Statuts : linked (Discord lié) → pending (acceptée par le site, le bot doit donner le rôle) → done (rôle donné).
     */
    class DiscordVerificationManager extends Model {
        protected $_table = "discord_verifications";
        protected $_obj = "stdClass";

        public static function configured() : bool {
            return defined("DISCORD_CLIENT_ID") && DISCORD_CLIENT_ID !== "" && defined("DISCORD_CLIENT_SECRET") && DISCORD_CLIENT_SECRET !== "";
        }

        /** Adresse de retour OAuth : fixe (à enregistrer telle quelle dans le portail Discord) */
        public static function redirectUri() : string {
            return rtrim(SITE_URL, "/")."/fr/Verification/Retour";
        }

        public static function inviteUrl() : string {
            return DiscordConfig::inviteUrl();
        }

        public function forUser(int $userId) : ?array {
            $s = $this->getDb()->prepare("SELECT * FROM `discord_verifications` WHERE `user_id` = ?");
            $s->execute([$userId]);
            return $s->fetch() ?: null;
        }

        public function byDiscordId(string $discordId) : ?array {
            $s = $this->getDb()->prepare("SELECT v.*, u.name AS user_name FROM `discord_verifications` v LEFT JOIN `users` u ON u.id = v.user_id WHERE v.`discord_id` = ?");
            $s->execute([$discordId]);
            return $s->fetch() ?: null;
        }

        /** Lie un compte Discord à un client. Retourne « taken » si ce Discord est déjà lié à un autre client. */
        public function link(int $userId, string $discordId, string $name, ?string $avatar) : string {
            $other = $this->byDiscordId($discordId);
            if($other && (int) $other["user_id"] !== $userId) return "taken";
            $mine = $this->forUser($userId);
            if($mine && $mine["status"] === "done" && $mine["discord_id"] !== $discordId) return "locked"; // vérifié : un seul compte Discord
            $s = $this->getDb()->prepare("INSERT INTO `discord_verifications` (`user_id`, `discord_id`, `discord_name`, `discord_avatar`, `status`, `created_at`, `updated_at`)
                VALUES (?, ?, ?, ?, 'linked', NOW(), NOW())
                ON DUPLICATE KEY UPDATE `discord_id` = VALUES(`discord_id`), `discord_name` = VALUES(`discord_name`), `discord_avatar` = VALUES(`discord_avatar`), `updated_at` = NOW()");
            $s->execute([$userId, $discordId, mb_substr($name, 0, 80), $avatar]);
            return "ok";
        }

        /** Met à jour le profil Discord affiché (nom, avatar, bannière, couleur) — appelé à chaque connexion Discord et par le bot */
        public function saveProfile(int $userId, array $p) : bool {
            $s = $this->getDb()->prepare("UPDATE `discord_verifications` SET `discord_name` = ?, `discord_avatar` = ?, `discord_banner` = ?, `discord_accent` = ?, `synced_at` = NOW()
                WHERE `user_id` = ? AND `discord_id` = ?");
            $s->execute([mb_substr((string) $p["name"], 0, 80), $p["avatar"], $p["banner"], $p["accent"], $userId, $p["id"]]);
            return (bool) $s->rowCount();
        }

        /** Rôle client automatique : une personne déjà vérifiée qui se reconnecte avec Discord repasse « à traiter » (le bot redonne le rôle s'il a disparu), au plus 1×/jour */
        public function regrantRole(int $userId) : bool {
            $s = $this->getDb()->prepare("UPDATE `discord_verifications` SET `status` = 'pending', `attempts` = 0, `last_error` = NULL, `last_try_at` = NULL, `updated_at` = NOW()
                WHERE `user_id` = ? AND `status` = 'done' AND (`done_at` IS NULL OR `done_at` < NOW() - INTERVAL 1 DAY)");
            $s->execute([$userId]);
            return (bool) $s->rowCount();
        }

        /** Marque la synchro comme faite sans changer le profil (Discord ne répond pas pour cette personne : on réessaiera demain) */
        public function touchSync(int $userId) : void {
            $this->getDb()->prepare("UPDATE `discord_verifications` SET `synced_at` = NOW() WHERE `user_id` = ?")->execute([$userId]);
        }

        /** Profils à remettre à jour (plus de 24 h sans synchro), les plus anciens d'abord */
        public function staleProfiles(int $limit = 25) : array {
            $s = $this->getDb()->prepare("SELECT `user_id`, `discord_id` FROM `discord_verifications`
                WHERE `discord_id` NOT LIKE 'supprime-%' AND (`synced_at` IS NULL OR `synced_at` < NOW() - INTERVAL 1 DAY)
                ORDER BY `synced_at` IS NULL DESC, `synced_at` ASC LIMIT ".(int) $limit);
            $s->execute();
            return $s->fetchAll();
        }

        /** Retire le lien (impossible une fois vérifié) */
        /** Comptes supprimés sur le site dont le bot doit retirer les rôles (sauf si ce Discord est déjà relié à un nouveau compte vérifié) */
        public function deletedToClean(int $limit = 25) : array {
            $s = $this->getDb()->prepare("SELECT v.`id`, v.`deleted_discord_id` AS `discord_id`, v.`discord_name`, u.`name` AS `user_name`
                FROM `discord_verifications` v LEFT JOIN `users` u ON u.`id` = v.`user_id`
                WHERE v.`deleted_discord_id` IS NOT NULL AND v.`roles_removed_at` IS NULL
                  AND NOT EXISTS (SELECT 1 FROM `discord_verifications` v2 WHERE v2.`discord_id` = v.`deleted_discord_id` AND v2.`status` IN ('pending', 'done'))
                ORDER BY v.`id` LIMIT ".(int) $limit);
            $s->execute();
            return $s->fetchAll();
        }

        public function markRolesRemoved(int $id) : bool {
            return $this->getDb()->prepare("UPDATE `discord_verifications` SET `roles_removed_at` = NOW() WHERE `id` = ?")->execute([$id]);
        }

        public function unlink(int $userId) : bool {
            $s = $this->getDb()->prepare("DELETE FROM `discord_verifications` WHERE `user_id` = ? AND `status` <> 'done'");
            $s->execute([$userId]);
            return (bool) $s->rowCount();
        }

        /** Le site accepte : le bot peut donner le rôle */
        public function accept(int $userId) : bool {
            $s = $this->getDb()->prepare("UPDATE `discord_verifications` SET `status` = 'pending', `accepted_at` = NOW(), `attempts` = 0, `last_error` = NULL, `last_try_at` = NULL, `updated_at` = NOW()
                WHERE `user_id` = ? AND `status` = 'linked'");
            $s->execute([$userId]);
            return (bool) $s->rowCount();
        }

        /** À traiter par le bot (les essais ratés sont espacés d'une minute) */
        public function pending(int $limit = 25) : array {
            $s = $this->getDb()->prepare("SELECT v.`id`, v.`discord_id`, v.`discord_name`, u.`name` AS user_name FROM `discord_verifications` v
                LEFT JOIN `users` u ON u.`id` = v.`user_id`
                WHERE v.`status` = 'pending' AND (v.`last_try_at` IS NULL OR v.`last_try_at` < (NOW() - INTERVAL 60 SECOND))
                ORDER BY v.`accepted_at` ASC LIMIT ".(int) $limit);
            $s->execute();
            return $s->fetchAll();
        }

        /** Réponse du bot : ok = rôle donné ; sinon l'erreur est notée et on réessaie plus tard */
        public function report(int $id, bool $ok, ?string $error) : bool {
            if($ok) {
                $s = $this->getDb()->prepare("UPDATE `discord_verifications` SET `status` = 'done', `done_at` = NOW(), `last_error` = NULL, `last_try_at` = NOW(), `updated_at` = NOW() WHERE `id` = ? AND `status` IN ('pending','done')");
                $s->execute([$id]);
                return true;
            }
            $s = $this->getDb()->prepare("UPDATE `discord_verifications` SET `attempts` = `attempts` + 1, `last_error` = ?, `last_try_at` = NOW(), `updated_at` = NOW() WHERE `id` = ? AND `status` = 'pending'");
            $s->execute([$error !== null ? mb_substr($error, 0, 190) : null, $id]);
            return true;
        }

        // ─── Admin (site) et commande /verification du bot ───

        /** Toutes les vérifications pour la page Admin → Vérifications (filtre : linked | pending | done | "") */
        public function adminList(string $status = "") : array {
            $where = in_array($status, ["linked", "pending", "done"], true) ? "WHERE v.`status` = ".$this->getDb()->quote($status) : "";
            return $this->getDb()->query("SELECT v.*, u.`name` AS user_name, u.`email` AS user_email, u.`banned_at` AS user_banned_at, u.`last_ip` AS user_ip FROM `discord_verifications` v
                LEFT JOIN `users` u ON u.`id` = v.`user_id` $where
                ORDER BY FIELD(v.`status`, 'linked', 'pending', 'done'), v.`updated_at` DESC LIMIT 500")->fetchAll();
        }

        public function find(int $id) : ?array {
            $s = $this->getDb()->prepare("SELECT v.*, u.`name` AS user_name, u.`banned_at` AS user_banned_at, u.`last_ip` AS user_ip FROM `discord_verifications` v LEFT JOIN `users` u ON u.`id` = v.`user_id` WHERE v.`id` = ?");
            $s->execute([$id]);
            return $s->fetch() ?: null;
        }

        /** Vérifié à la main par l'équipe (sans passer par le règlement) : le bot donne le rôle à sa prochaine interrogation */
        public function adminAccept(int $id) : bool {
            $s = $this->getDb()->prepare("UPDATE `discord_verifications` SET `status` = 'pending', `accepted_at` = NOW(), `attempts` = 0, `last_error` = NULL, `last_try_at` = NULL, `updated_at` = NOW()
                WHERE `id` = ? AND `status` IN ('linked', 'pending')");
            $s->execute([$id]);
            return (bool) $s->rowCount();
        }

        /** Rôle déjà donné par le bot (/verification donner) : on passe directement à « vérifié » */
        public function markDone(int $id) : bool {
            $s = $this->getDb()->prepare("UPDATE `discord_verifications` SET `status` = 'done', `accepted_at` = COALESCE(`accepted_at`, NOW()), `done_at` = NOW(), `last_error` = NULL, `last_try_at` = NOW(), `updated_at` = NOW() WHERE `id` = ?");
            $s->execute([$id]);
            return (bool) $s->rowCount();
        }

        /** Retirer la vérification (le lien Discord reste) : la personne repasse « Discord lié » */
        public function unverify(int $id) : bool {
            $s = $this->getDb()->prepare("UPDATE `discord_verifications` SET `status` = 'linked', `accepted_at` = NULL, `done_at` = NULL, `attempts` = 0, `last_error` = NULL, `last_try_at` = NULL, `updated_at` = NOW()
                WHERE `id` = ? AND `status` IN ('pending', 'done')");
            $s->execute([$id]);
            return (bool) $s->rowCount();
        }

        /** Retirer un lien Discord depuis l'admin (pas une fois vérifié) */
        public function removeLink(int $id) : bool {
            $s = $this->getDb()->prepare("DELETE FROM `discord_verifications` WHERE `id` = ? AND `status` <> 'done'");
            $s->execute([$id]);
            return (bool) $s->rowCount();
        }

        public function countByStatus() : array {
            $out = ["linked" => 0, "pending" => 0, "done" => 0];
            foreach($this->getDb()->query("SELECT `status`, COUNT(*) c FROM `discord_verifications` GROUP BY `status`")->fetchAll() as $r) $out[$r["status"]] = (int) $r["c"];
            return $out;
        }

        public static function avatarUrl(array $row) : ?string {
            if(empty($row["discord_avatar"]) || empty($row["discord_id"])) return null;
            return DiscordLogin::avatarUrl($row, 96);
        }
    }
