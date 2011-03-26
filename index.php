<?php
require_once('librairies/class.mysql.php');
$sql = new Sql();
error_reporting(0);
$submit=false;
$error='';
require('librairies/images.php');
// Ho shit ! No JS :(
if(isset($_POST['color1'],$_POST['color2'],$_POST['type'])) require_once('generate-no-js.php');
    
if($submit==true) {
    $c1=' style="background-color:#'.$c1.'"';
    $down='<a id="downloadit" href="download.php?img='.$filepath.'">Download it</a>';
    $file='<img src="'.$filepath.'" alt="Activity indicator" />';
    $color1=$_POST['color1'];
    $color2=$_POST['color2'];
    $in='in';
    
    $j=1;
    if ($handle = opendir('matrices')) {
        while (false !== ($m = readdir($handle))) {
            if ($m != "." && $m != "..") $j++;
        }
        closedir($handle);
    }

    for($i=1;$i<$j;$i++) $s[$i]='';
    
    $s[$_POST['type']]=' selected="selected"';
    if(isset($_POST['trans'])) $trans = ' checked="checked"';
    else $trans = '';
} else {
    $c1=$down=$in='';
    $file='<p>Create easily your own ajax loader icon :</p>
   <ol>
    <li>Select the type of indicator you want</li>
    <li>Enter the background code color you want<br />
     (tick "Transparent background" if you don\'t want one</li>
    <li>Enter the foreground code color you want</li>
   </ol>
   <p>Press "Generate it"</p>';
    $color1='FFFFFF';
    $color2='000000';

    $j=1;
    if ($handle = opendir('matrices')) {
        while (false !== ($m = readdir($handle))) {
            if ($m != "." && $m != "..") $j++;
        }
        closedir($handle);
    }

    for($i=1;$i<$j;$i++) $s[$i]='';

    if($error==true) {
        $color1=$_POST['color1'];
        $color2=$_POST['color2'];
        $s[$_POST['type']]=' selected="selected"';
        $error='<span id="error">You must enter 2 hexadecimal numbers (ex: #CC0000 and #00FF00)</span>';
    }
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<title>Ajaxload - Ajax loading gif generator</title>
<meta name="description" content="Ajaxload - Ajax loading gif generator" />
<link href="css/styles.css" rel="stylesheet" media="screen" />
<!--[if IE]><link href="css/styles_ie.css" rel="stylesheet" media="screen" /><![endif]-->
<script type="text/javascript" src="js/domel.js"></script>
<script type="text/javascript" src="js/script.js"></script>
<script type="text/javascript" src="js/color-picker.js"></script>
</head>
<body>
<div id="content">
  <h1>Ajaxload</h1>
  <span id="hey">(Beta) &lt;- Hey ! This service is Web 2.0</span>
  <form action="#preview" id="generator" method="post">
    <fieldset>
    <h2>Generator</h2>
    <div id="color-picker"></div>
    <img id="indicator" src="images/indicator.gif" alt="Loading..." />
    <p>
      <label for="type">Indicator type :</label>
      <select id="type" name="type">
        <option value="1"<?php echo $s[1]; ?>>Circle ball</option>
        <option value="2"<?php echo $s[2]; ?>>Indicator</option>
        <option value="3"<?php echo $s[3]; ?>>Kit</option>
        <option value="4"<?php echo $s[4]; ?>>Arrows</option>
        <option value="5"<?php echo $s[5]; ?>>Indicator Big</option>
        <option value="6"<?php echo $s[6]; ?>>Snake</option>
        <option value="7"<?php echo $s[7]; ?>>Bouncing ball</option>
        <option value="8"<?php echo $s[8]; ?>>Bar</option>
        <option value="9"<?php echo $s[9]; ?>>Bar 2</option>
        <option value="10"<?php echo $s[11]; ?>>Bar 3</option>
        <option value="11"<?php echo $s[10]; ?>>Circling ball</option>
        <option value="12"<?php echo $s[12]; ?>>Hypnotize</option>
        <option value="13"<?php echo $s[13]; ?>>Wheel</option>
        <option value="14"<?php echo $s[14]; ?>>Expanding Circle</option>
        <option value="15"<?php echo $s[15]; ?>>Radar</option>
        <option value="16"<?php echo $s[16]; ?>>Refresh</option>
        <option value="17"<?php echo $s[17]; ?>>Flower</option>
        <option value="18"<?php echo $s[18]; ?>>Squares</option>
        <option value="19"<?php echo $s[19]; ?>>Circle Thickbox</option>
        <option value="20"<?php echo $s[20]; ?>>Big Roller</option>
        <option value="21"<?php echo $s[21]; ?>>Wheel Throbber</option>
        <option value="22"<?php echo $s[22]; ?>>Smallwait</option>
        <option value="23"<?php echo $s[23]; ?>>3D Rotation</option>
        <option value="24"<?php echo $s[24]; ?>>Indicator lite</option>
        <option value="25"<?php echo $s[25]; ?>>Squares Circle</option>
        <option value="26"<?php echo $s[26]; ?>>Big Snake</option>
        <option value="27"<?php echo $s[27]; ?>>Big Circle ball</option>
        <option value="28"<?php echo $s[28]; ?>>Roller</option>
        <option value="29"<?php echo $s[29]; ?>>Drip Circle</option>
        <option value="30"<?php echo $s[30]; ?>>Indicator Big 2</option>
        <option value="31"<?php echo $s[31]; ?>>Big Flower</option>
        <option value="32"<?php echo $s[32]; ?>>Clock</option>
        <option value="33"<?php echo $s[33]; ?>>Bar Circle</option>
        <option value="34"<?php echo $s[34]; ?>>Pik</option>
        <option value="35"<?php echo $s[35]; ?>>Pk</option>
      </select>
    </p>
    <p>
      <label class="sort" for="color1">Background color :</label>
      <span>#</span>
      <input type="text" id="color1" name="color1" class="color" value="<?php echo $color1; ?>" />
    </p>
    <p>
      <input type="checkbox" name="trans" id="trans" value="1"<?php echo $trans; ?> />
      <label class="after" for="trans">Transparent background</label>
    </p>
    <p>
      <label class="sort" for="color2">Foreground color :</label>
      <span>#</span>
      <input type="text" id="color2" name="color2" class="color" value="<?php echo $color2; ?>" />
    </p>
    <input type="image" id="generateit" src="images/generate.gif" alt="Generate it" />
    </fieldset>
  </form>
  <div id="advertisement">
    <div id="adsense">
      <h2>Advertisement</h2>
      <script type="text/javascript" src="http://pagead2.googlesyndication.com/pagead/show_ads.js"></script>
    </div>
  </div>
  <div id="preview"<?php echo $c1; ?>>
    <div id="previewinner">
      <h2>Preview</h2>
      <div id="loader<?php echo $in; ?>"><?php echo $file; ?></div>
      <?php echo $down; ?> </div>
  </div>
  <div id="top10">
    <div id="top10inner">
      <h2>Top10</h2>
      <ol>
        <?php
          $top=getTop10();
          for($i=0;$i<10;$i++) {
          
          $img=$sql->fetchAssoc($top);
          
          $tmp = explode('-',$img['nom']);
          if($tmp[0]==$tmp[1]) { $i--; continue; }
          
          $t[0] = chunk_split($tmp[0],"2","/");
          $t[1] = chunk_split($tmp[1],"2","/");
        
          $img['nom'] = $t[0].$t[1].$tmp[2].'-'.$tmp[3];
        ?>
        <li title="Generated <?php echo $img['nb']; ?> time<?php if($img['nb']>1) echo 's'; ?>"><a style="background:#<?php echo $tmp[0]; ?>;" href="download.php?img=cache/<?php echo $img['nom'] ; ?>"><img src="top/<?php echo $img['nom'] ; ?>" alt="activity indicator" /></a></li>
      <?php } ?>
      </ol>
    </div>
  </div>
  <div id="footer">
    <ul>
      <li>Code : <a href="http://blog.k1der.net/country">Country</a> (<a href="http://www.k1der.net/blog/country/contact">Contact</a>)</li>
      <li>Design : <a href="http://www.kath.fr">Kath</a></li>
      <li>Already <?php echo getTotal(); ?> gifs served</li>
    </ul>
    <script type="text/javascript" src="http://include.reinvigorate.net/re_.js"></script>
    <script type="text/javascript">
        re_("h1n34-7dp787fy5u");
    </script>
  </div>
<?php echo $error; ?></div>
</body>
</html>
