<!DOCTYPE HTML>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>Untitled Document</title>
<link href="src/css/reset.css" type="text/css" rel="stylesheet">
<link href="src/css/style.css" type="text/css" rel="stylesheet">
<script type="text/javascript" src="src/js/jquery-1.5.min.js"></script>
<script type="text/javascript" src="src/js/function.js"></script>
<script>
$(document).ready(function(){
	var wHeight = $(window).height();
	var wWidth = $(window).width();
	$(".searchInput").css({'margin-left':((wWidth/2)-350)});
	$("#title").css({'margin-top':(wHeight*30/100)});
	});
</script>
</head>
<body>
<nav id="top_line">
	<div id="dangnhapArea">
	    <ul id="dangnhap2">
			<li>Upload</li>
            <li>My account</li>
            <li>Log out</li>            
        </ul>
    </div><!-- end dangnhapArea -->
	<div id="dangnhapArea">	
    	<ul>
            <form>
                <li>Username</li>
                <li><input type="text" ></li>
                <li>Password</li>
                <li><input type="password" ></li>
                <li><input id="submit" type="submit" value="Log in"></li>
            </form>
	    </ul>
    </div><!-- end dangnhapArea -->
	<div class="clear"></div>
</nav><!-- end navigation -->
<div id="main">
	<section id="register">
		<form name="frmAddUser" id="frmAddUser" method="post" enctype="multipart/form-data" action="#">
	        <div class="block">
            	<div id="ui_mssv">
                    <label>MSSV <span>(*)</span></label>            	
                    <input type="text" name="MSSV" onblur="checkUserInput_UI(0,this);"/>
                </div>
	            <div class="icTooltip icInput0"></div>
	            <div class="clear"></div>
            </div>
            <div class="block">
            	<div id="ui_email">
                    <label>Email <span>(*)</span></label>
                    <input type="text" name="email" onblur="checkUserInput_UI(4,this);"/>
                </div>
	            <div class="icTooltip icInput4"></div>
	            <div class="clear"></div>
            </div>
            <br />
            <div class="clear"></div>
            <input id="addUser" type="submit" name='submit' value="Send" />
            <div class="clear"></div>
        </form>
    </section>
</div>

    
</body>
</html>