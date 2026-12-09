<?php
    class Alert {
        private $status;
        private $type;
        private $message;
        private $data;

        public const TYPE_SUCCESS = "success";
        public const TYPE_ERROR = "error";
        public const TYPE_WARNING = "warning";
        public const TYPE_INFO = "info";

        public function __construct(bool $status, string $type, string $message, ?array $data = NULL) {
            $this->status = $status;
            $this->type = $type;
            $this->message = $message;
            $this->data = $data;
        }

        public function getStatus() : bool { return (bool) $this->status; }
        public function getType() : string { return $this->type; }
        public function getMessage() : string { return $this->message; }
        public function getData() : ?array { return $this->data; }

        public function asArray() {
            $alert = ["type" => $this->type, "status" => $this->status, "message" => $this->message];
            return $this->data != null ? array_merge($alert, ["data" => $this->data]) : $alert;
        }

        public function asJson() { return json_encode($this->asArray()); }

        public function asHtml() {
            return '<div class="alert alert-'.functions::e($this->type).'" role="status">'.functions::e($this->message).'</div>';
        }
    }
?>
