<?php
class Project
{
        private $id;
        private $title;
        private $title_en;
        private $description_en;
        private $slug;
        private $category;
        private $client;
        private $year;
        private $description;
        private $behance_url;
        private $cover_path;
        private $before_path;
        private $is_online;
        private $is_featured;
        private $position;
        private $created_at;
        private $updated_at;

        public function __construct(array $data = [])
        {
                functions::hydrate($this, $data);
        }

        public function get_id() { return $this->id; }
        public function set_id($id) : self { $this->id = $id; return $this; }

        public function get_title() { return $this->title; }
        public function set_title($title) : self { $this->title = $title; return $this; }

        public function get_slug() { return $this->slug; }
        public function set_slug($slug) : self { $this->slug = $slug; return $this; }

        public function get_category() { return $this->category; }
        public function set_category($category) : self { $this->category = $category; return $this; }

        public function get_client() { return $this->client; }
        public function set_client($client) : self { $this->client = $client; return $this; }

        public function get_year() { return $this->year; }
        public function set_year($year) : self { $this->year = $year; return $this; }

        public function get_description() { return $this->description; }
        public function set_description($description) : self { $this->description = $description; return $this; }

        public function get_behance_url() { return $this->behance_url; }
        public function set_behance_url($behance_url) : self { $this->behance_url = $behance_url; return $this; }

        public function get_is_online() { return $this->is_online; }
        public function set_is_online($is_online) : self { $this->is_online = $is_online; return $this; }

        public function get_is_featured() { return $this->is_featured; }
        public function set_is_featured($is_featured) : self { $this->is_featured = $is_featured; return $this; }

        public function get_position() { return $this->position; }
        public function set_position($position) : self { $this->position = $position; return $this; }

        public function get_created_at() { return $this->created_at; }
        public function set_created_at($created_at) : self { $this->created_at = $created_at; return $this; }

        public function get_updated_at() { return $this->updated_at; }
        public function set_updated_at($updated_at) : self { $this->updated_at = $updated_at; return $this; }


        public function get_title_en() { return $this->title_en; }
        public function set_title_en($title_en) : self { $this->title_en = $title_en; return $this; }

        public function get_description_en() { return $this->description_en; }
        public function set_description_en($description_en) : self { $this->description_en = $description_en; return $this; }

        /** Titre / description dans la langue de la page (repli sur le français) */
        public function title() : string { return functions::pick($this->title, $this->title_en); }
        public function description() : string { return functions::pick($this->description, $this->description_en); }
        public function categoryLabel() : string { return functions::t((string) $this->category); }

        /** Images du projet (chargées à la demande) */
        private $images = null;
        public function images() : array {
                if($this->images === null) $this->images = $this->id ? (new ProjectImageManager())->getForProject((int) $this->id) : [];
                return $this->images;
        }
        public function setImages(array $images) : self { $this->images = $images; return $this; }
        public function get_before_path() { return $this->before_path; }
        public function set_before_path($v) : self { $this->before_path = $v; return $this; }
        /** Version « avant » (refonte) : comparée à la couverture avec le curseur avant/après */
        public function before() : ?string {
                if(!$this->before_path) return null;
                $rel = ltrim((string) $this->before_path, "/");
                $file = __DIR__."/../".$rel;
                return is_file($file) ? SITE_URL."/".$rel."?v=".filemtime($file) : null;
        }
        public function get_cover_path() { return $this->cover_path; }
        public function set_cover_path($cover_path) : self { $this->cover_path = $cover_path; return $this; }

        /** Visuel de couverture (tuile Projets + accueil). Repli : 1re réalisation. */
        public function cover() : ?string {
                if($this->cover_path) {
                        $rel = ltrim((string) $this->cover_path, "/");
                        $file = __DIR__."/../".$rel;
                        return SITE_URL."/".$rel.(is_file($file) ? "?v=".filemtime($file) : "");
                }
                $imgs = $this->images();
                return $imgs ? $imgs[0]->url() : null;
        }
        public function url() : string { return functions::url("Projets/".$this->slug); }
}
