<?php
/**
 *
 * @author     	Trường An Phạm Nguyễn
 * @copyright  	2011, The authors
 * @license    	GNU AFFERO GENERAL PUBLIC LICENSE
 *				http://www.gnu.org/licenses/agpl-3.0.html
 * @link		https://github.com/cntn02/Semantic-document-base
 *
 * Jun 15, 2011
 **/
?>

<form name="frmUploadDocument" id="frmUploadDocument" method="post" enctype="multipart/form-data" action="upload/take_upload.php?step=2">
<?php


$lastDocumentID = isset($_GET['lastDocID']) ? $_GET['lastDocID'] : 1;



	echo '<h2>Specific information for document of type ' . $document_type[$lstType]['name'] . '</h2><hr>';
	foreach ($document_type[$lstType]['structure'] as $field ){
?>
				<div class="block">
<?php
    echo '     		<label>' . $field['display_name'] . '</label>
    				<label>' . $field['description'] . '</label>
	            	<textarea id="' . $field['field_name'] . '" name="' . $field['field_name'] . '" cols="" rows=""></textarea>
	            	<script language="Javascript" type="text/javascript">
						var hb_icon_set_default = $("#' . $field['field_name'] .'").css("height","100").css("width","600").htmlbox({';
?>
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
<?php
	}
	$tm = ($_GET['upLocation'] == 'ad')?'../':'';
?>

 	<div class='clear'></div>
	<br />
	<input id="lstType" type="hidden" name='lstType' value='<?php echo $lstType; ?>' />
	<input id="lastID_doc" type="hidden" name='lastDocumentID' value='<?php echo $lastDocumentID; ?>' />
	<input type="hidden" name="upLoc" value="<?php echo $_GET['upLocation']; ?>" />
	<input id="addDocument" type="submit" value="Save" />
	<div class="clear"></div>
</form>
<div id="boxOverlay"></div>
<div id="ajaxLoading_keyphrase"><img src="<?php echo $tm; ?>src/img/ajax-loader.gif" alt='Please wailt' /></div>
<script type="text/javascript">
	$('#dateUpload').val(getToday());


	var options = {
	        target:        '.insertContent'
		        // target element(s) to be updated with server response
	};
	/*
 	$("#frmUploadDocument").submit(function() {
	 //$(this).ajaxSubmit(options);
	 //$(this).ajaxSubmit();
	 $("#boxOverlay").fadeIn(400);
	 //$('#ajaxLoading_keyphrase').show();
	 //alert('here');
	 $(this).submit();
	 //return false;

 	}
 	);*/

</script>
