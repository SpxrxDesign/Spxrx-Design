<?php
    class ControllerProjets extends Controller {
        public function __construct(array $url) {
            $pm = new ProjectManager();
            // /fr/Projets
            if(count($url) === 1) {
                return $this->render("Projets", ["projects" => $pm->getOnline(),
                    "metaDescription" => functions::t("Portfolio de SpxrxDesign : logos d'équipes, bannières et affiches de match pour l'e-sport, le football, le sport auto et le gaming.")
                ], functions::t("Projets · Portfolio graphiste e-sport"), "Projets");
            }
            // /fr/Projets/{slug}
            if(count($url) === 2 && preg_match('/^[a-z0-9-]+$/', $url[1])) {
                $project = $pm->getBySlug($url[1]);
                if($project) {
                    return $this->render("Projet", [
                        "project" => $project,
                        "next" => $pm->getNext($project),
                        "metaDescription" => $project->description() ?: functions::setting($this->settings(), "hero_text"),
                        "ogImage" => $project->cover(), "ogType" => "article",
                        "jsonLd" => [
                            ["@type" => "CreativeWork", "@id" => $project->url()."#work", "name" => $project->title(), "url" => $project->url(),
                             "description" => strip_tags((string) ($project->description() ?: $project->categoryLabel())), "image" => $project->cover(),
                             "genre" => $project->categoryLabel(), "creator" => ["@id" => SITE_URL."/#org"], "inLanguage" => functions::lang()],
                            ["@type" => "BreadcrumbList", "itemListElement" => [
                                ["@type" => "ListItem", "position" => 1, "name" => functions::t("Accueil"), "item" => SITE_URL."/".functions::lang()."/"],
                                ["@type" => "ListItem", "position" => 2, "name" => functions::t("Projets"), "item" => functions::url("Projets")],
                                ["@type" => "ListItem", "position" => 3, "name" => $project->title(), "item" => $project->url()]]],
                        ]
                    ], $project->title()." · ".$project->categoryLabel(), "Projets");
                }
            }
            $this->notFound();
        }
    }
