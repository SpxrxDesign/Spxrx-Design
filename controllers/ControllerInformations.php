<?php
class ControllerInformations extends Controller {
 public function __construct(array $url) {
  $key=ucfirst(strtolower($url[1]??''));
  if(count($url)!==2 || !isset(Publication::DOCUMENTS[$key])) return $this->notFound();
  $config=Publication::config(); $en=functions::lang()==='en'; $title=Publication::DOCUMENTS[$key][$en?1:0];
  $descriptions=['Confidentialite'=>['Données des demandes, comptes, messages et statistiques : découvre leur utilisation et les contacts utiles.','Learn how request details, accounts, messages and audience data are used.'],'Conditions'=>['Informations sur les commandes de créations graphiques, les prestations et les modalités proposées par SpxrxDesign.','Information about graphic design orders, services and terms offered by SpxrxDesign.'],'Mentions'=>['Retrouve les informations de l’éditeur et de l’hébergement du site SpxrxDesign.','Publisher and hosting information for the SpxrxDesign website.'],'Cookies'=>['Comprends les cookies et les préférences de SpxrxDesign et choisis la mesure d’audience facultative.','Understand SpxrxDesign cookies and preferences and choose whether to enable optional audience measurement.']];
  $this->render('Informations',['document'=>$key,'config'=>$config,'documentTitle'=>$title,'noindex'=>empty($config['ready']),'metaDescription'=>$descriptions[$key][$en?1:0]],$title,'');
 }
}
