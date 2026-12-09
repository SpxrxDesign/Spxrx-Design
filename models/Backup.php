<?php
/**
 * Sauvegarde quotidienne envoyée dans un salon Discord privé (webhook DISCORD_BACKUP_WEBHOOK) :
 *  - la base de données (fichier .sql.gz, découpé en parties de 8 Mo si besoin)
 *  - les pièces jointes des messages ajoutées depuis la dernière sauvegarde (zips de 7 Mo maximum)
 * Lancée par cron.php (au plus 1×/23 h) ou à la main : Admin → Sauvegardes.
 * Restauration de la base : « cat sauvegarde.sql.gz.part* > sauvegarde.sql.gz », puis « gunzip < sauvegarde.sql.gz | mysql base ».
 */
class Backup extends Model {
    protected $_table = "settings";
    protected $_obj = "stdClass";
    private const CHUNK = 8000000;      // octets par fichier envoyé (limite des webhooks Discord)
    private const SKIP = ["remember_tokens", "login_attempts", "password_resets", "stat_views", "stat_visitors"];

    public static function configured() : bool {
        return defined("DISCORD_BACKUP_WEBHOOK") && preg_match('#^https://(?:canary\.|ptb\.)?discord(?:app)?\.com/api/webhooks/\d+/[\w-]+$#', (string) DISCORD_BACKUP_WEBHOOK) === 1;
    }

    private static function flag() : string { return PATH_STORAGE."/.backup-last"; }

    public static function lastRun() : ?int { return is_file(self::flag()) ? (int) filemtime(self::flag()) : null; }

    /** Appelé par cron.php : lance la sauvegarde si la dernière date de plus de 23 h */
    public static function runIfDue() : ?array {
        if(!self::configured()) return null;
        $last = self::lastRun();
        if($last !== null && time() - $last < 23 * 3600) return null;
        return self::run();
    }

    /** @return array [bool ok, string message] */
    public static function run() : array {
        if(!self::configured()) return [false, "Le webhook des sauvegardes n'est pas configuré (DISCORD_BACKUP_WEBHOOK dans defines.php)."];
        if(!function_exists("curl_init")) return [false, "L'extension cURL de PHP est nécessaire."];
        @set_time_limit(300);
        $since = self::lastRun() ?? (time() - 86400);
        $tmp = sys_get_temp_dir()."/spx-backup-".bin2hex(random_bytes(4));
        @mkdir($tmp, 0700, true);
        $stamp = date("Y-m-d_H-i");
        $sent = 0; $notes = [];
        try {
            // 1) Base de données
            $gz = $tmp."/base-".$stamp.".sql.gz";
            $tables = (new self())->dump($gz);
            $parts = self::split($gz);
            foreach($parts as $i => $file) {
                $label = count($parts) > 1 ? " (partie ".($i + 1)."/".count($parts).")" : "";
                if(!self::upload($file, "Base de données ".date("d/m/Y H:i").$label." — ".$tables." tables")) throw new RuntimeException("Envoi de la base refusé par Discord.");
                $sent++;
            }
            // 2) Pièces jointes récentes (messages)
            $files = self::recentAttachments($since);
            [$zips, $skipped] = self::zipFiles($files, $tmp, $stamp);
            foreach($zips as $i => $z) {
                if(!self::upload($z, "Pièces jointes ".date("d/m/Y")." — zip ".($i + 1)."/".count($zips))) { $notes[] = "un zip de pièces jointes n'est pas parti"; continue; }
                $sent++;
            }
            if($skipped) $notes[] = $skipped." fichier(s) trop gros ou en trop (à récupérer par FTP : storage/messages)";
            @touch(self::flag());
            return [true, "Sauvegarde envoyée : ".$sent." fichier(s) dans Discord.".($notes ? " Remarque : ".implode(" ; ", $notes)."." : "")];
        } catch(Throwable $e) {
            error_log("SpxrxDesign sauvegarde : ".$e->getMessage());
            return [false, "Sauvegarde impossible : ".$e->getMessage()];
        } finally {
            foreach(glob($tmp."/*") ?: [] as $f) @unlink($f);
            @rmdir($tmp);
        }
    }

