<?php
	/**
	* Filename : gif_write.php
	* 08/07/04 - 09:12:50
	* input :
	* description :
	* A librairie to write GIF format, in PHP.
	* It is based on "gifsave.c" available here http://moodle.org/download/mimetex/source/gifsave.c .
	* It is a quick and dirty line-by-line convesion code.
	* Was converted to PHP by Jemore http://jemore.nerim/net 
	* It emulates the ImageGif() GD's functions.
	* See at the end of the code for an example.
	* /!\ This script use a lot of global variables, comming from the orginal program.
	* This script is CPU extensive. Check with your hosting if it fits your needs.   
	*
	* GIF89a animated support. Read http://members.aol.com/royalef/gif89a.txt for spec
	* and http://members.aol.com/royalef/gifabout.htm for comprehensible informations
	*/

// Original gif_save.c header
/**************************************************************************
 *
 *  FILE            gifsave.c
 *
 *  DESCRIPTION     Routines to create a GIF-file. See README for
 *                  a description.
 *
 *                  The functions were originally written using Borland's
 *                  C-compiler on an IBM PC -compatible computer, but they
 *                  are compiled and tested on Linux and SunOS as well.
 *
 *  WRITTEN BY      Sverre H. Huseby <sverrehu@online.no>
 *
 **************************************************************************/
 
	define('GIF_WRITE_VERSION',	'0.9.1');	
	define('GIF_OK',	0);
	define('GIF_ERRCREATE',	1);
	define('GIF_ERRWRITE',	2);
	define('GIF_OUTMEM',	3);

	define('RES_CODES',	2);


	define('MAXBITS', 12);
	define('MAXSTR', (1 << MAXBITS));



	$GIF_OutFile = NULL;	/* file to write to */
	$GIF_Buffer = array_fill(0, 255, 0); // Array of Byte
	$GIF_Index = 0; // int
	$GIF_BitsLeft = 0; //int

	$GIF_NumStrings = 0;
	$GIF_STRING = array(); // the LZW alphabet

	$GIF_BitsPrPrimColor = 0;    /* bits pr primary color */
	$GIF_NumColors = 0;          /* number of colors in color table */
	global $GIF_TransparentColorIndex;
	$GIF_TransparentColorIndex = -1; /* (added by j.forkosh) */
	$GIF_ColorTable = NULL;
	$GIF_ScreenHeight = 0;
	$GIF_ScreenWidth = 0;
	$GIF_ImageHeight = 0;
	$GIF_ImageWidth = 0;
	$GIF_ImageLeft = 0;
	$GIF_ImageTop = 0;
	$GIF_RelPixX = 0;
	$GIF_RelPixY = 0;   /* used by InputByte() -function */
	$GIF_GetPixel = '';//function

	function FileCreate($filename)
	{
		global $GIF_OutFile;
		
		if ($filename === 'php://stdout')
		{
			$GIF_OutFile = true;			
			return GIF_OK;
		}		
		$GIF_OutFile = fopen($filename, 'wb');
		if ($GIF_OutFile === false)
			return GIF_ERRCREATE;
		else
			return GIF_OK;
	}

	function WriteBuff($buf, $len = false)
	{
		if ($len === false) $len = strlen($buf);
		for ($i = 0; $i < $len; $i++)
		{
			$c = $buf[$i];
			WriteByte($c);
		}	
		return GIF_OK;
	}

	function WriteByte($b)
	{
		global $GIF_OutFile;
		
		if (is_int($b))
		{	
			
			if ($GIF_OutFile === true)
				echo chr($b);
			else	
				fputs($GIF_OutFile, chr($b), 1);
		}
		else
		{
			if ($GIF_OutFile === true)
				echo $b;
			else
				fputs($GIF_OutFile, $b, 1);
		}
		
		return GIF_OK;
	}

	function WriteWord($w)
	{
		WriteByte($w & 0x00FF);
		WriteByte($w >> 8);
		return GIF_OK;
	}

	function WriteColorTable($ct, $numcolor)
	{
		for ($i = 0; $i < $numcolor; $i++)
		{
			WriteByte(($ct[$i] & 0xFF0000) >> 16);
			WriteByte(($ct[$i] & 0x00FF00) >>  8);
			WriteByte(($ct[$i] & 0x0000FF)      );
		}
		return GIF_OK;
	}

	function FileClose()
	{
		global $GIF_OutFile;
		if ($GIF_OutFile !== true) {
			@fclose($GIF_OutFile);
		}
	}

