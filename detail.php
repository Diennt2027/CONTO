
<?php

require_once dirname(__FILE__).'/admin/config.php';
require_once dirname(__FILE__).'/functions/function.php';
require_once dirname(__FILE__).'/functions/f_upload.php';
require_once dirname(__FILE__).'/functions/file_management.php';
require_once dirname(__FILE__).'/functions/type_structure.php';

if(isset($_GET['id'])){
	global $linkDatabase;
	// get the document's id
	$idDoc = $_GET['id'];
	// query the Document's metadata
	$detail_metaData_Doc = mysql_fetch_array(select($linkDatabase,'*','`document`',"`idDocument` = '{$idDoc}'"));
	// query specific Document's detail
	$detail_Doc = mysql_fetch_array(select($linkDatabase, '*', $document_type[$detail_metaData_Doc['idType']]['detail_table_name'], "`id_document` = '{$idDoc}'"));

}
?>
<!DOCTYPE HTML>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>Detail of <?php echo $detail_metaData_Doc['title']; ?></title>
<link rel="shortcut icon" type="image/x-icon" href="src/img/iconKhotainguyen.ico" />
<title><?php echo "Detail of ".$detail_metaData_Doc['title']; ?></title>
<link href="src/css/reset.css" type="text/css" rel="stylesheet">
<link href="src/css/style.css" type="text/css" rel="stylesheet">
<script type="text/javascript" src="src/js/jquery-1.5.min.js"></script>
<script type="text/javascript" src="src/js/function.js"></script>
<script type="text/javascript" src="src/js/smoothscroll.js"></script>
<!-- Rating -->
<script type="text/javascript" src="src/js/jquery.MetaData.js"></script>
<script type="text/javascript" src="src/js/jquery.rating.js"></script>
<link href="src/css/jquery.rating.css" type="text/css" rel="stylesheet">
<!-- End Rating -->
<!-- Slider -->
<script type="text/javascript" src="src/js/jquery.jcarousel.min.js"></script>
<link href="src/css/skin.css" type="text/css" rel="stylesheet">
<!-- Slider -->
<script>
$(document).ready(function(){
	var wHeight = $(window).height();
	var wWidth = $(window).width();

	var l2 = $("#mainResult").width()-$(".left_detail_col").width();
	$(".right_detail_col").css({'width':l2});
	$(".left_detail_col").css({'min-height':wHeight-35});
	$(".commentZone").css({'width':l2});

	$('.commentHeader h3').click(function(){$('.commentToggle').slideToggle('slow');});

	$('.starIMG').rating({
  		callback: function(value, link){
	   alert("The value selected was '" + value);
	   // To submit the form automatically:
	   //this.form.submit();

	   // To submit the form via ajax:
	   //$(this.form).ajaxSubmit();
  	}
 	});

	// slider
	/*
	jQuery('#mycarousel').jcarousel({
   		wrap: 'circular'
   	});*/
});
</script>
</head>
<body>
<nav id="top_line">
	<?php require_once dirname(__FILE__).'/top_navigationBar.php'; ?>
