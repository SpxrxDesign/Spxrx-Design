<?php
    class functions {
        /** Disponibilité pour les commandes (réglée avec /dispo sur Discord) */
        public const AVAILABILITY = ["ouvert" => "Ouvert aux commandes", "limite" => "Places limitées", "complet" => "Complet pour le moment"];

        /**
         * [état, libellé traduit, note] de la disponibilité actuelle.
         * Mode auto (Admin → Planning) : l'état vient de la charge réelle ; la note écrite à la main reste prioritaire.
         */
        public static function availability(array $s) : array {
            $state = isset(self::AVAILABILITY[$s["availability"] ?? ""]) ? $s["availability"] : "ouvert";
            $note = self::setting($s, "availability_note");
            if(($s["planning_auto"] ?? "1") === "1") {
                $p = Planning::summary($s);
                if($p["state"] !== null) {
                    $state = $p["state"];
                    if(trim($note) === "") $note = $p["note"];
                }
            }
            return [$state, self::t(self::AVAILABILITY[$state]), $note];
        }

        /** « jeudi 5 novembre » / « Thursday 5 November » (+ l'année si ce n'est pas l'année en cours) */
        public static function dateLong(string $ymd, bool $weekday = true) : string {
            $t = strtotime($ymd);
            if($t === false) return $ymd;
            $en = self::lang() === "en";
            $days = $en ? ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"]
                        : ["lundi", "mardi", "mercredi", "jeudi", "vendredi", "samedi", "dimanche"];
            $months = $en ? ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"]
                          : ["janvier", "février", "mars", "avril", "mai", "juin", "juillet", "août", "septembre", "octobre", "novembre", "décembre"];
            $out = ($weekday ? $days[(int) date("N", $t) - 1]." " : "").(int) date("j", $t).($en || (int) date("j", $t) !== 1 ? "" : "er")." ".$months[(int) date("n", $t) - 1];
            if(date("Y", $t) !== date("Y")) $out .= " ".date("Y", $t);
            return $out;
        }

        /** Jour court pour le calendrier : ["jeu.", "5"] */
        public static function dateShort(string $ymd) : array {
            $t = strtotime($ymd);
            $d = self::lang() === "en" ? ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"] : ["lun.", "mar.", "mer.", "jeu.", "ven.", "sam.", "dim."];
            return [$d[(int) date("N", $t) - 1], (string) (int) date("j", $t)];
        }

        public static function hydrate($class, $data) : void {
            foreach ($data as $key => $value) {
                $method = 'set_' . $key;
                if (method_exists($class, $method)) $class->$method($value);
            }
        }

        /** Échappe pour le HTML */
        public static function e($value) : string {
            return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES, "UTF-8");
        }

        // ─── Langues ───────────────────────────────────────────────

        public static function lang() : string {
            return defined("LANGUAGE") ? LANGUAGE : DEFAULT_LANGUAGE;
        }

        public static function languages() : array {
            include(__DIR__."/../languages/languages.php");
            return $availableLanguages;
        }

        /** Traduit un texte d'interface écrit en français (languages/{lang}.php) */
        public static function t(string $fr, array $vars = []) : string {
            static $cache = [];
            $lang = self::lang();
            if(!isset($cache[$lang])) {
                $translate = [];
                $file = __DIR__."/../languages/".$lang.".php";
                if(preg_match('/^[a-z]{2}$/', $lang) && file_exists($file)) include($file);
                $cache[$lang] = $translate;
            }
            $text = ($cache[$lang][$fr] ?? "") !== "" ? $cache[$lang][$fr] : $fr;
            foreach($vars as $k => $v) $text = str_replace("{".$k."}", (string) $v, $text);
            return $text;
        }

        /** Choisit la version anglaise si on est en anglais et qu'elle est remplie, sinon le français */
        public static function pick(?string $fr, ?string $en) : string {
            if(self::lang() === "en" && trim((string) $en) !== "") return (string) $en;
            return (string) $fr;
        }

        /** Réglage traduit : setting($s, "hero_text") lit hero_text_en en anglais */
        public static function setting(array $s, string $key) : string {
            return self::pick($s[$key] ?? "", $s[$key."_en"] ?? "");
        }

        /** Même page dans une autre langue */
        public static function langUrl(string $code) : string {
            $path = defined("URI_PATH") && URI_PATH !== "Home" ? URI_PATH : "";
            $qs = !empty($_SERVER["QUERY_STRING"]) ? preg_replace('/(^|&)route=[^&]*/', '', $_SERVER["QUERY_STRING"]) : "";
            $qs = trim((string) $qs, "&");
            return SITE_URL."/".$code."/".$path.($qs !== "" ? "?".$qs : "");
        }

        /** Lien interne : url("Projets") → https://site/fr/Projets */
        public static function url(string $path = "") : string {
            $lang = defined("LANGUAGE") ? LANGUAGE : DEFAULT_LANGUAGE;
            return SITE_URL."/".$lang."/".ltrim($path, "/");
        }

        /** Fichier statique : asset("assets/css/site.css") */
        public static function asset(string $path) : string {
            $file = __DIR__."/../".ltrim($path, "/");
            $v = file_exists($file) ? filemtime($file) : 1;
            return SITE_URL."/".ltrim($path, "/")."?v=".$v;
        }

        public static function redirectTo($url) {
            if(filter_var($url, FILTER_VALIDATE_URL)) header("Location: $url");
            else header("Location: ".self::url($url));
            die();
        }

        public static function csrfField() : string {
            return '<input type="hidden" name="csrf" value="'.self::e(Session::csrf()).'">';
        }

        public static function slugify(string $text) : string {
            $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
            $text = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $text));
            $text = trim($text, '-');
            return $text !== "" ? substr($text, 0, 80) : "projet";
        }

        /** « il y a 2 h », « hier »… */
        public static function timeAgo(?string $date) : string {
            if(!$date) return "";
            $diff = time() - strtotime($date);
            if($diff < 60) return self::t("À l'instant");
            if($diff < 3600) return self::t("Il y a {n} min", ["n" => floor($diff / 60)]);
            if($diff < 86400) return self::t("Il y a {n} h", ["n" => floor($diff / 3600)]);
            if($diff < 172800) return self::t("Hier");
            if($diff < 604800) return self::t("Il y a {n} jours", ["n" => floor($diff / 86400)]);
            return date("d/m/Y", strtotime($date));
        }

        /** Lien vers un réseau : accepte une URL complète ou un pseudo */
        public static function socialUrl(string $network, ?string $value) : ?string {
            $value = trim((string) $value);
            if($value === "") return null;
            if(filter_var($value, FILTER_VALIDATE_URL)) return $value;
            $handle = ltrim($value, "@");
            switch($network) {
                case "instagram": return "https://instagram.com/".rawurlencode($handle);
                case "x": return "https://x.com/".rawurlencode($handle);
                case "tiktok": return "https://www.tiktok.com/@".rawurlencode($handle);
                case "behance": return "https://www.behance.net/".rawurlencode($handle);
                default: return null; // Discord : un pseudo n'a pas d'URL
            }
        }

        /** Texte court à afficher pour un réseau : « @pseudo » au lieu de l'URL complète */
        public static function socialHandle(?string $value) : string {
            $value = trim((string) $value);
            if($value === "") return "";
            if(filter_var($value, FILTER_VALIDATE_URL)) {
                $value = basename(rtrim((string) parse_url($value, PHP_URL_PATH), "/")) ?: $value;
            }
            return "@".ltrim($value, "@");
        }

        /** Le logo du client en SVG inline (pour qu'il prenne la couleur du texte) */
        public static function logoSvg(string $class = "", string $label = "SpxrxDesign") : string {
            static $paths = null, $box = "0 0 2534 892";
            if($paths === null) {
                $svg = @file_get_contents(__DIR__."/../assets/img/logo.svg") ?: "";
                if(preg_match('/viewBox="([0-9. ]+)"/', $svg, $vb)) $box = $vb[1];
                preg_match_all('/<path [^>]*\/>/', $svg, $m);
                $paths = str_replace('fill="#000000"', 'fill="currentColor"', implode("", $m[0]));
            }
            return '<svg class="'.self::e($class).'" viewBox="'.$box.'" role="img" aria-label="'.self::e($label).'">'.$paths.'</svg>';
        }

        public static function ip() : string {
            return substr((string)($_SERVER["REMOTE_ADDR"] ?? ""), 0, 45);
        }
    }