/*========================================================================*
 =                                                                        =
 =                      Routines to write a bit-file                      =
 =                                                                        =
 *========================================================================*/

/*-------------------------------------------------------------------------
 *
 *  NAME          InitBitFile
 *
 *  DESCRIPTION   Initiate for using a bitfile. All output is sent to
 *                  the current OutFile using the I/O-routines above.
 */ 
	function InitBitFile()
	{
		global $GIF_Index;
		global $GIF_BitsLeft;
		global $GIF_Buffer;
		$GIF_Buffer[0] = 0;
		$GIF_Index = 0;
		$GIF_BitsLeft = 8;
	}

/*-------------------------------------------------------------------------
 *
 *  NAME          ResetOutBitFile
 *
 *  DESCRIPTION   Tidy up after using a bitfile
 *
 *  RETURNS       0 - OK, -1 - error
 */
	function ResetOutBitFile()
	{
		global $GIF_Index;
		global $GIF_BitsLeft;
		global $GIF_Buffer;

		$numbytes = $GIF_Index + ($GIF_BitsLeft === 8 ? 0 : 1 );
		if ($numbytes > 0)
		{
			WriteByte($numbytes);
			WriteBuff($GIF_Buffer, $numbytes);
			$GIF_Buffer[$GIF_Index = 0] = 0;
			$BitLeft = 0;
		}
		return 0;
	}

/*-------------------------------------------------------------------------
 *
 *  NAME          WriteBits
 *
 *  DESCRIPTION   Put the given number of bits to the outfile.
 *
 *  INPUT         bits    bits to write from (right justified)
 *                numbits number of bits to write
 *
 *  RETURNS       bits written, or -1 on error.
 *
 */
	function WriteBits($bits, $numbits)
	{
		global $GIF_Index;
		global $GIF_BitsLeft;
		global $GIF_Buffer;

		$bitswritten = 0;
		$numbytes = 255;
		do
		{
			if (($GIF_Index === 254 && !$GIF_BitsLeft) || $GIF_Index > 254)
			{
				WriteByte($numbytes);
				WriteBuff($GIF_Buffer, $numbytes);
				$GIF_Buffer[$GIF_Index = 0] = 0;
				$GIF_BitsLeft = 8;
			}
			if ($numbits <= $GIF_BitsLeft)
			{
				$GIF_Buffer[$GIF_Index] = @$GIF_Buffer[$GIF_Index] | ($bits & ((1 << $numbits) - 1)) << (8 - $GIF_BitsLeft);
				$bitswritten += $numbits;
				$GIF_BitsLeft -= $numbits;
				$numbits = 0;
			}
			else
			{
				$GIF_Buffer[$GIF_Index] = @$GIF_Buffer[$GIF_Index] | ($bits & ((1 << $GIF_BitsLeft) - 1)) << (8 - $GIF_BitsLeft);
				$bitswritten += $GIF_BitsLeft;
				$bits >>= $GIF_BitsLeft;
				$numbits -= $GIF_BitsLeft;

				$GIF_Buffer[++$GIF_Index] = 0;
				$GIF_BitsLeft = 8;
			}
		}
		while ($numbits !== 0);
		return $bitswritten;
	}

/*========================================================================*
 =                Routines to maintain an LZW-string table                =
 *========================================================================*/

/*-------------------------------------------------------------------------
 *
 *  NAME          FreeStrtab
 *
 *  DESCRIPTION   Free arrays used in string table routines
 */
function FreeStrtab()
{
	global $GIF_STRING;
	$GIF_STRING = array();	
}

