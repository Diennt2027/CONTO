<?php
/**
 *
 * @author     	Trường An Phạm Nguyễn
 * @author     	Hồng Đức Quách
 * @copyright  	2011, The authors
 * @license    	GNU AFFERO GENERAL PUBLIC LICENSE
 *				http://www.gnu.org/licenses/agpl-3.0.html
 * @link		https://github.com/cntn02/Semantic-document-base
 *
 * Jun 17, 2011
 *
 * DIVIDE INTO 2 STEPS
 * 	STEP 1:	Process with metaData of each of Document under Dublin core standards & upload into database
 * 	STEP 2: Working on the specific detail of each type ( Half-auto )
 * 	STEP 3: Upload data into database
 *
 *
 **/
	header('Content-Type: text/html; charset=utf-8');

	require_once dirname(__FILE__).'/../functions/f_upload.php';
	require_once dirname(__FILE__).'/keyphrase_extract.php';
	require_once dirname(__FILE__).'/../functions/file_management.php';
	require_once dirname(__FILE__).'/../functions/type_structure.php';
	require_once dirname(__FILE__).'/../functions/custom_keyphrase_graph.php';
	require_once dirname(__FILE__).'/../functions/ontology.php';

	// Upload metadata
	if(isset($_GET['step']) && $_GET['step'] == '1'){

		if (__TEST__){
			var_dump($_POST);
			return;
		}
		/*
		 * Getting the metaData value, setting the folder path
		 * */
		//title - text
		$title = $_POST['title'];

		// description
		$description = post_in($_POST['motaDoc']);



		// publisher - query ID
	 	$NXB = checkPublisher($_POST['autoNameNXB'],$_POST['NXB']);
	 	//echo $NXB.'<br />';

	 	// language - text
	 	$language = checkLanguage($_POST['autoNameLang'],$_POST['language']);

	 	// source - text
	 	$source = $_POST['source'];

	 	// Rights - text
	 	$rights = post_in($_POST['rights']);

	 	// coverage - text
	 	$coverage = $_POST['coverage'];

	 	// published date -- YY-mm-dd
	 	$selectDate = $_POST['selectDate'];
	 	$selectMonth = $_POST['selectMonth'];
	 	$selectYear = $_POST['selectYear'];
	 	$datePub = $selectYear.'-'.$selectMonth.'-'.$selectDate;

	 	// idType -- value select
		$lstType = $_POST['lstType'];

		// upload date -- YY-mm--dd
		$dateUpload = $_POST['dateUpload'];

		// idMember
		$idMember = $_POST['idMember'];

		//idFolder to be uploaded to --> idSubject
		$idFolderUpload = $_POST['idFolder_selected'];
		$upload_path = get_upload_path($idFolderUpload);

		//echo 'upload path 1: '.$upload_path.'<br />';
		// file_name
		$file_upload = post_in(basename($_FILES['file_upload']['name']));
		//file_name_cover
	 	$file_upload_cover = basename($_FILES['file_upload_cover']['name']);
	 	if($file_upload_cover == '')
	 		$file_upload_cover = 'default_cover.jpg';
		//echo 'upload cover path : '.$file_upload_cover.'<br />';
	 	//idFormat --> query ID
	 	$file_extension_doc = returnExtension_doc($file_upload);

	 	$extension = array(
	 		'pdf'=>'application/pdf'
			,'html'=>'text/html'
			,'xhtml'=>'application/xhtml+xml'
			,'txt'=>'text/plain'
			,''=>'text/text'
	 	);

	 	$format_doc = isset($extension[ $file_extension_doc ] )
	 					? $extension[ $file_extension_doc ]
	 					: 'text/text';

		$rating = 0;
		// number of vote
		$number_of_vote = 0;
		// document kind
		switch($lstType){
			case '4':{$kind = 2;}break;
			case '5':{$kind = 3;}break;
			default:{$kind = 0;}break;
		}

		/*
		 * Upload part:
		 * 	Step 1: check extension
		 * 	Step 2: check file error
		 *  Step 3: check file existence
		 *  Step 4: upload
		 *
		 * */

		/*
		 * check extension
		 *
		 * An's note: Don't check
		 * Why the fuck should we check?
		 *
		 */

	 	//if(checkExtension_doc($file_upload, $kind) && checkExtension_doc($file_upload_cover, 1)){
	 		//$upload_path = '../../book/'.$file_upload;
	 		$upload_path = '../../book'.$upload_path.'/'.$file_upload;
	 		//echo 'upload path 2: '.$upload_path.'<br />';
	 		$upload_img_path = '../../image/'.$file_upload_cover;
	 		//echo 'Image path: '.$upload_img_path.'<br />';

	 		/* FIX 05 07 11
	 		if($_FILES['file_upload']['error'] > 0){
	 			echo "Error".$_FILES['file_upload']['error']." or ".$_FILES['file_upload_cover']['error']."<br />";}
	 		else{*/
	 			if(file_exists($upload_path))
	 			 	echo $file_upload. " or ".$file_upload_cover." already exists";
	 			else{
	 				// upload document
	 				/* comment out to have the REAL UPLOAD
	 				move_uploaded_file($_FILES['file_upload']['tmp_name'], $upload_path);
	 				if($file_upload_cover != 'default_cover.jpg'){
	 					//echo 'cover succeed.<br />';
	 					move_uploaded_file($_FILES['file_upload_cover']['tmp_name'], $upload_img_path);
	 				}
	 				*/
	 				// insert into DB
	 				$insert = insert($linkDatabase,'`document` (`idPublisher`,`idType`,`format`,`idMember`,`title`,`idSubject`,`description`,`date_added`,`date_published`,`language`,`file_name`,`file_name_cover`,`rating`,`number_of_vote`,`Source`,`Rights`,`Coverage`)'
	 								,"('{$NXB}','{$lstType}','{$format_doc}','{$idMember}','{$title}','{$idFolderUpload}','{$description}','{$dateUpload}','{$datePub}','{$language}','{$file_upload}','{$file_upload_cover}','{$rating}','{$number_of_vote}','{$source}','{$rights}','{$coverage}')");
	 				//echo $insert.'<br />';
	 				if($insert){
	 					$lastDocumentID = mysql_insert_id();
		 				$location = $_POST['upLocation'];
		 				//author - query ID
						checkAuthor_auto($_POST['autoNameAuthor'],$lastDocumentID,$_POST['author']);
						//relationship book
						echo 'before FOR';
						foreach($_POST as $key => $value){
							//strrpos($key,'autoNameRelationship_');
							//echo $key.'<br />';
							if(stristr($key,'autoNameRelationship_') !== FALSE){
								$a = explode('_',$key);
								$a = $a[1];
								$parameter = $_POST['parameter_'.$a];
								checkRelation_auto($_POST['autoNameRelationship_'.$a],$_POST['selectRelation_'.$a],$lastDocumentID,$parameter);
							}
						}
						//var_dump($_POST);
						echo 'after FOR';
						//echo $insert;

						if($location == 'ad')
							echo "<script>location.href=\"../admin2.php?nav=uploadDoc_detail&type=$lstType&lastDocID=$lastDocumentID&upLocation=$location\"</script>";
						else
							echo "<script>location.href=\"../upload_detail.php?type=$lstType&lastDocID=$lastDocumentID&upLocation=$location\"</script>";

	 				}else echo $insert;
	 			}
	 		/*}*/
	 	//}else {echo 'wrong file extension <br />';}
	}

	//Upload detail
	if(isset($_GET['step']) && $_GET['step'] == '2'){
		//echo 'Im here';
		$lastDocumentID = $_POST['lastDocumentID'];
		$lstType = $_POST['lstType'];

		//Preapre insert statement:
		$where = "`" . $document_type[$lstType]['detail_table_name'] . "` (`id_document`,";
		$what = "('{$lastDocumentID}',";

		foreach ($document_type[$lstType]['structure'] as $field ){
			$where .= '`' . $field['field_name'] . '`,';
			$what .= "'" . $_POST[ $field['field_name'] ] . "',";
		}

		//Remove trailing comma and add closing brace
		$where = substr($where,0, strlen($where) - 1) . ')';
		$what = substr($what,0, strlen($what) - 1) . ')';

		echo "where = $where </br> /n";
		echo "what = $what </br> /n";

		insert($linkDatabase, $where, $what);


		$lastDetailID = mysql_insert_id();
		echo 'Last detail ID: '.$lastDetailID.'<br />';
		echo 'Last document ID: '.$lastDocumentID.'<br />';
		// Insert keyphrase_graph
		$default = ini_get('max_execution_time');
		set_time_limit(0);

		$time_start = time();
		$lstKeyphrase = updateKeyphrase_Graph($lastDocumentID);
		$time_end = time();
		$time = $time_end - $time_start;

		$a = explode(',', $lstKeyphrase);
		$kg = build_keyphrase_graph($a);
		$lstKeyphrase = "$kg";

		set_time_limit($default);

		$loc = $_POST['upLoc'];

		if($loc == 'ad')
			$pathRedirect = "../admin2.php?nav=uploadKeyphrase";
		else $pathRedirect = "../upload_keyphrase.php";

		echo "Keyphrase ".$lstKeyphrase.'<br />';
		if($lstKeyphrase == '')
			$fl = '//';
		else $fl = '';

		if (!__MODULE_TEST__){
			echo "<form id='frmKeytemp' method='post' action=\"{$pathRedirect}\">
						<input type='hidden' name='lstKeyphrase' value='{$lstKeyphrase}' />
						<input type='hidden' name='idDoc' value='{$lastDocumentID}' />
						<input type='hidden' name='timeDoc' value='{$time}' />
						<input type='hidden' name='upLoc' value='{$loc}' />
					</form>
					<script>document.getElementById('frmKeytemp').submit();</script>
					";
		}
	}

 	//Upload keyphrase
 	function add_double_quote($string){
 		$a = explode(',', $string);
 		foreach ($a as $key => $val)
 			$a[$key] = '"' . trim($val)  . '"';

 		return implode(',', $a);
 	}
	if(isset($_GET['step']) && $_GET['step'] == '3'){
		$loc = $_POST['upLocation'];
		//list new keyphrase
		$keyphrase = remove_trailing_comma( $_POST['keyphrase'] . $_POST['lstKeyphrase'] );
		$edge = remove_trailing_comma( $_POST['edge'] );

		$keyphrase = add_double_quote($keyphrase);
		$a = "{\"keyphrase\":[$keyphrase],\"edge\":[$edge]}";

		$kg = new custom_keyphrase_graph();
		$kg->init($a);

		$kg->update_ontology(true);

		$doc_id = $_POST['idDoc'];

		if ($_POST['selectOption'] == 1){
			//Re submit the keyphrase graph to upload form for further tweaking.

			$keyphrase_graph_new = $kg->to_string_clear();
			$loc = $_POST['upLoc'];

			echo "<form id='frmKeytemp' method='post' action=\"../upload_keyphrase.php\">
									<input type='hidden' name='lstKeyphrase' value='{$keyphrase_graph_new }' />
									<input type='hidden' name='idDoc' value='{$doc_id}' />
								</form>
								<script>document.getElementById('frmKeytemp').submit();</script>
								";
		}
		else {
			//Write to the database and get to the detail page
			$key_list = mysql_real_escape_string(implode(',', $kg->keyphrase_list()));
			$keyphrase_graph_new = mysql_real_escape_string( "$kg" );
			$keyphrase_graph_clear = mysql_real_escape_string( $kg->to_string_clear() );
			if (__DEBUG__){
				echo '---SQL----</br>';
				echo "update `document` set" . "`keyphrase_list`= '{$key_list}', `keyphrase_graph` = '{$keyphrase_graph_clear}', `kg_id`='{$keyphrase_graph_new}'";
				echo "where `idDocument` = '{$doc_id}'";
				echo '---</br>----';
			}
			update($linkDatabase,'`document`',"`keyphrase_list`= '{$key_list}', `keyphrase_graph` = '{$keyphrase_graph_clear}', `kg_id`='{$keyphrase_graph_new}'"
					,"`idDocument` = '{$doc_id}'"
				);

			echo "Updated document with id {$doc_id} " . PHP_EOL;
			if (!__MODULE_TEST__)
				echo "<script>location.href=\"../detail.php?id={$doc_id}\"</script>";
		}

	}

	function remove_trailing_comma($keyphrase){
		if (substr($keyphrase, strlen($keyphrase) - 1) == ',')
			return $keyphrase = substr($keyphrase, 0, strlen($keyphrase) - 1);
		else
			return $keyphrase;
	}

 	//echo "Folder will be uploaded iD: ".get_upload_path($idFolderUpload);
 	//echo "File upload ".$file_upload;


	//$x = "ABC.HTML.PHP.HTML.zip";
	//$x = checkExtension_doc($x,0);
//	echo "<h3>$file_upload + $file_upload_cover</h3>"
	//$te = basename($_FILES['qqfile']['name']);
	/*
	echo "VAR DUMP:<p />";
        var_dump($_POST);
        foreach($_FILES as $file) {
            $n = $file['name'];
            $s = $file['size'];
            if (!$n) continue;
            echo "File: $n ($s bytes)";
        }
    echo $dateUpload;
    */
?>
