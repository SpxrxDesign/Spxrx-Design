<?php
class User
{
        private $id;
        private $name;
        private $email;
        private $password_hash;
        private $lang;
        private $email_verified_at;
        private $verify_token_hash;
        private $verify_sent_at;
        private $last_seen;
        private $created_at;
        private $deleted_at;
        private $deleted_email;
        private $password_set = 1;

        public function __construct(array $data = [])
        {
                functions::hydrate($this, $data);
        }

        public function get_email_verified_at() { return $this->email_verified_at; }
        public function set_email_verified_at($email_verified_at) : self { $this->email_verified_at = $email_verified_at; return $this; }

        public function get_verify_token_hash() { return $this->verify_token_hash; }
        public function set_verify_token_hash($verify_token_hash) : self { $this->verify_token_hash = $verify_token_hash; return $this; }

        public function get_verify_sent_at() { return $this->verify_sent_at; }
        public function set_verify_sent_at($verify_sent_at) : self { $this->verify_sent_at = $verify_sent_at; return $this; }

        public function get_deleted_at() { return $this->deleted_at; }
        public function set_deleted_at($deleted_at) : self { $this->deleted_at = $deleted_at; return $this; }
        public function get_deleted_email() { return $this->deleted_email; }
        public function set_deleted_email($deleted_email) : self { $this->deleted_email = $deleted_email; return $this; }
        public function isDeleted() : bool { return !empty($this->deleted_at); }

        public function get_id() { return $this->id; }
        public function set_id($id) : self { $this->id = $id; return $this; }

        public function get_name() { return $this->name; }
        public function set_name($name) : self { $this->name = $name; return $this; }

        public function get_email() { return $this->email; }
        public function set_email($email) : self { $this->email = $email; return $this; }

        public function get_password_hash() { return $this->password_hash; }
        public function set_password_hash($password_hash) : self { $this->password_hash = $password_hash; return $this; }

        public function get_lang() { return $this->lang; }
        public function set_lang($lang) : self { $this->lang = $lang; return $this; }

        public function get_last_seen() { return $this->last_seen; }
        public function set_last_seen($last_seen) : self { $this->last_seen = $last_seen; return $this; }

        public function get_created_at() { return $this->created_at; }
        public function set_created_at($created_at) : self { $this->created_at = $created_at; return $this; }

        public function get_password_set() { return $this->password_set; }
        public function set_password_set($password_set) : self { $this->password_set = (int) $password_set; return $this; }
        /** Faux pour un compte créé avec Discord qui n'a pas encore choisi de mot de passe */
        public function hasPassword() : bool { return (int) $this->password_set === 1; }

        public function isVerified() : bool { return !empty($this->email_verified_at); }
}