/*-------------------------------------------------------------------------
 *
 *  NAME          AllocStrtab
 *
 *  DESCRIPTION   Allocate arrays used in string table routines
 *
 *  RETURNS       GIF_OK     - OK
 *                GIF_OUTMEM - Out of memory
 */
function AllocStrtab()
{
	global $GIF_STRING;
	FreeStrtab();
	return GIF_OK;
}

/*-------------------------------------------------------------------------
 *
 *  NAME          AddCharString
 *
 *  DESCRIPTION   Add a string consisting of the string of index plus
 *                the byte b.
 *
 *                If a string of length 1 is wanted, the index should
 *                be 0xFFFF.
 *
 *  INPUT         index   index to first part of string, or 0xFFFF is
 *                        only 1 byte is wanted
 *                b       last byte in new string
 *
 *  RETURNS       Index to new string, or 0xFFFF if no more room
 */
function AddCharString($index, $b)
{
	global $GIF_STRING;	
	global $GIF_NumStrings;

	if ($GIF_NumStrings >= MAXSTR)
		return 0xFFFF;
	$hshidx = ($index<<16 | $b);
	if (!isset($GIF_STRING[$hshidx]))
	{
		$GIF_STRING[$hshidx] = $GIF_NumStrings;
		return $GIF_NumStrings++;
	}
	else
	{
		return 0xFFFF;
	}

}


/*-------------------------------------------------------------------------
 *
 *  NAME          FindCharString
 *
 *  DESCRIPTION   Find index of string consisting of the string of index
 *                plus the byte b.
 *
 *                If a string of length 1 is wanted, the index should
 *                be 0xFFFF.
 *
 *  INPUT         index   index to first part of string, or 0xFFFF is
 *                        only 1 byte is wanted
 *                b       last byte in string
 *
 *  RETURNS       Index to string, or 0xFFFF if not found
 */
function FindCharString($index, $b)
{
	global $GIF_STRING;

	if ($index === 0xFFFF)
	{
		return $b;
	}
	else
	{
		$hshidx = ($index<<16 | $b);
		if (isset($GIF_STRING[$hshidx]))
		{
			return $GIF_STRING[$hshidx];
		}
		else
		{
			return 0xFFFF;
		}
	}
	
	die('FindCharString() failed');
}

/*-------------------------------------------------------------------------
 *
 *  NAME          ClearStrtab
 *
 *  DESCRIPTION   Mark the entire table as free, enter the 2**codesize
 *                one-byte strings, and reserve the RES_CODES reserved
 *                codes.
 *
 *  INPUT         codesize
 *                        number of bits to encode one pixel
 */
function ClearStrtab($codesize)
{
	global $GIF_STRING;
	global $GIF_NumStrings;

	$GIF_NumStrings = 0;
	$GIF_STRING = array();
		
	$w = (1 << $codesize) + RES_CODES;
	
	for ($q = 0; $q < $w; $q++)
	{
		AddCharString(0xFFFF, $q);
	}
}

/*========================================================================*
 =                        LZW compression routine                         =
 *========================================================================*/

/*-------------------------------------------------------------------------
 *
 *  NAME          LZW_Compress
 *
 *  DESCRIPTION   Perform LZW compression as specified in the
 *                GIF-standard.
 *
 *  INPUT         codesize
 *                         number of bits needed to represent
 *                         one pixelvalue.
 *                inputbyte
 *                         function that fetches each byte to compress.
 *                         must return -1 when no more bytes.
 *
 *  RETURNS       GIF_OK     - OK
 *                GIF_OUTMEM - Out of memory
 */
