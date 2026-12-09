<?php
class SettingManager extends Model {
    protected $_table = "settings";
    protected $_obj = "Setting";
    protected $_order = "`id` ASC";

    /** Liste des réglages modifiables dans l'admin, avec leur valeur par défaut */
    public const DEFAULTS = [
        "hero_label" => "Logos · Bannières · Affiches",
        "hero_text" => "Graphiste e-sport et sport basé en France. Je crée l'image des équipes, des clubs et des joueurs, du logo à l'affiche de match.",
        "about_title" => "Le visuel du jour de match",
        "about_text" => "Je suis Spxrx, graphiste spécialisé dans l'univers e-sportif et sportif. Je crée des logos, des bannières et des affiches pour les équipes, les clubs, les joueurs et les créateurs qui veulent une image à la hauteur de leurs performances.",
        "about_text_2" => "Annonce de match, présentation de joueur, calendrier de saison ou identité complète : chaque visuel est pensé pour attirer l'œil, être reconnu tout de suite et marquer les esprits.",
        "price_logos" => "", "price_bannieres" => "", "price_affiches" => "",
        "faq_delai" => "Le délai est confirmé après discussion de ton projet et selon les disponibilités du planning.", "faq_retouches" => "Les retouches dépendent du forfait choisi. Leur nombre est précisé dans la proposition avant validation.", "faq_paiement" => "Le montant et les modalités sont confirmés avant le début de la commande. Consulte ensuite les demandes de paiement dans ton espace client.", "faq_etranger" => "Précise ton pays et tes besoins dans ta demande pour confirmer les modalités ensemble.",
        "discord" => "", "instagram" => "https://instagram.com/spxrxdesign", "x" => "https://x.com/SpxrxDesign", "tiktok" => "https://www.tiktok.com/@spxrx_design",
        "behance" => "https://www.behance.net/keoxxdesign",
        "notify_email" => "spxrxdesign@sanna.studio",
        // Paiements, retouches, forfaits (page Services)
        "paypal_me" => "thibhozqc", "currency" => "EUR", "retouches_incluses" => "2", "express_pct" => "30",
        "pack1_name" => "Essentiel", "pack1_price" => "", "pack1_items" => "1 visuel au choix (logo, bannière ou affiche)\n2 retouches incluses\nFichiers HD (PNG + JPG)",
        "pack2_name" => "Pro", "pack2_price" => "", "pack2_items" => "Logo + bannière assortie\n3 retouches incluses\nFichiers HD + source\nDéclinaisons réseaux sociaux",
        "pack3_name" => "Identité complète", "pack3_price" => "", "pack3_items" => "Logo, bannière et affiche\nRetouches illimitées (raisonnables)\nKit réseaux sociaux complet\nPriorité sur les délais",
        "pack1_name_en" => "Essential", "pack1_items_en" => "1 design of your choice (logo, banner or poster)\n2 revisions included\nHD files (PNG + JPG)",
        "pack2_name_en" => "Pro", "pack2_items_en" => "Logo + matching banner\n3 revisions included\nHD files + source\nSocial media variants",
        "pack3_name_en" => "Full identity", "pack3_items_en" => "Logo, banner and poster\nUnlimited (reasonable) revisions\nFull social media kit\nPriority turnaround",
        // Disponibilité pour les commandes (changée par /dispo sur Discord ou dans Admin → Textes)
        "availability" => "ouvert", "availability_note" => "", "availability_note_en" => "",
        // Espace client : couper les profils publics sans supprimer les données existantes.
        "profiles_enabled" => "1",
        // Forfait 4 (Streameur) : 49 € (prix donné par SpxrxDesign)
        "pack4_name" => "Streameur", "pack4_price" => "49 €", "pack4_items" => "1 logo / PDP\n1 bannière\n1 overlay Twitch statique\nPanels Twitch statiques",
        "pack4_name_en" => "Streamer", "pack4_items_en" => "1 logo / profile picture\n1 banner\n1 static Twitch overlay\nStatic Twitch panels",
        // Pack personnalisé (configurateur, page Services) : prix à l'unité, vides = « sur devis »
        "price_identite" => "", "price_overlay" => "15 €", "price_panel" => "5 €", "price_source" => "", "price_retouche" => "",
        "config_remises" => "0,5,10,15,20",
        // Tableau comparatif des forfaits : une ligne par critère « Critère | forfait 1 | forfait 2 | forfait 3 | forfait 4 »
        "compare_table" => "Logo / PDP | 1 au choix | ✓ | ✓ | ✓\nBannière | 1 au choix | ✓ | ✓ | ✓\nAffiche | 1 au choix | — | ✓ | —\nOverlay Twitch statique | — | — | — | ✓\nPanels Twitch statiques | — | — | — | ✓\nRetouches incluses | 2 | 3 | Illimitées (raisonnables) | —\nFichiers HD | ✓ | ✓ | — | —\nFichier source | — | ✓ | — | —\nKit réseaux sociaux | — | Déclinaisons | ✓ | —\nPriorité sur les délais | — | — | ✓ | —",
        "compare_table_en" => "",
        // À propos : équipes, joueurs, créateurs et structures (une par ligne « Nom | Type | lien »)
        "references" => "",
        // Page « Me recruter » (graphiste au mois) : vide = pas affiché
        "recruit_price" => "", "recruit_faq_volume" => "", "recruit_faq_engagement" => "", "recruit_faq_paiement" => "", "recruit_faq_delai" => "",
        "recruit_faq_volume_en" => "", "recruit_faq_engagement_en" => "", "recruit_faq_paiement_en" => "", "recruit_faq_delai_en" => "",
        // Planning (Admin → Planning) : chiffres réglés par SpxrxDesign, vides = pas de calcul automatique
        "planning_auto" => "1", "planning_public" => "1", "planning_capacity" => "", "planning_days" => "", "planning_off" => "", "planning_closed" => "",
        // Interne (stats) : jamais modifié par la page Textes
        "stats_salt" => "", "stats_tv_key" => "",
        // Version anglaise (vide = on garde le français)
        "hero_label_en" => "Logos · Banners · Posters",
        "hero_text_en" => "Esports and sports graphic designer based in France. I build the image of teams, clubs and players, from the logo to the match-day poster.",
        "about_title_en" => "The match-day visual",
        "about_text_en" => "I'm Spxrx, a graphic designer specialised in esports and sports. I create logos, banners and posters for teams, clubs, players and creators who want an image that lives up to their performance.",
        "about_text_2_en" => "Match announcement, player reveal, season schedule or full identity: every visual is designed to catch the eye, be recognised instantly and make an impact.",
        "faq_delai_en" => "The deadline is confirmed after reviewing your project and the available schedule.", "faq_retouches_en" => "Included revisions depend on the selected package and are confirmed in the proposal.", "faq_paiement_en" => "The amount and payment terms are confirmed before work starts. Payment requests are then available in your client area.", "faq_etranger_en" => "Include your country and requirements so we can confirm the details together.",
    ];

    private static $cache = null;

    public function getAllSettings() : array {
        if(self::$cache !== null) return self::$cache;
        $out = self::DEFAULTS;
        foreach($this->getAll() as $s) $out[$s->get_name()] = (string) $s->get_value();
        return self::$cache = $out;
    }

    /** Comme getAllSettings mais ne plante pas si la base est inaccessible (page d'erreur) */
    public function getAllSafe() : array {
        try { return $this->getAllSettings(); } catch(Throwable $e) { return self::DEFAULTS; }
    }

    public function saveMany(array $values) : void {
        $db = $this->getDb();
        $sql = $db->prepare("INSERT INTO `settings` (`name`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)");
        foreach($values as $name => $value) {
            if(!array_key_exists($name, self::DEFAULTS)) continue;
            $sql->execute([$name, trim((string) $value)]);
        }
        self::$cache = null;
    }
}
