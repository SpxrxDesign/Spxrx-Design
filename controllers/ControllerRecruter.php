<?php
    class ControllerRecruter extends Controller {
        public function __construct(array $url) {
            if(count($url) > 1) return $this->notFound();
            // Exemples réels du portfolio (jamais bloquant)
            try { $works = array_slice(array_values(array_filter((new ProjectManager())->getFeatured(8), fn($p) => $p->cover())), 0, 4); }
            catch(Throwable $e) { $works = []; }
            $this->render("Recruter", [
                "works" => $works,
                "metaDescription" => functions::t("Recrute SpxrxDesign comme graphiste attitré au mois : logos, bannières et affiches pour ton équipe ou ta chaîne. Tarif mensuel variable selon la demande."),
            ], functions::t("Graphiste au mois · Me recruter"), "Services");
        }
    }
