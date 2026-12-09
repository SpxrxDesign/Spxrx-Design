<?php
class ControllerFaq extends Controller {
 public function __construct(array $url) {
  if(count($url)>1) return $this->notFound();
  $en=functions::lang()==='en';
  $this->render('Faq',['metaDescription'=>$en?'Questions about ordering graphics, revisions, deliverables and the client area.':'Les réponses aux questions sur les commandes de visuels, les retouches, les livrables et l’espace client.'],$en?'Frequently asked questions':'Questions fréquentes','');
 }
}
