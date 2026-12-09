<?php
class ProjectImageManager extends Model {
    protected $_table = "project_images";
    protected $_obj = "ProjectImage";
    protected $_order = "`position` ASC, `id` ASC";

    private const MIME = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp", "image/gif" => "gif"];

    public function getForProject(int $projectId) : array { return $this->getBy(["project_id" => $projectId]); }

    public function getForProjects(array $ids) : array {
        $ids = array_values(array_unique(array_filter($ids)));
        if(!$ids) return [];
        $in = implode(",", array_fill(0, count($ids), "?"));
        $sql = $this->getDb()->prepare("SELECT * FROM `project_images` WHERE `project_id` IN ($in) ORDER BY `position` ASC, `id` ASC");
        $sql->execute($ids);
        $out = [];
        while($row = $sql->fetch()) $out[(int) $row["project_id"]][] = new ProjectImage($row);
        return $out;
    }

    public function getImage(int $id) : ?ProjectImage { return $this->getById($id); }

    /**
     * Enregistre les fichiers envoyés ($_FILES["images"]) pour un projet.
     * Renvoie [nombre ajouté, liste d'erreurs].
     */
    public function storeUploads(int $projectId, array $files, string $slug) : array {
        $added = 0; $errors = [];
        if(empty($files["name"]) || !is_array($files["name"])) return [0, []];
        $sql = $this->getDb()->prepare("SELECT COALESCE(MAX(`position`), -1) + 1 FROM `project_images` WHERE `project_id` = ?");
        $sql->execute([$projectId]);
        $pos = (int) $sql->fetchColumn();

        foreach($files["name"] as $i => $original) {
            [$path, $error] = $this->saveFile((string) $original, (int) ($files["error"][$i] ?? UPLOAD_ERR_NO_FILE), (int) ($files["size"][$i] ?? 0), (string) ($files["tmp_name"][$i] ?? ""), $slug, "photo");
            if($error) { $errors[] = $error; continue; }
            if(!$path) continue;
            $this->insert(["project_id" => $projectId, "path" => $path, "position" => $pos++]);
            $added++;
        }
        return [$added, $errors];
    }

    /** Visuel de couverture ($_FILES["cover"]) → uploads/projects/<slug>/cover_<slug>.ext : [chemin ou null, erreur ou null] */
    public function storeCover(array $file, string $slug) : array {
        if(empty($file["name"]) || is_array($file["name"])) return [null, null];
        return $this->saveFile((string) $file["name"], (int) ($file["error"] ?? UPLOAD_ERR_NO_FILE), (int) ($file["size"] ?? 0), (string) ($file["tmp_name"] ?? ""), $slug, "cover");
    }

    /** Version « avant » d'une refonte : avant_<slug>.ext */
    public function storeBefore(array $file, string $slug) : array {
        if(empty($file["name"]) || is_array($file["name"])) return [null, null];
        return $this->saveFile((string) $file["name"], (int) ($file["error"] ?? UPLOAD_ERR_NO_FILE), (int) ($file["size"] ?? 0), (string) ($file["tmp_name"] ?? ""), $slug, "before");
    }

    /** Tous les chemins d'images enregistrés (rangement des fichiers) */
    public function allPaths() : array { return $this->getDb()->query("SELECT `path` FROM `project_images`")->fetchAll(PDO::FETCH_COLUMN); }

    public function setPath(int $id, string $path) : bool { return $this->updateById($id, ["path" => $path]); }

    /**
     * Vérifie et enregistre une image envoyée dans le dossier du projet : [chemin ou null, erreur ou null]
     * $kind = « cover » (cover_<slug>.ext) ou « photo » (<slug>_photo-N.ext)
     */
    private function saveFile(string $original, int $err, int $size, string $tmp, string $slug, string $kind) : array {
        if($err === UPLOAD_ERR_NO_FILE) return [null, null];
        $label = functions::e($original);
        if($err !== UPLOAD_ERR_OK) return [null, "$label : envoi échoué (fichier trop lourd ?)"];
        if($size > UPLOAD_MAX_BYTES) return [null, "$label : plus de ".round(UPLOAD_MAX_BYTES / 1048576)." Mo"];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if(!isset(self::MIME[$mime]) || @getimagesize($tmp) === false) return [null, "$label : format non accepté (JPG, PNG, WEBP ou GIF)"];
        $ext = self::MIME[$mime];
        $name = $kind === "cover" ? ProjectFiles::coverName($slug, $ext) : ($kind === "before" ? ProjectFiles::beforeName($slug, $ext) : ProjectFiles::nextPhotoName($slug, $ext));
        if(!move_uploaded_file($tmp, ProjectFiles::dir($slug)."/".$name)) return [null, "$label : impossible d'enregistrer le fichier"];
        ResponsiveImage::generate(ProjectFiles::dir($slug)."/".$name);
        return [ProjectFiles::rel($slug, $name), null];
    }

    /** Supprime un fichier de uploads/projects/ (jamais en dehors) */
    public static function deleteFile(?string $path) : void {
        if(!$path) return;
        $file = __DIR__."/../".ltrim($path, "/");
        if(strpos(realpath(dirname($file)) ?: "", realpath(PATH_UPLOADS) ?: "\0") === 0 && is_file($file)) @unlink($file);
    }

    public function deleteImage(ProjectImage $img) : bool {
        self::deleteFile((string) $img->get_path());
        return $this->deleteById($img->get_id());
    }

    /** Supprime les fichiers d'un projet (les lignes partent avec ON DELETE CASCADE) */
    public function deleteFilesForProject(int $projectId) : void {
        foreach($this->getForProject($projectId) as $img) $this->deleteImage($img);
    }

}
