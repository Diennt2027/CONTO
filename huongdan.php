<?php


?>
<!DOCTYPE HTML>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>Hướng dẫn</title>
<link rel="shortcut icon" type="image/x-icon" href="src/img/iconKhotainguyen.ico" />
<link href="src/css/reset.css" type="text/css" rel="stylesheet">
<link href="src/css/style.css" type="text/css" rel="stylesheet">
<script type="text/javascript" src="src/js/jquery-1.5.min.js"></script>
<script type="text/javascript" src="src/js/jquery-ui-1.8.10.custom.min.js"></script>

	<STYLE TYPE="text/css">
	<!--
		@page { margin: 0.79in }
		P { margin-bottom: 0.08in }
		H2 { margin-bottom: 0.08in }
		H2.cjk { font-family: "Arial Unicode MS" }
		H2.ctl { font-family: "Arial Unicode MS" }
		H3 { margin-bottom: 0.08in }
		H3.cjk { font-family: "Arial Unicode MS" }
		H3.ctl { font-family: "Arial Unicode MS" }
		CODE.cjk { font-family: "Arial Unicode MS", monospace }
	-->
	</STYLE>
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
	
	$(".close").click(function(){$(".messageBox").fadeOut(200); $("#boxOverlay").fadeOut(200);});
    
});
</script>
<style type="text/css">
#huongdanSearch{ font:1.1em/1.6 Tahoma, Geneva, sans-serif; text-align: justify; }
#metadata_element{ color: #007d00;}
#chuthich{ text-decoration:underline; }
#metadata_tag, #wordlist{ font-style: italic; }
code{ font-size: 18px;}
</style> 
</head>
<body>
<div id="boxOverlay"></div>
<nav id="top_line">
	<?php require_once dirname(__FILE__).'/top_navigationBar.php'; ?>
</nav><!-- end navigation -->
<div id="top_page">
	<a href="index.php" title="Homepage"><img src="src/img/imgLogo_small_blue.png" alt="Khotainguyen"></a>
    <form method="get" id="searchInput_smallForm" action="search.php">
        <input id="searchInput_small" name='searchInput' type="text" value="<?php echo isset($_GET['searchInput']) ? $_GET['searchInput'] : "" ; ?>">
        <div id="inputShadow">search shadow</div>
	</form>
</div><!-- end top_page -->
<div id="mainResult">
    <aside class="left_col">
    	
    </aside>
    <section class="result_list browseUI">
