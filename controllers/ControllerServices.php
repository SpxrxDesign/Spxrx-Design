<?php
    class ControllerServices extends Controller {
        public function __construct(array $url) {
            if(count($url) > 1) return $this->notFound();
            $this->render("Services", [
                "metaDescription" => functions::t("Création de logo, bannières Twitch/YouTube/X/Discord et affiches de match pour équipes e-sport, clubs et créateurs. Tarifs, délais et FAQ."),
            ], functions::t("Logo, bannière & affiche e-sport · Services"), "Services");
        }
    }
