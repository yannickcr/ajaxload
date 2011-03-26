<?php
	// If you move the read and write files, change the LIB_GIF_DIR
	define('LIB_GIF_DIR', 	'librairies/');
/******************************************************************************
 ** GD Wrapper
 **/
 	define('LIB_GIF_VERSION',	'0.9');
 	/**
 	 * Read GIF image from file
 	 * @param $filename file to read
 	 * Note : this function use a temporary file. Directory must be writeable
 	 */
	function my_imageCreateFromGif($filename)
	{
		if (!function_exists('imagecreatefromgif'))
		{
			include_once(LIB_GIF_DIR.'gif_read.php');
			$gif = gif_loadFile($filename);
			$tmp_file = uniqid('_gif_');
			gif_outputAsPng($gif, $tmp_file );
			$im = imageCreateFromPng($tmp_file);
			unlink($tmp_file);
			return $im;
		}
		else
		{
			return imageCreateFromGif($filename);
		}
	}
	
	function my_reduceColor(&$image, $dither, $ncolors)
	{
		// Recreate the palette
		$im_ncolors = imagecolorstotal($image);		
		if (function_exists('imageistruecolor') && (imageistruecolor($image) || $im_ncolors != $ncolors ) )
		{
			imagetruecolortopalette($image, $dither, $ncolors);
			return true;
		}

		if ($im_ncolors === 0 || $im_ncolors != $ncolors)
		{
			// if we are still in true color, we use the 16x16 hack to convert to 256 colors
			// I found this trick on www.php.net/???dontremember
			$x = imagesx($image);
			$y = imagesy($image);			
			$tmp_im = imagecreatetruecolor(16, 16);
			imagecopyresized($tmp_im, $image, 0,0, 0,0, 16,16, $x, $y);
			$tmp2 = imagecreate($x, $y);
			for($i = 1; $i < 16; $i++)
			{
				for ($j = 1; $j < 16 ; $j++)
				{
					$rvb = imagecolorat($tmp_im, $j, $i);
					imagecolorallocate($tmp2, ($rvb >> 16) & 0xFF, ($rvb >> 8) & 0xFF, $rvb & 0xFF);
				}
			}
			imagedestroy($tmp_im);
			imagecopy($tmp2, $image, 0,0, 0,0, $x, $y);
			$image = $tmp2;
			$ncolors = imagecolorstotal($image);
		}
		return true;			
	}
	
	/**
	 * Output image to browser or file
	 * @see http://fr.php.net/imagegif
	 * @param $image ressoure
	 * @param $filename : false to render to stdout, or the filename to write GIF
	 * @param $dither : if $image is truecolor, dithering is used to reduce colors
	 * @param $ncolors : number of colors
	 * @param $transparent_color : index of the transparent color (-1 : none)
	 */
	function my_ImageGif($image, $filename = false, $dither = false, $ncolors = 256, $transparent_color = -1)
	{
		include_once(LIB_GIF_DIR.'gif_write.php');
		if ($filename === false)
			$filename = 'php://stdout';
		my_reduceColor($image, $dither, $ncolors);
		$ncolors = imagecolorstotal($image);
		$x = imagesx($image);
		$y = imagesy($image);		
		if (GIF_Create($filename, $x, $y, $ncolors, BitsNeeded($ncolors)) === false)
		{
			return false;
		}
		for($c = 0; $c < $ncolors; $c++)
		{
			$rvb = imagecolorsforindex($image, $c);
			GIF_SetColor($c, 0 + $rvb['red'], 0 + $rvb['green'], 0 + $rvb['blue']);
		}		
		if ($transparent_color !== -1)
			GIF_SetTransparent($transparent_color);
		GIF_CompressImage(0,0, $x, $y, 'gif_getpixel', $image);
		
		GIF_Close();
	}

	/**
	 * Output an animated image to browser or file
	 * @see http://fr.php.net/imagegif
	 * @param $array_of_image an array of GD ressoure
	 *    all the image must be palletted, with the same pallette.
	 * @param $filename : false to render to stdout, or the filename to write GIF
	 * @param $dither : if $image is truecolor, dithering is used to reduce colors
	 * @param $ncolors : number of colors
	 * @param $transparent_color : index of the transparent color (-1 : none)
	 * @param $loop : number of loop (0 : infinite)
	 * @param $delays : 
	 *    if int : same delay beetween all frames.
	 *    if array of int : specified delay beetween frame (must have the same size as array_of_image)
	 */
	function my_ImageGifAnimated(&$array_of_image, $filename = false, $dither = false, $ncolors = 256, $transparent_color = -1, $loop = 0, $delays)
	{
		if (!is_array($array_of_image))
		{
			die('my_ImageGifAnimated() array_of_image is not an array of GD ressource');
		}
		else
		{
			if ($filename === false)
				$filename = 'php://stdout';
			
			$first_im = $array_of_image[0];
			$ncolors = imagecolorstotal($first_im);
			if ($ncolors === 0)
			{
				die('my_ImageGifAnimated() first image is not palletted');
			}
			if($transparent_color !== -1) include_once('gif_write_trans.php');
			else include_once('gif_write_notrans.php');
			
			$x = imagesx($first_im);
			$y = imagesy($first_im);
			if (GIF_CreateAnimated($filename, $x, $y, $ncolors, 8) === false)
			{
				return false;
			}
			for($c = 0; $c < $ncolors; $c++)
			{
				$rvb = imagecolorsforindex($first_im, $c);
				GIF_SetColor($c, 0 + $rvb['red'], 0 + $rvb['green'], 0 + $rvb['blue']);
			}
			if ($transparent_color !== -1)
				GIF_SetTransparent($transparent_color);
			$i = 0;
			if (is_array($delays))
			{
				if (count($delays) !== count($array_of_image))
					die('my_ImageGifAnimated() array of delays has not the same size as array_of_image');
			}
			foreach($array_of_image as $k=>$image)
			{
				if (is_array($delays))
					$delay = $delays[$k] + 0;
				else
					$delay = $delays;
				GIF_CompressImageAnimated(0,0, $x, $y, 'gif_getpixel', $image, $i, $loop, $delay );
				$i++;
			}			
			GIF_Close();
		}
	}

?>