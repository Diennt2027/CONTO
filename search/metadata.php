<?php

require_once dirname(__FILE__) . '/../functions/f_upload.php';
require_once dirname(__FILE__) . '/../admin/config.php';

function returnFieldSQL($field) {
    switch ($field) {
        case 'type':        return '`type`.`name`';
        case 'format':      return 'A2.`format`';
        case 'title':       return 'A2.`title`';
        case 'subject':     return 'A2.`idSubject`';
        case 'description': return 'A2.`description`';
        case 'publishdate': return 'YEAR(A2.`date_published`)';
        case 'language':    return 'A2.`language`';
        case 'authorname':  return '`author`.`name`';
    }
    return false;
}

function five_year_period($date) {
    $s = trim((string)$date);
    if ($s === '' || $s === '0000-00-00' || !preg_match('/^(\d{4})/', $s, $m)) {
        return 'Unknown';
    }
    $year = (int)$m[1];
    if ($year <= 0) {
        return 'Unknown';
    }
    $a = ((int)($year / 5)) * 5;
    $b = $a + 4;
    return $a . '-' . $b;
}

function query_initFILTER($str) {
    $filter_array = array();
    $docs = (isset($_SESSION['result_unique']) && is_array($_SESSION['result_unique']))
        ? $_SESSION['result_unique']
        : array();

    $temp_array = array(
        FILTER_TYPE => 'idType',
        FILTER_YEAR => 'date_published',
        FILTER_LANG => 'language'
    );

    foreach ($temp_array as $type => $fieldName) {
        $arrayFILTER = array();
        for ($t = 0; $t < count($docs); $t++) {
            $raw_val = isset($docs[$t][$fieldName]) ? $docs[$t][$fieldName] : '';
            $valueFilter = ($type == FILTER_YEAR) ? five_year_period($raw_val) : (string)$raw_val;
            if (isset($arrayFILTER[$valueFilter])) {
                $arrayFILTER[$valueFilter]++;
            } else {
                $arrayFILTER[$valueFilter] = 1;
            }
        }
        ksort($arrayFILTER);
        $filter_array[] = $arrayFILTER;
    }

    $_SESSION['filter_array'] = $filter_array;
    return $_SESSION['filter_array'];
}

function returnResult_FILTER($type, $value) {
    if ($type == FILTER_SUB_CONCEPT_AJAX) {
        return filter_semantic_filter(array((int)$value));
    }

    $docs = (isset($_SESSION['result_unique']) && is_array($_SESSION['result_unique']))
        ? $_SESSION['result_unique']
        : array();

    $typeToFieldName = array(
        FILTER_TYPE_AJAX    => 'idType',
        FILTER_YEAR_AJAX_UI => 'date_published',
        FILTER_LANG_AJAX    => 'language'
    );

    if (!isset($typeToFieldName[$type])) {
        return array();
    }

    $fieldName = $typeToFieldName[$type];
    $lstResult = array();

    for ($i = 0; $i < count($docs); $i++) {
        $raw_val = isset($docs[$i][$fieldName]) ? $docs[$i][$fieldName] : '';
        if ($type == FILTER_YEAR_AJAX_UI) {
            if (five_year_period($raw_val) == $value) {
                $lstResult[] = $docs[$i];
            }
        } else {
            if ((string)$raw_val == (string)$value) {
                $lstResult[] = $docs[$i];
            }
        }
    }

    return $lstResult;
}
?>