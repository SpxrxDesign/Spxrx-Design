<?php
    /**
     * Stats de visite
     *   POST /fr/Stats/Ping          signe de vie d'un onglet ouvert (site.js, toutes les 30 s)
     *   GET  /fr/Stats/Tv/{clé}      écran plein page pour la TV (lien secret, pas besoin de se connecter)
     *   GET  /fr/Stats/Data/{clé}    données JSON de l'écran (aussi accessible à un admin connecté sans clé)
     */
    class ControllerStats extends Controller {
        public function __construct(array $url) {
            header("X-Robots-Tag: noindex, nofollow");
            $action = strtolower($url[1] ?? "");
            $key = (string) ($url[2] ?? "");

            if($action === "ping") return $this->ping();
            if($action === "tv" || $action === "data") {
                $valid = $key !== "" && hash_equals(StatsManager::tvKey(), $key);
                if(!$valid && $action === "data") { Session::start(); $valid = (bool) Session::admin(); }
                if(!$valid) { http_response_code(404); die("Lien expiré ou invalide. Ouvre Admin → Stats pour avoir le nouveau lien."); }
                return $action === "tv" ? $this->tv($key) : $this->data();
            }
            $this->notFound();
        }

        private function ping() {
            if(!$this->isPost()) { http_response_code(405); die(); }
            try { (new StatsManager())->ping((string) ($_POST["p"] ?? "/")); } catch(Throwable $e) {}
            http_response_code(204);
            die();
        }

        private function data() {
            header("Content-Type: application/json");
            header("Cache-Control: no-store");
            try {
                die(json_encode((new StatsManager())->dashboard(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            } catch(Throwable $e) {
                error_log("SpxrxDesign stats: ".$e->getMessage());
                http_response_code(500);
                die(json_encode(["error" => "Statistiques temporairement indisponibles."], JSON_UNESCAPED_UNICODE));
            }
        }

        private function tv(string $key) {
            header("Cache-Control: no-store");
            (new View("StatsTv", "site"))->generate([
                "dataUrl" => functions::url("Stats/Data/".$key),
                "embed" => isset($_GET["embed"]),
            ], false);
        }
    }
