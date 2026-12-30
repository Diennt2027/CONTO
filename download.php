<?php


$id = mysql_escape_string( isset($_REQUEST['id']) ? $_REQUEST['id'] : 59 );

require_once dirname(__FILE__) . '/functions/f_quanlydocument.php';
require_once dirname(__FILE__) . '/functions/f_quanlythumuc.php';

$a = select($linkDatabase,'idSubject,idDocument,title,file_name','document',"idDocument='$id'");

$file = null;
if ($a){
	$doc = mysql_fetch_assoc($a);
	$file = get_dir_path($doc['idSubject']) . '/';
	if ($doc['file_name'] ==""){
		$file = mysql_real_escape_string($file . $doc['title'] . '.pdf');
	}
	else {
		$file = mysql_real_escape_string($file . $doc['file_name']);
	}
}

$fname = getName($file);
if (is_file($file)){
	$fsize = filesize($file);
	$mime_type = mime_content_type($file);
}
else {
	$fsize = 100000;
	$mime_type = "application/force-download";
}
echo $file . PHP_EOL;
echo $fname . PHP_EOL;
header("Pragma: public");
header("Expires: 0");
header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
header("Cache-Control: public");
header("Content-Description: File Transfer");
header("Content-Type: $mime_type");
header("Content-Disposition: attachment; filename=\"$fname\"");
header("Content-Transfer-Encoding: binary");
header("Content-Length: " . $fsize);

if (is_file($file)){
	//Do normal
	
	$data = @fopen($file,"rb");
	if ($data){
		while (!feof($data)){
			print (fread($data,1024*8));
			flush();
			if (connection_status() != 0){
				fclose($data);
				die();
			}
		}
		fclose($data);
	}
	
}
else {
	//dirty trick, write a blank pdf file with just one line
	for ($i = 0; $i < 100000; $i++)
	print "We're sorry, if you see this message, then your file is not available for download or has been corrupted.
			\nPlease contact admin for further information\n";
	
}
die();
?>