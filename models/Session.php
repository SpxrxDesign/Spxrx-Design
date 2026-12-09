<?php
    class Session {
        public static function start() : bool {
            if(session_status() === PHP_SESSION_ACTIVE) return true;
            session_name("spxrx");
            session_set_cookie_params([
                "lifetime" => 0,
                "path" => "/",
                "secure" => parse_url(SITE_URL, PHP_URL_SCHEME) === "https",
                "httponly" => true,
                "samesite" => "Lax"
            ]);
            return @session_start();
        }

        public static function logout() : void {
            self::start();
            $_SESSION = [];
            session_destroy();
            setcookie("spxrx", "", time() - 3600, "/");
        }

        public static function get($key) {
            self::start();
            return $_SESSION["userdata"][$key] ?? null;
        }

        public static function set($key, $value) : void {
            self::start();
            if(empty($_SESSION["userdata"])) $_SESSION["userdata"] = [];
            $_SESSION["userdata"][$key] = $value;
        }

        public static function remove($key) : void {
            self::start();
            unset($_SESSION["userdata"][$key]);
        }

        /** Message flash affiché une seule fois */
        public static function flash(?string $type = null, ?string $message = null) {
            if($type !== null) { self::set("flash", ["type" => $type, "message" => $message]); return null; }
            $f = self::get("flash");
            self::remove("flash");
            return $f;
        }

        public static function csrf() : string {
            $t = self::get("csrf");
            if(!$t) { $t = bin2hex(random_bytes(32)); self::set("csrf", $t); }
            return $t;
        }

        public static function checkCsrf($token) : bool {
            return is_string($token) && hash_equals(self::csrf(), $token);
        }

        /** Client connecté ? (compte de la messagerie) */
        public static function user() : ?array {
            return self::get("user") ?: RememberMe::restore();
        }

        public static function setUser(User $user) : void {
            self::start();
            session_regenerate_id(true);
            self::set("user", ["id" => (int) $user->get_id(), "name" => $user->get_name(), "email" => $user->get_email(), "verified" => $user->isVerified()]);
            // Connexion = on remet à jour nom / avatar / bannière Discord (après l'envoi de la page, jamais bloquant)
            $uid = (int) $user->get_id();
            Defer::add(fn() => DiscordLogin::refreshFromBot($uid));
        }

        public static function logoutUser() : void {
            RememberMe::forget();
            self::remove("user");
            self::start();
            session_regenerate_id(true);
        }

        /** Admin connecté ? */
        public static function admin() : ?array {
            return self::get("admin");
        }

        public static function setAdmin(Admin $admin) : void {
            self::start();
            session_regenerate_id(true);
            self::remove("admin_mode");
            self::set("admin", ["id" => $admin->get_id(), "username" => $admin->get_username()]);
        }
    }
