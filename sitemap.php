<?php
/** sitemap.xml (via .htaccess) : pages publiques + projets, en FR et EN avec hreflang */
require_once(__DIR__."/models/SecurityHeaders.php");
SecurityHeaders::apply();
include_once(__DIR__."/defines.php");
include(__DIR__."/languages/languages.php");
require_once(__DIR__."/models/Autoloader.php");

$base = rtrim(SITE_URL, "/");
$langs = array_keys($availableLanguages);
$pages = [
    ["", "weekly", "1.0"],
    ["Projets", "weekly", "0.9"],
    ["Services", "monthly", "0.9"],
    ["Recruter", "monthly", "0.7"],
    ["Avis", "weekly", "0.7"],
    ["Apropos", "monthly", "0.6"],
    ["Contact", "monthly", "0.6"],
    ["Equipe", "weekly", "0.8"],
    ["Concept", "monthly", "0.6"],
    ["Misesajour", "weekly", "0.4"],
    ["Faq", "monthly", "0.6"],
];
if(!empty(Publication::config()['ready'])) foreach(array_keys(Publication::DOCUMENTS) as $doc) $pages[]=['Informations/'.$doc,'monthly','0.3'];
try {
    foreach((new ProjectManager())->getOnline() as $p) {
        $pages[] = ["Projets/".$p->get_slug(), "monthly", "0.8", $p->get_updated_at()];
    }
} catch(Throwable $e) { error_log("SpxrxDesign sitemap: ".$e->getMessage()); }
try {
    $profilesEnabled = ((new SettingManager())->getAllSafe()["profiles_enabled"] ?? "1") === "1";
    if($profilesEnabled) foreach((new ProfileManager())->sitemapProfiles() as $profile) {
        $pages[] = [(string) $profile["slug"], "weekly", "0.4", (string) $profile["updated_at"]];
    }
} catch(Throwable $e) { error_log("SpxrxDesign profil sitemap: ".$e->getMessage()); }

header("Content-Type: application/xml; charset=utf-8");
header("X-Robots-Tag: noindex");
$e = fn($s) => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, "UTF-8");
echo '<?xml version="1.0" encoding="UTF-8"?>'."\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";
foreach($pages as $pg) {
    [$path, $freq, $prio] = $pg;
    $mod = !empty($pg[3]) ? date("Y-m-d", strtotime($pg[3])) : null;
    foreach($langs as $l) {
        echo "  <url>\n    <loc>".$e("$base/$l/$path")."</loc>\n";
        foreach($langs as $alt) echo '    <xhtml:link rel="alternate" hreflang="'.$alt.'" href="'.$e("$base/$alt/$path").'"/>'."\n";
        echo '    <xhtml:link rel="alternate" hreflang="x-default" href="'.$e("$base/".DEFAULT_LANGUAGE."/$path").'"/>'."\n";
        if($mod) echo "    <lastmod>$mod</lastmod>\n";
        echo "    <changefreq>$freq</changefreq>\n    <priority>$prio</priority>\n  </url>\n";
    }
}
echo "</urlset>\n";