function LZW_Compress($codesize, $inputbyte, $getpixel_param)
{
	$c = 0;
	$index = 0;
	$clearcode = $endofinfo = $numbits = $limit = $errcode = 0;
	$prefix = 0xFFFF;

	InitBitFile();

	$clearcode = 1 << $codesize;
	$endofinfo = $clearcode + 1;

	$numbits = $codesize + 1;
	$limit = (1 << $numbits) - 1;

    if (($errcode = AllocStrtab()) !== GIF_OK)
        return $errcode;
    ClearStrtab($codesize);

	WriteBits($clearcode, $numbits);

    while (($c = $inputbyte($getpixel_param)) != -1) {
        /* now perform the packing. check if the prefix + the new
         *  character is a string that exists in the table */
        if (($index = FindCharString($prefix, $c)) != 0xFFFF) {
            /* the string exists in the table. make this string the
             * new prefix.  */
            $prefix = $index;
        } else {
            /* the string does not exist in the table. first write
             * code of the old prefix to the file. */
            WriteBits($prefix, $numbits);

            /* add the new string (the prefix + the new character) to
             * the stringtable */
            if (AddCharString($prefix, $c) > $limit) {
                if (++$numbits > 12) {
                    WriteBits($clearcode, $numbits - 1);
                    ClearStrtab($codesize);
                    $numbits = $codesize + 1;
                }
                $limit = (1 << $numbits) - 1;
            }

            /* set prefix to a string containing only the character
             * read. since all possible one-character strings exists
             * int the table, there's no need to check if it is found. */
            $prefix = $c;
        }        
    }

    /* end of info is reached. write last prefix. */
    if ($prefix !== 0xFFFF)
        WriteBits($prefix, $numbits);

    /* erite end of info -mark, flush the buffer, and tidy up */
    WriteBits($endofinfo, $numbits);
    ResetOutBitFile();
    FreeStrtab();

    return GIF_OK;

}


/*========================================================================*
 =                              Other routines                            =
 *========================================================================*/

/*-------------------------------------------------------------------------
 *
 *  NAME          BitsNeeded
 *
 *  DESCRIPTION   Calculates number of bits needed to store numbers
 *                between 0 and n - 1
 *
 *  INPUT         n       number of numbers to store (0 to n - 1)
 *
 *  RETURNS       Number of bits needed
 */
function BitsNeeded($n)
{
    $ret = 1;

    if (!$n--)
        return 0;
    while ($n >>= 1)
        ++$ret;
    return $ret;
}

/*-------------------------------------------------------------------------
 *
 *  NAME          InputByte
 *
 *  DESCRIPTION   Get next pixel from image. Called by the
 *                LZW_Compress()-function
 *  INPUT         getpixel_param  a parameter sended to the callback function
 *  RETURNS       Next pixelvalue, or -1 if no more pixels
 */
function InputByte($getpixel_param)
{
	global $GIF_RelPixY;
	global $GIF_ImageHeight;
	global $GIF_ImageLeft;
	global $GIF_RelPixX;
	global $GIF_ImageTop;
	global $GIF_RelPixY;
	global $GIF_ImageWidth;
	global $GIF_GetPixel;

    $ret = 0;

    if ($GIF_RelPixY >= $GIF_ImageHeight)
        return -1;
    $ret = $GIF_GetPixel($GIF_ImageLeft + $GIF_RelPixX, $GIF_ImageTop + $GIF_RelPixY, $getpixel_param);
    if (++$GIF_RelPixX >= $GIF_ImageWidth) {
        $GIF_RelPixX = 0;
        ++$GIF_RelPixY;
    }
    return $ret;
}

function WriteScreenDescriptor(&$sd)
{
    $tmp = 0;

    if (WriteWord($sd['LocalScreenWidth']) != GIF_OK)
        return GIF_ERRWRITE;
    if (WriteWord($sd['LocalScreenHeight']) != GIF_OK)
        return GIF_ERRWRITE;
    $tmp = ($sd['GlobalColorTableFlag'] << 7)
          | ($sd['ColorResolution'] << 4)
          | ($sd['SortFlag'] << 3)
          | $sd['GlobalColorTableSize'];
    if (WriteByte($tmp) != GIF_OK)
        return GIF_ERRWRITE;
    if (WriteByte($sd['BackgroundColorIndex']) != GIF_OK)
        return GIF_ERRWRITE;
    if (WriteByte($sd['PixelAspectRatio']) != GIF_OK)
        return GIF_ERRWRITE;

    return GIF_OK;
}


