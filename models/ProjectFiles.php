<?php
/**
 * Rangement des fichiers des projets : un dossier par projet, des noms lisibles.
 *
 *   uploads/projects/<nom-du-projet>/cover_<nom-du-projet>.png
 *   uploads/projects/<nom-du-projet>/<nom-du-projet>_photo-1.png
 *   uploads/projects/<nom-du-projet>/<nom-du-projet>_photo-2.webp …
 *
 * <nom-du-projet> = le slug du projet (minuscules, tirets). Si le titre change, le dossier et les fichiers sont renommés.
 * Les chemins sont enregistrés en base (projects.cover_path, project_images.path) comme avant.
 */
class ProjectFiles {
    /** Dossier (sur le disque) d'un projet, créé si besoin */
    public static function dir(string $slug) : string {
        $dir = PATH_UPLOADS."/".self::safe($slug);
        if(!is_dir($dir)) @mkdir($dir, 0755, true);
        return $dir;
    }

    public static function safe(string $slug) : string {
        $s = preg_replace('/[^a-z0-9-]/', '', strtolower($slug));
        return $s !== "" ? $s : "projet";
    }

    /** Chemin enregistré en base (« uploads/projects/slug/fichier ») */
    public static function rel(string $slug, string $file) : string {
        return UPLOADS_URL."/".self::safe($slug)."/".$file;
    }

    public static function coverName(string $slug, string $ext) : string { return "cover_".self::safe($slug).".".$ext; }
    public static function beforeName(string $slug, string $ext) : string { return "avant_".self::safe($slug).".".$ext; }

    /** Prochain numéro libre : nomduprojet_photo-N */
    public static function nextPhotoName(string $slug, string $ext) : string {
        $slug = self::safe($slug);
        $max = 0;
        foreach(glob(self::dir($slug)."/".$slug."_photo-*") ?: [] as $f) {
            if(preg_match('/_photo-(\d+)\.[a-z0-9]+$/', $f, $m)) $max = max($max, (int) $m[1]);
        }
        return $slug."_photo-".($max + 1).".".$ext;
    }

    /** Déplace un fichier (relatif à la racine du site) vers le dossier du projet sous un nouveau nom. Renvoie le nouveau chemin ou null. */
    private static function moveTo(string $oldRel, string $slug, string $newName) : ?string {
        $root = __DIR__."/..";
        $src = $root."/".ltrim($oldRel, "/");
        if(!is_file($src)) return null;
        $dest = self::dir($slug)."/".$newName;
        if(realpath($src) === realpath($dest)) return self::rel($slug, $newName);
        if(is_file($dest)) @unlink($dest);
        if(!@rename($src, $dest)) {
            if(!@copy($src, $dest)) return null;
            @unlink($src);
        }
        return self::rel($slug, $newName);
    }

    /**
     * Range tous les fichiers d'un projet selon son slug actuel (couverture + photos dans l'ordre).
     * Sert à la mise à jour (anciens noms au hasard) et quand le titre du projet change.
     */
    public static function organize(Project $p) : array {
        $slug = self::safe((string) $p->get_slug());
        $pm = new ProjectManager();
        $done = 0; $errors = [];
        // Couverture
        $cover = (string) $p->get_cover_path();
        if($cover !== "") {
            $want = self::rel($slug, self::coverName($slug, self::ext($cover)));
            if($cover !== $want) {
                $new = self::moveTo($cover, $slug, self::coverName($slug, self::ext($cover)));
                if($new) { $pm->update((int) $p->get_id(), ["cover_path" => $new]); $done++; }
                else $errors[] = "couverture introuvable : $cover";
            }
        }
        // Version « avant » (refonte)
        $before = (string) $p->get_before_path();
        if($before !== "") {
            $want = self::rel($slug, self::beforeName($slug, self::ext($before)));
            if($before !== $want) {
                $new = self::moveTo($before, $slug, self::beforeName($slug, self::ext($before)));
                if($new) { $pm->update((int) $p->get_id(), ["before_path" => $new]); $done++; }
            }
        }
        // Photos : renommées dans l'ordre d'affichage. Passage en 2 temps (noms temporaires) pour ne jamais écraser un fichier.
        $im = new ProjectImageManager();
        $imgs = $im->getForProject((int) $p->get_id());
        $temp = [];
        foreach($imgs as $k => $img) {
            $path = (string) $img->get_path();
            $want = self::rel($slug, $slug."_photo-".($k + 1).".".self::ext($path));
            if($path === $want) continue;
            $tmpName = "tmp-".bin2hex(random_bytes(6)).".".self::ext($path);
            $moved = self::moveTo($path, $slug, $tmpName);
            if($moved) $temp[] = [$img, $moved, $slug."_photo-".($k + 1).".".self::ext($path)];
            else $errors[] = "photo introuvable : $path";
        }
        foreach($temp as [$img, $tmpRel, $final]) {
            $new = self::moveTo($tmpRel, $slug, $final);
            if($new) { $im->setPath((int) $img->get_id(), $new); $done++; }
        }
        self::cleanupEmptyDirs();
        return [$done, $errors];
    }

