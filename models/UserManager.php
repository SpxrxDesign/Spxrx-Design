<?php
/** Comptes des clients (pour la messagerie) */
class UserManager extends Model {
    protected $_table = "users";
    protected $_obj = "User";

    /** Compte actif (un compte supprimé n'existe plus pour le site : connexion, courriels, etc.) */
    public function getUser(int $id) : ?User {
        $u = $this->getById($id);
        return $u && !$u->isDeleted() ? $u : null;
    }

    /** Même un compte supprimé (pour l'admin) */
    public function getUserAny(int $id) : ?User { return $this->getById($id); }

    public function getByEmail(string $email) : ?User {
        $r = $this->getBy(["email" => mb_strtolower(trim($email))], 1);
        return isset($r[0]) && !$r[0]->isDeleted() ? $r[0] : null;
    }

    /**
     * Suppression demandée par le client. Rien n'est effacé :
     * - deleted_at = maintenant, le vrai courriel part dans deleted_email ;
     * - email remplacé par une adresse bidon unique → le client peut recréer un compte avec le même courriel (ce sera un NOUVEAU compte) ;
     * - mot de passe remplacé → plus aucune connexion possible ;
     * - liaison Discord mise de côté (deleted_discord_id) pour que le même Discord puisse se relier au nouveau compte ;
     * - ses avis sont masqués (réversible dans Admin → Avis).
     * Les conversations restent visibles dans l'admin avec la mention « Compte supprimé ».
     */
    public function softDelete(int $id) : bool {
        $db = $this->getDb();
        $db->beginTransaction();
        try {
            $db->prepare("UPDATE `users` SET
                    `deleted_email` = `email`,
                    `email` = CONCAT('supprime-', `id`, '-', UNIX_TIMESTAMP(), '@compte-supprime.invalid'),
                    `password_hash` = ?, `verify_token_hash` = NULL, `deleted_at` = NOW()
                WHERE `id` = ? AND `deleted_at` IS NULL")
               ->execute([password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), $id]);
            $db->prepare("DELETE FROM `password_resets` WHERE `user_id` = ?")->execute([$id]);
            try { $db->prepare("DELETE FROM `remember_tokens` WHERE `user_id` = ?")->execute([$id]); } catch(Throwable $e) { }
            try {
                $db->prepare("UPDATE `discord_verifications` SET `deleted_discord_id` = `discord_id`, `discord_id` = CONCAT('supprime-', `user_id`) WHERE `user_id` = ?")->execute([$id]);
            } catch(Throwable $e) { /* table absente : rien à faire */ }
            try {
                $db->prepare("UPDATE `reviews` SET `status` = 'hidden' WHERE `user_id` = ?")->execute([$id]);
            } catch(Throwable $e) { }
            $db->commit();
            return true;
        } catch(Throwable $e) {
            $db->rollBack();
            error_log("SpxrxDesign suppression compte #$id : ".$e->getMessage());
            return false;
        }
    }

    public function create(string $name, string $email, string $password, string $lang) : int {
        return $this->insert([
            "name" => $name,
            "email" => mb_strtolower(trim($email)),
            "password_hash" => password_hash($password, PASSWORD_DEFAULT),
            "lang" => $lang,
        ]);
    }

    public function attempt(string $email, string $password) : ?User {
        $user = $this->getByEmail($email);
        if(!$user) { password_verify($password, '$2y$10$abcdefghijklmnopqrstuuJ8tY2c4sVWgXDXo0n7z7eYb8a0YbM5a'); return null; }
        if(!password_verify($password, (string) $user->get_password_hash())) return null;
        if(password_needs_rehash($user->get_password_hash(), PASSWORD_DEFAULT)) {
            $this->updateById($user->get_id(), ["password_hash" => password_hash($password, PASSWORD_DEFAULT)]);
        }
        return $user;
    }

    public function update(int $id, array $data) : bool { return $this->updateById($id, $data); }

    public function setPassword(int $id, string $password) : bool {
        $ok = $this->updateById($id, ["password_hash" => password_hash($password, PASSWORD_DEFAULT), "password_set" => 1]);
        RememberMe::forgetAll($id, true);   // changer de mot de passe déconnecte les autres appareils
        return $ok;
    }

