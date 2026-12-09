<?php
/** Small private JSON collections, serialized writers and atomic replacement. */
class PrivateStore {
    private string $file;
    public function __construct(string $name) {
        if(!preg_match('/^[a-z-]+$/D', $name)) throw new InvalidArgumentException('Collection invalide');
        $dir = PATH_STORAGE.'/site-v1';
        if(!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) throw new RuntimeException('Stockage indisponible');
        $this->file = $dir.'/'.$name.'.json';
    }
    public function read() : array {
        if(!is_file($this->file)) return [];
        $raw = file_get_contents($this->file);
        if($raw === false) throw new RuntimeException('Lecture impossible');
        $data = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        if(!is_array($data)) throw new RuntimeException('Collection invalide');
        return $data;
    }
    public function change(callable $fn) : array {
        $lock = fopen($this->file.'.lock', 'c');
        if(!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Verrou indisponible');
        $tmp = null;
        try {
            $data = $fn($this->read());
            $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
            $tmp = tempnam(dirname($this->file), '.save-');
            if(!$tmp || file_put_contents($tmp, $json) !== strlen($json)) throw new RuntimeException('Enregistrement impossible');
            chmod($tmp, 0600);
            if(!rename($tmp, $this->file)) throw new RuntimeException('Enregistrement impossible');
            return $data;
        } finally {
            if($tmp && is_file($tmp)) unlink($tmp);
            flock($lock, LOCK_UN); fclose($lock);
        }
    }
}
