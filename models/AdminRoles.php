<?php
/**
 * Rôles de l'admin.
 *  - graphiste : le travail de tous les jours (messages, projets, planning, avis…)
 *  - super     : tout ça + l'argent et la technique. Un Super Admin choisit son mode avec le rectangle en bas du menu.
 * Pour déplacer une page d'un rôle à l'autre, il suffit de la mettre (ou de l'enlever) dans SUPER_ONLY.
 */
class AdminRoles {
    /** Pages réservées au mode Super Admin (clé = premier mot de l'adresse /Admin/…) */
    public const SUPER_ONLY = ["paiements", "verifications", "stats", "textes", "publication", "miseajour", "sauvegardes", "admins", "profils"];

    /** Mode actif : un graphiste est toujours en graphiste ; un Super Admin garde son dernier choix. */
    public static function modeFor(Admin $a) : string {
        if(!$a->isSuper()) return "graphiste";
        $m = Session::get("admin_mode");
        if($m !== "graphiste" && $m !== "super") $m = $a->get_last_mode() === "graphiste" ? "graphiste" : "super";
        return $m;
    }

    public static function allowed(string $mode, string $section) : bool {
        return $mode === "super" || !in_array($section, self::SUPER_ONLY, true);
    }

    /** Menu du mode : groupes de [clé => [libellé, icône, adresse]] */
    public static function menu(string $mode) : array {
        $groups = [
            "" => ["dashboard" => ["Accueil", "dash", "Admin"]],
            "Travail" => [
                "messages" => ["Messages", "mail", "Admin/Messages"],
                "premieresdemandes" => ["Premières demandes", "mail", "Admin/PremieresDemandes"],
                "projets" => ["Projets", "proj", "Admin/Projets"],
                "collaborations" => ["Équipes et projets", "users", "Admin/Collaborations"],
                "planning" => ["Planning", "calendar", "Admin/Planning"],
                "avis" => ["Avis", "star", "Admin/Avis"],
            ],
        ];
        if($mode === "super") {
            $groups["Argent et clients"] = [
                "paiements" => ["Paiements et promos", "card", "Admin/Paiements"],
                "verifications" => ["Vérifications Discord", "shield", "Admin/Verifications"],
                "stats" => ["Stats", "chart", "Admin/Stats"],
            ];
            $groups["Site et technique"] = [
                "miseajour" => ["Mises à jour", "text", "Admin/MiseAJour"],
                "textes" => ["Textes du site", "text", "Admin/Textes"],
                "publication" => ["Confidentialité", "shield", "Admin/Publication"],
                "sauvegardes" => ["Sauvegardes", "shield", "Admin/Sauvegardes"],
                "admins" => ["Admins et rôles", "users", "Admin/Admins"],
                "profils" => ["Profils membres", "user", "Admin/Profils"],
            ];
        }
        $groups["Moi"] = ["compte" => ["Mon compte", "user", "Admin/Compte"]];
        return $groups;
    }
}
