<?php
header('Content-Type: application/json; charset=utf-8');
require_once dirname(__FILE__) . '/../admin/config.php';
require_once dirname(__FILE__) . '/stage_pipeline.php';

global $linkDatabase;

if (!function_exists('krs_ajax_clean_utf8')) {
    function krs_ajax_clean_utf8($s) {
        $str = (string)$s;
        if (function_exists('iconv')) {
            $clean = @iconv('UTF-8', 'UTF-8//IGNORE', $str);
            if ($clean !== false) {
                return $clean;
            }
        }
        return $str;
    }
}

if (!function_exists('krs_ajax_send')) {
    function krs_ajax_send($payload) {
        $json = json_encode($payload);
        if ($json === false) {
            echo '{"ok":false,"error":"JSON encode failed"}';
        } else {
            echo $json;
        }
        exit;
    }
}

if (!$linkDatabase) {
    krs_ajax_send(array('ok' => false, 'error' => 'Khong ket noi duoc CSDL'));
}

$action = isset($_REQUEST['action']) ? trim((string)$_REQUEST['action']) : '';

// 1. Tim kiem keyphrase phan trang (khong nap $onto)
if ($action === 'search_kp') {
    $q = isset($_REQUEST['q']) ? trim((string)$_REQUEST['q']) : '';
    $limit = isset($_REQUEST['limit']) ? (int)$_REQUEST['limit'] : 30;
    if ($limit < 1) {
        $limit = 30;
    }
    if ($limit > 50) {
        $limit = 50;
    }
    $offset = isset($_REQUEST['offset']) ? (int)$_REQUEST['offset'] : 0;
    if ($offset < 0) {
        $offset = 0;
    }

    $where_parts = array('1 = 1');
    if ($q !== '') {
        $like_raw = addcslashes($q, "\\%_");
        $like_esc = mysqli_real_escape_string($linkDatabase, $like_raw);
        if (ctype_digit($q)) {
            $qid = (int)$q;
            $where_parts[] = "(id_keyphrase = " . $qid . " OR LOWER(text) LIKE LOWER('%" . $like_esc . "%'))";
        } else {
            $where_parts[] = "LOWER(text) LIKE LOWER('%" . $like_esc . "%')";
        }
    }

    $exclude_raw = isset($_REQUEST['exclude']) ? $_REQUEST['exclude'] : '';
    $exclude_ids = krs_parse_kp_ids($exclude_raw);
    if (count($exclude_ids) > 0 && count($exclude_ids) <= 200) {
        $where_parts[] = 'id_keyphrase NOT IN (' . implode(',', $exclude_ids) . ')';
    }

    $sql = 'SELECT SQL_CALC_FOUND_ROWS id_keyphrase, text, auto_extract '
         . 'FROM `keyphrase` WHERE ' . implode(' AND ', $where_parts) . ' '
         . 'ORDER BY text ASC, id_keyphrase ASC '
         . 'LIMIT ' . $limit . ' OFFSET ' . $offset;

    $res = mysqli_query($linkDatabase, $sql);
    if (!$res) {
        krs_ajax_send(array('ok' => false, 'error' => 'Loi truy van keyphrase'));
    }

    $items = array();
    while ($row = mysqli_fetch_assoc($res)) {
        $items[] = array(
            'id' => (int)$row['id_keyphrase'],
            'text' => krs_ajax_clean_utf8($row['text']),
            'auto_extract' => (int)$row['auto_extract']
        );
    }
    mysqli_free_result($res);

    $total = 0;
    $res_cnt = mysqli_query($linkDatabase, 'SELECT FOUND_ROWS() AS total');
    if ($res_cnt) {
        if ($rc = mysqli_fetch_assoc($res_cnt)) {
            $total = (int)$rc['total'];
        }
        mysqli_free_result($res_cnt);
    }

    krs_ajax_send(array(
        'ok' => true,
        'total' => $total,
        'limit' => $limit,
        'offset' => $offset,
        'has_more' => (($offset + count($items)) < $total),
        'items' => $items
    ));
}

