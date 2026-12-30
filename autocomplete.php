<?php

require_once dirname(__FILE__) . '/admin/config.php';

	$div = explode('_',$_GET['divAuto']);
	$param = $_GET["term"];

	switch ($div[0]) {
		case '#autoKeyphrase':{$sql = "SELECT `text` FROM `keyphrase` WHERE `text` like '%$param%'";}break;
		case '#autoAuthor':{$sql = "SELECT `name` FROM `author` WHERE name like '%$param%'";}break;
		case '#autoNXB':{$sql = "SELECT `name` FROM `publisher` WHERE name REGEXP '^$param'";}break;
		case '#autoLang':{$sql = "SELECT DISTINCT(`language`) FROM `document` WHERE language REGEXP '^$param'";}break;
		case 'keyphraseRelation' : {$sql = "SELECT `description` FROM `keyphrase_relationship` WHERE `description` like '%$param%'";} break;
		case '#autoRelation':{
			$sql = "SELECT `title` FROM `document` WHERE title REGEXP '^$param'";}break;
	}

	$sql .= " LIMIT 0, 15";

	//echo 'div is '.$div[0].'<br /> sql '.$sql;
	$query = mysql_query($sql,$linkDatabase);
	//var_dump($query);


	//build array of results
	$result_array = array();
	for ($x = 0, $numrows = mysql_num_rows($query); $x < $numrows; $x++) {
		//$row = mysql_fetch_assoc($query);
		$row = mysql_fetch_array($query);

		$result_array[$x] = array( 'name' => $row[0] );

/*
    	switch ($div[0]) {
    		case '#autoKeyphrase':{$result_array[$x] = array("name" => $row["text"]);}break;
    		case '#autoAuthor':{ $a = $row['name']; $result_array[$x] = array("name" => $a);  }break;
    		case '#autoNXB':{ $result_array[$x] = array("name" => $row["name"]);}break;
    		case '#autoLang':{ $result_array[$x] = array("name" => $row["language"]);}break;
    		case '#autoRelation':{ $result_array[$x] = array("name" => $row["title"]);}break;
    	}
*/
	}

	//var_dump($result_array);
	//echo JSON to page

	$response = $_GET["callback"] . "(" . json_encode($result_array) . ")";


	echo $response;

	//mysql_close($linkDatabase);

?>