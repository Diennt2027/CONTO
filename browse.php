<!DOCTYPE HTML>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>Browse Document</title>
<link rel="shortcut icon" type="image/x-icon" href="src/img/iconKhotainguyen.ico" />
<link href="src/css/reset.css" type="text/css" rel="stylesheet">
<link href="src/css/style.css" type="text/css" rel="stylesheet">
<script type="text/javascript" src="src/js/jquery-1.5.min.js"></script>
<script type="text/javascript" src="src/js/jquery-ui-1.8.10.custom.min.js"></script>
<!-- Rating -->
<script type="text/javascript" src="src/js/jquery.MetaData.js"></script>
<script type="text/javascript" src="src/js/jquery.rating.js"></script>
<link href="src/css/jquery.rating.css" type="text/css" rel="stylesheet">
<!-- End Rating -->
<!-- Slider -->
<script type="text/javascript" src="src/js/jquery.jcarousel.min.js"></script>
<link href="src/css/skin.css" type="text/css" rel="stylesheet">
<!-- Slider -->

<script type="text/javascript" src="src/js/function.js"></script>
<script>
$(document).ready(function(){
	var wHeight = $(window).height();
	var wWidth = $(window).width();
	// 400 = 2 x 200 left + right col
	$("section.result_list").css({'width':((wWidth*80/100)-400)});
	
	$("#firstPane p.menu_head").click(function(event){
		if(event.target == this){
			$(this).next("div.menu_body").slideToggle(350);//.siblings("div.menu_body:visible").slideUp("slow");
			$(this).toggleClass("activeMenu");
		    //$(this).siblings("p.menu_head").removeClass("active");		
			}	    
	});
	
	$('.starIMG').rating({
  		callback: function(value, link){
	   alert("The value selected was '" + value);
	   // To submit the form automatically:
	   //this.form.submit();
	   
	   // To submit the form via ajax:
	   //$(this.form).ajaxSubmit();
  		}
 	});
	
	$(".close").click(function(){$(".messageBox").fadeOut(200); $("#boxOverlay").fadeOut(200);});
    
});
</script>
</head>
<body>
<div id="boxOverlay"></div>
<nav id="top_line">
	<?php require_once dirname(__FILE__).'/top_navigationBar.php';
	if (!isset($_GET['searchInput'])) $_GET['searchInput'] = ''; ?>
</nav><!-- end navigation -->
<div id="top_page">
	<a href="index.php" title="Homepage"><img src="src/img/imgLogo_small_blue.png" alt="Khotainguyen"></a>
    <form method="get" id="searchInput_smallForm" action="search.php">
        <input id="searchInput_small" name='searchInput' type="text" value="<?php echo $_GET['searchInput']; ?>">
        <div id="inputShadow">search shadow</div>
	</form>
</div><!-- end top_page -->
<div id="mainResult">
    <aside class="left_col">
    	<!--   	
		<div id="firstPane">
        	<p class="captionMenu"> Phân loại kết wả <p>
			<p class="menu_head active">Header-1</p>
			<div class="menu_body">
                <a href="#">Link-1</a>
                <a href="#">Link-1</a>
                <a href="#">Link-1</a>
                <a href="#">Link-1</a>
            </div>
          	<p class="menu_head active">Header-2</p>
            <div class="menu_body">
                <a href="#">Link-1</a>
				<a href="#">Link-1</a>
                <a href="#">Link-1</a>
                <a href="#">Link-1</a>
                <a href="#">Link-1</a>
            </div>
			<p class="menu_head active">Header-3</p>
            <div class="menu_body">
                <a href="#">Link-1</a>
			</div>
		</div>
		 -->
    </aside>
    <section class="result_list browseUI">
    	<div class="headerContent"><h3>Testing</h3></div>
    	<div id="pgAjaxBrowseDocument"></div><!-- end div pgBrowseDocument -->
    	<script type="text/javascript">browseDocumentAjax(<?php if(isset($_GET['idx'])) echo $_GET['idx']; else echo 1; ?>,1);</script>    	
    </section>    
</div>
<div class="clear"></div>
<footer>

</footer>


    
</body>
</html>