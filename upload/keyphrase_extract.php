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

function updateKeyphrase_Graph($idDoc){
	//global variable
	global $linkDatabase;
	//global $onto;
	global $document_type;

	//Full document array
	$lstFullDoc = array();

	//Convert the full document table into Array

	$lstDoc_SQL = "select `idDocument`,`idType`,title,LOWER(`title`),description,LOWER(`description`) from `document` where `idDocument` = '$idDoc'"; echo $lstDoc_SQL;
	$lstDoc_SQL = mysql_query($lstDoc_SQL,$linkDatabase);
	$number_of_field = mysql_num_fields($lstDoc_SQL);

	$key_list = select($linkDatabase, 'id_keyphrase ,text', 'keyphrase', 'auto_extract');
	while($e = mysql_fetch_assoc($key_list))
		$list_all_keyphrase[$e['id_keyphrase']] = $e['text'];

	//Loop through each row, get data from each field in eachrow
	//then assign them into an array, assign this array into lstFullDoc
	while($s = mysql_fetch_assoc($lstDoc_SQL)){
		$a = $s;
		$a['keyphrase_list'] = '';
		$lstFullDoc[] = $a;
	}


	$t_start = microtime(true);
	for($i = 0;$i < count($lstFullDoc); $i++){
		echo "<br/><br/>\n \nprocessing ....". $lstFullDoc[$i]['LOWER(`title`)'];
		//echo "\n\nprocessing ....";

		$start = microtime(true);


		//Query to get the detail table name
		$detail_table = $document_type[ $lstFullDoc[$i]['idType'] ]['detail_table_name'];
		$fields = $document_type[ $lstFullDoc[$i]['idType'] ]['search_field'];

		if (__DEBUG__){
			print "fields = $fields </br> detail_table = $detail_table";

		}
		//Query to get the detail Document data
		$detail_Doc = select($linkDatabase, $fields,"`{$detail_table}`","`id_document` = '{$lstFullDoc[$i]['idDocument']}'");

		$detail = null; $detail_str = '';
		if ($detail_Doc && mysql_num_rows($detail_Doc)) {
			$dt = mysql_fetch_assoc($detail_Doc);
			foreach ($dt  as $value)
				$detail_str .= ' ' . $value;
		}

		if (__DEBUG__){
			print "$detail_str </br>";
		}

		//echo "<br/>\n $detail_str";
		foreach ($list_all_keyphrase as $keyphrase_id => $keyphrase ) {
			//$keyphrase_id = $keyphrase;

			//Check whitespace,trim
			$keyphrase = trim(stripWhiteSpace($keyphrase));

			$a = $lstFullDoc[$i]['LOWER(`title`)']. ' '. $lstFullDoc[$i]['LOWER(`description`)'];
			//Convert to lower only if $kyephrase is longer than 6 character
			if (strlen($keyphrase) > 6){
				$keyphrase = strtolower($keyphrase);
				$a = $lstFullDoc[$i]['title'] . ' ' . $lstFullDoc[$i]['description'];
			}
			else
				$a = $lstFullDoc[$i]['LOWER(`title`)']. ' '. $lstFullDoc[$i]['LOWER(`description`)'];

			$patern = cleanString($keyphrase);

			//if(match_s($keyphrase, $lstFullDoc[$i]['LOWER(`title`)'] . $lstFullDoc[$i]['LOWER(`description`)'])){
			if(preg_match($patern, $a )){
			//if (strstr( $lstFullDoc[$i]['LOWER(`title`)'] . $lstFullDoc[$i]['LOWER(`description`)'], $keyphrase)){
				$lstFullDoc[$i]['keyphrase_list'] .= $keyphrase_id.',';
			}else if (preg_match($patern, $detail_str)){
				$lstFullDoc[$i]['keyphrase_list'] .= $keyphrase_id.',';
			}
		}

		$end = microtime(true);

		echo "\n Processing took . " . ($end - $start) . " seconds ";
	}

	//Update keyphrase graph into `document` table
	for($i = 0; $i < count($lstFullDoc); $i++){

		if( $lstFullDoc[$i]['keyphrase_list'] != ''
			 && $lstFullDoc[$i]['keyphrase_list'][strlen($lstFullDoc[$i]['keyphrase_list'])-1] == ',')
			$lstFullDoc[$i]['keyphrase_list'] = substr($lstFullDoc[$i]['keyphrase_list']
														,0
												,strlen($lstFullDoc[$i]['keyphrase_list'])-1);
		return $lstFullDoc[$i]['keyphrase_list'];
	}
	$t_end = microtime(true);

	echo "Total time: " . ($t_end - $t_start) . ' seconds ';
}

//Return keyphrase text in HTML span
function returnKeyphrase_HTML($lstKey,$loc){
	global $linkDatabase;
	$a = "select * from `keyphrase` where `id_keyphrase` in ({$lstKey}) ";
	/*
	if (__DEBUG__)
		echo $a.'<br />';
	*/

	$c = "";
	$e = ($loc == 'ad')?'../':'';
	$img = "<img width='14' height='14' class='remove' src='{$e}src/img/iconError.png' alt='Remove'>";
	foreach($lstKey as $text){
		$c .= "<span>{$text},{$img}</span>";
	}
	return $c;

	return false;
}

function edge_to_HTML($edge, $loc){
	global $linkDatabase;
	global $onto;

	/*
	 if (__DEBUG__)
	echo $a.'<br />';
	*/
	$c = "";
	$e = ($loc == 'ad')?'../':'';
	$img = "<img width='14' height='14' class='remove' src='{$e}src/img/iconError.png' alt='Remove'>";
	//while($d = mysql_fetch_array($a)){
	foreach ($edge as $one_edge){
		$text = '["' . $one_edge[0]
					. '","' . $one_edge[1] 
					. '","' .  $one_edge[2] 
				. '"]'
				;
		$c .= "<span>{$text},{$img}</span>";
	}
	return $c;

	return false;
}
?>