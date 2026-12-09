<?php
    class View {
        private $default_title = "SpxrxDesign — Graphiste e-sport : logos, bannières & affiches";
        private $_file;
        private $_folder;
        private $translation = [];
        private $language = [];

        public function __construct($action, $folder = "site") {
            $this->_folder = $folder;
            $this->_file = PATH_VIEWS.'/'.$folder.'/view'.$action.'.php';
            $lang = defined("LANGUAGE") ? LANGUAGE : DEFAULT_LANGUAGE;
            include(__DIR__."/../languages/".$lang.".php");
            $this->translation = $translate ?? [];
            $this->language = $shownLanguage ?? [];
        }

        public function prepare($data = [], $template = false, $title = null) {
            $base = ["translate" => $this->translation, "shownLanguage" => $this->language];
            $content = $this->generateFile($this->_file, array_merge($data, $base));
            if($template == false) return $content;
            if(!defined("LANGUAGE_PATH")) define("LANGUAGE_PATH", "/".(defined("LANGUAGE") ? LANGUAGE : DEFAULT_LANGUAGE)."/");
            return $this->generateFile(PATH_VIEWS."/".$this->_folder.'/template.php', array_merge($data, $base, [
                "title" => ($title == null ? functions::t($this->default_title) : $title." — SpxrxDesign"),
                "content" => $content
            ]));
        }

        public function generate($data = [], $template = true, $title = null) {
            echo $this->prepare($data, $template, $title);
            die();
        }

        private function generateFile($file, $data) {
            if(file_exists($file)) {
                extract($data);
                ob_start();
                require $file;
                return ob_get_clean();
            }
            http_response_code(404);
            throw new Exception("Impossible d'afficher la page demandée");
        }
    }
