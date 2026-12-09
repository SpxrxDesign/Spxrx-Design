<?php
    class ControllerHome extends Controller {
        public function __construct(array $url) {
            if(count($url) > 1) return $this->notFound();
            $pm = new ProjectManager();
            $featured = $pm->getFeatured(6);
            $all = $pm->getOnline();
            // Avis : jamais bloquant (table pas encore créée, base lente…)
            try { $rm = new ReviewManager(); $summary = $rm->summary(); $reviews = $summary["count"] ? $rm->visible(3) : []; }
            catch(Throwable $e) { $summary = ["count" => 0, "avg" => 0, "dist" => []]; $reviews = []; }
            $this->render("Home", [
                "featured" => $featured, "summary" => $summary, "reviews" => $reviews,
                "projectsCount" => count($all), "works" => array_sum(array_map(fn($p) => count($p->images()), $all)),
                "ogImage" => $featured && $featured[0]->cover() ? $featured[0]->cover() : null
            ], null, "Home");
        }
    }
