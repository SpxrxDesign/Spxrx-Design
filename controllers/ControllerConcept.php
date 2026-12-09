<?php
    /**
     * Concept team — /fr/Concept
     * Identité visuelle complète d'une équipe e-sport fictive créée par SpxrxDesign (vitrine).
     * Images : assets/img/concept/  ·  styles : assets/css/concept.css
     */
    class ControllerConcept extends Controller {
        public function __construct(array $url) {
            if(count($url) > 1) return $this->notFound();
            $en = functions::lang() === "en";
            $this->render("Concept", [
                "metaDescription" => $en
                    ? "Concept team: a full esports visual identity by SpxrxDesign. Logo, colours, typography, roster announcements and stream screens."
                    : "Concept team : une identité visuelle e-sport complète par SpxrxDesign. Logo, couleurs, typographies, annonces de roster et écrans de stream.",
                "ogImage" => functions::asset("assets/img/concept/header.webp"),
            ], $en ? "Concept team · Esports identity" : "Concept team · Identité e-sport", "Projets");
        }
    }
