<?php
				
 	if(isset($_GET['act']) && $_GET['act'] == 'logout'){
		setcookie("user", "", time()-3600);
		setcookie("pass", "", time()-3600);
		setcookie("user_group", "", time()-3600);
		echo "<script>location.href = \"index.php\"</script>";
	}
	else{
		require_once dirname(__FILE__).'/admin/config.php';
		$username = $_POST['user'];
		$pass = $_POST['pass'];
	
		
		// -- ------- DUMMY LOGIN FOR TESTING -----------------------//
		if ($username == 'admin' && $pass = '123'){
			// expire time: 1 minute
			$expire = time()+3600;
			setcookie('user',$username,$expire);
			setcookie('pass',$pass,$expire);
			setcookie('user_group',1,$expire);
			setcookie('mssv',1,$expire);
			
			echo "<script>location.href = \"index.php\"</script>";
			
			exit();
		}
		
		
		$sql= "select * from `member` where `idMember` = '{$username}'";
		$sql_query = mysql_query($sql);
		

		
		if(mysql_num_rows($sql_query) == 0){
			echo "<script>location.href = \"index.php\"</script>";
		}else{
			$sql_fetch = mysql_fetch_array($sql_query);
			/*
			echo 'md5 CSDL: '.$sql_fetch['pass'].'<br />';
			echo 'md5 pass ban dau: '.md5($pass).'<br />';*/
			$salt = $sql_fetch['salt'];
			/*echo 'salt: '.$salt.'<br />';*/
			$pass = md5(md5($pass).$salt);
			/*echo 'md5 sau: '.$pass.'<br />';*/
			
			if($pass != $sql_fetch['pass']){
				echo "<script>location.href = \"index.php\"</script>";
			}
			else{
				// expire time: 1 minute
				$expire = time()+3600;
				setcookie('user',$username,$expire);
				setcookie('pass',$pass,$expire);
				setcookie('user_group',$sql_fetch['idGroup'],$expire);
				setcookie('mssv',$sql_fetch['idMember'],$expire);
				echo "<script>location.href = \"index.php\"</script>";
			}
		}
	}
?>