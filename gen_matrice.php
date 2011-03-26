<?php
$color1=array(255,255,255);

$imageName = 'img';
$imageNum = 8;
$imageSpeed = 5;
$images=array();
for($i=1;$i<=$imageNum;$i++) {

	$z=($i<10)?'0':'';

	$images[]=$imageName.$z.$i.'.gif';
}


//$images=array('indicator01.gif','indicator02.gif','indicator03.gif','indicator04.gif','indicator05.gif','indicator06.gif','indicator07.gif','indicator08.gif','indicator09.gif','indicator10.gif','indicator11.gif','indicator12.gif');


$matrice=createMatrice($images);
file_put_contents('39.php',var_export($matrice,true));
echo "Fini";
exit();

function createMatrice($images) {
	global $color1,$imageSpeed;
	$index=array();
	foreach($images as $k=>$image) {
		$tmp=imagecreatefromgif($image);
		$x=imagesx($tmp);
		$y=imagesy($tmp);
		
		$im=imagecreatetruecolor($x,$y);
		$back = imagecolorallocate($im, $color1[0], $color1[1], $color1[2]);
		imagefilledrectangle($im, 0, 0, $x, $y, $back);
		
		$color = imagecolorallocate($im,0,0,0);
		imagecopyresampled($im, $tmp, 0,0,0,0,$x,$y,$x,$y);
		
		for($i=0;$i<$x;$i++) {
			for($j=0;$j<$y;$j++) {
				$col=getPixelColor($im,$i,$j);
				$col=imageColorAlpha($im,$color,$col);
				if($col!=127) {
					if(!in_array($col,$index)) $index[]=$col;
					$matrice[$k][$i][$j]=$col;
				}
			}
		}
	}
	$matrice['infos']=array($x,$y,count($matrice),$imageSpeed);
	$matrice['index']=$index;
	return $matrice;
}

function getPixelColor($im,$x,$y) {
	$rgb=imagecolorat($im,$x,$y);
	$r = ($rgb >> 16) & 0xFF;
	$g = ($rgb >> 8) & 0xFF;
	$b = $rgb & 0xFF;
	return $rgb;
}

function imageColorAlpha($im,$color,$col) {
	global $color1;
	
	$rgb=0;
	for($i=0;$i<127 && $rgb<$col;$i++) {
		$base = imagecolorsforindex($im, $color);
		$tmp=imagecreatetruecolor(1,1);
		$back = imagecolorallocate($tmp, $color1[0], $color1[1], $color1[2]);
		imagefilledrectangle($tmp, 0, 0, 1, 1, $back);
	
		$tmpcolor = imagecolorallocatealpha($tmp,$base['red'],$base['green'],$base['blue'],$i);
		imagesetpixel($tmp,0,0,$tmpcolor);
		$rgb=imagecolorat($tmp,0,0);

		$r = ($rgb >> 16) & 0xFF;
		$g = ($rgb >> 8) & 0xFF;
		$b = $rgb & 0xFF;
	}
	return $i;
}
?>