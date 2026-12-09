<?php
class Admin
{
        private $id;
        private $username;
        private $password_hash;
        private $last_login;
        private $created_at;
        private $role = "super";
        private $last_mode = "super";

        public function __construct(array $data = [])
        {
                functions::hydrate($this, $data);
        }

        public function get_id() { return $this->id; }
        public function set_id($id) : self { $this->id = $id; return $this; }

        public function get_username() { return $this->username; }
        public function set_username($username) : self { $this->username = $username; return $this; }

        public function get_password_hash() { return $this->password_hash; }
        public function set_password_hash($password_hash) : self { $this->password_hash = $password_hash; return $this; }

        public function get_last_login() { return $this->last_login; }
        public function set_last_login($last_login) : self { $this->last_login = $last_login; return $this; }

        public function get_role() { return $this->role; }
        public function set_role($role) : self { $this->role = $role === "graphiste" ? "graphiste" : "super"; return $this; }

        public function get_last_mode() { return $this->last_mode; }
        public function set_last_mode($m) : self { $this->last_mode = $m === "graphiste" ? "graphiste" : "super"; return $this; }

        public function isSuper() : bool { return $this->role === "super"; }

        public function get_created_at() { return $this->created_at; }
        public function set_created_at($created_at) : self { $this->created_at = $created_at; return $this; }
}
