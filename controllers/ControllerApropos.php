<?php
    class ControllerApropos extends Controller {
        public function __construct(array $url) {
            if(count($url) > 1) return $this->notFound();
            $this->render("Apropos", [
                "metaDescription" => functions::t("Qui se cache derrière SpxrxDesign : graphiste passionné d'e-sport et de sport, qui crée l'identité visuelle des équipes et des créateurs."),
            ], functions::t("À propos de SpxrxDesign"), "Apropos");
        }
    }
