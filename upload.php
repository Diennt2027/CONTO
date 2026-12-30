<?php

	require_once dirname(__FILE__) . '/functions/f_quanlyuser.php'; //Dung chung function voi upload
	require_once dirname(__FILE__) . '/functions/f_quanlydocument.php';
	$relationLi = returnRelationTable();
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
var step = -1;
var reLi = "<?php echo $relationLi; ?>";
$(document).ready(function(){

	var wHeight = $(window).height();
	var wWidth = $(window).width();

	var l2 = $("#mainResult").width()-$(".left_detail_col").width();
	$(".right_detail_col").css({'width':l2});

	//autocomplete
	// pos: 1 UI
	// pos: 2 Admin
	autoComplete('#autoAuthor','#wrapAuthor',1);
	autoComplete('#autoNXB','#wrapNXB',1);
	autoComplete('#autoLang','#wrapLang',1);
	autoComplete('#autoRelation','#autoRelation',1);
	autoComplete('#autoRelation','#wrapRelation',1);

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
        		<li><a href="#autoAuthor">Author</a></li>
            	<li><a href="#titleDoc">Title</a></li>
            	<li><a href="#NXB">NXB</a></li>
            	<li><a href="#language">Ngôn ngữ</a></li>
            	<li><a href="#source">Source</a></li>
            	<li><a href="#rights">Rights</a></li>
            	<li><a href="#coverage">Coverage</a></li>
            	<li><a href="#file_upload">Upload file</a></li>
            	<li><a href="#file_upload_cover">Upload cover</a></li>
            	<li><a href="#lstCategory">Chủng loại</a></li>
            	<li><a href="#lstType">Loại tài nguyên</a></li>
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
		        <form name="frmUploadDocument" id="frmUploadDocument" method="post" enctype="multipart/form-data" action="upload/take_upload.php?step=1&ui=1">

					<div class="block file_upload_2">
		            	<label>Source tài liệu<span id='docExAllow'>(*)</span></label>
		            	<input id="file_upload" type="file" name="file_upload" size="79">
			            <div class="clear"></div>
		            </div>
		            <div class="block">
		            	<label>Source trang bìa<span></span></label>
		            	<input id="file_upload_cover" type="file" name="file_upload_cover" size="79">
			            <div class="clear"></div>
		            </div>

		        	<div class="block" style="width:600px; padding-top:10px; ">
		            	<section class="result_list ajaxUI_brwose">
				    	<div class="headerContent"><h3></h3></div>
				    	<div id="pgAjaxBrowseDocument"></div><!-- end div pgBrowseDocument -->
				    	<script type="text/javascript">browseDocumentAjax(<?php if(isset($_GET['idx'])) echo $_GET['idx']; else echo 1; ?>,3);</script>
				   		</section>
		            </div>
		            <div class='clear'></div>
		            <div class="block">
		            	<label>Tác giả <span>(Multi) - Cách nhau bởi dấu ,</span></label>
			            <div class="friends" id='wrapAuthor'>
							<input class ='noEnter' id="autoAuthor" type="text" name="author">
							<div class='clear'></div>
						</div>
			            <div class="clear"></div>
		            </div>
			        <div class="block">
		            	<label>Tựa đề <span>(*)</span></label>
			            <input class ='noEnter' type="text" name="title"/>
			            <div class="clear"></div>
		            </div>
		            <div class="block">
		            	<label>NXB <span> ( Chỉ nhập một NXB )</span></label>
		            	<div class="friends" id='wrapNXB'>
							<input class ='noEnter' id="autoNXB" type="text" name="NXB">
							<div class='clear'></div>
						</div>
			            <div class="clear"></div>
		            </div>
		            <div class="block">
		            	<label>Language<span> ( Chỉ nhập một ngôn ngữ )</span></label>
		            	<div class="friends" id='wrapLang'>
							<input class ='noEnter' id="autoLang" type="text" name="language">
							<div class='clear'></div>
						</div>
			            <div class="clear"></div>
		            </div>
		            <div class="block">
		            	<label>Source<span></span></label>
			            <input class ='noEnter' type="text" name="source"/>
			            <div class="clear"></div>
		            </div>
		            <div class="block">
		            	<label>Rights<span></span></label>
			            <textarea id="rights" name="rights" cols="" rows=""></textarea>
			            <script language="Javascript" type="text/javascript">
						var hb_icon_set_default = $("#rights").css("height","100").css("width","600").htmlbox({
						    toolbars:[
							     ["cut","copy","paste","separator_dots","bold","italic","underline","strike","separator","sub","sup","separator_dots","undo","redo","separator_dots",
								 "left","center","right","justify","separator_dots","ol","ul","indent","outdent","separator_dots","link","unlink","image"],
								 ["code","removeformat","striptags","separator_dots","quote","paragraph","hr","separator_dots",
									 {icon:"new.gif",tooltip:"New",command:function(){hb_icon_set_default.set_text("<p></p>");}},
									 {icon:"open.gif",tooltip:"Open",command:function(){alert('Open')}},
									 {icon:"save.gif",tooltip:"Save",command:function(){alert('Save')}}
								  ]
							],
							icons:"default",
							skin:"silver"
						});
						</script>
			            <div class="clear"></div>
		            </div>
		            <div class="block">
		            	<label>Coverage<span></span></label>
			            <input class ='noEnter' type="text" name="coverage"/>
			            <div class="clear"></div>
		            </div>
		            <div class="block">
		                <label>Chủng loại</label>
		                <select name="lstCategory" id="lstCategory" onchange='changeCategory(value,1);'> <!-- change in admin/ui -->
		                    <?php
		                        $sql_query = select($linkDatabase,'*','`category`');
		                        while($d = mysql_fetch_array($sql_query)){
		                    ?>
		                    <option  value="<?php echo $d['idCategory']; ?>"><?php echo $d['name']; ?></option>
		                    <?php } ?>
		                </select><br />
		                <div class="clear"></div>
		            </div>
		            <script type="text/javascript">changeCategory(1,1);</script> <!-- change in admin/ui -->
		            <!--  ajax category -->
		            <div class="block" id="loaitainguyenSelect"></div>

		            <div class="block">
		            	<label>Relation</label>
		            	<input id="addRelation" type="button" onclick='addRelationBlock(1); autoComplete("#autoRelation_"+step,"#wrapRelation_"+step,1); ' value='Add' />
		            	<div class='clear'></div>
		            	<div class='blockRelation_area'></div>
		            	<!--
			            <div class='blockRelation'>
				            <select name="selectRelation_0" class="dob" onchange='returnRelation_temp(value,1,"selectRelationTemp_0");'>
			            		<?php //echo returnRelationTable(); ?>
			            	</select>
			            	<div class='clear'></div>
			            	<div class="friends" id='wrapRelation_0' >
			            		<label>Target</label>
								<input id="autoRelation" type="text" name="relation" style='margin-top:5px;'>
								<input type="hidden" value="" id="autoNameRelationship_0" name="autoNameRelationship_0"/>
								<div class='clear'></div>
							</div>
			            	<div class='selectRelationTemp_0'></div>

			            	<div class="clear"></div>
			            </div>
			             -->
		            </div>
		            <div class="block">
		            	<label>Ngày XB</label>
			            <select name="selectDate" class="dob">
		            		<?php echo returnDate(); ?>
		            	</select>
		            	<select name="selectMonth" class="dob">
		            		<?php echo returnMonth(); ?>
		            	</select>
		            	<select name="selectYear" class="dob">
		            		<?php echo returnYear(); ?>
		            	</select>
		            	<div class="clear"></div>
		            </div>
		            <div class="block">
		            	<label>Mô tả tài liệu</label>
		            	<textarea id="motaDoc" name="motaDoc" cols="" rows=""></textarea>
		            	<script language="Javascript" type="text/javascript">
						var hb_icon_set_default = $("#motaDoc").css("height","100").css("width","600").htmlbox({
						    toolbars:[
							     ["cut","copy","paste","separator_dots","bold","italic","underline","strike","separator","sub","sup","separator_dots","undo","redo","separator_dots",
								 "left","center","right","justify","separator_dots","ol","ul","indent","outdent","separator_dots","link","unlink","image"],
								 ["code","removeformat","striptags","separator_dots","quote","paragraph","hr","separator_dots",
									 {icon:"new.gif",tooltip:"New",command:function(){hb_icon_set_default.set_text("<p></p>");}},
									 {icon:"open.gif",tooltip:"Open",command:function(){alert('Open')}},
									 {icon:"save.gif",tooltip:"Save",command:function(){alert('Save')}}
								  ]
							],
							icons:"default",
							skin:"silver"
						});
						</script>
		            	<div class="clear"></div>
		            </div>

		            <!-- ajax Detail based
		            <div id="ajaxDetailBased">

		            </div>end ajax Detail based -->
		            <br />
		            <div class="clear"></div>
		            <input id="addDocument" type="submit" value="Add" />
		            <!--  Hidden  -->
		            <input type="hidden" name="idFolder_selected" id="idFolder_selected" />
		            <input type="hidden" value="" id="dateUpload" name="dateUpload" id="date"/>
		            <input type="hidden" value="" id="autoNameAuthor" name="autoNameAuthor"/>
		            <input type="hidden" value="" id="autoNameNXB" name="autoNameNXB"/>
		            <input type="hidden" value="" id="autoNameLang" name="autoNameLang"/>

		            <input type="hidden" value='ui' name='upLocation' />
		            <input type="hidden" value="<?php if(isset($_COOKIE['mssv'])){echo $_COOKIE['mssv']; }else echo '07520092'; ?>" name="idMember" id="idMember"/>
		            <!--  lấy tên folder -->
		            <!--<input type="hidden" value="" name="subject" id="subject"/>-->
		            <div class="clear"></div>
		        </form>
    	</div><!-- end div insertContent -->
        </section>
        <script type="text/javascript">
        		$('#dateUpload').val(getToday());

        		var options = {
        		        target:        '.insertContent'   //target element(s) to be updated with server response
        		};

        		$("#addDocument").click( function(){

	        		 var x = $('#wrapAuthor > span').text().trim();
		        	 $("#autoNameAuthor").val(x);
		        	 //alert($("#autoNameAuthor").val());

		        	 var y = $('#wrapNXB > span').text().trim();
		        	 $("#autoNameNXB").val(y);
		        	 //alert($("#autoNameNXB").val());

		        	 for(var i =0; i<=step;i++){
			        	 var tag = '#wrapRelation_'+i+' > span';
			        	 var tagHidden = '#autoNameRelationship_'+i;
		        		 var z = $(tag).text().trim();
			        	 $(tagHidden).val(z);

		        	 }

		        	 $("#autoNameLang").val($('#wrapLang > span').text().trim());
	        		 $("#frmUploadDocument").submit();
        		});

	        	 $("#frmUploadDocument").submit(function() {
	        		 event.preventDefault();

	        	 });


	        	 <?php if(isset($_GET['time'])) echo "alert('".$_GET['time']."');" ?>
		</script>
    </div>
    <div class="clear"></div>
</div>
<div class="clear"></div>
<footer>
</footer>

</body>
</html>