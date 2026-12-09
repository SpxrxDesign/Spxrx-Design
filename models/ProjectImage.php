<?php
class ProjectImage
{
        private $id;
        private $project_id;
        private $path;
        private $position;
        private $created_at;

        public function __construct(array $data = [])
        {
                functions::hydrate($this, $data);
        }

        public function get_id() { return $this->id; }
        public function set_id($id) : self { $this->id = $id; return $this; }

        public function get_project_id() { return $this->project_id; }
        public function set_project_id($project_id) : self { $this->project_id = $project_id; return $this; }

        public function get_path() { return $this->path; }
        public function set_path($path) : self { $this->path = $path; return $this; }

        public function get_position() { return $this->position; }
        public function set_position($position) : self { $this->position = $position; return $this; }

        public function get_created_at() { return $this->created_at; }
        public function set_created_at($created_at) : self { $this->created_at = $created_at; return $this; }

        public function url() : string {
                $rel = ltrim((string) $this->path, "/");
                $file = __DIR__."/../".$rel;
                return SITE_URL."/".$rel.(is_file($file) ? "?v=".filemtime($file) : "");
        }
}
