<?php
$c1=eregi_replace('[^0-9ABCDEF]','',strtolower($_POST['color1']));
$c2=eregi_replace('[^0-9ABCDEF]','',strtolower($_POST['color2']));

$type=(int)$_POST['type'];
$trans=(isset($_POST['trans'])?-1:0);

if(strlen($c1)==3) {
	$c1=$c1[0].$c1[0].$c1[1].$c1[1].$c1[2].$c1[2];
}
if(strlen($c2)==3) {
	$c2=$c2[0].$c2[0].$c2[1].$c2[1].$c2[2].$c2[2];
}


if(strlen($c1)==6 && strlen($c2)==6 && file_exists('matrices/'.$type.'.php')) {
	$color1=array(hexdec($c1[0].$c1[1]),hexdec($c1[2].$c1[3]),hexdec($c1[4].$c1[5]));
	$color2=array(hexdec($c2[0].$c2[1]),hexdec($c2[2].$c2[3]),hexdec($c2[4].$c2[5]));
	
	//include_once('librairies/images.php');
	include_once('librairies/lib_gif.php');
	
	$file= imageName($color1,$color2,$type,$trans);
	$filepath= 'cache/'.$c1[0].$c1[1].'/'.$c1[2].$c1[3].'/'.$c1[4].$c1[5].'/'.$c2[0].$c2[1].'/'.$c2[2].$c2[3].'/'.$c2[4].$c2[5].'/'.$file;

	// Vérification de l'existance du dossier
	/*$dir=explode('/',$filepath);
	$tmp=$dir[0];
	for($i=1;isset($dir[$i]);$i++) {
		if(!is_dir($tmp)) mkdir($tmp,0777);
		$tmp.="/".$dir[$i];
	}
	
	// Vérification de l'existance de l'image
	if(!file_exists($filepath)) {
	
		$matrice=file_get_contents('matrices/'.$type.'.php');
		eval('$matrice='.$matrice.';');
		
		if(!isset($matrice['infos'][3])) $matrice['infos'][3]=10;	// PATCH
	
		$gif = createImages($color1,$color2,$matrice);	
		my_ImageGifAnimated($gif, $filepath, true, 256, $trans, 0, $matrice['infos'][3]);
	}*/
	
	update('gen',$c1."-".$c2."-".$file);
	//update('dl',$c1."-".$c2."-".$file);
	$submit=true;
} else $error=true;
?>