<P STYLE="margin-bottom: 0in"><BR>
</P>
<DIV ID="huongdanSearch" DIR="LTR">
	<H2 CLASS="western"><FONT SIZE=4>Hướng dẫn sử dụng</FONT></H2>
	<H3 CLASS="western"><FONT SIZE=4><SPAN STYLE="font-weight: normal">Cú
	pháp câu tìm kiếm: Bao gồm hai phần chính.</SPAN></FONT></H3>
	<P><FONT SIZE=4><B>Phần đầu là một danh sách các từ
	khóa,</B> trong trường hợp có từ bao gồm nhiều từ đơn
	thì từ đó sẽ được đóng trong dấu ngoặc kép. Hệ
	thống xem đây là danh sách keyphrase đầu vào cho thuật
	toán tìm kiếm, có chức năng so sánh gần đúng để vẫn
	xác định được keyphrase trong trường hợp người dùng
	nhập sai chính tả.</FONT></P>
	<P><FONT SIZE=4><B>Phần thứ hai dùng để tìm kiếm chuỗi
	theo khóa dữ liệu</B>. Cú pháp cho phần này là
	<FONT COLOR="#008000"><I>tên_trường_dữ_liệu</I></FONT><FONT COLOR="#008000"><FONT SIZE=4 STYLE="font-size: 16pt"><SPAN STYLE="font-style: normal"><B>:</B></SPAN></FONT></FONT><FONT COLOR="#008000"><FONT SIZE=4 STYLE="font-size: 16pt"><I><B>“</B></I></FONT></FONT><FONT COLOR="#008000"><I>chuỗi
	cần tìm</I></FONT><FONT COLOR="#008000"><FONT SIZE=4 STYLE="font-size: 16pt"><I><B>”</B></I></FONT></FONT><FONT COLOR="#008000"><SPAN STYLE="font-style: normal">
	</SPAN></FONT></FONT>
	</P>
	<P><FONT SIZE=4><SPAN STYLE="font-style: normal">Người dùng có
	thể tìm theo các trường dữ liệu sau:</SPAN></FONT></P>
	<UL>
		<LI><P><A NAME="metadata_element"></A><FONT COLOR="#800000"><FONT SIZE=4>type</FONT></FONT><FONT SIZE=4>:
		Loại tài liệu (hiện tại có 14 loại tài liệu)</FONT></P>
		<LI><P><FONT COLOR="#800000"><FONT SIZE=4>format</FONT></FONT><FONT SIZE=4>:
		Định dạng tập tin chứa tài liệu.</FONT></P>
		<LI><P><FONT COLOR="#800000"><FONT SIZE=4>member</FONT></FONT><FONT SIZE=4>:
		Tên người đã cập nhật tài liệu vào hệ thống</FONT></P>
		<LI><P><FONT COLOR="#800000"><FONT SIZE=4>title</FONT></FONT><FONT SIZE=4>:
		Tiêu đề của tài liệu.</FONT></P>
		<LI><P><FONT COLOR="#800000"><FONT SIZE=4>subject</FONT></FONT><FONT SIZE=4>:
		Chủ đề của tài liệu (cũng là tên thư mục quy chuẩn
		đang chứa tài liệu)</FONT></P>
		<LI><P><FONT COLOR="#800000"><FONT SIZE=4>description</FONT></FONT><FONT SIZE=4>:
		Phần mô tả tài liệu do người cập nhật hệ thống
		viết</FONT></P>
		<LI><P><FONT COLOR="#800000"><FONT SIZE=4>publishdate</FONT></FONT><FONT SIZE=4>:
		Ngày phát hành tài liệu</FONT></P>
		<LI><P><FONT COLOR="#800000"><FONT SIZE=4>dateadded</FONT></FONT><FONT SIZE=4>:
		Ngày tài liệu được đưa vào hệ thống</FONT></P>
		<LI><P><FONT COLOR="#800000"><FONT SIZE=4>language</FONT></FONT><FONT SIZE=4>:
		Ngôn ngữ chính của tài liệu</FONT></P>
		<LI><P><FONT COLOR="#800000"><FONT SIZE=4>authorname</FONT></FONT><FONT SIZE=4>:
		Tên tác giả </FONT>
		</P>
		<P></P>
		<P><A NAME="chuthich1"></A><FONT SIZE=4>Một số ví dụ: </FONT>
		</P>
	</UL>
	<UL>
		<OL>
			<LI><P STYLE="margin-bottom: 0in"><FONT SIZE=4>Tìm các sách
			liên quan đến lập trình hướng đối tượng của tác
			giả Alex: </FONT><CODE CLASS="western"><FONT COLOR="#000080"><FONT SIZE=4>OOP
			programming authorname:&quot;Alex&quot; </FONT></FONT></CODE>
			</P>
			<LI><P><FONT SIZE=4>Tìm các đồ án, luận văn, sách điện
			tử tiếng Việt định dạng PDF liên quan đến Trí
			thông minh nhân tạo của 2 tác giả A và B:</FONT><CODE CLASS="western"><FONT SIZE=4>
			</FONT></CODE><CODE CLASS="western"><FONT COLOR="#000080"><FONT SIZE=4>AI
			artificial intelligent type:&quot;thesis ebook&quot; format:&quot;pdf&quot;
			language:&quot;vietnamese&quot; authorname:&quot;A B&quot;</FONT></FONT></CODE><FONT SIZE=4>
			</FONT>
			</P>
		</OL>
	</UL>
</DIV>
<P STYLE="margin-bottom: 0in"><BR>
</P>
    	</div>    	    
    </section>    
</div>
<div class="clear"></div>
<footer>

</footer>
</body>
</html>