<?php
    /**
     * Base des managers (même API que MVC-pro).
     * Corrigé : updateById construisait « SET a = :a AND b = :b » (ce qui met a à vrai/faux) ;
     * maintenant c'est bien « SET a = :a, b = :b ».
     */
    abstract class Model {
        private static $db;
        protected $_table = null;
        protected $_obj = null;
        protected $_order = "`id` DESC";

        private static function setDb() {
            self::$db = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            // Même fuseau horaire pour PHP et la base (heures des messages, rappels)
            self::$db->exec("SET time_zone = '".(new DateTime())->format("P")."'");
        }

        protected function getDb() : PDO {
            if(self::$db == null) self::setDb();
            return self::$db;
        }

        protected function getAll() : array {
            $var = [];
            $req = $this->getDb()->prepare("SELECT * FROM `".$this->_table."` ORDER BY ".$this->_order);
            $req->execute();
            while($data = $req->fetch()) $var[] = new $this->_obj($data);
            return $var;
        }

        protected function getById($id) {
            $req = $this->getDb()->prepare("SELECT * FROM `".$this->_table."` WHERE `id` = ?");
            $req->execute([$id]);
            $row = $req->fetch();
            return $row ? new $this->_obj($row) : null;
        }

        protected function deleteById($id) : bool {
            $sql = $this->getDb()->prepare("DELETE FROM `$this->_table` WHERE `id` = :id");
            $sql->execute([":id" => $id]);
            return (bool) $sql->rowCount();
        }

        /** Garde seulement les colonnes qui existent dans l'objet (set_xxx) */
        public function cleanUnwantedParams(array $parameters) : array {
            $probe = new $this->_obj([]);
            foreach($parameters as $name => $value) {
                if(!preg_match('/^[a-z_]+$/', $name) || !method_exists($probe, "set_$name")) unset($parameters[$name]);
            }
            return $parameters;
        }

        private function whereClause(array $parameters, array &$values, string $prefix = "w_") : string {
            $parts = [];
            foreach($parameters as $name => $value) {
                if($value === null) {
                    $parts[] = "`$name` IS NULL";
                } else {
                    $parts[] = "`$name` = :$prefix$name";
                    $values[$prefix.$name] = is_array($value) ? json_encode($value) : $value;
                }
            }
            return implode(" AND ", $parts);
        }

        protected function updateById($id, array $parameters) : bool {
            unset($parameters["id"]);
            $parameters = $this->cleanUnwantedParams($parameters);
            if(empty($parameters)) return false;
            $sets = []; $values = ["id" => $id];
            foreach($parameters as $name => $value) {
                $sets[] = "`$name` = :s_$name";
                $values["s_$name"] = is_array($value) ? json_encode($value) : $value;
            }
            $sql = $this->getDb()->prepare("UPDATE `$this->_table` SET ".implode(", ", $sets)." WHERE `id` = :id");
            $sql->execute($values);
            return true;
        }

        protected function insert(array $parameters, bool $returnLastInsertId = TRUE) : int {
            $parameters = $this->cleanUnwantedParams($parameters);
            unset($parameters["id"]);
            $columns = array_keys($parameters);
            $values = [];
            foreach($parameters as $name => $value) $values[":$name"] = is_array($value) ? json_encode($value) : $value;
            $query = "INSERT INTO `$this->_table` (`".implode("`,`", $columns)."`) VALUES (".implode(",", array_keys($values)).")";
            $sql = $this->getDb()->prepare($query);
            $sql->execute($values);
            return $returnLastInsertId ? (int) $this->getDb()->lastInsertId() : $sql->rowCount();
        }

        protected function deleteBy(array $by, $limit = null) : bool {
            $by = $this->cleanUnwantedParams($by);
            if(empty($by)) return false;
            $values = [];
            $sql = $this->getDb()->prepare("DELETE FROM `$this->_table` WHERE ".$this->whereClause($by, $values).($limit != null ? ' LIMIT '.(int)$limit : ''));
            $sql->execute($values);
            return (bool) $sql->rowCount();
        }

        protected function getBy(array $by, $limit = null, ?string $order = null) : array {
            $by = $this->cleanUnwantedParams($by);
            $values = [];
            $where = empty($by) ? "1" : $this->whereClause($by, $values);
            $sql = $this->getDb()->prepare("SELECT * FROM `$this->_table` WHERE $where ORDER BY ".($order ?? $this->_order).($limit != null ? ' LIMIT '.(int)$limit : ''));
            $sql->execute($values);
            $objects = [];
            while($cols = $sql->fetch()) $objects[] = new $this->_obj($cols);
            return $objects;
        }

        protected function countBy(array $by) : int {
            $by = $this->cleanUnwantedParams($by);
            $values = [];
            $where = empty($by) ? "1" : $this->whereClause($by, $values);
            $sql = $this->getDb()->prepare("SELECT COUNT(*) FROM `$this->_table` WHERE $where");
            $sql->execute($values);
            return (int) $sql->fetchColumn(0);
        }
    }
?>
