<?php
/**
 *
 * @author     	Tr??ng An PH?M NGUY?N
 * @author     	H?ng ??c QUÁCH
 * @copyright  	2011, The authors
 * @license    	GNU AFFERO GENERAL PUBLIC LICENSE
 *				http://www.gnu.org/licenses/agpl-3.0.html
 * @link		https://github.com/cntn02/Semantic-document-base
 *
 * Jul 30, 2011
 **/
$lstKey = isset($_POST['lstKeyphrase']) ? $_POST['lstKeyphrase'] : ' {"keyphrase":["507","965","1087","1221","1253","1454","1455","1500","1586","1608","1673","1697","1703","1751","1780","1805","1873","1935","2032","2092","2109","2155","2257","2321","2322","2416","2436","2568","2641","2695","2783","3226","3303","3549","3550","3567","3574","3766","3791","3836","3974","3975","4073","4078","4152","4199","4318","4373","4415","4547","4587","4599","4611","4612","4662","4672","4713","4787","4828","5000","5017","5085","5167","5213","5235","5249","5272","5288","5470","5575","5595","5612","5883","6048","6056","6138","6302","6395","6421","6555","6601","6679","6696","6706","6889","6919","6962","6968","7030","7032","7137","7154","7166","7168","7192","7305","7392","7452","7830","7841","7852","7927","7945","7982","8052","8102","8293","8320","8368","8369","8449","8475","8483","8487","8579","8595","8693","8744","8840","8858","8895","8897","8994","9151","9266","9315","9317","9344","9379","9496","9886","9887","9888","10031","10153","10264","10413","10421","10427","10446","10521","10530","10674","10754","10820","10840","10861","10863","10866","11188","11199","11250","11395","11460","11552","11565","11602","11734","11743","11925","11996","12013","12017","12026","12048","12241","12394","12395","12535","12750","12772","12787","12835","12866","12904","12926","13180","13215","13241","13284","13351","13466","13535","13550","13945","13951","13978","14063"],"edge":[[3226,6919,1],[3836,1703,1],[4318,1805,1],[5167,1673,1],[9344,7154,1],[5235,9266,2],[5272,11743,2],[5272,12866,2],[6601,8858,2],[7166,2416,2],[7305,13180,2],[7945,9379,2],[8483,13351,2],[8487,5017,2],[8840,2416,2],[9151,1703,2],[1087,2436,4],[1087,9886,4],[1253,3836,4],[1253,7154,4],[1586,7982,4],[1697,1751,4],[1703,5595,4],[1751,6138,4],[1780,5213,4],[1780,7168,4],[1780,8369,4],[1805,4152,4],[1805,8320,4],[2092,6968,4],[2155,7137,4],[2155,9266,4],[2155,10153,4],[2257,3549,4],[2416,1805,4],[2416,2783,4],[2436,1087,4],[2436,9886,4],[2568,3549,4],[2695,4199,4],[2783,2416,4],[3226,6919,4],[3549,2568,4],[3549,5167,4],[3549,13945,4],[3836,1703,4],[3836,5167,4],[3836,7154,4],[3975,3974,4],[3975,5000,4],[3975,5235,4],[3975,9266,4],[4073,3975,4],[4073,4078,4],[4073,8320,4],[4152,5017,4],[4152,8320,4],[4199,2695,4],[4599,5017,4],[4599,6555,4],[4611,1805,4],[4611,4152,4],[4611,8320,4],[4672,4078,4],[4713,9315,4],[5017,2092,4],[5085,7168,4],[5085,8693,4],[5213,1751,4],[5213,9266,4],[5235,3974,4],[5235,3975,4],[5235,5000,4],[5235,9266,4],[5249,8369,4],[5272,6138,4],[5288,3549,4],[6048,2257,4],[6048,8449,4],[6138,1751,4],[6395,2416,4],[6395,4713,4],[6421,3549,4],[6555,4599,4],[6889,4599,4],[6889,6555,4],[6919,3226,4],[6962,6968,4],[6968,9379,4],[7032,9315,4],[7137,2155,4],[7154,1780,4],[7154,5085,4],[7154,7168,4],[7154,8320,4],[7166,2109,4],[7166,7154,4],[7168,1780,4],[7168,5085,4],[7192,1751,4],[7305,8475,4],[7452,2416,4],[7452,3549,4],[7452,8052,4],[7452,9266,4],[7927,6968,4],[7982,1586,4],[7982,6138,4],[8052,9266,4],[8320,507,4],[8320,4152,4],[8320,7154,4],[8369,1780,4],[8369,2109,4],[8369,7154,4],[8369,7168,4],[8475,7305,4],[8487,4599,4],[8595,8320,4],[8595,8369,4],[8595,10421,4],[8693,5085,4],[8693,7168,4],[8840,5017,4],[8840,6138,4],[9151,1455,4],[9266,2155,4],[9266,3974,4],[9266,3975,4],[9266,4078,4],[9266,5000,4],[9266,5235,4],[9266,7030,4],[9315,4713,4],[9317,507,4],[9344,507,4],[9886,2436,4],[10031,7392,4],[10153,2155,4],[5575,4152,5],[10413,8320,5],[507,7154,6],[507,8320,6],[1805,10820,6],[1935,2436,6],[1935,6302,6],[2155,7137,6],[2321,7154,6],[2436,1087,6],[2783,7154,6],[4073,3766,6],[4713,6138,6],[6056,7192,6],[7852,7168,6],[8744,10866,6]]}' ;
//$lstKey = isset($_POST['lstKeyphrase']) ? $_POST['lstKeyphrase'] : '{"keyphrase":[],"edge":[]}';
$upLoc = isset($_POST['upLoc']) ? $_POST['upLoc'] : "";
$timeDoc = isset($_POST['timeDoc'])? $_POST['timeDoc'] : "";
$idDoc = isset($_POST['idDoc']) ? $_POST['idDoc'] : "6";



