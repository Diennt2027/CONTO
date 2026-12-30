<?php

	require_once dirname(__FILE__) . '/functions/f_quanlyuser.php'; 
	require_once dirname(__FILE__) . '/functions/f_quanlydocument.php';
	//$relationLi = returnRelationTable();
?>
<!DOCTYPE HTML>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>Upload Document</title>
<link rel="shortcut icon" type="image/x-icon" href="src/img/iconKhotainguyen.ico" />
<link href="src/css/reset.css" type="text/css" rel="stylesheet">
<link href="src/css/style.css" type="text/css" rel="stylesheet">
<link href="src/css/autocomplete.css" type="text/css" rel="stylesheet">
<link href="src/css/jquery-ui-1.8.10.custom.css" type="text/css" rel="stylesheet">
<script type="text/javascript" src="src/js/jquery-1.5.min.js"></script>
<script type="text/javascript" src="src/js/jquery-ui-1.8.10.custom.min.js"></script>
<script type="text/javascript" src="src/js/jquery.form.js"></script>
<script type="text/javascript" src="src/js/autocomplete.js"></script>
<script type="text/javascript" src="src/js/upload_keyphrase.js"></script>
<script type="text/javascript" src="src/js/function.js"></script>

<script type="text/javascript" src="src/js/function.js"></script>
<script>
var step = -1;

$(document).ready(function(){

	var wHeight = $(window).height();
	var wWidth = $(window).width();

	var l2 = $("#mainResult").width()-$(".left_detail_col").width()-100;
	$(".right_detail_col").css({'width':l2});
	$(".left_detail_col").css({'min-height':wHeight-35});
	//autocomplete
	// pos: 1 UI
	// pos: 2 Admin
	autoComplete('#autoKeyphrase','#wrapKeyphrase',1);
	auto_hint('#source', '#autoKeyphrase');
	auto_hint('#destination', '#autoKeyphrase');
	auto_hint('#relation', 'keyphraseRelation');
	// Event handler for search Enter key
	$('.noEnter').keydown(function(event) {
		var code = (event.keyCode ? event.keyCode : event.which);
		if (code == '13') {
		     event.preventDefault();
		     return false;
		  }
	});
});
</script>
</head>
<body>
<nav id="top_line">
	<?php require_once dirname(__FILE__).'/top_navigationBar.php'; ?>
</nav><!-- end navigation -->
<div id="mainResult" class="mainDetail_bg">
    <aside class="left_detail_col">
    	<div class="searchInput_Detail">
			<a id="logoKhotainguyen_detail" href="index.php" title="Homepage"><img src="src/img/imgLogo_small.png" alt="Khotainguyen"></a>
        </div>
        <div class="left_Document_Detail">
        	<p>Information</p>
        	<ul>
        		<li><a href="#autoAuthor">Keyphrase</a></li>
            </ul>

        </div>
    </aside>
    <div class="right_detail_col">
    	<div class="searchInput_Detail">
            <form method="get" id="searchInput_smallForm_Detail" action="search.php">
		        <input id="searchInput_small" name='searchInput' type="text" >
		        <div id="inputShadow">search shadow</div>
			</form>
        </div>
        <section class="detailInfo">
        	<header>
            	<p>Upload document</p>
                <div class="clear"></div>
                <hr>
            </header>
            <div class="insertContent  ajaxUI_upload">
            	<?php require_once dirname(__FILE__).'/upload/upload_keyphrase_form.php';
					if (__DEBUG__)
						var_dump($_POST);
            	?>
    		</div><!-- end div insertContent -->
        </section>

    </div>
    <div class="clear"></div>
</div>
<div class="clear"></div>
<footer>
</footer>

</body>
</html>