// 2. Xem truoc do thi h2 (nodes + canh truc tiep tu SQL)
if ($action === 'preview_graph') {
    $raw_ids = isset($_REQUEST['kp_ids']) ? $_REQUEST['kp_ids'] : '';
    $ids = krs_parse_kp_ids($raw_ids);
    if (count($ids) > 50) {
        $ids = array_slice($ids, 0, 50);
    }

    if (count($ids) === 0) {
        krs_ajax_send(array(
            'ok' => true,
            'node_count' => 0,
            'edge_count' => 0,
            'isolated_count' => 0,
            'nodes' => array(),
            'edges' => array()
        ));
    }

    $id_csv = implode(',', $ids);
    $nodes = array();
    $res_n = mysqli_query($linkDatabase, 'SELECT id_keyphrase, text FROM `keyphrase` WHERE id_keyphrase IN (' . $id_csv . ') ORDER BY id_keyphrase ASC');
    if ($res_n) {
        while ($rn = mysqli_fetch_assoc($res_n)) {
            $nodes[] = array(
                'id' => (int)$rn['id_keyphrase'],
                'text' => krs_ajax_clean_utf8($rn['text'])
            );
        }
        mysqli_free_result($res_n);
    }

    $edges = array();
    $connected = array();
    $sql_e = 'SELECT r.id_source, r.id_target, r.id_relationship, '
           . 'ks.text AS src_text, kt.text AS dst_text, kr.description AS rel_desc '
           . 'FROM `keyphrase_keyphrase_relation` r '
           . 'INNER JOIN `keyphrase` ks ON ks.id_keyphrase = r.id_source '
           . 'INNER JOIN `keyphrase` kt ON kt.id_keyphrase = r.id_target '
           . 'LEFT JOIN `keyphrase_relationship` kr ON kr.id_relationship = r.id_relationship '
           . 'WHERE r.id_source IN (' . $id_csv . ') '
           . 'AND r.id_target IN (' . $id_csv . ') '
           . 'AND r.id_source <> r.id_target '
           . 'ORDER BY r.id_relationship ASC, ks.text ASC';
    $res_e = mysqli_query($linkDatabase, $sql_e);
    if ($res_e) {
        while ($re = mysqli_fetch_assoc($res_e)) {
            $sid = (int)$re['id_source'];
            $tid = (int)$re['id_target'];
            $connected[$sid] = true;
            $connected[$tid] = true;
            $edges[] = array(
                'source_id' => $sid,
                'source_text' => krs_ajax_clean_utf8($re['src_text']),
                'target_id' => $tid,
                'target_text' => krs_ajax_clean_utf8($re['dst_text']),
                'rel_id' => (int)$re['id_relationship'],
                'rel_desc' => krs_ajax_clean_utf8($re['rel_desc'])
            );
        }
        mysqli_free_result($res_e);
    }

    $isolated = 0;
    foreach ($nodes as $nd) {
        if (!isset($connected[$nd['id']])) {
            $isolated++;
        }
    }

    krs_ajax_send(array(
        'ok' => true,
        'node_count' => count($nodes),
        'edge_count' => count($edges),
        'isolated_count' => $isolated,
        'nodes' => $nodes,
        'edges' => $edges
    ));
}

// 3. Goi y cac keyphrase co canh noi truc tiep voi tap da chon
if ($action === 'suggest_rel') {
    $raw_ids = isset($_REQUEST['kp_ids']) ? $_REQUEST['kp_ids'] : '';
    $ids = krs_parse_kp_ids($raw_ids);
    if (count($ids) > 30) {
        $ids = array_slice($ids, 0, 30);
    }
    if (count($ids) === 0) {
        krs_ajax_send(array('ok' => true, 'items' => array()));
    }

    $id_csv = implode(',', $ids);
    $sql_s = 'SELECT k.id_keyphrase, k.text, COUNT(*) AS conn_count '
           . 'FROM ( '
           . '  SELECT r1.id_target AS nbr_id FROM `keyphrase_keyphrase_relation` r1 '
           . '  WHERE r1.id_source IN (' . $id_csv . ') AND r1.id_target NOT IN (' . $id_csv . ') '
           . '  UNION ALL '
           . '  SELECT r2.id_source AS nbr_id FROM `keyphrase_keyphrase_relation` r2 '
           . '  WHERE r2.id_target IN (' . $id_csv . ') AND r2.id_source NOT IN (' . $id_csv . ') '
           . ') t '
           . 'INNER JOIN `keyphrase` k ON k.id_keyphrase = t.nbr_id '
           . 'GROUP BY k.id_keyphrase, k.text '
           . 'ORDER BY conn_count DESC, k.text ASC '
           . 'LIMIT 40';

    $res_s = mysqli_query($linkDatabase, $sql_s);
    if (!$res_s) {
        krs_ajax_send(array('ok' => false, 'error' => 'Loi goi y keyphrase lien quan'));
    }

    $items = array();
    while ($rs = mysqli_fetch_assoc($res_s)) {
        $items[] = array(
            'id' => (int)$rs['id_keyphrase'],
            'text' => krs_ajax_clean_utf8($rs['text']),
            'conn_count' => (int)$rs['conn_count']
        );
    }
    mysqli_free_result($res_s);

    krs_ajax_send(array('ok' => true, 'items' => $items));
}

krs_ajax_send(array('ok' => false, 'error' => 'Action khong hop le'));
?>