if (__DEBUG__){
	echo "list extracted keyphrase: ";
	var_dump ($lstKey);
}
require_once dirname(__FILE__).'/keyphrase_extract.php';
require_once dirname(__FILE__).'/../functions/ontology.php';
require_once dirname(__FILE__).'/../functions/custom_keyphrase_graph.php';

//Convert keyphrase_graph id to keyphrase_graph clear:
$kg = new custom_keyphrase_graph();
$kg->init($lstKey);
$a = json_decode( $kg->to_string_clear());

$lst_key = $a->keyphrase;
$lst_edge = $a->edge;

// if (__DEBUG__){
// 	var_dump($lst_key);
// 	var_dump($lst_edge);
// }
?>
<form name="frmUploadDocument" id="frmUploadDocument" method="post" enctype="multipart/form-data" action="upload/take_upload.php?step=3">

        	<div class="block">
            	<label>Keyphrase <span>(Multi) - Cách nhau bởi dấu ,</span></label>
	            <div class="friends" id='wrapKeyphrase'>
					<input class ='noEnter' id="autoKeyphrase" type="text" name="lstKeyphrase" value='' />
					<?php if($lstKey != '') echo returnKeyphrase_HTML($lst_key, $upLoc)?>
					<div class='clear'></div>
				</div>
	            <div class="clear"></div>
            </div>

			<div class="block">
            	<label> Relation <span>Fill the following text box  (in order)</span></label>
	            <div class="friends" id='wrapEdge'>
	            	<label> Source keyphrase</label>
					<input class ='noEnter' id="source" type="text" name="source" value='' />
					<label> destination keyphrase  </label>
					<input class ='noEnter' id="destination" type="text" name="destination" value='' />
					<label> Relation ship</label>
					<input class ='noEnter' id="relation" type="text" name="relation" value='' />

					<input id="addRelation" type="button" onclick='add_relation(source,destination,relation,padding);' value='Add' />
					<br/>
					<br/>
					<br/>
					<input class ='noEnter' id="padding" type="hidden" name="padding" value='' />
					<?php if($lstKey != '') echo edge_to_HTML($lst_edge, $upLoc)?>
					<div class='clear'></div>
				</div>
	            <div class="clear"></div>
            </div>

            <br />
            <div class="clear"></div>
            <div class="block">
            		<label>Option</label>
	            	<select name="selectOption" class="dob">
		            	<option value='1'>Continue edit keyphrase graph</option>
		            	<option value='2'>Finish the upload process</option>
		            </select>
            		<div class="clear"></div>
			</div>
            <input id="addDocument" type="submit" value="Add" />
            <!--  Hidden  -->
            <input type="hidden" value="" id="keyphrase" name="keyphrase" />
            <input type="hidden" value="" id="edge" name="edge" />
            <input type="hidden" name='upLocation' value='<?php echo $upLoc; ?>' />
            <input type="hidden" name='timeDoc' value='<?php echo $timeDoc; ?>' />
            <input type="hidden" name='idDoc' value='<?php echo $idDoc; ?>' />
            <input type="hidden" value="<?php if(isset($_COOKIE['mssv'])){echo $_COOKIE['mssv']; }else echo '07520092'; ?>" name="idMember" id="idMember" />
            <!--  lấy tên folder -->
            <!--<input type="hidden" value="" name="subject" id="subject"/>-->
            <div class="clear"></div>
 </form>
 <script type="text/javascript">
        		var options = {
        		        target:        '.insertContent'   //target element(s) to be updated with server response
        		};

	        	 $("#frmUploadDocument").submit(function() {
	        		 event.preventDefault();
	        	 });

	        	 $("#addDocument").click( function(){
					 var x = $('#wrapKeyphrase > span').text();
	        		 //alert(x);
		        	 $("#keyphrase").val(x);

	        		 var x = $('#wrapEdge > span').text().trim();
	        		 //alert(x);
		        	 $("#edge").val(x);

	        		 $("#frmUploadDocument").submit();
	        		 // .ajaxSubmit(options);
				});
</script>