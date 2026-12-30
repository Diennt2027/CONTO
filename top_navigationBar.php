<?php

?>
<div id="navigationTop_line">
		<ul>
			<li><a href="index.php" title="Homepage">Home</a></li>
			<li><a href="browse.php" title="Browse Document">Browse Document</a></li>
			<!-- <li><a href="upload.php" title="Upload">Upload</a></li> -->
			<li><a href="huongdan.php" title="Hướng dẫn Search">Hướng dẫn Search</a></li>
		</ul>
	</div>
	<?php if(isset($_COOKIE['user'])&&isset($_COOKIE['pass'])){
	?>
	<div id="dangnhapArea">
	    <ul id="dangnhap2">
	    	<?php if($_COOKIE['user_group'] != 5){?>
			<li><a href="upload.php" title="Upload">Upload</a></li>
			<?php } ?>
            <?php if($_COOKIE['user_group'] == 1){?>
            <li><a href="admin/admin2.php" title="Administration">Administration</a></li>
            <?php } ?>
            <li><a href="#" title="Setting">My account</a></li>
            <li><a href="login.php?act=logout" title="Log out">Log out</a></li>
        </ul>
    </div><!-- end dangnhapArea -->
    <?php }else{ ?>
	<div id="dangnhapArea">
		<form action="login.php" method="post">
    		<ul>            
                <li>Username</li>
                <li><input type="text" name="user" placeholder='Username'></li>
                <li>Password</li>
                <li><input type="password" name="pass" placeholder='password'></li>
                <li><input id="submit" type="submit" value="Log in"></li>
	    	</ul>
	    </form>
    </div><!-- end dangnhapArea -->
    <?php } ?>
<div class="clear"></div>
