<?php
    $s = $settings ?? [];
    $t = fn($x, $v = []) => functions::t($x, $v);
    $lang = functions::lang();
    $langs = functions::languages();
    $current = $langs[$lang];
    $nav = [
        "Home" => [$t("Accueil"), ""],
        "Projets" => [$t("Projets"), "Projets"],
        "Services" => [$t("Services"), "Services"],
        "Apropos" => [$t("À propos"), "Apropos"],
        "Equipe" => [functions::lang()==="en" ? "Teams" : "Équipes", "Equipe"],
        "Avis" => [$t("Avis"), "Avis"],
    ];
    $socials = [];
    foreach(["behance" => "Behance", "instagram" => "Instagram", "tiktok" => "TikTok", "x" => "X"] as $k => $label) {
        if($u = functions::socialUrl($k, $s[$k] ?? "")) $socials[] = [$label, $u];
    }
    $publication = Publication::config();
    foreach(['linktree'=>($lang==='en'?'All my links':'Tous mes liens'),'profile'=>($lang==='en'?'Enzo’s profile':'Profil d’Enzo')] as $key=>$label) if(!empty($publication[$key])) $socials[]=[$label,$publication[$key]];
    $showCta = $showCta ?? true;
    $flag = fn($code) => functions::asset("assets/img/flags/".$langs[$code]["flag"].".svg");
    // SEO : URL propre (sans ?retour=…), image de partage par défaut, données structurées
    $cleanUrl = fn($code) => strtok(functions::langUrl($code), "?");
    $metaDesc = trim(preg_replace('/\s+/', " ", strip_tags((string) ($metaDescription ?? ""))));
    if(mb_strlen($metaDesc) > 160) $metaDesc = rtrim(mb_substr($metaDesc, 0, 157))."…";
    $shareImg = !empty($ogImage) ? $ogImage : functions::asset("assets/img/og-default.png");
    $noindex = !empty($noindex) || (http_response_code() ?: 200) >= 400;
    $sameAs = array_values(array_map(fn($x) => $x[1], $socials));
    $ld = ["@context" => "https://schema.org", "@graph" => [
        ["@type" => "Organization", "@id" => SITE_URL."/#org", "name" => "SpxrxDesign", "alternateName" => ["Spxrx", "Spxrx Design"],
         "url" => SITE_URL."/", "logo" => SITE_URL."/assets/img/apple-touch-icon.png", "image" => $shareImg,
         "description" => $t("Graphiste spécialisé e-sport et sport : logos, bannières et affiches pour équipes, clubs et créateurs."),
         "sameAs" => $sameAs,
         "makesOffer" => array_map(fn($n) => ["@type" => "Offer", "itemOffered" => ["@type" => "Service", "name" => $t($n)]], ["Création de logo", "Bannières réseaux sociaux", "Affiches de match"])],
        ["@type" => "WebSite", "@id" => SITE_URL."/#site", "name" => "SpxrxDesign", "url" => SITE_URL."/", "inLanguage" => $current["locale"] ? str_replace("_", "-", $current["locale"]) : $lang, "publisher" => ["@id" => SITE_URL."/#org"]],
    ]];
