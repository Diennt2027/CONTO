<?php

	require_once dirname(__FILE__) . '/functions/f_quanlyuser.php'; //Dung chung function voi upload
	require_once dirname(__FILE__) . '/functions/f_quanlydocument.php';
	require_once dirname(__FILE__) . '/functions/type_structure.php';
?>
<!DOCTYPE HTML>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>Untitled Document</title>
<link href="src/css/reset.css" type="text/css" rel="stylesheet">
<link href="src/css/style.css" type="text/css" rel="stylesheet">
<link href="src/css/autocomplete.css" type="text/css" rel="stylesheet">
<link href="src/css/jquery-ui-1.8.10.custom.css" type="text/css" rel="stylesheet">
<script type="text/javascript" src="src/js/jquery-1.5.min.js"></script>
<script type="text/javascript" src="src/js/jquery-ui-1.8.10.custom.min.js"></script>
<script type="text/javascript" src="src/js/jquery.form.js"></script>
<script type="text/javascript" src="src/js/autocomplete.js"></script>
<script type="text/javascript" src="src/js/function.js"></script>

	<script type="text/javascript" src="src/js/htmlbox.colors.js"></script>
	<script type="text/javascript" src="src/js/htmlbox.styles.js"></script>
	<script type="text/javascript" src="src/js/htmlbox.syntax.js"></script>
	<script type="text/javascript" src="src/js/htmlbox.undoredomanager.js"></script>
	<script type="text/javascript" src="src/js/htmlbox.min.js"></script>
<!-- Rating -->
<script type="text/javascript" src="src/js/jquery.MetaData.js"></script>
<script type="text/javascript" src="src/js/jquery.rating.js"></script>
<link href="src/css/jquery.rating.css" type="text/css" rel="stylesheet">
<!-- End Rating -->
<script type="text/javascript" src="src/js/function.js"></script>
<script>
$(document).ready(function(){
	var wHeight = $(window).height();
	var wWidth = $(window).width();

	var l2 = $("#mainResult").width()-$(".left_detail_col").width();
	$(".right_detail_col").css({'width':l2});
	$(".left_detail_col").css({'min-height':wHeight-35});

	var bodyHeight = $('body').css('height');
	$("#boxOverlay").css({'width':$(window).width(),'height':bodyHeight});

	$('#ajaxLoading_keyphrase').css({'top':wHeight/2-7,'left':wWidth/2-64});
	$('#ajaxLoading_keyphrase').hide();

	//autocomplete
	// pos: 1 UI
	// pos: 2 Admin
	autoComplete('#autoAuthor','#wrapAuthor',1);
	autoComplete('#autoNXB','#wrapNXB',1);
	autoComplete('#autoLang','#wrapLang',1);
	autoComplete('#autoRelation','#autoRelation',1);

	// Event handler for search Enter key
	$('#frmUploadDocument').keydown(function(event) {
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
        		<?php
        			$lstType = isset($_GET['type']) ? $_GET['type'] : 1	;	
        			foreach ($document_type[$lstType]['structure'] as $field ){
					    echo '<li><a href="#' . $field['field_name'] . '">'
    						.  $field['display_name'] . '</a></li>';
    			}	
    			?>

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
		        <?php
		        $_GET['upLocation'] = isset($_GET['upLocation']) ? $_GET['upLocation'] : 'ui';
		        require_once dirname(__FILE__).'/upload/upload_detail_form.php';
		         ?>
    	</div><!-- end div insertContent -->
        </section>
        <!--
        <script type="text/javascript">

        		var options = {
        		        target:        '.insertContent'   //target element(s) to be updated with server response
        		};

	        	 $("#frmUploadDocument").submit(function() {

	        		 var x = $('#wrapAuthor > span').text();
		        	 $("#autoNameAuthor").val(x);
		        	 //alert($("#autoNameAuthor").val());

		        	 var y = $('#wrapNXB > span').text();
		        	 $("#autoNameNXB").val(y);
		        	 //alert($("#autoNameNXB").val());

		        	 var z = $('#wrapRelation > span').text();
		        	 $("#autoNameRelationship").val(z);
		        	 //alert($("#autoNameRelationship").val());

		        	 $("#autoNameLang").val($('#wrapLang > span').text());
	        		 $(this).ajaxSubmit(options);
	        		 return false;
	        	 });
		</script>   -->
    </div>
    <div class="clear"></div>
</div>
<div class="clear"></div>
<footer>
</footer>

</body>
</html>