    /** Écrit la base dans un .sql.gz (structure + données). Retourne le nombre de tables. */
    private function dump(string $gzPath) : int {
        $db = $this->getDb();
        $gz = gzopen($gzPath, "wb6");
        if(!$gz) throw new RuntimeException("Impossible d'écrire la sauvegarde.");
        gzwrite($gz, "-- SpxrxDesign — sauvegarde ".date("c")."\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
        $n = 0;
        foreach($db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN) as $t) {
            if(in_array($t, self::SKIP, true)) continue;
            $n++;
            $create = $db->query("SHOW CREATE TABLE `".str_replace("`", "``", $t)."`")->fetch(PDO::FETCH_NUM);
            gzwrite($gz, "DROP TABLE IF EXISTS `$t`;\n".$create[1].";\n\n");
            $rows = $db->query("SELECT * FROM `".str_replace("`", "``", $t)."`");
            $batch = [];
            while($row = $rows->fetch(PDO::FETCH_NUM)) {
                $batch[] = "(".implode(",", array_map(fn($v) => $v === null ? "NULL" : $db->quote((string) $v), $row)).")";
                if(count($batch) >= 100) { gzwrite($gz, "INSERT INTO `$t` VALUES ".implode(",", $batch).";\n"); $batch = []; }
            }
            if($batch) gzwrite($gz, "INSERT INTO `$t` VALUES ".implode(",", $batch).";\n");
            gzwrite($gz, "\n");
        }
        gzwrite($gz, "SET FOREIGN_KEY_CHECKS=1;\n");
        gzclose($gz);
        return $n;
    }

    /** Découpe un gros fichier en parties de 8 Mo (.part1, .part2…) */
    private static function split(string $file) : array {
        if(filesize($file) <= self::CHUNK) return [$file];
        $out = []; $in = fopen($file, "rb"); $i = 0;
        while(!feof($in)) {
            $data = fread($in, self::CHUNK);
            if($data === "" || $data === false) break;
            $part = $file.".part".(++$i);
            file_put_contents($part, $data);
            $out[] = $part;
        }
        fclose($in);
        @unlink($file);
        return $out;
    }

    private static function recentAttachments(int $since) : array {
        $dir = PATH_STORAGE."/messages";
        $out = [];
        if(!is_dir($dir)) return $out;
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
        foreach($it as $f) if($f->isFile() && $f->getBasename() !== ".gitkeep" && $f->getMTime() >= $since) $out[] = $f->getPathname();
        return $out;
    }

    /** Regroupe les fichiers dans des zips de 7 Mo maximum (6 zips au plus par passage). @return array [zips, nombre de fichiers laissés] */
    private static function zipFiles(array $files, string $tmp, string $stamp) : array {
        if(!$files) return [[], 0];
        if(!class_exists("ZipArchive")) return [[], count($files)];
        $zips = []; $skipped = 0; $zip = null; $size = 0;
        foreach($files as $f) {
            $fs = (int) filesize($f);
            if($fs > 7000000) { $skipped++; continue; }
            if(!$zip || $size + $fs > 7000000) {
                if($zip) { $zip->close(); $zip = null; }
                if(count($zips) >= 6) { $skipped++; continue; }
                $path = $tmp."/pieces-jointes-".$stamp."-".(count($zips) + 1).".zip";
                $zip = new ZipArchive();
                if($zip->open($path, ZipArchive::CREATE) !== true) { $zip = null; $skipped++; continue; }
                $zips[] = $path; $size = 0;
            }
            $zip->addFile($f, ltrim(str_replace(PATH_STORAGE, "", $f), "/\\"));
            $size += $fs;
        }
        if($zip) $zip->close();
        return [$zips, $skipped];
    }

    private static function upload(string $file, string $text) : bool {
        $ch = curl_init(DISCORD_BACKUP_WEBHOOK."?wait=true");
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 120, CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_HTTPHEADER => ["User-Agent: SpxrxDesign-Site/1.0"],
            CURLOPT_POSTFIELDS => ["payload_json" => json_encode(["username" => SITE_NAME." · Sauvegardes", "content" => mb_substr($text, 0, 1800), "allowed_mentions" => ["parse" => []]]),
                "files[0]" => new CURLFile($file, "application/octet-stream", basename($file))]]);
        curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if($code === 429) { sleep(3); return self::upload($file, $text); }
        if($code < 200 || $code >= 300) { error_log("SpxrxDesign sauvegarde webhook: HTTP $code"); return false; }
        return true;
    }
}
