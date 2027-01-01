<?php
if(isset($_SERVER['HTTP_REFERER'])){
  $referer = $_SERVER['HTTP_REFERER'];
  $referer = explode('/', $referer);
  $referer = $referer[2];
  if ($referer != 'www.ajaxload.info' && $referer != 'ajaxload.info') die();
}

//require_once('librairies/class.mysql.php');
//$sql = new Sql();

$colors=explode('/',strtolower($_GET['colors']));

$c1=$colors[0].$colors[1].$colors[2];
$c2=$colors[3].$colors[4].$colors[5];

$type=(int)$_GET['type'];
$trans=(bool)$_GET['trans'];
$trans=($trans)?0:-1;

if(!file_exists('matrices/'.$type.'.php')) return $type;

//if(strlen($c1)!=6 || strlen($c2)!=6) exit();

$color1=array(hexdec($colors[0]),hexdec($colors[1]),hexdec($colors[2]));
$color2=array(hexdec($colors[3]),hexdec($colors[4]),hexdec($colors[5]));

include_once('librairies/images.php');
include_once('librairies/lib_gif.php');

$file= imageName($color1,$color2,$type,$trans);
$filepath= 'cache/'.$colors[0].'/'.$colors[1].'/'.$colors[2].'/'.$colors[3].'/'.$colors[4].'/'.$colors[5].'/'.$file;



// Vérification de l'existance du dossier
if(isset($_GET['top'])) {
	$dir=explode('/',$filepath);
	$tmp=$dir[0];
	for($i=1;isset($dir[$i]);$i++) {
		if(!is_dir($tmp)) mkdir($tmp,0777);
		$tmp.="/".$dir[$i];
	}
	if(file_exists($filepath)) {
		header('Content-Type:image/gif');
		echo file_get_contents($filepath);
		exit();
	}
} else $filepath=false;


// Création de l'image
if(!isset($dl)) header('Content-Type:image/gif');

$matrice=file_get_contents('matrices/'.$type.'.php');
eval('$matrice='.$matrice.';');
	
if(!isset($matrice['infos'][3])) $matrice['infos'][3]=10;	// PATCH

define('DELAY',$matrice['infos'][3]);

$gif = createImages($color1,$color2,$matrice);
my_ImageGifAnimated($gif, $filepath, true, 256, $trans, 0, $matrice['infos'][3]);
if($filepath!==false) echo file_get_contents($filepath);

if(!isset($dl) && !isset($_GET['top'])) update('gen',$c1."-".$c2."-".$file);
//update('dl',$c1."-".$c2."-".$file);

