<?php
/** Espace membre pour les profils et résolution publique des pseudos. */
class ControllerProfil extends Controller {
    public function __construct(array $url) {
        Session::start();
        $settings = (new SettingManager())->getAllSafe();
        if(($settings["profiles_enabled"] ?? "1") !== "1") {
            if(($url[0] ?? "") === "ProfilPublic" || ($url[1] ?? "") === "Signaler") return $this->notFound();
            return functions::redirectTo("Espace");
        }
        if(($url[0] ?? "") === "ProfilPublic") return $this->publicProfile((string) ($url[1] ?? ""));
        if(($url[1] ?? "") === "Signaler" && count($url) === 3) return $this->reportPublic((string) $url[2]);
        if(count($url) > 2) return $this->notFound();
        $user = $this->requireVerifiedUser("Profil");
        $manager = new ProfileManager();
        $profile = $manager->ensureForUser($user);
        $action = strtolower((string) ($url[1] ?? ""));
        if($action === "publier") return $this->publish($manager, $user);
        if($action === "retirer") return $this->unpublish($manager, $user);
        if($action === "annuler") return $this->reset($manager, $profile, $user);
        if($action === "apercu") return $this->preview($profile, $user);
        if($action !== "") return $this->notFound();

        $errors = [];
        $draft = $profile["draft"];
        $slug = (string) ($profile["draft_slug"] ?? "");
        if($this->isPost()) {
            if(!Session::checkCsrf($_POST["csrf"] ?? null)) {
                $errors[] = "La session a expiré, réessaie.";
            } else {
                try {
                    foreach(["avatar", "banner", "background_image", "main_image", "music_cover"] as $field) {
                        $upload = $_FILES[$field] ?? null;
                        if(is_array($upload) && ($upload["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                            $_POST[$field] = ProfileManager::storeUpload((int) $user->get_id(), $upload);
                            if(in_array($field, ["avatar", "banner"], true)) $_POST[$field."_discord"] = "";
                        } else {
                            if(($_POST["remove_".$field] ?? "") === "1") {
                                $_POST[$field] = "";
                                if(in_array($field, ["avatar", "banner"], true)) $_POST[$field."_discord"] = "";
                                continue;
                            }
                            $rawExisting = $_POST[$field] ?? "";
                            $existing = is_string($rawExisting) ? trim($rawExisting) : "";
                            if($existing !== "" && strpos($existing, "uploads/profiles/".(int) $user->get_id()."/") !== 0) $_POST[$field] = (string) ($draft[$field] ?? "");
                        }
                    }
                    $slugInput = $_POST["slug"] ?? "";
                    $profile = $manager->saveDraft((int) $user->get_id(), is_string($slugInput) ? $slugInput : "", $_POST);
                    Session::flash("success", "Ton profil a été enregistré en brouillon.");
                    functions::redirectTo("Profil");
                } catch(InvalidArgumentException $e) { $errors[] = $e->getMessage(); }
                  catch(Throwable $e) { error_log("SpxrxDesign profil save: ".$e->getMessage()); $errors[] = "Enregistrement impossible. Réessaie."; }
                $slugInput = $_POST["slug"] ?? $slug;
                $slug = is_string($slugInput) ? $slugInput : $slug;
            }
        }
        $stats = $manager->stats((int) $profile["id"]);
        $this->renderClient("Profil", [
            "profile" => $profile, "draft" => $draft, "slug" => $slug, "errors" => $errors, "stats" => $stats,
            "discord" => DiscordLogin::cardFor((int) $user->get_id()), "publicUrl" => !empty($profile["is_published"]) && empty($profile["is_hidden"]) ? functions::url((string) $profile["slug"]) : null,
        ], "Mon profil", "profil");
    }

    private function publish(ProfileManager $manager, User $user) {
        if(!$this->isPost()) { http_response_code(405); return $this->notFound(); }
        if(!Session::checkCsrf($_POST["csrf"] ?? null)) { Session::flash("error", "La session a expiré, réessaie."); return functions::redirectTo("Profil"); }
        try {
            $slug = $manager->publish((int) $user->get_id());
            Session::flash("success", "Ton profil est maintenant publié.");
            functions::redirectTo($slug);
        } catch(InvalidArgumentException $e) { Session::flash("error", $e->getMessage()); }
          catch(Throwable $e) { error_log("SpxrxDesign profil publish: ".$e->getMessage()); Session::flash("error", "Publication impossible. Réessaie."); }
        functions::redirectTo("Profil");
    }

    private function unpublish(ProfileManager $manager, User $user) {
        if(!$this->isPost()) { http_response_code(405); return $this->notFound(); }
        if(!Session::checkCsrf($_POST["csrf"] ?? null)) { Session::flash("error", "La session a expiré, réessaie."); return functions::redirectTo("Profil"); }
        if($manager->unpublish((int) $user->get_id())) Session::flash("success", "Ton profil n'est plus public.");
        else Session::flash("error", "Ton profil n'est pas publié.");
        functions::redirectTo("Profil");
    }

    private function reset(ProfileManager $manager, array $profile, User $user) {
        if(!$this->isPost()) { http_response_code(405); return $this->notFound(); }
        if(!Session::checkCsrf($_POST["csrf"] ?? null)) { Session::flash("error", "La session a expiré, réessaie."); return functions::redirectTo("Profil"); }
        if(empty($profile["is_published"])) Session::flash("error", "Aucune version publiée à restaurer.");
        else { $manager->resetDraft((int) $user->get_id()); Session::flash("success", "La dernière version publiée a été restaurée dans ton brouillon."); }
        functions::redirectTo("Profil");
    }

    private function preview(array $profile, User $user) {
        if(($_SERVER["REQUEST_METHOD"] ?? "GET") !== "GET") { http_response_code(405); return $this->notFound(); }
        header("X-Robots-Tag: noindex, nofollow");
        $this->render("ProfilPublic", [
            "profileData" => $profile["draft"], "profileSlug" => (string) $profile["draft_slug"], "preview" => true,
            "discord" => DiscordLogin::cardFor((int) $user->get_id()), "profileId" => (int) $profile["id"], "noindex" => true,
        ], functions::t("Aperçu du profil"), "profil");
    }

    private function reportPublic(string $slug) {
        if(!$this->isPost()) { http_response_code(405); return $this->notFound(); }
        if(!Session::checkCsrf($_POST["csrf"] ?? null)) {
            Session::flash("error", "La session a expiré, réessaie.");
            return functions::redirectTo($slug);
        }
        if(!ProfileManager::validSlug($slug)) return $this->notFound();
        $manager = new ProfileManager();
        $profile = $manager->bySlug($slug);
        if(!$profile || !empty($profile["redirect_slug"])) return $this->notFound();
        try {
            $reason = is_string($_POST["reason"] ?? null) ? $_POST["reason"] : "";
            $manager->report((int) $profile["id"], $reason);
            Session::flash("success", "Merci, ton signalement a été transmis à l'équipe.");
        } catch(InvalidArgumentException $e) { Session::flash("error", $e->getMessage()); }
          catch(Throwable $e) { error_log("SpxrxDesign profile report: ".$e->getMessage()); Session::flash("error", "Impossible d'envoyer le signalement."); }
        functions::redirectTo($slug);
    }

    private function publicProfile(string $slug) {
        if(!ProfileManager::validSlug($slug)) return $this->notFound();
        $manager = new ProfileManager();
        $profile = $manager->bySlug($slug);
        if(!$profile) return $this->notFound();
        if(!empty($profile["redirect_slug"])) {
            header("Location: ".functions::url((string) $profile["redirect_slug"]), true, 301);
            exit;
        }
        $owner = Session::user();
        $isOwner = $owner && (int) $owner["id"] === (int) $profile["user_id"];
        $manager->recordVisit((int) $profile["id"], (bool) $isOwner);
        $discord = DiscordLogin::cardFor((int) $profile["user_id"]);
        $this->render("ProfilPublic", [
            "profileData" => $profile["published_data"], "profileSlug" => $slug, "profileOwnerName" => (string) ($profile["owner_name"] ?? ""), "preview" => false,
            "discord" => $discord, "profileId" => (int) $profile["id"], "metaDescription" => (string) ($profile["published_data"]["bio"] ?? ""),
        ], trim((string) ($profile["published_data"]["display_name"] ?? "")) ?: "@".$slug, "profil");
    }
}
