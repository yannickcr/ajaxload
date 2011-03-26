<?php
require_once('librairies/class.mysql.php');
$sql = new Sql();

if(!isset($_GET['img'])) return false;
//Va chier sac &agrave; merde ! / Go burn in hell mother fucker !
if(!preg_match('/^cache\/([a-fA-F0-9\/]{17})\/([0-9]+)\-([0-9])\.gif$/',$_GET['img'])) die();

include_once('librairies/images.php');

$tmp=explode('/',$_GET['img']);
$img = $tmp[1].$tmp[2].$tmp[3].'-'.$tmp[4].$tmp[5].$tmp[6].'-'.$tmp[7];

list($_GET['type'],$_GET['trans']) = explode('-',$tmp[7]);

$_GET['trans'] = (int)$_GET['trans'];

unset($tmp[0],$tmp[7]);

$_GET['colors'] = implode('/',$tmp);

$dl = true;

ob_start();
require('generate.php');
$contenu = ob_get_contents();
ob_end_clean();

$nomdufichier    = "ajax-loader.gif";
$tailledufichier = strlen($contenu);

@ini_set('zlib.output_compression','Off');

/*
header('Pragma: public');
header('Last-Modified: '.gmdate('D, d M Y H:i:s').' GMT');
header('Cache-Control: must-revalidate, pre-check=0, post-check=0, max-age=0');

header('Content-Type: application/force-download; name="'.$nomdufichier.'"');

header('Content-Tranfer-Encoding: image/gif'."\n");

header('Content-Disposition: attachement; filename="'.$nomdufichier.'"');

header('Content-Length: '.$tailledufichier);
*/


header('Pragma: public');
header('Last-Modified: '.gmdate('D, d M Y H:i:s').' GMT');
header('Cache-Control: must-revalidate, pre-check=0, post-check=0, max-age=0');

header("Content-Type: application/force-download\n");

header('Content-Tranfer-Encoding: image/gif'."\n");

header('Content-Disposition: attachment; filename="'.$nomdufichier.'"');
header('Content-Length: '.$tailledufichier);

echo $contenu;
exit();
?>