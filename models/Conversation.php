<?php
class Conversation
{
        private $id;
        private $user_id;
        private $types;
        private $deadline;
        private $status;
        private $discord_channel_id;
        private $last_message_at;
        private $created_at;
        private $step = "recu";
        private $promo_code = null;
        private $promo_percent = null;
        private $due_date = null;

        public function __construct(array $data = [])
        {
                functions::hydrate($this, $data);
        }

        public function get_discord_channel_id() { return $this->discord_channel_id; }
        public function set_discord_channel_id($discord_channel_id) : self { $this->discord_channel_id = $discord_channel_id; return $this; }

        public function get_id() { return $this->id; }
        public function set_id($id) : self { $this->id = $id; return $this; }

        public function get_user_id() { return $this->user_id; }
        public function set_user_id($user_id) : self { $this->user_id = $user_id; return $this; }

        public function get_types() { return $this->types; }
        public function set_types($types) : self { $this->types = $types; return $this; }

        public function get_deadline() { return $this->deadline; }
        public function set_deadline($deadline) : self { $this->deadline = $deadline; return $this; }

        public function get_status() { return $this->status; }
        public function set_status($status) : self { $this->status = $status; return $this; }

        public function get_last_message_at() { return $this->last_message_at; }
        public function set_last_message_at($last_message_at) : self { $this->last_message_at = $last_message_at; return $this; }

        public function get_created_at() { return $this->created_at; }
        public function set_created_at($created_at) : self { $this->created_at = $created_at; return $this; }

        public function get_step() { return $this->step ?: "recu"; }
        public function set_step($step) : self { $this->step = $step; return $this; }
        public function get_promo_code() { return $this->promo_code; }
        public function set_promo_code($v) : self { $this->promo_code = $v; return $this; }
        public function get_promo_percent() { return $this->promo_percent; }
        public function set_promo_percent($v) : self { $this->promo_percent = $v; return $this; }
        /** Livraison prévue (Admin → Planning ou la conversation) */
        public function get_due_date() { return $this->due_date; }
        public function set_due_date($v) : self { $this->due_date = $v; return $this; }
        public function stepLabel() : string { return Suivi::stepLabel($this->get_step()); }

        public const STATUSES = ["nouveau" => "Nouveau", "en_cours" => "En cours", "termine" => "Terminé", "archive" => "Archivé"];
        public function typesList() : array { return array_values(array_filter(array_map("trim", explode(",", (string) $this->types)))); }
        public function statusLabel() : string { return self::STATUSES[$this->status] ?? "Nouveau"; }

        // Infos ajoutées par les requêtes de liste (client, dernier message, non lus)
        public $user_name = null;
        public $user_email = null;
        public $last_body = null;
        public $last_sender = null;
        public $unread = 0;
        public function set_user_name($v) : self { $this->user_name = $v; return $this; }
        public function set_user_email($v) : self { $this->user_email = $v; return $this; }
        public $user_deleted_at = null;
        public function set_user_deleted_at($v) : self { $this->user_deleted_at = $v; return $this; }
        public function userDeleted() : bool { return !empty($this->user_deleted_at); }
        public function set_last_body($v) : self { $this->last_body = $v; return $this; }
        public function set_last_sender($v) : self { $this->last_sender = $v; return $this; }
        public function set_unread($v) : self { $this->unread = (int) $v; return $this; }

        /** Titre lisible : types demandés ou « Demande #12 » */
        public function title() : string {
                $types = array_map(fn($t) => functions::t($t), $this->typesList());
                return $types ? implode(", ", $types) : functions::t("Demande #{n}", ["n" => $this->id]);
        }
}
