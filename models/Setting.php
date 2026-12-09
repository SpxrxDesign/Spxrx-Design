<?php
class Setting
{
        private $id;
        private $name;
        private $value;

        public function __construct(array $data = [])
        {
                functions::hydrate($this, $data);
        }

        public function get_id() { return $this->id; }
        public function set_id($id) : self { $this->id = $id; return $this; }

        public function get_name() { return $this->name; }
        public function set_name($name) : self { $this->name = $name; return $this; }

        public function get_value() { return $this->value; }
        public function set_value($value) : self { $this->value = $value; return $this; }
}
