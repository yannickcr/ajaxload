var a_vars = Array();
var pagename='';

function ALstart(ie) {
	$('generator').onsubmit=function() {
		
		if($('error')) $('content').removeChild($('error'));

		if(($('color1').value.length!=6 || $('color2').value.length!=6)) {
			domEl('span','You must enter 2 hexadecimal numbers (ex: CC0000 and 00FF00)',[['id','error']],$('content'));
			return false;
		}
		
		ALindicator('visible');
		
		if($('trans').checked) var trans=1;
		else var trans=0;
		
		ALsendData('color1='+$('color1').value+'&color2='+$('color2').value+'&type='+$('type').value+'&trans='+trans);
		return false;
	}
	
	var lis=$('top10').getElementsByTagName('li');
	for(var i=0;i<lis.length;i++) {
		lis[i].onclick=function() {
			var img=this.style.backgroundImage.replace(')','');
			img=img.split('/');
			window.location='download.php?img='+img[img.length-1];
		}
	}
	
	$('color1').onkeyup=function(e) {
		var rech=new RegExp(/[^0-9A-Fa-f]/g);
		this.value=this.value.replace(rech,'');
	}

	$('color2').onkeyup=function(e) {
		var rech=new RegExp(/[^0-9A-Fa-f]/g);
		this.value=this.value.replace(rech,'');
	}
	
	xiti()
}


function ALsendData(data) {	
    // Internet Explorer c'est mal
    if(window.ActiveXObject) var ALajax = new ActiveXObject("Microsoft.XMLHTTP") ;
    // les autres c'est bien
    else var ALajax = new XMLHttpRequest();
    
    ALajax.onreadystatechange = function() {
        if (ALajax.readyState == 4 && ALajax.status == 200) {
			
			if(!ALajax.responseXML) return false;
			
			var image=ALajax.responseXML.getElementsByTagName('image')[0];
			
			domEl('img','',[['src','cache/'+image.getAttribute('url')],['alt','activity indicator']],$('loader'),true);

			// Centre l'image
			$('loader').style.lineHeight=115+'px';
			$('loader').style.textAlign='center';
			

			if(!$('downloadit')) domEl('a','Download it',[['id','downloadit'],['href','download.php?img='+image.getAttribute('url')]],$('previewinner'));
			else $('downloadit').setAttribute('href','download.php?img='+image.getAttribute('url'));
			
			ALindicator('hidden');
		}
    }    

	ALajax.open("POST", 'generate.php', true);
    ALajax.setRequestHeader('Content-Type','application/x-www-form-urlencoded; charset=utf-8');
    ALajax.send(data);

}

function ALindicator(view) {
	$('indicator').style.visibility=view;
}

function ALstartLite() {
	ALstart(true);
}

function xiti() {
	Xt_param = 's=278834&amp;p=Ajaxload';
	try {Xt_r = top.document.referrer;}
	catch(e) {Xt_r = document.referrer; }
	Xt_h = new Date();
	Xt_i = '<img ';
	Xt_i += 'src="http://logv32.xiti.com/hit.xiti?'+Xt_param;
	Xt_i += '&amp;hl='+Xt_h.getHours()+'x'+Xt_h.getMinutes()+'x'+Xt_h.getSeconds();
	if(parseFloat(navigator.appVersion)>=4)
	{Xt_s=screen;Xt_i+='&amp;r='+Xt_s.width+'x'+Xt_s.height+'x'+Xt_s.pixelDepth+'x'+Xt_s.colorDepth;}
	$('xiti-logo').innerHTML=Xt_i+'&amp;ref='+Xt_r.replace(/[<>"]/g, '').replace(/&/g, '$')+'" alt="Xiti" />';
}

function google() {
	var iframe=domEl('iframe','',[['name','google_ads_frame'],['src','http://pagead2.googlesyndication.com/pagead/ads?client=ca-pub-3073868596887719&dt=1154116537062&lmt=1154116536&format=180x150_as&output=html&url=http%3A%2F%2Fwww.ajaxload.info%2F&color_bg=AFD118&color_text=FFFFFF&color_link=FFFFFF&color_url=647E00&color_border=E1F97B&ad_type=text&cc=100&u_h=1024&u_w=1280&u_ah=949&u_aw=1280&u_cd=32&u_tz=120&u_his=2&u_java=true&u_nplug=28&u_nmime=113'],['allowtransparency','true'],['frameborder','0'],['scrolling','no']]);
	iframe.frameBorder=0;
	$('adsense').appendChild(iframe);
}

if(window.addEventListener) window.addEventListener('load',ALstart,false);
else window.onload=xiti;