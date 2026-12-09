<?php
/** Mises à jour du site — /fr/Misesajour (journal des nouveautés) */
class ControllerMisesajour extends Controller {
    public function __construct(array $url) {
        if(count($url) > 1) return $this->notFound();
        $en = functions::lang() === "en";
        try { $list = (new SiteUpdateManager())->published(50); } catch(Throwable $e) { $list = []; }
        $this->render("Misesajour", [
            "list" => $list,
            "metaDescription" => $en ? "What's new on SpxrxDesign: latest changes and improvements." : "Les nouveautés de SpxrxDesign : derniers changements et améliorations.",
        ], $en ? "Updates" : "Mises à jour", "");
    }
}