function WriteTransparentColorIndex($colornum)
{
    if ( $colornum < 0 ) return GIF_OK;		/*no transparent color set*/
    if (WriteByte(0x21) != GIF_OK)			/*magic:Extension Introducer*/
        return GIF_ERRWRITE;
    if (WriteByte(0xf9) != GIF_OK)			/*magic:Graphic Control Label*/
        return GIF_ERRWRITE;
    if (WriteByte(4) != GIF_OK)				/* #bytes in block */
        return GIF_ERRWRITE;
    if (WriteByte(1) != GIF_OK)				/*transparent index indicator*/
        return GIF_ERRWRITE;
    if (WriteWord(DELAY) != GIF_OK)				/* delay time */
        return GIF_ERRWRITE;
    if (WriteByte($colornum) != GIF_OK)		/* transparent color index */
        return GIF_ERRWRITE;
    if (WriteByte(0) != GIF_OK)        		/* terminator */
        return GIF_ERRWRITE;

    return GIF_OK;
}

function WriteImageDescriptor(&$id)
{
    $tmp = 0;

    WriteByte($id['Separator']);
    WriteWord($id['LeftPosition']);
    WriteWord($id['TopPosition']);
    WriteWord($id['Width']);
    WriteWord($id['Height']);
    $tmp = ($id['LocalColorTableFlag'] << 7)
          | ($id['InterlaceFlag'] << 6)
          | ($id['SortFlag'] << 5)
          | ($id['Reserved'] << 3)
          | $id['LocalColorTableSize'];
   WriteByte($tmp);

    return GIF_OK;
}

function new_ScreenDescriptor()
{
	return array(
		'LocalScreenWidth'=>0,
		'LocalScreenHeight'=>0,
		'GlobalColorTableSize'=>0,
		'SortFlag'=>0,
		'ColorResolution'=>0,
		'GlobalColorTableFlag'=>0,
		'BackgroundColorIndex'=>0,
		'PixelAspectRatio'=>0
	);
}

function new_ExtensionBlock()
{
	return array(
		'ExtCode'=>'!',
		'GraphControlLabel'=>0xFF,
		'BlockSize'=>11,
		'NS'=>'NETSCAPE2.0',
		'LenDataSubBlock'=>3,
		'One'=>1,
		'NbLoop'=>0x0000,
		'Terminator'=>0x00);			
}

function new_ControlBlock()
{
	return array(
		'ExtCode'=>'!',
		'GraphControlLabel'=>0xF9,
		'BlockSize'=>4,
		'Packed'=>0x00,
		'Delay'=>0x0000,
		'NImage'=>0x00,
		'Terminator'=>0x00
	);
}

function new_CommentBlock($comment = '')
{
	return array(
		'ExtCode'=>'!',
		'GraphControlLabel'=>0xFE,
		'BlockSize'=>strlen($comment),
		'Comment'=>$comment,
		'Terminator'=>0x00);
}

function WriteCommentBlock($com)
{
	
	WriteByte($com['ExtCode']);
	WriteByte($com['GraphControlLabel']);
	WriteByte($com['BlockSize']);
	WriteBuff($com['Comment']);
	WriteByte($com['Terminator']);
	
}

function WriteControlBlock(&$cb)
{
	WriteByte($cb['ExtCode']);
	WriteByte($cb['GraphControlLabel']);
	WriteByte($cb['BlockSize']);	
	WriteByte($cb['Packed']);
	WriteWord($cb['Delay']);
	WriteByte($cb['NImage']);
	WriteByte($cb['Terminator']);
	
}

function WriteExtensionBlock(&$ext)
{	
	WriteByte($ext['ExtCode']);
	WriteByte($ext['GraphControlLabel']);
	WriteByte($ext['BlockSize']);
	WriteBuff($ext['NS']);
	WriteByte($ext['LenDataSubBlock']);
	WriteByte($ext['One']);
	WriteWord($ext['NbLoop']);
	WriteByte($ext['Terminator']);
}

