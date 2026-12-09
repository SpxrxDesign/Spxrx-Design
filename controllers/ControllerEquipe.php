<?php
class ControllerEquipe extends Controller {
    public function __construct(array $url) {
        if(count($url)>1) return $this->notFound();
        $en=functions::lang()==='en';
        $this->render('Equipe',['teams'=>Showcase::teams(),'metaDescription'=>$en ? 'Discover the teams SpxrxDesign has worked with and explore their visual identities, banners and match graphics.' : 'Découvre les équipes avec lesquelles SpxrxDesign a travaillé : identités visuelles, bannières et affiches de match.'], $en?'Teams & collaborations':'Équipes et collaborations','Equipe');
    }
}
