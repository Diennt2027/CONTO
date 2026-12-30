<?php

require_once dirname(__FILE__) . '/query_parser.php';
require_once dirname(__FILE__) . '/metadata.php';
require_once dirname(__FILE__) . '/semantic_main.php';
require_once dirname(__FILE__) . '/../functions/f_upload.php';
require_once dirname(__FILE__) . '/../functions/type_structure.php';
require_once dirname(__FILE__) . '/../admin/config.php';
require_once dirname(__FILE__) . '/stage_pipeline.php';

function populate_list_id_with_detail_search($list_word) {
    global $linkDatabase;
    global $document_type;
    $id_document_list = array();

    if (!is_array($list_word) || count($list_word) === 0 || !isset($document_type) || !is_array($document_type)) {
        return $id_document_list;
    }

    $type_list = array(2, 1, 3, 8);
    foreach ($type_list as $type) {
        if (!isset($document_type[$type]['structure']) || !is_array($document_type[$type]['structure'])) {
            continue;
        }
        $or_parts = array();
        foreach ($list_word as $word) {
            $w = trim((string)$word);
            if ($w === '') {
                continue;
            }
            $esc = ($linkDatabase) ? mysqli_real_escape_string($linkDatabase, $w) : addslashes($w);
            foreach ($document_type[$type]['structure'] as $a) {
                if (!isset($a['field_name']) || $a['field_name'] === '') {
                    continue;
                }
                $b = str_replace('`', '', (string)$a['field_name']);
                $or_parts[] = "`$b` LIKE '%" . $esc . "%'";
            }
        }
        if (count($or_parts) === 0) {
            continue;
        }

        $sql = implode(' OR ', $or_parts);
        $a = select($linkDatabase, 'id_document', $document_type[$type]['detail_table_name'], $sql);
        if ($a) {
            while ($b = mysqli_fetch_array($a)) {
                $id_document_list[(int)$b['id_document']] = true;
            }
            mysqli_free_result($a);
        }
    }

    return $id_document_list;
}

function fulltextsearch($list_word) {
    if (!isset($_SESSION['resultFull']) || !is_array($_SESSION['resultFull'])) {
        $_SESSION['resultFull'] = array();
        return;
    }
    $id_document_list = populate_list_id_with_detail_search($list_word);
    for ($i = 0; $i < count($_SESSION['resultFull']); $i++) {
        $did = (int)$_SESSION['resultFull'][$i]['idDocument'];
        if (!isset($id_document_list[$did])) {
            array_splice($_SESSION['resultFull'], $i, 1);
            $i--;
        }
    }
}

function topic($str_topic) {
    $strArray_topic = Tokenizer(trim((string)$str_topic));
    $keyphrase_list_topic = keyphrase_match($strArray_topic['lstWord']);
    return $keyphrase_list_topic;
}

$query_topic1 = '';
$kp_query = '';
$kp_topic = array();

function krs_fetch_docs_by_ids($link, $doc_ids, $rank_map = array()) {
    $docs = array();
    if (!$link || !is_array($doc_ids) || count($doc_ids) === 0) {
        return $docs;
    }
    $clean_ids = array();
    $seen = array();
    foreach ($doc_ids as $raw_id) {
        $id = (int)$raw_id;
        if ($id > 0 && !isset($seen[$id])) {
            $seen[$id] = true;
            $clean_ids[] = $id;
        }
    }
    if (count($clean_ids) === 0) {
        return $docs;
    }

    $sql = 'SELECT d.*, t.`name` AS type_name '
         . 'FROM `document` d '
         . 'LEFT JOIN `type` t ON d.`idType` = t.`idType` '
         . 'WHERE d.`idDocument` IN (' . implode(',', $clean_ids) . ')';
    $res = mysqli_query($link, $sql);
    if (!$res) {
        return $docs;
    }
    $by_id = array();
    while ($row = mysqli_fetch_assoc($res)) {
        $did = (int)$row['idDocument'];
        $row['fulltextsearch'] = '';
        if (isset($rank_map[$did])) {
            $row['rank'] = (float)$rank_map[$did];
            $row['stage1_rank'] = (float)$rank_map[$did];
        } else {
            $row['rank'] = 0.0;
            $row['stage1_rank'] = 0.0;
        }
        $by_id[$did] = $row;
    }
    mysqli_free_result($res);

    // Giu dung thu tu R1
    foreach ($clean_ids as $id) {
        if (isset($by_id[$id])) {
            $docs[] = $by_id[$id];
        }
    }
    return $docs;
}