function GIF_Create($filename, $width, $height, $numcolors, $colorres)
{
	global $GIF_NumColors;
	global $GIF_BitsPrPrimColor;
	global $GIF_ScreenHeight;
	global $GIF_ScreenWidth;
	global $GIF_ColorTable;

	$SD = new_ScreenDescriptor();
	
    $GIF_NumColors = $numcolors ? (1 << BitsNeeded($numcolors)) : 0;

    $GIF_BitsPrPrimColor = $colorres;
    $GIF_ScreenHeight = $height;
    $GIF_ScreenWidth = $width;

    if (FileCreate($filename) != GIF_OK)
        return GIF_ERRCREATE;
    if ((WriteBuff("GIF87a", 6)) != GIF_OK)
        return GIF_ERRWRITE;
    /* initiate and write screen descriptor */
    $SD['LocalScreenWidth'] = $width;
    $SD['LocalScreenHeight'] = $height;
    if ($GIF_NumColors) {
        $SD['GlobalColorTableSize'] = BitsNeeded($GIF_NumColors) - 1;
        $SD['GlobalColorTableFlag'] = 1;
    } else {
        $SD['GlobalColorTableSize'] = 0;
        $SD['GlobalColorTableFlag'] = 0;
    }
    $SD['SortFlag'] = 0;
    $SD['ColorResolution'] = $colorres - 1;
    $SD['BackgroundColorIndex'] = 0;
    $SD['PixelAspectRatio'] = 0;
    if (WriteScreenDescriptor($SD) != GIF_OK)
        return GIF_ERRWRITE;

    /* allocate color table */
    if ($GIF_ColorTable) {
        $GIF_ColorTable = array();
        $GIF_ColorTable = NULL;
    }

    if ($GIF_NumColors) {
    	$GIF_ColorTable = array_fill(0, $GIF_NumColors, 0x000000);    	
    }
    return 0;
}

function GIF_CreateAnimated($filename, $width, $height, $numcolors, $colorres)
{
	global $GIF_NumColors;
	global $GIF_BitsPrPrimColor;
	global $GIF_ScreenHeight;
	global $GIF_ScreenWidth;
	global $GIF_ColorTable;

	$SD = new_ScreenDescriptor();
	
    $GIF_NumColors = $numcolors ? (1 << BitsNeeded($numcolors)) : 0;

    $GIF_BitsPrPrimColor = $colorres;
    $GIF_ScreenHeight = $height;
    $GIF_ScreenWidth = $width;

    if (FileCreate($filename) != GIF_OK)
        return GIF_ERRCREATE;
    if ((WriteBuff("GIF89a", 6)) != GIF_OK)
        return GIF_ERRWRITE;
    /* initiate and write screen descriptor */
    $SD['LocalScreenWidth'] = $width;
    $SD['LocalScreenHeight'] = $height;
    if ($GIF_NumColors) {
        $SD['GlobalColorTableSize'] = BitsNeeded($GIF_NumColors) - 1;
        $SD['GlobalColorTableFlag'] = 1;
    } else {
        $SD['GlobalColorTableSize'] = 0;
        $SD['GlobalColorTableFlag'] = 0;
    }
    $SD['SortFlag'] = 0;
    $SD['ColorResolution'] = $colorres - 1;
    $SD['BackgroundColorIndex'] = 0;
    $SD['PixelAspectRatio'] = 0;
    if (WriteScreenDescriptor($SD) != GIF_OK)
        return GIF_ERRWRITE;

    /* allocate color table */
    if ($GIF_ColorTable) {
        $GIF_ColorTable = array();
        $GIF_ColorTable = NULL;
    }

    if ($GIF_NumColors) {
    	$GIF_ColorTable = array_fill(0, $GIF_NumColors, 0x000000);    	
    }
    return 0;
}


function GIF_SetColor($colornum, $red, $green, $blue)
{
	global $GIF_BitsPrPrimColor;
	global $GIF_ColorTable;
    $maxcolor = 0;

    $maxcolor = (1 << $GIF_BitsPrPrimColor) - 1;
    $GIF_ColorTable[$colornum] =
    	(round(($red * 255) / $maxcolor) << 16 |
    	round(($green * 255) / $maxcolor) << 8 |
    	round(($blue * 255) / $maxcolor)) & 0x00FFFFFF;
    	
}