    /**
     * Couverture déposée à la main (FTP / gestionnaire de fichiers) : uploads/projects/<slug>/cover_<slug>.png|jpg|webp
     * → devient la couverture du projet (la plus récente gagne), l'ancienne est supprimée.
     */
    public static function adoptCovers() : int {
        $pm = new ProjectManager();
        $n = 0;
        foreach($pm->getAllProjects() as $p) {
            $slug = self::safe((string) $p->get_slug());
            $files = glob(PATH_UPLOADS."/".$slug."/cover_".$slug.".{png,jpg,jpeg,webp,gif}", GLOB_BRACE) ?: [];
            if(!$files) continue;
            usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));
            $newest = self::rel($slug, basename($files[0]));
            if($newest === (string) $p->get_cover_path()) continue;
            $pm->update((int) $p->get_id(), ["cover_path" => $newest]);
            foreach(array_slice($files, 1) as $old) @unlink($old);
            $n++;
        }
        return $n;
    }

    /** Supprime le dossier d'un projet (s'il est vide après suppression des fichiers) */
    public static function removeDir(string $slug) : void {
        $dir = PATH_UPLOADS."/".self::safe($slug);
        if(is_dir($dir) && count(scandir($dir)) <= 2) @rmdir($dir);
    }

    /** Dossiers vides laissés par un renommage de projet */
    public static function cleanupEmptyDirs() : void {
        foreach(glob(PATH_UPLOADS."/*", GLOB_ONLYDIR) ?: [] as $dir) {
            if(in_array(basename($dir), ["flat", "_non-utilises"], true)) continue;
            if(count(scandir($dir)) <= 2) @rmdir($dir);
        }
    }

    /** Range TOUS les projets (une fois, à la mise à jour du site), puis met de côté les images que plus aucun projet n'utilise */
    public static function organizeAll() : array {
        $done = 0; $errors = [];
        foreach((new ProjectManager())->getAllProjects() as $p) {
            [$d, $e] = self::organize($p);
            $done += $d; $errors = array_merge($errors, $e);
        }
        self::setAsideUnused();
        return [$done, $errors];
    }

    /**
     * Images restées à la racine de uploads/projects/ sans projet (projets supprimés, anciens envois) :
     * déplacées dans uploads/projects/_non-utilises/ (jamais supprimées : à trier à la main).
     */
    public static function setAsideUnused() : int {
        $used = [];
        foreach((new ProjectManager())->getAllProjects() as $p) {
            if($p->get_cover_path()) $used[basename((string) $p->get_cover_path())] = true;
            if($p->get_before_path()) $used[basename((string) $p->get_before_path())] = true;
        }
        foreach((new ProjectImageManager())->allPaths() as $path) $used[basename((string) $path)] = true;
        $moved = 0;
        foreach(glob(PATH_UPLOADS."/*.{jpg,jpeg,png,webp,gif}", GLOB_BRACE) ?: [] as $file) {
            if(isset($used[basename($file)])) continue;
            $dir = PATH_UPLOADS."/_non-utilises";
            if(!is_dir($dir)) @mkdir($dir, 0755, true);
            if(@rename($file, $dir."/".basename($file))) $moved++;
        }
        return $moved;
    }

    private static function ext(string $path) : string {
        $e = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return in_array($e, ["jpg", "jpeg", "png", "webp", "gif"], true) ? ($e === "jpeg" ? "jpg" : $e) : "png";
    }
}
