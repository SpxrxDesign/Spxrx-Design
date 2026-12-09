<?php
class ProjectManager extends Model {
    protected $_table = "projects";
    protected $_obj = "Project";
    protected $_order = "`position` ASC, `id` DESC";

    public const CATEGORIES = ["E-sport", "Football", "Logos", "Bannières", "Affiches", "Sport auto", "Gaming"];

    public function getProject(int $id) : ?Project { return $this->getById($id); }

    public function getAllProjects() : array { return $this->getAll(); }

    public function getOnline() : array { return $this->attachImages($this->getBy(["is_online" => 1])); }

    public function getFeatured(int $limit = 6) : array {
        return $this->attachImages($this->getBy(["is_online" => 1, "is_featured" => 1], $limit));
    }

    public function getBySlug(string $slug, bool $onlineOnly = true) : ?Project {
        $by = ["slug" => $slug];
        if($onlineOnly) $by["is_online"] = 1;
        $r = $this->getBy($by, 1);
        return $r[0] ?? null;
    }

    /** Projet suivant dans l'ordre (boucle au début) */
    public function getNext(Project $p) : ?Project {
        $all = $this->getBy(["is_online" => 1]);
        if(count($all) < 2) return null;
        foreach($all as $i => $proj) {
            if($proj->get_id() == $p->get_id()) return $all[($i + 1) % count($all)];
        }
        return $all[0];
    }

    public function countOnline() : int { return $this->countBy(["is_online" => 1]); }

    public function uniqueSlug(string $title, ?int $exceptId = null) : string {
        $base = functions::slugify($title);
        $slug = $base; $i = 2;
        while(($found = $this->getBy(["slug" => $slug], 1)) && (!$exceptId || $found[0]->get_id() != $exceptId)) {
            $slug = $base."-".$i++;
        }
        return $slug;
    }

    public function create(array $data) : int {
        $sql = $this->getDb()->query("SELECT COALESCE(MAX(`position`), 0) + 1 FROM `projects`");
        $data["position"] = (int) $sql->fetchColumn();
        return $this->insert($data);
    }

    public function update(int $id, array $data) : bool { return $this->updateById($id, $data); }

    public function delete(int $id) : bool { return $this->deleteById($id); }

    /** Enregistre l'ordre glissé-déposé dans l'admin */
    public function reorder(array $ids) : void {
        $db = $this->getDb();
        $db->beginTransaction();
        $sql = $db->prepare("UPDATE `projects` SET `position` = ? WHERE `id` = ?");
        foreach(array_values($ids) as $pos => $id) $sql->execute([$pos + 1, (int) $id]);
        $db->commit();
    }

    /** Charge les images de plusieurs projets en une seule requête */
    private function attachImages(array $projects) : array {
        if(empty($projects)) return $projects;
        $byProject = (new ProjectImageManager())->getForProjects(array_map(fn($p) => (int) $p->get_id(), $projects));
        foreach($projects as $p) $p->setImages($byProject[(int) $p->get_id()] ?? []);
        return $projects;
    }
}
