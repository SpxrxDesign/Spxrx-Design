<?php
class AdminManager extends Model {
    protected $_table = "admins";
    protected $_obj = "Admin";

    public function countAdmins() : int { return $this->countBy([]); }

    public function getAllAdmins() : array { return $this->getAll(); }

    public function getAdmin(int $id) : ?Admin { return $this->getById($id); }

    public function delete(int $id) : bool { return $this->deleteById($id); }

    public function getByUsername(string $username) : ?Admin {
        $r = $this->getBy(["username" => $username], 1);
        return $r[0] ?? null;
    }

    /** Rôle : « super » (tout) ou « graphiste » (le travail de tous les jours). Le tout premier compte est Super Admin. */
    public function create(string $username, string $password, string $role = "super") : int {
        $role = $role === "graphiste" ? "graphiste" : "super";
        return $this->insert([
            "username" => $username,
            "password_hash" => password_hash($password, PASSWORD_DEFAULT),
            "role" => $role, "last_mode" => $role === "graphiste" ? "graphiste" : "super",
        ]);
    }

    public function countSupers() : int { return $this->countBy(["role" => "super"]); }

    public function setRole(int $id, string $role) : bool {
        $role = $role === "graphiste" ? "graphiste" : "super";
        return $this->updateById($id, ["role" => $role, "last_mode" => $role === "graphiste" ? "graphiste" : "super"]);
    }

    /** Dernier mode utilisé par un Super Admin (il y revient à la prochaine connexion) */
    public function setLastMode(int $id, string $mode) : bool {
        return $this->updateById($id, ["last_mode" => $mode === "graphiste" ? "graphiste" : "super"]);
    }

    /** Vérifie identifiant + mot de passe, renvoie l'admin si OK */
    public function attempt(string $username, string $password) : ?Admin {
        $admin = $this->getByUsername($username);
        // On vérifie quand même un hash bidon pour ne pas révéler si l'identifiant existe
        $hash = $admin ? $admin->get_password_hash() : '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
        if(!password_verify($password, $hash) || !$admin) return null;
        if(password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $this->updateById($admin->get_id(), ["password_hash" => password_hash($password, PASSWORD_DEFAULT)]);
        }
        $this->updateById($admin->get_id(), ["last_login" => date("Y-m-d H:i:s")]);
        return $admin;
    }

    public function changePassword(int $id, string $password) : bool {
        return $this->updateById($id, ["password_hash" => password_hash($password, PASSWORD_DEFAULT)]);
    }
}