    /**
     * Fusionne un compte créé uniquement avec Discord ($from) dans le compte de la personne ($into) :
     * demandes, avis et vérification Discord passent sur $into, puis $from est fermé (courriel libéré).
     * Refuse un compte qui a un mot de passe (deux vrais comptes ne se fusionnent pas tout seuls).
     */
    public function mergeInto(int $from, int $into) : bool {
        $src = $this->getUser($from);
        if(!$src || $src->hasPassword() || $from === $into) return false;
        $db = $this->getDb();
        $mgr = new DiscordVerificationManager();
        $row = $mgr->forUser($from);
        $db->beginTransaction();
        try {
            $db->prepare("UPDATE `conversations` SET `user_id` = ? WHERE `user_id` = ?")->execute([$into, $from]);
            $db->prepare("UPDATE IGNORE `reviews` SET `user_id` = ? WHERE `user_id` = ?")->execute([$into, $from]);
            $db->prepare("DELETE FROM `discord_verifications` WHERE `user_id` = ?")->execute([$from]);
            $db->prepare("UPDATE `users` SET `deleted_email` = `email`, `email` = CONCAT('fusionne-', `id`, '-', UNIX_TIMESTAMP(), '@compte-supprime.invalid'),
                `password_hash` = ?, `verify_token_hash` = NULL, `deleted_at` = NOW() WHERE `id` = ? AND `deleted_at` IS NULL")
               ->execute([password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), $from]);
            $db->commit();
        } catch(Throwable $e) {
            $db->rollBack();
            error_log("SpxrxDesign fusion #$from → #$into : ".$e->getMessage());
            return false;
        }
        RememberMe::forgetAll($from);
        // Le Discord (et sa vérification déjà faite) suit la personne
        if($row && $mgr->link($into, (string) $row["discord_id"], (string) $row["discord_name"], $row["discord_avatar"]) === "ok") {
            $db->prepare("UPDATE `discord_verifications` SET `discord_banner` = ?, `discord_accent` = ?, `status` = ?, `accepted_at` = ?, `done_at` = ?, `synced_at` = ? WHERE `user_id` = ?")
               ->execute([$row["discord_banner"], $row["discord_accent"], $row["status"], $row["accepted_at"], $row["done_at"], $row["synced_at"], $into]);
        }
        return true;
    }

    public function touch(int $id, string $lang) : void {
        $this->getDb()->prepare("UPDATE `users` SET `last_seen` = NOW(), `lang` = ? WHERE `id` = ?")->execute([$lang, $id]);
    }

    // ─── Mot de passe oublié ───

    /** Crée un jeton valable 1 h, renvoie le jeton en clair (à mettre dans le lien du courriel) */
    public function createResetToken(int $userId, int $hours = 1) : string {
        $token = bin2hex(random_bytes(32));
        $db = $this->getDb();
        $db->prepare("DELETE FROM `password_resets` WHERE `user_id` = ? OR `expires_at` < NOW()")->execute([$userId]);
        $db->prepare("INSERT INTO `password_resets` (`user_id`, `token_hash`, `expires_at`) VALUES (?, ?, NOW() + INTERVAL ".max(1, min(168, $hours))." HOUR)")
           ->execute([$userId, hash("sha256", $token)]);
        return $token;
    }