function krs_query_stage1($temp, $bypass_topic_paren = false, $force_refresh = false) {
    global $query_topic1, $kp_query, $kp_topic, $linkDatabase;

    $raw_input = (string)$temp;
    $query = $raw_input;
    $pos_open = stripos($raw_input, '(');
    $pos_colon = stripos($raw_input, ':');

    if (!$bypass_topic_paren && $pos_open !== false && $pos_colon !== false && $pos_colon > $pos_open) {
        $query_topic1 = substr($raw_input, $pos_colon + 1, -1);
        $query_topic2 = topic($query_topic1);
        $kp_query = build_keyphrase_graph($query_topic2);
        $query = trim(substr($raw_input, 0, $pos_open));
    }

    $min_rank = defined('MIN_RANK') ? (float)MIN_RANK : 0.5;
    $cache_key = md5(json_encode(array(
        'v' => 3,
        'q' => krs_normalize_query($query),
        'bypass' => $bypass_topic_paren ? 1 : 0,
        'min' => (string)$min_rank
    )));

    $cached = krs_get_stage1_session();
    if (!$force_refresh && $cached !== null && isset($cached['cache_key']) && $cached['cache_key'] === $cache_key) {
        $cached_ids = isset($cached['doc_ids']) ? $cached['doc_ids'] : array();
        $cached_ranks = isset($cached['doc_ranks']) ? $cached['doc_ranks'] : array();
        $docs = krs_fetch_docs_by_ids($linkDatabase, $cached_ids, $cached_ranks);
        $_SESSION['keyphrase_match'] = isset($cached['keyphrase_match']) ? $cached['keyphrase_match'] : array();
        $_SESSION['sub_concept'] = isset($cached['sub_concept']) ? $cached['sub_concept'] : array();
        $_SESSION['same_group'] = isset($cached['same_group']) ? $cached['same_group'] : array();

        return array(
            'cache_key' => $cache_key,
            'query' => $query,
            'raw_query' => $raw_input,
            'lstWord' => isset($cached['lstWord']) ? $cached['lstWord'] : array(),
            'stage1_kps' => isset($cached['stage1_kps']) ? $cached['stage1_kps'] : array(),
            'keyphrase_match' => $_SESSION['keyphrase_match'],
            'sub_concept' => $_SESSION['sub_concept'],
            'same_group' => $_SESSION['same_group'],
            'result_unique' => $docs,
            'used_fallback' => isset($cached['used_fallback']) ? (bool)$cached['used_fallback'] : false,
            'candidate_count' => isset($cached['candidate_count']) ? (int)$cached['candidate_count'] : count($docs)
        );
    }

    $debug_out = (defined('DEBUG_OUTPUT') && DEBUG_OUTPUT);
    $is_debug = (defined('__DEBUG__') && __DEBUG__);

    $default_time = ini_get('max_execution_time');
    set_time_limit(0);

    $_SESSION['keyphrase_match'] = array();
    $_SESSION['sub_concept'] = array();
    $_SESSION['same_group'] = array();
    $_SESSION['resultFull'] = array();
    $_SESSION['result_unique'] = array();

    $strArray = Tokenizer(trim($query));
    if ($debug_out) {
        print_r($strArray);
    }

    $sqlSession = sql_generator($strArray);
    $fullTabletSession = mysqli_query($linkDatabase, $sqlSession);
    $number_of_field = ($fullTabletSession) ? mysqli_num_fields($fullTabletSession) : 0;

    $lstResult_Full = array();
    if ($fullTabletSession) {
        while ($s = mysqli_fetch_array($fullTabletSession)) {
            $tempArray = array();
            for ($i = 0; $i < $number_of_field; $i++) {
                $fieldInfo = mysqli_fetch_field_direct($fullTabletSession, $i);
                $tempArray[$fieldInfo->name] = $s[$i];
            }
            $tempArray['fulltextsearch'] = '';
            $lstResult_Full[] = $tempArray;
        }
        mysqli_free_result($fullTabletSession);
    }

    $keyphrase_list = keyphrase_match($strArray['lstWord']);
    $used_fallback = false;
    $_SESSION['resultFull'] = $lstResult_Full;

    if (count($lstResult_Full) > 0 && count($keyphrase_list) > 0) {
        $original = $keyphrase_list;
        $_SESSION['sub_concept'] = sub_concept($original);
        $_SESSION['same_group'] = same_group($original);

        if ($is_debug || $debug_out) {
            $h = build_keyphrase_graph($original);
            echo '<br/>keyphrase graph:<br/>' . htmlspecialchars($h->to_string_clear(), ENT_QUOTES, 'UTF-8') . '<br/>';
        }

        result_semantic_filter($original);
        usort($_SESSION['resultFull'], 'compare_document_rank');
    }

    if (count($lstResult_Full) > 0 && (count($keyphrase_list) === 0 || count($_SESSION['resultFull']) === 0)) {
        if ($is_debug) {
            echo 'Do full text search instead';
        }
        $_SESSION['resultFull'] = $lstResult_Full;
        fulltextsearch($strArray['lstWord']);
        $used_fallback = true;
    }

    $list_id = array();
    $list_unique = array();
    $doc_ids = array();
    $doc_ranks = array();

    foreach ($_SESSION['resultFull'] as $doc) {
        $did = (int)$doc['idDocument'];
        if (!isset($list_id[$did])) {
            $list_id[$did] = true;
            $rank_val = isset($doc['rank']) ? (float)$doc['rank'] : 0.0;
            $doc['stage1_rank'] = $rank_val;
            $list_unique[] = $doc;
            $doc_ids[] = $did;
            $doc_ranks[$did] = $rank_val;
        }
    }

    krs_save_stage1_session(array(
        'cache_key' => $cache_key,
        'query' => $query,
        'raw_query' => $raw_input,
        'lstWord' => $strArray['lstWord'],
        'stage1_kps' => $keyphrase_list,
        'keyphrase_match' => $_SESSION['keyphrase_match'],
        'sub_concept' => $_SESSION['sub_concept'],
        'same_group' => $_SESSION['same_group'],
        'doc_ids' => $doc_ids,
        'doc_ranks' => $doc_ranks,
        'used_fallback' => $used_fallback,
        'candidate_count' => count($lstResult_Full)
    ));

    $_SESSION['search_string'] = $query;
    set_time_limit($default_time);

    return array(
        'cache_key' => $cache_key,
        'query' => $query,
        'raw_query' => $raw_input,
        'lstWord' => $strArray['lstWord'],
        'stage1_kps' => $keyphrase_list,
        'keyphrase_match' => $_SESSION['keyphrase_match'],
        'sub_concept' => $_SESSION['sub_concept'],
        'same_group' => $_SESSION['same_group'],
        'result_unique' => $list_unique,
        'used_fallback' => $used_fallback,
        'candidate_count' => count($lstResult_Full)
    );
}

// Ham cu giu tuong thich nguoc (che do Legacy)
function query($temp) {
    $stage1 = krs_query_stage1($temp, false, false);
    $_SESSION['result_unique'] = $stage1['result_unique'];
    return $_SESSION['result_unique'];
}
?>