</nav><!-- end navigation -->
<a id="backToTop" href="#logoKhotainguyen_detail" title="Top"><img src="src/img/iconUp.png" alt="Back to top"></a>
<div id="mainResult" class="mainDetail_bg">
    <aside class="left_detail_col">
    	<div class="searchInput_Detail">
			<a id="logoKhotainguyen_detail" href="index.php" title="Homepage"><img src="src/img/imgLogo_small.png" alt="Khotainguyen"></a>
        </div>
        <div class="left_Document_Detail">
    	<p>Detail</p>
		<ul>
			<?php echo returnMetadata_detail($detail_metaData_Doc['idType']); ?>
			<li><a href="#dtReference">Relation</a></li>
			<li><a href="#commentZone">Comment</a></li>
		</ul>
        </div>
    </aside>
    <div class="right_detail_col">
    	<div class="searchInput_Detail">
            <form method='get' id="searchInput_smallForm_Detail" action="search.php">
                <input id="searchInput_small" name="searchInput" type="text">
                <div id="inputShadow">search shadow</div>
            </form>
        </div>
        <section class="detailInfo">
        	<header>
            	<p><?php echo $detail_metaData_Doc['title']; ?> </p>
                <div id="detail_toolbar">
                	<ul>
                    	<li><a href=" <?php echo "download.php?id=$idDoc"; ?>" title="Download"><img src="src/img/imgToolDownload.png" height="21" width="21" ></a></li>
                        <li><a href="#" title="Share"><img src="src/img/imgToolShare.png" height="21" width="21" ></a></li>
                        <li><a href="#" title="Bookmark"><img src="src/img/imgToolBookmark.png" height="21" width="21" ></a></li>
                        <li><a href="#" title="Print"><img src="src/img/imgToolPrint.png" height="21" width="21" ></a></li>
                        <li><a href="#" title="Report"><img src="src/img/imgToolReport.png" height="21" width="21" ></a></li>
                    </ul>
                </div>
                <div class="clear"></div>
                <hr>
            </header>

            <article>
            	<div class="detail_Metadata">
        			<p class="detail_1" id="dtMeta_author">Author</p>
        			<p><?php echo returnAuthorName($detail_metaData_Doc['idDocument']);?></p>
        			<p class="detail_1" id="dtMeta_publisher">Publisher</p>
        			<p><?php
        				$x = returnPublisher($detail_metaData_Doc['idPublisher']);
        				echo $x['name']; ?></p>
        			<p class="detail_1" id="dtMeta_publishedDate">Published Date</p>
        			<p><?php echo $detail_metaData_Doc['date_published']; ?> </p>
        			<p class="detail_1" id="dtMeta_year">Year</p>
        			<p><?php echo returnPublishYear($detail_metaData_Doc['date_published']); ?></p>
        			<p class="detail_1" id="dtMeta_type">Type</p>
        			<p><?php echo returnTypeName($detail_metaData_Doc['idType']); ?></p>
        			<p class="detail_1" id="dtMeta_keyphrase">Keyphrase</p>
        			<p><?php
        				if(trim($detail_metaData_Doc['keyphrase_graph']) != '') echo $detail_metaData_Doc['keyphrase_graph']; else echo 'UNKNOWN';

        				?>
        			</p>
        			<p class="detail_1" id="dtMeta_location">Location</p>
        			<p><?php echo get_upload_path($detail_metaData_Doc['idSubject']); ?></p>
        		</div>
            	<div id="imgCover_detail">
                	<img src="image/<?php echo $detail_metaData_Doc['file_name_cover']; ?>" alt="Cover" width="140" height="184" >
                </div>

				<?php
				/*
				 * Ignore filed name:
				 */

				$ignore_field = array('index');
				foreach ($document_type[$detail_metaData_Doc['idType']]['structure'] as $d){
				//while ($d = mysql_fetch_array($detail_structure)) {
					//var_dump($d);
					if ( in_array($d['field_name'], $ignore_field))
						continue;

					echo "<p class='detail_1' id='dt" . $d['field_name'] . "'>" . $d['display_name'] . "</p>";
					echo '<p>' .post_out(
											(isset( $detail_Doc[$d['field_name']])?
											$detail_Doc[$d['field_name']] : ""
										)
								) . '</p>';
				}
				?>

				<?php require_once dirname(__FILE__).'/detail/detail_relation.php'; ?>
            </article>
        </section>
        <section class='commentZone' id="commentZone">
        	<div class='commentHeader'>
        		<h3>Comment Zone</h3>
        	</div>
        	<div class='commentToggle'>
        		<div class='commentForm'>
	        		<form method='post' id='commentFormSubmit'>
	        			<input type='text' name='userPost' placeholder='Post as ...'/>
	        			<textarea name="contentComment" cols="" rows="" placeholder='Content goes here ...'></textarea>
	        			<input id='commentSubmit' type='submit' value='Post' />
	        			<input id='dateComment' name='dateComment' type='hidden'/>
	        			<input name='documentComment' type='hidden' value="<?php echo $idDoc; ?>" />
	        		</form>
	        	</div>
	        	<div class='commentBlock'>
	        		<div class='commentHere'>
	        		<article>
	        			<?php $x = "select * from `comments` where `id_document` = '{$idDoc}'";
	        			$x = mysql_query($x,$linkDatabase);
	        			while($d = mysql_fetch_array($x)){
	        			?>
			        	<h3><?php echo $d['id_user']; ?>says: <?php echo $d['dateComment']; ?></h3>
			        	<p> <?php echo $d['content']; ?></p>
			        	<?php }?>
					</article>
	        		</div>
	        		<div class='commentPage'>
	        			<ul>
	        				<li>1</li>
	        			</ul>
	        		</div>
        		</div>
        	</div>
        	<script>

        		$('#dateComment').val(getToday());
			  // attach a submit handler to the form
			  $("#commentFormSubmit").submit(function(event) {
			    // stop form from submitting normally
			    event.preventDefault();

			    // get some values from elements on the page:
			    var $form = $( this ),
			        name = $form.find( 'input[name="userPost"]' ).val(),
					content = $form.find( 'textarea[name="contentComment"]' ).val(),
					date = $form.find( 'input[name="dateComment"]' ).val(),
					idDoc = $form.find( 'input[name="documentComment"]' ).val(),
			        url = "functions/ajaxCall.php?type=comment";

			    // Send the data using post and put the results in a div
			    $.post(
					url,
					{ name: name, content:content, date:date, idDoc:idDoc} ,
			      	function( data ) {
						$('.commentHere').html(data);
					},
					"html"
			    );
			  });
			</script>

        </section>
    </div>
    <div class="clear"></div>
</div>
<div class="clear"></div>
<footer>
</footer>

</body>
</html>