?>
<!DOCTYPE html>
<html lang="<?= functions::e($lang) ?>" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= functions::e($title) ?></title>
    <meta name="description" content="<?= functions::e($metaDesc) ?>">
    <meta name="robots" content="<?= $noindex ? "noindex, follow" : "index, follow, max-image-preview:large" ?>">
    <meta name="author" content="SpxrxDesign">
    <meta name="theme-color" content="#0B0B0F">
    <meta property="og:type" content="<?= !empty($ogType) ? functions::e($ogType) : "website" ?>">
    <meta property="og:site_name" content="SpxrxDesign">
    <meta property="og:locale" content="<?= functions::e($current["locale"]) ?>">
    <?php foreach($langs as $code => $l): if($code !== $lang): ?><meta property="og:locale:alternate" content="<?= functions::e($l["locale"]) ?>">
    <?php endif; endforeach; ?><meta property="og:title" content="<?= functions::e($title) ?>">
    <meta property="og:description" content="<?= functions::e($metaDesc) ?>">
    <meta property="og:url" content="<?= functions::e($cleanUrl($lang)) ?>">
    <meta property="og:image" content="<?= functions::e($shareImg) ?>">
    <meta property="og:image:alt" content="<?= functions::e($title) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= functions::e($title) ?>">
    <meta name="twitter:description" content="<?= functions::e($metaDesc) ?>">
    <meta name="twitter:image" content="<?= functions::e($shareImg) ?>">
    <?php if(!$noindex): ?><link rel="canonical" href="<?= functions::e($cleanUrl($lang)) ?>">
    <?php foreach($langs as $code => $l): ?><link rel="alternate" hreflang="<?= $code ?>" href="<?= functions::e($cleanUrl($code)) ?>">
    <?php endforeach; ?><link rel="alternate" hreflang="x-default" href="<?= functions::e($cleanUrl(DEFAULT_LANGUAGE)) ?>">
    <?php endif; ?><?php if(!empty($jsonLd)) $ld["@graph"] = array_merge($ld["@graph"], $jsonLd); ?><script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
    <link rel="icon" href="<?= functions::asset("assets/img/favicon.svg") ?>" type="image/svg+xml">
    <link rel="apple-touch-icon" href="<?= functions::asset("assets/img/apple-touch-icon.png") ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@125,700;125,800;125,900&family=Hanken+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap">
    <script>document.documentElement.classList.add("js");</script>
    <link rel="stylesheet" href="<?= functions::asset("assets/css/site.css") ?>">
  <?php if($active === "profil"): ?><link rel="stylesheet" href="<?= functions::asset("assets/css/profil.css") ?>"><?php endif; ?>
    <?php if(in_array($active, ["Messages"], true)): ?><link rel="stylesheet" href="<?= functions::asset("assets/css/chat.css") ?>"><?php endif; ?>
    <?php if(in_array($active, ["Contact", "Services"], true)): ?><link rel="stylesheet" href="<?= functions::asset("assets/css/planning.css") ?>"><?php endif; ?>
    <link rel="stylesheet" href="<?= functions::asset("assets/css/v1.css") ?>">
