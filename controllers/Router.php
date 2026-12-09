<?php
    require_once(__DIR__."/../models/SecurityHeaders.php");
    include_once(__DIR__."/../defines.php");
    SecurityHeaders::apply();
    require_once(__DIR__."/Controller.php");
    require_once(__DIR__."/../views/View.php");
    class Router {
        private $controller;

        public function routeReq() {
            include(__DIR__."/../languages/languages.php");
            require_once(__DIR__."/../models/Autoloader.php");
            // Rappels courriel de la messagerie : vérifiés après l'envoi de la page (au plus 1×/min)
            register_shutdown_function(function() {
                if(function_exists("fastcgi_finish_request")) @fastcgi_finish_request();
                ignore_user_abort(true);
                Defer::run();
                Notifier::maybeRun();
            });
            try {
                Schema::ensure();
                $route = trim((string)($_GET["route"] ?? ""), "/");
                $url = $route === "" ? [] : explode("/", filter_var($route, FILTER_SANITIZE_URL));

                if(isset($url[0]) && isset($availableLanguages[$url[0]])) {
                    define("LANGUAGE", $url[0]);
                    if(($_COOKIE["lang"] ?? "") !== LANGUAGE) {
                        setcookie("lang", LANGUAGE, ["expires" => time() + 31536000, "path" => "/", "secure" => parse_url(SITE_URL, PHP_URL_SCHEME)==="https", "httponly" => true, "samesite" => "Lax"]);
                    }
                    $url = array_values(array_slice($url, 1));
                    if(empty($url) || $url[0] === "") $url = ["Home"];
                    define("URI_PATH", implode("/", $url));
                } else {
                    // Pas de langue dans l'URL : choix déjà fait (cookie) > langue du navigateur > français
                    $lang = $_COOKIE["lang"] ?? "";
                    if(!isset($availableLanguages[$lang])) {
                        $lang = DEFAULT_LANGUAGE;
                        foreach(explode(",", (string) ($_SERVER["HTTP_ACCEPT_LANGUAGE"] ?? "")) as $part) {
                            $code = strtolower(substr(trim($part), 0, 2));
                            if(isset($availableLanguages[$code])) { $lang = $code; break; }
                        }
                    }
                    header("Location: ".SITE_URL."/$lang/".implode("/", $url));
                    die();
                }

                $controller = ucfirst(strtolower($url[0]));
                if(!preg_match('/^[A-Za-z]+$/', $controller)) throw new Exception("404");
                $controllerClass = "Controller".$controller;
                $controllerFile = PATH_CONTROLLERS."/".$controllerClass.".php";
                // Comptes et IP bannis (Admin → Vérifications) : jamais pour l'admin, l'API du bot ni l'écran Stats
                if(!in_array($controller, ["Admin", "Api", "Stats"], true)) Ban::guard();
                if(file_exists($controllerFile)) {
                    require_once($controllerFile);
                    $this->controller = new $controllerClass($url);
                } elseif(count($url) === 1 && preg_match('/^[A-Za-z0-9-]{3,24}$/', (string) $url[0])) {
                    // Les routes du site ont priorité sur les pseudos de profils.
                    require_once(PATH_CONTROLLERS."/ControllerProfil.php");
                    $this->controller = new ControllerProfil(["ProfilPublic", (string) $url[0]]);
                } else {
                    throw new Exception("404");
                }
            } catch(PDOException $e) {
                // Base inaccessible (mauvais identifiants dans defines.php, base pas importée…)
                error_log("SpxrxDesign DB: ".$e->getMessage());
                http_response_code(503);
                die('<!DOCTYPE html><meta charset="utf-8"><title>Site indisponible</title><p style="font-family:sans-serif;padding:40px">Le site est momentanément indisponible. Réessaie dans quelques minutes.</p>');
            } catch(Exception $e) {
                if($e->getMessage() !== "404") return $this->serverError($e);
                if(!defined("LANGUAGE")) define("LANGUAGE", DEFAULT_LANGUAGE);
                http_response_code(404);
                $view = new View("Error", "site");
                $view->generate([
                    "errorMsg" => "Page introuvable",
                    "settings" => (new SettingManager())->getAllSafe(),
                    "active" => ""
                ], true, functions::t("Page introuvable"));
            } catch(Throwable $e) {
                return $this->serverError($e);
            }
        }

        private function serverError(Throwable $e) {
            error_log("SpxrxDesign fatal route error: ".$e->getMessage());
            http_response_code(500);
            header("Content-Type: text/html; charset=utf-8");
            die('<!DOCTYPE html><html lang="fr" data-theme="dark"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Erreur temporaire · SpxrxDesign</title><link rel="stylesheet" href="/assets/css/site.css"><link rel="stylesheet" href="/assets/css/v1.css"></head><body class="server-error-page"><main class="server-error"><p class="kicker">SpxrxDesign</p><h1>Une erreur est survenue</h1><p>La page n’a pas pu être chargée. Réessaie dans quelques instants.</p><a class="btn btn-pink" href="/fr/">Retour à l’accueil</a></main></body></html>');
        }
    }
