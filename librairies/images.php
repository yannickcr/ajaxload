<?php
function createImages($color1,$color2,$matrice) {
	$anim=array();
		
	for($i=0;$i<$matrice['infos'][2];$i++) {
	
		$im=imagecreate($matrice['infos'][0],$matrice['infos'][1]);
		
		$back = imagecolorallocate($im, $color1[0], $color1[1], $color1[2]);
		imagefilledrectangle($im, 0, 0, 16, 16, $back);
		$color = imagecolorallocate($im, $color2[0], $color2[1], $color2[2]);
		
		createDot($im,0,0,$color,$matrice[$i],$matrice['index']);
		
		$anim[]=$im;
	}
	return $anim;
}

function createDot(&$im,$x,$y,&$color,$m,$index) {
	global $color1;
	
	foreach($index as $val) {
		$alpha[$val]=imageColorAlpha($im,$color,$val);
	}

	foreach($m as $line=>$val) {
		foreach($val as $pixel=>$col) {
			imagesetpixel($im,$line,$pixel,$alpha[$col]);
		}
	}
}

function imageColorAlpha($im,$color,$alpha) {
	global $color1;
	
	$base = imagecolorsforindex($im, $color);
	$tmp=imagecreatetruecolor(1,1);
	$back = imagecolorallocate($tmp, $color1[0], $color1[1], $color1[2]);
	imagefilledrectangle($tmp, 0, 0, 1, 1, $back);
	$tmpcolor = imagecolorallocatealpha($tmp,$base['red'],$base['green'],$base['blue'],$alpha);
	imagesetpixel($tmp,0,0,$tmpcolor);
	$rgb=imagecolorat($tmp,0,0);
	$r = ($rgb >> 16) & 0xFF;
	$g = ($rgb >> 8) & 0xFF;
	$b = $rgb & 0xFF;
	$color=imagecolorallocate($im, $r, $g, $b);
	return $color;
}

function imageName($color1,$color2,$type,$trans) {
	$name=$type.'-'.(($trans)?1:0);
	return $name.'.gif';
}

function update($type,$label) {
	global $sql;
	$label= strtolower($label);
	$sql->query('UPDATE count SET '.$type.'='.$type.'+1,total=total+1');
	$nb=$sql->numRows($sql->query('SELECT * FROM top WHERE nom="'.$label.'"'));
	if($nb==0) $sql->query('INSERT INTO top VALUES ("'.$label.'",1)');
	else $sql->query('UPDATE top SET nb=nb+1 WHERE nom="'.$label.'"');
}

function read($type) {
	global $sql;
	return 0;
	$info=$sql->fetchAssoc($res=$sql->query('SELECT total FROM count'));
	return $info['total'];
}

function getTop10() {
	global $sql;
	
	$res=$sql->query('
		SELECT 
			nom,nb 
		FROM 
			top 
		WHERE 
			nom NOT LIKE "FFFFFF-000000-%" &&
			nom NOT LIKE "000000-FFFFFF-%"
		GROUP BY nom
		ORDER BY nb DESC LIMIT 0,20
	');
	return $res;
}

function getTotal() {
	global $sql;
	return 0;
	$info=$sql->fetchAssoc($sql->query('SELECT total FROM count'));
	return $info['total'];
}
?>