function GIF_SetTransparent($colornum)
{
	global $GIF_TransparentColorIndex;
    $GIF_TransparentColorIndex = $colornum;
}

function new_ImageDescriptor()
{
	return array(
		'Separator'=>0,
		'LeftPosition'=>0,
		'TopPosition'=>0,
		'Width'=>0,
		'Height'=>0,
		'LocalColorTableSize'=>0,
		'Reserved'=>0,
		'SortFlag'=>0,
		'InterlaceFlag'=>0,
		'LocalColorTableFlag'=>0
	);
}

function GIF_CompressImage($left, $top, $width, $height,
		  $getpixel, $getpixel_param)
{
	global $GIF_ScreenWidth;
	global $GIF_ScreenHeight;
	global $GIF_NumColors;
	global $GIF_ColorTable;
	global $GIF_TransparentColorIndex;
	global $GIF_ImageLeft;
	global $GIF_ImageTop;
	global $GIF_ImageWidth;
	global $GIF_ImageHeight;
	global $GIF_RelPixX;
	global $GIF_RelPixY;
	global $GIF_GetPixel;

    $codesize = $errcode = 0;
    $ID = new_ImageDescriptor();

    if ($width < 0) {
        $width = ScreenWidth;
        $left = 0;
    }
    if ($height < 0) {
        $height = $GIF_ScreenHeight;
        $top = 0;
    }
    if ($left < 0)
        $left = 0;
    if ($top < 0)
        $top = 0;

    /* write global colortable if any */
    if ($GIF_NumColors)
    {
    	WriteColorTable($GIF_ColorTable, $GIF_NumColors);
	}


    /* write graphic extension block with transparent color index */
    if ( $GIF_TransparentColorIndex >= 0 )     /* (added by j.forkosh) */
    {
		if ( WriteTransparentColorIndex($GIF_TransparentColorIndex) !=   GIF_OK ) 
			return GIF_ERRWRITE;
    }

    /* initiate and write image descriptor */
    $ID['Separator'] = ',';
    $ID['LeftPosition'] = $GIF_ImageLeft = $left;
    $ID['TopPosition'] = $GIF_ImageTop = $top;
    $ID['Width'] = $GIF_ImageWidth = $width;
    $ID['Height'] = $GIF_ImageHeight = $height;
    $ID['LocalColorTableSize'] = 0;
    $ID['Reserved'] = 0;
    $ID['SortFlag'] = 0;
    $ID['InterlaceFlag'] = 0;
    $ID['LocalColorTableFlag'] = 0;

    if (WriteImageDescriptor($ID) != GIF_OK)
        return GIF_ERRWRITE;

    /* write code size */
    $codesize = BitsNeeded($GIF_NumColors);
    if ($codesize == 1)
        ++$codesize;
    if (WriteByte($codesize) != GIF_OK)
        return GIF_ERRWRITE;

    /* perform compression */
    $GIF_RelPixX = $GIF_RelPixY = 0;
    $GIF_GetPixel = $getpixel;
    if (($errcode = LZW_Compress($codesize, 'InputByte', $getpixel_param)) != GIF_OK)
        return $errcode;
    /* write terminating 0-byte */
    if (WriteByte(0) !== GIF_OK)
        return GIF_ERRWRITE;

    return GIF_OK;
}