    /** Renvoie l'id du client si le jeton est valide (et pas encore utilisé) */
    public function checkResetToken(string $token) : ?int {
        if(!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
        $sql = $this->getDb()->prepare("SELECT `user_id` FROM `password_resets` WHERE `token_hash` = ? AND `used_at` IS NULL AND `expires_at` > NOW()");
        $sql->execute([hash("sha256", $token)]);
        $id = $sql->fetchColumn();
        return $id ? (int) $id : null;
    }

    public function useResetToken(string $token) : void {
        $this->getDb()->prepare("UPDATE `password_resets` SET `used_at` = NOW() WHERE `token_hash` = ?")->execute([hash("sha256", $token)]);
    }

    /** Anti-abus : nombre de demandes de réinitialisation récentes pour ce client */
    public function recentResets(int $userId) : int {
        $sql = $this->getDb()->prepare("SELECT COUNT(*) FROM `password_resets` WHERE `user_id` = ? AND `created_at` > NOW() - INTERVAL 15 MINUTE");
        $sql->execute([$userId]);
        return (int) $sql->fetchColumn();
    }

    /**
     * Compte créé depuis Discord (/commander) : mot de passe aléatoire + courriel « choisis ton mot de passe » (lien 72 h).
     * Le lien prouve que le courriel est bien le sien : il est confirmé quand le mot de passe est choisi.
     */
    public function createFromDiscord(string $name, string $email, string $lang = "fr") : int {
        $id = $this->create(mb_substr($name, 0, 120), $email, bin2hex(random_bytes(24)), $lang);
        $this->updateById($id, ["password_set" => 0]);
        $u = $this->getUser($id);
        if($u) $this->sendWelcomeFromDiscord($u);
        return $id;
    }

    public function sendWelcomeFromDiscord(User $u) : bool {
        $token = $this->createResetToken((int) $u->get_id(), 72);
        $link = SITE_URL."/fr/Compte/Reinitialiser/".$token;
        [$html, $text] = Mailer::template("fr", "Ta demande est bien arrivée !",
            ["Salut ".$u->get_name().",",
             "Ta demande envoyée depuis Discord est bien reçue. On t'a créé un compte SpxrxDesign pour que tu puisses suivre ta demande, recevoir les fichiers et discuter avec moi.",
             "Choisis ton mot de passe pour y accéder (le lien marche pendant 72 heures). Si tu n'as rien demandé, ignore ce courriel."],
            "Choisir mon mot de passe", $link);
        return Mailer::send((string) $u->get_email(), "Ta demande SpxrxDesign — choisis ton mot de passe", $html, $text);
    }

    // ─── Vérification du courriel ───

    /** Nouveau lien de vérification (valable 48 h), renvoie le jeton en clair */
    public function createVerifyToken(int $userId) : string {
        $token = bin2hex(random_bytes(32));
        $this->getDb()->prepare("UPDATE `users` SET `verify_token_hash` = ?, `verify_sent_at` = NOW() WHERE `id` = ?")
            ->execute([hash("sha256", $token), $userId]);
        return $token;
    }

    /** Valide le lien : renvoie l'id du client vérifié, ou null */
    public function verifyEmail(string $token) : ?int {
        if(!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
        $sql = $this->getDb()->prepare("SELECT `id` FROM `users` WHERE `verify_token_hash` = ? AND `verify_sent_at` > NOW() - INTERVAL 48 HOUR");
        $sql->execute([hash("sha256", $token)]);
        $id = $sql->fetchColumn();
        if(!$id) return null;
        $this->getDb()->prepare("UPDATE `users` SET `email_verified_at` = NOW(), `verify_token_hash` = NULL WHERE `id` = ?")->execute([$id]);
        return (int) $id;
    }

    /** Secondes à attendre avant de pouvoir renvoyer le lien (anti-spam : 1 min) */
    public function resendWait(User $u) : int {
        if(!$u->get_verify_sent_at()) return 0;
        return max(0, 60 - (time() - strtotime((string) $u->get_verify_sent_at())));
    }

    /** Envoie (ou renvoie) le courriel de vérification */
    public function sendVerification(User $u) : bool {
        $token = $this->createVerifyToken((int) $u->get_id());
        $lang = in_array($u->get_lang(), ["fr", "en"], true) ? $u->get_lang() : "fr";
        $link = SITE_URL."/".$lang."/Compte/Verifier/".$token;
        $en = $lang === "en";
        [$html, $text] = Mailer::template($lang,
            $en ? "Confirm your email" : "Confirme ton courriel",
            [$en ? "Hi ".$u->get_name()."," : "Salut ".$u->get_name().",",
             $en ? "Thanks for creating your SpxrxDesign account! Click the button to confirm your email. Then you can send your request and chat with me. The link works for 48 hours."
                 : "Merci d'avoir créé ton compte SpxrxDesign ! Clique sur le bouton pour confirmer ton courriel. Tu pourras ensuite envoyer ta demande et discuter avec moi. Le lien marche pendant 48 heures."],
            $en ? "Confirm my email" : "Confirmer mon courriel", $link);
        return Mailer::send((string) $u->get_email(), ($en ? "Confirm your email" : "Confirme ton courriel")." — SpxrxDesign", $html, $text);
    }
}
