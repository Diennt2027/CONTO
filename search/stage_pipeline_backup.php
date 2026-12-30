<?php

require_once dirname(__FILE__) . '/../admin/config.php';

if (!function_exists('krs_normalize_query')) {
    function krs_normalize_query($text) {
        $s = trim((string)$text);
        $s = preg_replace('/\s+/', ' ', $s);
        if (function_exists('mb_strtolower')) {
            return mb_strtolower($s, 'UTF-8');
        }
        return strtolower($s);
    }
}

if (!function_exists('krs_query_hash')) {
    function krs_query_hash($text) {
        return md5(krs_normalize_query($text));
    }
}

if (!function_exists('krs_parse_kp_ids')) {
    function krs_parse_kp_ids($raw) {
        $items = array();
        if (is_array($raw)) {
            $items = $raw;
        } elseif (is_string($raw) && trim($raw) !== '') {
            $items = explode(',', $raw);
        }
        $seen = array();
        $out = array();
        foreach ($items as $v) {
            $t = trim((string)$v);
            if ($t === '' || !is_numeric($t)) {
                continue;
            }
            $id = (int)$t;
            if ($id <= 0 || isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $out[] = $id;
        }
        sort($out);
        return $out;
    }
}

if (!function_exists('krs_table_exists')) {
    function krs_table_exists($link, $table_name) {
        if (!$link) {
            return false;
        }
        $safe = mysqli_real_escape_string($link, (string)$table_name);
        $res = @mysqli_query($link, "SHOW TABLES LIKE '" . $safe . "'");
        if (!$res) {
            return false;
        }
        $exists = (mysqli_num_rows($res) > 0);
        mysqli_free_result($res);
        return $exists;
    }
}

if (!function_exists('krs_ensure_graph_engine')) {
    function krs_ensure_graph_engine() {
        require_once dirname(__FILE__) . '/../functions/function.php';
        require_once dirname(__FILE__) . '/../functions/ontology.php';
        require_once dirname(__FILE__) . '/preprocess.php';
        require_once dirname(__FILE__) . '/../functions/keyphrase_graph.php';
    }
}

if (!function_exists('krs_fetch_keyphrase_texts')) {
    function krs_fetch_keyphrase_texts($link, $kp_ids) {
        $ids = krs_parse_kp_ids($kp_ids);
        $map = array();
        if (!$link || count($ids) === 0) {
            return $map;
        }
        $sql = 'SELECT id_keyphrase, text FROM `keyphrase` WHERE id_keyphrase IN (' . implode(',', $ids) . ')';
        $res = mysqli_query($link, $sql);
        if (!$res) {
            return $map;
        }
        while ($row = mysqli_fetch_assoc($res)) {
            $map[(int)$row['id_keyphrase']] = (string)$row['text'];
        }
        mysqli_free_result($res);
        return $map;
    }
}

if (!function_exists('krs_fetch_defined_query')) {
    function krs_fetch_defined_query($link, $query_text, $id_query = 0) {
        if (!krs_table_exists($link, 'defined_query') || !krs_table_exists($link, 'defined_query_keyphrase')) {
            return null;
        }

        $qid = (int)$id_query;
        if ($qid > 0) {
            $sql = 'SELECT id_query, query_text, knowledge_type, stage2_scope, keyphrases_da_chon, note '
                 . 'FROM `defined_query` WHERE id_query = ' . $qid . ' AND is_active = 1 LIMIT 1';
        } else {
            $qhash = mysqli_real_escape_string($link, krs_query_hash($query_text));
            $sql = 'SELECT id_query, query_text, knowledge_type, stage2_scope, keyphrases_da_chon, note '
                 . "FROM `defined_query` WHERE query_hash = '" . $qhash . "' AND is_active = 1 "
                 . 'ORDER BY id_query DESC LIMIT 1';
        }

        $res = mysqli_query($link, $sql);
        if (!$res) {
            return null;
        }
        $row = mysqli_fetch_assoc($res);
        mysqli_free_result($res);
        if (!$row) {
            return null;
        }

        $dq_id = (int)$row['id_query'];
        $kp_ids = array();
        $kp_weights = array();

        $res_kp = mysqli_query(
            $link,
            'SELECT id_keyphrase, weight FROM `defined_query_keyphrase` '
            . 'WHERE id_query = ' . $dq_id . ' ORDER BY sort_order ASC, id_keyphrase ASC'
        );
        if ($res_kp) {
            while ($rk = mysqli_fetch_assoc($res_kp)) {
                $kid = (int)$rk['id_keyphrase'];
                if ($kid > 0) {
                    $kp_ids[] = $kid;
                    $kp_weights[$kid] = (float)$rk['weight'];
                }
            }
            mysqli_free_result($res_kp);
        }

        $row['id_query'] = $dq_id;
        $row['kp_ids'] = $kp_ids;
        $row['kp_weights'] = $kp_weights;
        return $row;
    }
}

if (!function_exists('krs_compute_r1_kp_stats')) {
    function krs_compute_r1_kp_stats($r1_docs) {
        $df_map = array();
        $edge_map = array();
        $seen_docs = array();

        if (!is_array($r1_docs)) {
            return array('df' => $df_map, 'edge' => $edge_map);
        }

        foreach ($r1_docs as $doc) {
            if (!isset($doc['idDocument'])) {
                continue;
            }
            $doc_id = (int)$doc['idDocument'];
            if (isset($seen_docs[$doc_id])) {
                continue;
            }
            $seen_docs[$doc_id] = true;

            if (!isset($doc['kg_id']) || !is_string($doc['kg_id']) || trim($doc['kg_id']) === '') {
                continue;
            }
            $kg = json_decode($doc['kg_id'], true);
            if (!is_array($kg)) {
                continue;
            }

            if (isset($kg['keyphrase']) && is_array($kg['keyphrase'])) {
                $doc_kps = array();
                foreach ($kg['keyphrase'] as $raw_id) {
                    if (is_numeric($raw_id)) {
                        $kid = (int)$raw_id;
                        if ($kid > 0 && !isset($doc_kps[$kid])) {
                            $doc_kps[$kid] = true;
                            $df_map[$kid] = isset($df_map[$kid]) ? ($df_map[$kid] + 1) : 1;
                        }
                    }
                }
            }

            if (isset($kg['edge']) && is_array($kg['edge'])) {
                foreach ($kg['edge'] as $e) {
                    if (!is_array($e) || count($e) < 2) {
                        continue;
                    }
                    $src = is_numeric($e[0]) ? (int)$e[0] : 0;
                    $dst = is_numeric($e[1]) ? (int)$e[1] : 0;
                    if ($src > 0) {
                        $edge_map[$src] = isset($edge_map[$src]) ? ($edge_map[$src] + 1) : 1;
                    }
                    if ($dst > 0 && $dst !== $src) {
                        $edge_map[$dst] = isset($edge_map[$dst]) ? ($edge_map[$dst] + 1) : 1;
                    }
                }
            }
        }

        return array('df' => $df_map, 'edge' => $edge_map);
    }
}

if (!function_exists('krs_compare_kp_candidate')) {
    function krs_compare_kp_candidate($a, $b) {
        if ($a['in_query'] != $b['in_query']) {
            return ($a['in_query'] > $b['in_query']) ? -1 : 1;
        }
        if ($a['edge_hits'] != $b['edge_hits']) {
            return ($a['edge_hits'] > $b['edge_hits']) ? -1 : 1;
        }
        if ($a['df'] != $b['df']) {
            return ($a['df'] > $b['df']) ? -1 : 1;
        }
        if ($a['id'] == $b['id']) {
            return 0;
        }
        return ($a['id'] < $b['id']) ? -1 : 1;
    }
}

if (!function_exists('krs_extract_keyphrases_from_r1')) {
    function krs_extract_keyphrases_from_r1($link, $r1_docs, $stage1_query_kps = array(), $top_k = 12) {
        $stats = krs_compute_r1_kp_stats($r1_docs);
        $df_map = $stats['df'];
        $edge_map = $stats['edge'];

        $q_ids = krs_parse_kp_ids($stage1_query_kps);
        $q_map = array();
        foreach ($q_ids as $qid) {
            $q_map[$qid] = true;
            if (!isset($df_map[$qid])) {
                $df_map[$qid] = 0;
            }
        }

        if (count($df_map) === 0) {
            return array();
        }

        $candidates = array();
        foreach ($df_map as $kid => $df_val) {
            $candidates[] = array(
                'id' => (int)$kid,
                'df' => (int)$df_val,
                'edge_hits' => isset($edge_map[$kid]) ? (int)$edge_map[$kid] : 0,
                'in_query' => isset($q_map[$kid]) ? 1 : 0
            );
        }

        usort($candidates, 'krs_compare_kp_candidate');
        $limit = max(1, (int)$top_k);
        if (count($candidates) > $limit) {
            $candidates = array_slice($candidates, 0, $limit);
        }

        $ids = array();
        foreach ($candidates as $c) {
            $ids[] = $c['id'];
        }
        $texts = krs_fetch_keyphrase_texts($link, $ids);

        $max_q = defined('KRS_STAGE2_MAX_QUERY_KP') ? (int)KRS_STAGE2_MAX_QUERY_KP : 15;
        $out = array();
        foreach ($candidates as $c) {
            $kid = $c['id'];
            if (!isset($texts[$kid]) || trim($texts[$kid]) === '') {
                continue;
            }
            $out[] = array(
                'id' => $kid,
                'text' => $texts[$kid],
                'df' => $c['df'],
                'edge_hits' => $c['edge_hits'],
                'in_query' => $c['in_query'],
                'checked' => (count($out) < $max_q)
            );
        }
        return $out;
    }
}

if (!function_exists('krs_resolve_stage2_candidates')) {
    function krs_resolve_stage2_candidates($link, $raw_query, $r1_docs, $stage1_query_kps = array(), $id_query = 0, $source_override = '') {
        $source_cfg = ($source_override !== '')
            ? $source_override
            : (defined('KRS_STAGE2_KP_SOURCE') ? KRS_STAGE2_KP_SOURCE : 'hybrid');
        $top_k = defined('KRS_STAGE2_AUTO_TOP_K') ? (int)KRS_STAGE2_AUTO_TOP_K : 12;
        $max_q = defined('KRS_STAGE2_MAX_QUERY_KP') ? (int)KRS_STAGE2_MAX_QUERY_KP : 15;
        $default_scope = defined('KRS_STAGE2_SCOPE') ? KRS_STAGE2_SCOPE : 'refine_r1';

        $result = array(
            'source_type' => 'auto_r1',
            'scope' => $default_scope,
            'defined_query_id' => 0,
            'knowledge_type' => '',
            'defined_query_note' => '',
            'candidates' => array()
        );

        // 1A hoac 1C: kiem tra defined_query truoc
        if ($source_cfg === 'defined' || $source_cfg === 'hybrid') {
            $dq = krs_fetch_defined_query($link, $raw_query, $id_query);
            if ($dq !== null && count($dq['kp_ids']) > 0) {
                $stats = krs_compute_r1_kp_stats($r1_docs);
                $texts = krs_fetch_keyphrase_texts($link, $dq['kp_ids']);
                $q_ids = krs_parse_kp_ids($stage1_query_kps);
                $q_map = array();
                foreach ($q_ids as $qid) {
                    $q_map[$qid] = true;
                }

                $cands = array();
                foreach ($dq['kp_ids'] as $kid) {
                    if (!isset($texts[$kid]) || trim($texts[$kid]) === '') {
                        continue;
                    }
                    $cands[] = array(
                        'id' => (int)$kid,
                        'text' => $texts[$kid],
                        'df' => isset($stats['df'][$kid]) ? (int)$stats['df'][$kid] : 0,
                        'edge_hits' => isset($stats['edge'][$kid]) ? (int)$stats['edge'][$kid] : 0,
                        'in_query' => isset($q_map[$kid]) ? 1 : 0,
                        'checked' => (count($cands) < $max_q)
                    );
                }

                if (count($cands) > 0 || $source_cfg === 'defined') {
                    $result['source_type'] = 'defined_query';
                    $result['defined_query_id'] = (int)$dq['id_query'];
                    $result['knowledge_type'] = (string)$dq['knowledge_type'];
                    $result['defined_query_note'] = (string)$dq['note'];
                    $result['candidates'] = $cands;
                    if (isset($dq['stage2_scope']) && ($dq['stage2_scope'] === 'refine_r1' || $dq['stage2_scope'] === 'expand_all')) {
                        $result['scope'] = $dq['stage2_scope'];
                    }
                    return $result;
                }
            } elseif ($source_cfg === 'defined') {
                $result['source_type'] = 'defined_query';
                return $result;
            }
        }

        // 1B hoac fallback cua 1C (hybrid): gom tu dong tu kg_id cua R1
        $result['source_type'] = 'auto_r1';
        $result['candidates'] = krs_extract_keyphrases_from_r1($link, $r1_docs, $stage1_query_kps, $top_k);
        return $result;
    }
}

if (!function_exists('krs_fetch_all_documents')) {
    function krs_fetch_all_documents($link) {
        $docs = array();
        if (!$link) {
            return $docs;
        }
        $res = mysqli_query($link, 'SELECT d.* FROM `document` d ORDER BY d.idDocument ASC');
        if (!$res) {
            return $docs;
        }
        while ($row = mysqli_fetch_assoc($res)) {
            $row['fulltextsearch'] = '';
            $docs[] = $row;
        }
        mysqli_free_result($res);
        return $docs;
    }
}

if (!function_exists('krs_fetch_noext_keyphrases')) {
    function krs_fetch_noext_keyphrases($link) {
        $map = array();
        if (!$link) {
            return $map;
        }
        $res = mysqli_query($link, 'SELECT id_keyphrase, text FROM `keyphrase` WHERE auto_extract = 0');
        if (!$res) {
            return $map;
        }
        while ($row = mysqli_fetch_assoc($res)) {
            $map[(int)$row['id_keyphrase']] = (string)$row['text'];
        }
        mysqli_free_result($res);
        return $map;
    }
}

if (!function_exists('krs_compare_stage2_docs')) {
    function krs_compare_stage2_docs($a, $b) {
        $ra = isset($a['rank']) ? (float)$a['rank'] : 0.0;
        $rb = isset($b['rank']) ? (float)$b['rank'] : 0.0;
        if ($ra != $rb) {
            return ($ra > $rb) ? -1 : 1;
        }
        $s1a = isset($a['stage1_rank']) ? (float)$a['stage1_rank'] : 0.0;
        $s1b = isset($b['stage1_rank']) ? (float)$b['stage1_rank'] : 0.0;
        if ($s1a != $s1b) {
            return ($s1a > $s1b) ? -1 : 1;
        }
        $ida = isset($a['idDocument']) ? (int)$a['idDocument'] : 0;
        $idb = isset($b['idDocument']) ? (int)$b['idDocument'] : 0;
        if ($ida == $idb) {
            return 0;
        }
        return ($ida < $idb) ? -1 : 1;
    }
}

if (!function_exists('krs_run_stage2')) {
    function krs_run_stage2($link, $r1_docs, $selected_kp_ids, $scope = '', $min_rank = null, $pure_graph = null, $allow_fallback = null) {
        $kp_ids = krs_parse_kp_ids($selected_kp_ids);
        $max_q = defined('KRS_STAGE2_MAX_QUERY_KP') ? (int)KRS_STAGE2_MAX_QUERY_KP : 15;
        if (count($kp_ids) > $max_q) {
            $kp_ids = array_slice($kp_ids, 0, $max_q);
        }

        $use_scope = ($scope === 'refine_r1' || $scope === 'expand_all')
            ? $scope
            : (defined('KRS_STAGE2_SCOPE') ? KRS_STAGE2_SCOPE : 'refine_r1');
        $use_min_rank = ($min_rank !== null)
            ? (float)$min_rank
            : (defined('KRS_STAGE2_MIN_RANK') ? (float)KRS_STAGE2_MIN_RANK : 0.5);
        $use_pure = ($pure_graph !== null)
            ? (bool)$pure_graph
            : (defined('KRS_STAGE2_PURE_GRAPH') ? (bool)KRS_STAGE2_PURE_GRAPH : true);
        $use_fallback = ($allow_fallback !== null)
            ? (bool)$allow_fallback
            : (defined('KRS_STAGE2_ALLOW_FALLBACK') ? (bool)KRS_STAGE2_ALLOW_FALLBACK : false);

        // Ghi lai diem Giai doan 1 de xep hang phu khi bang diem
        $r1_unique = array();
        $r1_rank_map = array();
        if (is_array($r1_docs)) {
            foreach ($r1_docs as $d) {
                if (!isset($d['idDocument'])) {
                    continue;
                }
                $did = (int)$d['idDocument'];
                if (!isset($r1_rank_map[$did])) {
                    $r1_rank_map[$did] = isset($d['rank']) ? (float)$d['rank'] : 0.0;
                    $d['stage1_rank'] = $r1_rank_map[$did];
                    $r1_unique[$did] = $d;
                }
            }
        }

        if ($use_scope === 'expand_all') {
            $pool = krs_fetch_all_documents($link);
            for ($i = 0; $i < count($pool); $i++) {
                $did = (int)$pool[$i]['idDocument'];
                $pool[$i]['stage1_rank'] = isset($r1_rank_map[$did]) ? $r1_rank_map[$did] : 0.0;
            }
        } else {
            $pool = array_values($r1_unique);
        }

        if (count($kp_ids) === 0 || count($pool) === 0) {
            return $use_fallback ? $pool : array();
        }

        krs_ensure_graph_engine();
        global $onto, $list_noext_keyphrase;
        if (!$use_pure && (!isset($list_noext_keyphrase) || !is_array($list_noext_keyphrase))) {
            $list_noext_keyphrase = krs_fetch_noext_keyphrases($link);
        }

        $h2 = build_keyphrase_graph($kp_ids);
        $results = array();
        $seen_out = array();

        foreach ($pool as $doc) {
            $did = (int)$doc['idDocument'];
            if (isset($seen_out[$did])) {
                continue;
            }
            $seen_out[$did] = true;

            $sum = 0.0;
            if (!$use_pure) {
                $title_low = isset($doc['title']) ? strtolower((string)$doc['title']) : '';
                foreach ($kp_ids as $kid) {
                    if (isset($list_noext_keyphrase[$kid])) {
                        continue;
                    }
                    $ktext = strtolower((string)$onto->id_to_keyphrase($kid));
                    if ($ktext !== '' && $title_low !== '' && strstr($title_low, $ktext) !== false) {
                        $sum = max($sum, 1.0) + 0.1;
                    }
                }
            }

            if ($sum == 0.0) {
                $kg_raw = isset($doc['kg_id']) ? (string)$doc['kg_id'] : '';
                $g = new keyphrase_graph($kg_raw);
                $sum = (float)rel($g, $h2);
            }

            if ($sum >= $use_min_rank) {
                $doc['rank'] = $sum;
                $doc['rank_stage'] = 2;
                $results[] = $doc;
            }
        }

        usort($results, 'krs_compare_stage2_docs');

        if (count($results) === 0 && $use_fallback) {
            return $pool;
        }
        return $results;
    }
}

if (!function_exists('krs_compute_graph_preview')) {
    function krs_compute_graph_preview($kp_ids) {
        $ids = krs_parse_kp_ids($kp_ids);
        if (count($ids) === 0) {
            return array('nodes' => array(), 'edges' => array());
        }
        krs_ensure_graph_engine();
        global $onto;
        $g = build_keyphrase_graph($ids);

        $nodes = array();
        foreach ($g->keyphrase_list() as $nid) {
            $nodes[] = array(
                'id' => (int)$nid,
                'text' => (string)$onto->id_to_keyphrase($nid)
            );
        }

        $edges = array();
        foreach ($g->relation_list() as $rel_idx => $rel_id) {
            $pair = $g->in_relation_keyphrase($rel_idx);
            if (isset($pair[0]) && isset($pair[1])) {
                $edges[] = array(
                    'source_id' => (int)$pair[0],
                    'source_text' => (string)$onto->id_to_keyphrase($pair[0]),
                    'target_id' => (int)$pair[1],
                    'target_text' => (string)$onto->id_to_keyphrase($pair[1]),
                    'rel_id' => (int)$rel_id,
                    'rel_desc' => (string)$onto->relation_to_description($rel_id)
                );
            }
        }

        return array('nodes' => $nodes, 'edges' => $edges);
    }
}

if (!function_exists('krs_build_cache_key')) {
    function krs_build_cache_key($query, $kp_source, $id_query, $kp_ids, $scope, $min_rank, $pure_graph) {
        $payload = array(
            'q' => krs_normalize_query($query),
            'src' => (string)$kp_source,
            'idq' => (int)$id_query,
            'kps' => krs_parse_kp_ids($kp_ids),
            'scope' => (string)$scope,
            'min' => (string)(float)$min_rank,
            'pure' => $pure_graph ? 1 : 0
        );
        return md5(json_encode($payload));
    }
}

if (!function_exists('krs_save_stage1_session')) {
    function krs_save_stage1_session($payload) {
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            return;
        }
        $_SESSION['krs_stage1'] = $payload;
    }
}

if (!function_exists('krs_get_stage1_session')) {
    function krs_get_stage1_session() {
        if (isset($_SESSION['krs_stage1']) && is_array($_SESSION['krs_stage1'])) {
            return $_SESSION['krs_stage1'];
        }
        return null;
    }
}
?>