function GIF_CompressImageAnimated($left, $top, $width, $height,
		  $getpixel, $getpixel_param, $nimage,
		  $nbloop, $delay)
{
	global $GIF_ScreenWidth;
	global $GIF_ScreenHeight;
	global $GIF_NumColors;
	global $GIF_ColorTable;
	global $GIF_TransparentColorIndex;
	global $GIF_ImageLeft;
	global $GIF_ImageTop;
	global $GIF_ImageWidth;
	global $GIF_ImageHeight;
	global $GIF_RelPixX;
	global $GIF_RelPixY;
	global $GIF_GetPixel;

    $codesize = $errcode = 0;
    $ID = new_ImageDescriptor();

    if ($width < 0) {
        $width = ScreenWidth;
        $left = 0;
    }
    if ($height < 0) {
        $height = $GIF_ScreenHeight;
        $top = 0;
    }
    if ($left < 0)
        $left = 0;
    if ($top < 0)
        $top = 0;

    /* write global colortable if any */
    if ($GIF_NumColors && $nimage === 0)
    {
    	WriteColorTable($GIF_ColorTable, $GIF_NumColors);
	}
	if ($nimage === 0)
	{
		$COM = new_CommentBlock('Created with ajaxload.info');
		WriteCommentBlock($COM);
	}

    /* write graphic extension block with transparent color index */
    if ( $GIF_TransparentColorIndex >= 0 && $nimage === 0)     /* (added by j.forkosh) */
    {
		if ( WriteTransparentColorIndex($GIF_TransparentColorIndex) !=   GIF_OK ) 
			return GIF_ERRWRITE;
    }
	
	$CB = new_ControlBlock();
	$CB['NImage'] = $nimage;
	$CB['Delay'] = $delay;
	
	WriteControlBlock($CB);
	
	if ($nimage === 0)
	{
		$EXT = new_ExtensionBlock();
		$EXT['NbLoop'] = $nbloop;
		WriteExtensionBlock($EXT);
	}

    /* initiate and write image descriptor */
    $ID['Separator'] = ',';
    $ID['LeftPosition'] = $GIF_ImageLeft = $left;
    $ID['TopPosition'] = $GIF_ImageTop = $top;
    $ID['Width'] = $GIF_ImageWidth = $width;
    $ID['Height'] = $GIF_ImageHeight = $height;
    $ID['LocalColorTableSize'] = 0;
    $ID['Reserved'] = 0;
    $ID['SortFlag'] = 0;
    $ID['InterlaceFlag'] = 0;
    $ID['LocalColorTableFlag'] = 0;

    if (WriteImageDescriptor($ID) != GIF_OK)
        return GIF_ERRWRITE;

    /* write code size */
    $codesize = BitsNeeded($GIF_NumColors);
    if ($codesize == 1)
        ++$codesize;
    if (WriteByte($codesize) != GIF_OK)
        return GIF_ERRWRITE;

    /* perform compression */
    $GIF_RelPixX = $GIF_RelPixY = 0;
    $GIF_GetPixel = $getpixel;
    if (($errcode = LZW_Compress($codesize, 'InputByte', $getpixel_param)) != GIF_OK)
        return $errcode;
    /* write terminating 0-byte */
    if (WriteByte(0) !== GIF_OK)
        return GIF_ERRWRITE;

    return GIF_OK;
}

function GIF_Close()
{
	global $GIF_ColorTable;
    $ID = new_ImageDescriptor();

    /* initiate and write ending image descriptor */
    $ID['Separator'] = ';';

    if (WriteImageDescriptor($ID) != GIF_OK)
        return GIF_ERRWRITE;

    /* close file */
    FileClose();

    /* release color table */
    if ($GIF_ColorTable) {
    	$GIF_ColorTable = array();
        $GIF_ColorTable = NULL;
    }

    return GIF_OK;
}

	
	function gif_getpixel($x, $y, $im)
	{
		$c = imagecolorat($im, $x, $y);
		return $c;
	}
	
///////// MAIN TEST PROGRAM ////////
/*
global $z;
$z = 0;
function my_get_pixel($x, $y)
{
	global $z;
	//return 1 * (($x * $y) % 256);
	//return (8*($x * $y ))%256;
	//return ($x+$y) % 256;
	return ($z++)%256;
}
$x = $y = 128;
GIF_Create('g_p.gif', $x, $y, 255, 8);
for ($c = 0; $c < 255; $c++)
{
	GIF_SetColor($c, $c, 255 - $c, (255 - $c * 2) % 255);
}

GIF_CompressImage(0,0, $x,$y, 'my_get_pixel', '');

GIF_Close();
Header("Content-type: image/gif");
//readfile('g_p.gif');
*/
?>