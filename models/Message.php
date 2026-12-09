<?php
class Message
{
        private $id;
        private $conversation_id;
        private $sender;
        private $admin_id;
        private $body;
        private $attachment_path;
        private $attachment_name;
        private $attachment_mime;
        private $attachment_size;
        private $read_at;
        private $notified_at;
        private $author_name;
        private $discord_message_id;
        private $created_at;

        public function __construct(array $data = [])
        {
                functions::hydrate($this, $data);
        }

        public function get_author_name() { return $this->author_name; }
        public function set_author_name($author_name) : self { $this->author_name = $author_name; return $this; }

        public function get_discord_message_id() { return $this->discord_message_id; }
        public function set_discord_message_id($discord_message_id) : self { $this->discord_message_id = $discord_message_id; return $this; }

        public function get_id() { return $this->id; }
        public function set_id($id) : self { $this->id = $id; return $this; }

        public function get_conversation_id() { return $this->conversation_id; }
        public function set_conversation_id($conversation_id) : self { $this->conversation_id = $conversation_id; return $this; }

        public function get_sender() { return $this->sender; }
        public function set_sender($sender) : self { $this->sender = $sender; return $this; }

        public function get_admin_id() { return $this->admin_id; }
        public function set_admin_id($admin_id) : self { $this->admin_id = $admin_id; return $this; }

        public function get_body() { return $this->body; }
        public function set_body($body) : self { $this->body = $body; return $this; }

        public function get_attachment_path() { return $this->attachment_path; }
        public function set_attachment_path($attachment_path) : self { $this->attachment_path = $attachment_path; return $this; }

        public function get_attachment_name() { return $this->attachment_name; }
        public function set_attachment_name($attachment_name) : self { $this->attachment_name = $attachment_name; return $this; }

        public function get_attachment_mime() { return $this->attachment_mime; }
        public function set_attachment_mime($attachment_mime) : self { $this->attachment_mime = $attachment_mime; return $this; }

        public function get_attachment_size() { return $this->attachment_size; }
        public function set_attachment_size($attachment_size) : self { $this->attachment_size = $attachment_size; return $this; }

        public function get_read_at() { return $this->read_at; }
        public function set_read_at($read_at) : self { $this->read_at = $read_at; return $this; }

        public function get_notified_at() { return $this->notified_at; }
        public function set_notified_at($notified_at) : self { $this->notified_at = $notified_at; return $this; }

        public function get_created_at() { return $this->created_at; }
        public function set_created_at($created_at) : self { $this->created_at = $created_at; return $this; }

        public function hasAttachment() : bool { return !empty($this->attachment_path); }
        public function isImage() : bool { return strpos((string) $this->attachment_mime, "image/") === 0; }
        public function sizeLabel() : string {
                $b = (int) $this->attachment_size;
                return $b >= 1048576 ? round($b / 1048576, 1)." Mo" : max(1, round($b / 1024))." Ko";
        }
        /** Données envoyées au navigateur (JSON) */
        public function toArray(string $fileBase) : array {
                return [
                        "id" => (int) $this->id,
                        "sender" => $this->sender,
                        "body" => (string) $this->body,
                        "time" => date("H:i", strtotime((string) $this->created_at)),
                        "date" => date("Y-m-d", strtotime((string) $this->created_at)),
                        "read" => $this->read_at !== null,
                        "author" => $this->author_name ? $this->author_name." · Discord" : null,
                        "file" => $this->hasAttachment() ? [
                                "url" => $fileBase."/".$this->id,
                                "name" => (string) $this->attachment_name,
                                "size" => $this->sizeLabel(),
                                "image" => $this->isImage(),
                        ] : null,
                ];
        }
}