</head>
<body>
    <?php if(($_GET["ancienne_adresse"] ?? "") === "1"): ?>
    <aside class="domain-notice" role="status" aria-live="polite">
        <div class="wrap domain-notice-inner">
            <span><?= $t("Tu as été redirigé vers spxd.fr. À partir du 1er janvier 2027, l’accès à spxrxdesign.sanna.studio/fr ne sera plus disponible.") ?></span>
            <a href="https://spxd.fr/" aria-label="<?= $t("Accéder au nouveau domaine spxd.fr") ?>">spxd.fr</a>
        </div>
    </aside>
    <?php endif; ?>
    <a class="skip" href="#contenu"><?= $t("Aller au contenu") ?></a>
    <header class="site-header" data-header>
        <div class="wrap header-row">
            <a class="brand" href="<?= functions::url("") ?>" aria-label="<?= $t("SpxrxDesign, accueil") ?>"><?= functions::logoSvg() ?></a>
            <nav class="nav" id="nav" aria-label="<?= $t("Navigation principale") ?>">
                <?php foreach($nav as $key => [$label, $path]): ?>
                    <a href="<?= functions::url($path) ?>"<?= $active === $key ? ' class="active" aria-current="page"' : '' ?>><?= $label ?></a>
                <?php endforeach; ?>
                <?php if(!empty($me)): ?>
                    <a class="nav-account" href="<?= functions::url("Espace") ?>"><?= $t("Mon espace") ?><?php if(!empty($unreadMsgs)): ?><span class="nav-badge" aria-label="<?= $t("{n} non lu(s)", ["n" => $unreadMsgs]) ?>"><?= (int) $unreadMsgs ?></span><?php endif; ?></a>
                <?php else: ?>
                    <a href="<?= functions::url("Compte/Connexion") ?>"<?= $active === "Compte" ? ' class="active" aria-current="page"' : '' ?>><?= $t("Connexion") ?></a>
                <?php endif; ?>
                <a class="btn btn-pink nav-cta" href="<?= functions::url("Contact") ?>"<?= $active === "Contact" ? ' aria-current="page"' : '' ?>><?= $t("Commander") ?><svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="square"><path d="M5 19L19 5M9 5h10v10"/></svg></a>
            </nav>
            <div class="header-tools">
                <button class="icon-btn cart-btn" type="button" data-cart-open aria-controls="cart-drawer" aria-expanded="false" aria-label="<?= $t("Panier vide") ?>" title="<?= $t("Ton panier") ?>">
                    <img src="<?= functions::asset("assets/img/panier.png") ?>" alt="" width="26" height="26">
                    <span class="cart-count" data-cart-count hidden>0</span>
                </button>
                <div class="lang" data-lang>
                    <button class="icon-btn lang-btn" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="lang-menu" aria-label="<?= $t("Langue : {name}", ["name" => $current["name"]]) ?>">
                        <span><?= strtoupper($lang) ?></span><svg class="lang-chev" aria-hidden="true" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
                    </button>
                    <div class="lang-menu" id="lang-menu" hidden>
                        <p class="lang-title"><?= $t("Choisis ta langue") ?></p>
                        <ul>
                            <?php foreach($langs as $code => $l): ?>
                            <li>
                                <a href="<?= functions::e(functions::langUrl($code)) ?>" hreflang="<?= $code ?>" lang="<?= $code ?>"<?= $code === $lang ? ' aria-current="true" class="on"' : '' ?>>
                                    <span class="lang-code" aria-hidden="true"><?= strtoupper($code) ?></span>
                                    <span class="lang-name"><?= functions::e($l["name"]) ?></span>
                                    <span class="lang-region"><?= functions::e($l["region"]) ?></span>
                                    <svg class="lang-check" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <button class="icon-btn nav-toggle" type="button" aria-expanded="false" aria-controls="nav" aria-label="<?= $t("Ouvrir le menu") ?>" data-open-label="<?= $t("Ouvrir le menu") ?>" data-close-label="<?= $t("Fermer le menu") ?>">
                    <span class="burger" aria-hidden="true"><span></span><span></span></span>
                </button>
            </div>
        </div>
    </header>

    <main id="contenu">
        <?php include PATH_VIEWS."/partFlash.php"; ?>
        <?= $content ?>
    </main>

    <footer class="site-footer">
        <?php if($showCta): ?>
        <a class="cta" href="<?= functions::url("Contact") ?>">
            <div class="marquee marquee-cta" aria-hidden="true"><div class="marquee-track">
                <?php for($k = 0; $k < 2; $k++): ?><span><?= $t("Parlons de ton projet") ?></span><i>✦</i><span><?= $t("Parlons de ton projet") ?></span><i>✦</i><?php endfor; ?>
            </div></div>
            <div class="wrap cta-row">
                <h2 class="display"><?= $t("Parlons") ?> <span class="outline"><?= $t("de ton projet") ?></span></h2>
                <span class="cta-go"><?= $t("Me contacter") ?><svg aria-hidden="true" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="square"><path d="M5 19L19 5M9 5h10v10"/></svg></span>
            </div>
        </a>
        <?php endif; ?>
        <div class="wrap footer-grid">
            <div class="footer-brand">
                <?= functions::logoSvg("", "SpxrxDesign") ?>
                <p><?= functions::e(functions::setting($s, "hero_label")) ?></p>
            </div>
            <nav class="footer-col" aria-label="<?= $t("Plan du site") ?>">
                <span class="footer-h"><?= $t("Navigation") ?></span>
                <?php foreach($nav as [$label, $path]): ?><a href="<?= functions::url($path) ?>"><?= $label ?></a><?php endforeach; ?>
                <a href="<?= functions::url("Contact") ?>"><?= $t("Contact") ?></a>
            </nav>
            <?php if($socials || !empty($s["discord"])): ?>
            <nav class="footer-col" aria-label="<?= $t("Réseaux sociaux") ?>">
                <span class="footer-h"><?= $t("Réseaux") ?></span>
                <?php foreach($socials as [$label, $u]): ?><a href="<?= functions::e($u) ?>" target="_blank" rel="noopener"><?= $label ?> ↗</a><?php endforeach; ?>
                <?php if(!empty($s["discord"])): ?><span>Discord : <?= functions::e($s["discord"]) ?></span><?php endif; ?>
            </nav>
            <?php endif; ?>
        </div>
        <div class="wrap legal-links"><a href="<?= functions::url("Informations/Confidentialite") ?>"><?= $lang==="en"?"Privacy":"Confidentialité" ?></a><a href="<?= functions::url("Informations/Conditions") ?>"><?= $lang==="en"?"Terms":"Conditions" ?></a><a href="<?= functions::url("Informations/Mentions") ?>"><?= $lang==="en"?"Legal notice":"Mentions légales" ?></a><a href="<?= functions::url("Informations/Cookies") ?>">Cookies</a><a href="<?= functions::url("Faq") ?>">FAQ</a><a href="<?= functions::url("Misesajour") ?>"><?= $lang==="en"?"Updates":"Mises à jour" ?></a><button type="button" class="link-btn" data-preferences><?= $lang==="en"?"Privacy choices":"Mes choix de confidentialité" ?></button></div>
        <div class="wrap footer-bar">
            <span>© <?= date("Y") ?> SpxrxDesign · <?= $t("Tous droits réservés") ?> · <span class="site-version"><?= Showcase::VERSION ?></span></span>
            <a class="powered" href="<?= POWERED_BY_URL ?>" target="_blank" rel="noopener"><img src="<?= functions::asset("assets/img/propulse-sannastudio.png") ?>" alt="<?= $t("Propulsé par SannaStudio") ?>" width="110" height="44"></a>
        </div>
    </footer>
    <div class="cart-backdrop" data-cart-backdrop hidden></div>
    <aside class="cart-drawer" id="cart-drawer" role="dialog" aria-modal="true" aria-labelledby="cart-drawer-t" data-cart-drawer hidden>
        <div class="cd-head">
            <img src="<?= functions::asset("assets/img/panier-carre.png") ?>" alt="" width="48" height="48">
            <h2 id="cart-drawer-t"><?= $t("Ton panier") ?></h2>
            <button class="icon-btn" type="button" data-cart-close aria-label="<?= $t("Fermer le panier") ?>"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
        </div>
        <div class="cd-body">
            <ul class="cd-lines" data-cart-lines></ul>
            <div class="cd-sum" data-cart-sum aria-live="polite"></div>
        </div>
        <div class="cd-foot">
            <a class="btn btn-pink" href="<?= functions::url("Contact") ?>" data-cart-cta aria-disabled="true"><?= $t("Commander mon pack") ?></a>
            <a class="btn btn-line" href="<?= functions::url("Services#pack-perso") ?>" data-cart-more><?= $t("Ajouter des créations") ?></a>
            <button class="link-btn" type="button" data-cart-clear><?= $t("Vider le panier") ?></button>
        </div>
    </aside>
    <p class="sr-only" aria-live="polite" data-cart-live></p>
    <script type="application/json" id="cart-config"><?= json_encode(Configurator::jsConfig($s), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <?php require __DIR__."/partPreferences.php"; ?>
    <script src="<?= functions::asset("assets/js/site.js") ?>" defer></script>
    <script src="<?= functions::asset("assets/js/v1.js") ?>" defer></script>
    <?php if($active === "Messages"): ?><script src="<?= functions::asset("assets/js/chat.js") ?>" defer></script><?php endif; ?>
</body>
</html>
