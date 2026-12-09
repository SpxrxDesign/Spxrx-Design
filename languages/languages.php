<?php
    // Langues du site. « region » + « name » s'affichent dans le sélecteur (comme « France · Français »).
    $availableLanguages = [
        "fr" => [
            "code" => "fr",
            "flag" => "fr",
            "name" => "Français",
            "region" => "France",
            "locale" => "fr_FR",
        ],
        "en" => [
            "code" => "en",
            "flag" => "gb",
            "name" => "English",
            "region" => "International",
            "locale" => "en_GB",
        ],
    ];
    if(!defined("DEFAULT_LANGUAGE")) define("DEFAULT_LANGUAGE", "fr");
