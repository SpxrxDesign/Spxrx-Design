<?php
/**
 * Tâches lancées APRÈS l'envoi de la page au navigateur (appels Discord, etc.),
 * pour que le client n'attende pas. Exécutées par le Router en fin de requête.
 */
class Defer {
    private static $jobs = [];

    public static function add(callable $job) : void { self::$jobs[] = $job; }

    public static function run() : void {
        while($job = array_shift(self::$jobs)) {
            try { $job(); } catch(\Throwable $e) { error_log("SpxrxDesign defer: ".$e->getMessage()); }
        }
    }
}
