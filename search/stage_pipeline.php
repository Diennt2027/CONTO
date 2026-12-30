<?php

require_once dirname(__FILE__) . '/../admin/config.php';

if (!function_exists('krs_trim_lower')) {
    function krs_trim_lower($text) {
        $s = trim((string)$text);
        if (function_exists('mb_strtolower')) {
            return mb_strtolower($s, 'UTF-8');
        }
        return strtolower($s);
    }
}

if (!function_exists('krs_normalize_query')) {
    function krs_normalize_query($text) {
        return krs_trim_lower($text);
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
            $parts = preg_split('/[\s,;|\[\]"]+/', trim($raw));
            if (is_array($parts)) {
                $items = $parts;
            }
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
        if (!krs_table_exists($link, 'defined_query')) {
            return null;
        }

        $row = null;
        $qid = (int)$id_query;

        if ($qid > 0) {
            $sql = 'SELECT id_query, query_text, knowledge_type, stage2_scope, keyphrases_da_chon, note '
                 . 'FROM `defined_query` WHERE id_query = ' . $qid . ' AND is_active = 1 LIMIT 1';
            $res = mysqli_query($link, $sql);
            if ($res) {
                $row = mysqli_fetch_assoc($res);
                mysqli_free_result($res);
            }
        } else {
            $q_lower = krs_trim_lower($query_text);
            if ($q_lower === '') {
                return null;
            }

            $safe_q = mysqli_real_escape_string($link, $q_lower);
            $sql = 'SELECT id_query, query_text, knowledge_type, stage2_scope, keyphrases_da_chon, note '
                 . "FROM `defined_query` WHERE LOWER(TRIM(query_text)) = '" . $safe_q . "' AND is_active = 1 "
                 . 'ORDER BY id_query DESC LIMIT 1';
            $res = mysqli_query($link, $sql);
            if ($res) {
                $row = mysqli_fetch_assoc($res);
                mysqli_free_result($res);
            }

            if (!$row) {
                $sql_all = 'SELECT id_query, query_text, knowledge_type, stage2_scope, keyphrases_da_chon, note '
                         . 'FROM `defined_query` WHERE is_active = 1 ORDER BY id_query DESC';
                $res_all = mysqli_query($link, $sql_all);
                if ($res_all) {
                    while ($cand = mysqli_fetch_assoc($res_all)) {
                        if (isset($cand['query_text']) && krs_trim_lower($cand['query_text']) === $q_lower) {
                            $row = $cand;
                            break;
                        }
                    }
                    mysqli_free_result($res_all);
                }
            }
        }

        if (!$row) {
            return null;
        }

        $kp_raw = isset($row['keyphrases_da_chon']) ? (string)$row['keyphrases_da_chon'] : '';
        $kp_ids = krs_parse_kp_ids($kp_raw);

        $row['id_query'] = (int)$row['id_query'];
        $row['kp_ids'] = $kp_ids;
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
                    if (!is_array($e)) {
                        continue;
                    }
                    $src = 0;
                    $dst = 0;
                    if (isset($e[0]) && is_numeric($e[0])) {
                        $src = (int)$e[0];
                    } elseif (isset($e['source']) && is_numeric($e['source'])) {
                        $src = (int)$e['source'];
                    } elseif (isset($e['id_source']) && is_numeric($e['id_source'])) {
                        $src = (int)$e['id_source'];
                    }
                    if (isset($e[1]) && is_numeric($e[1])) {
                        $dst = (int)$e[1];
                    } elseif (isset($e['target']) && is_numeric($e['target'])) {
                        $dst = (int)$e['target'];
                    } elseif (isset($e['id_target']) && is_numeric($e['id_target'])) {
                        $dst = (int)$e['id_target'];
                    }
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

if (!function_exists('krs_resolve_stage2_candidates')) {
    function krs_resolve_stage2_candidates($link, $raw_query, $r1_docs, $stage1_query_kps = array(), $id_query = 0, $source_override = '') {
        $result = array(
            'found_in_defined_query' => false,
            'source_type' => 'not_defined',
            'scope' => 'expand_all',
            'defined_query_id' => 0,
            'defined_query_text' => '',
            'knowledge_type' => '',
            'defined_query_note' => '',
            'defined_kp_ids' => array(),
            'candidates' => array()
        );

        $dq = krs_fetch_defined_query($link, $raw_query, $id_query);
        if ($dq === null || !isset($dq['kp_ids']) || count($dq['kp_ids']) === 0) {
            return $result;
        }

        $stats = krs_compute_r1_kp_stats($r1_docs);
        $texts = krs_fetch_keyphrase_texts($link, $dq['kp_ids']);
        $q_ids = krs_parse_kp_ids($stage1_query_kps);
        $q_map = array();
        foreach ($q_ids as $qid) {
            $q_map[$qid] = true;
        }

        $cands = array();
        foreach ($dq['kp_ids'] as $kid) {
            $ktext = (isset($texts[$kid]) && trim($texts[$kid]) !== '')
                ? $texts[$kid]
                : ('Keyphrase #' . (int)$kid);
            $cands[] = array(
                'id' => (int)$kid,
                'text' => $ktext,
                'df' => isset($stats['df'][$kid]) ? (int)$stats['df'][$kid] : 0,
                'edge_hits' => isset($stats['edge'][$kid]) ? (int)$stats['edge'][$kid] : 0,
                'in_query' => isset($q_map[$kid]) ? 1 : 0,
                'checked' => true
            );
        }

        $result['found_in_defined_query'] = true;
        $result['source_type'] = 'defined_query';
        $result['defined_query_id'] = (int)$dq['id_query'];
        $result['defined_query_text'] = isset($dq['query_text']) ? (string)$dq['query_text'] : '';
        $result['knowledge_type'] = isset($dq['knowledge_type']) ? (string)$dq['knowledge_type'] : '';
        $result['defined_query_note'] = isset($dq['note']) ? (string)$dq['note'] : '';
        $result['defined_kp_ids'] = $dq['kp_ids'];
        $result['candidates'] = $cands;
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
        $s2a = isset($a['stage2_rank']) ? (float)$a['stage2_rank'] : 0.0;
        $s2b = isset($b['stage2_rank']) ? (float)$b['stage2_rank'] : 0.0;
        if ($s2a != $s2b) {
            return ($s2a > $s2b) ? -1 : 1;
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

if (!function_exists('krs_compute_normalized_rank')) {
    function krs_compute_normalized_rank($graph_rank, $title_hits = 0, $title_total = 0, $title_weight = 0.6) {
        $g = (float)$graph_rank;
        if ($g < 0.0) {
            $g = 0.0;
        } elseif ($g > 1.0) {
            $g = 1.0;
        }
        $w = (float)$title_weight;
        if ($w < 0.0) {
            $w = 0.0;
        } elseif ($w > 1.0) {
            $w = 1.0;
        }
        $t = ($title_total > 0 && $title_hits > 0) ? ((float)$title_hits / (float)$title_total) : 0.0;
        if ($t > 1.0) {
            $t = 1.0;
        }
        $score = $g + ($w * $t * (1.0 - $g));
        if ($score < 0.0) {
            $score = 0.0;
        } elseif ($score > 1.0) {
            $score = 1.0;
        }
        return round($score, 4);
    }
}

if (!function_exists('krs_extract_doc_kp_set')) {
    function krs_extract_doc_kp_set($kg_raw) {
        $set = array();
        if (!is_string($kg_raw) || trim($kg_raw) === '') {
            return $set;
        }
        $kg = json_decode($kg_raw, true);
        if (!is_array($kg) || !isset($kg['keyphrase']) || !is_array($kg['keyphrase'])) {
            return $set;
        }
        foreach ($kg['keyphrase'] as $raw_id) {
            if (is_numeric($raw_id)) {
                $kid = (int)$raw_id;
                if ($kid > 0) {
                    $set[$kid] = true;
                }
            }
        }
        return $set;
    }
}

if (!function_exists('krs_fetch_1hop_neighbors')) {
    /**
     * Lay lang gieng 1-hop tu keyphrase_keyphrase_relation
     * $direction: 'both' (2 chieu) | 'up' (id_source -> id_target) | 'down' (id_target -> id_source)
     */
    function krs_fetch_1hop_neighbors($link, $seed_kp_ids, $rel_weights, $direction = 'both', $max_neighbors = 20) {
        $neighbors = array();
        $seeds = krs_parse_kp_ids($seed_kp_ids);
        if (!$link || count($seeds) === 0 || !krs_table_exists($link, 'keyphrase_keyphrase_relation')) {
            return $neighbors;
        }

        $seed_map = array();
        foreach ($seeds as $sid) {
            $seed_map[$sid] = true;
        }

        $in_list = implode(',', $seeds);
        if ($direction === 'up') {
            $where = 'id_source IN (' . $in_list . ')';
        } elseif ($direction === 'down') {
            $where = 'id_target IN (' . $in_list . ')';
        } else {
            $where = 'id_source IN (' . $in_list . ') OR id_target IN (' . $in_list . ')';
        }

        $sql = 'SELECT id_source, id_target, id_relationship '
             . 'FROM `keyphrase_keyphrase_relation` '
             . 'WHERE ' . $where;
        $res = mysqli_query($link, $sql);
        if (!$res) {
            return $neighbors;
        }

        while ($row = mysqli_fetch_assoc($res)) {
            $src = (int)$row['id_source'];
            $dst = (int)$row['id_target'];
            $rel = (int)$row['id_relationship'];

            if (!isset($rel_weights[$rel]) || (float)$rel_weights[$rel] <= 0.0) {
                continue;
            }
            $w = (float)$rel_weights[$rel];

            $cand = 0;
            if (isset($seed_map[$src]) && !isset($seed_map[$dst]) && $direction !== 'down') {
                $cand = $dst;
            } elseif (isset($seed_map[$dst]) && !isset($seed_map[$src]) && $direction !== 'up') {
                $cand = $src;
            }

            if ($cand <= 0) {
                continue;
            }

            if (!isset($neighbors[$cand])) {
                $neighbors[$cand] = array(
                    'id' => $cand,
                    'weight' => $w,
                    'support' => 1,
                    'rel_id' => $rel
                );
            } else {
                $neighbors[$cand]['support']++;
                if ($w > $neighbors[$cand]['weight']) {
                    $neighbors[$cand]['weight'] = $w;
                    $neighbors[$cand]['rel_id'] = $rel;
                }
            }
        }
        mysqli_free_result($res);

        // Uu tien lang gieng duoc nhieu nut goc lien ket (support) va trong so quan he cao
        uasort($neighbors, 'krs_compare_1hop_neighbors');
        if ($max_neighbors > 0 && count($neighbors) > $max_neighbors) {
            $neighbors = array_slice($neighbors, 0, $max_neighbors, true);
        }
        return $neighbors;
    }
}

if (!function_exists('krs_compare_1hop_neighbors')) {
    function krs_compare_1hop_neighbors($a, $b) {
        if ($a['support'] != $b['support']) {
            return ($a['support'] > $b['support']) ? -1 : 1;
        }
        if ($a['weight'] != $b['weight']) {
            return ($a['weight'] > $b['weight']) ? -1 : 1;
        }
        return ($a['id'] < $b['id']) ? -1 : 1;
    }
}

if (!function_exists('krs_run_stage2')) {
    function krs_run_stage2($link, $r1_docs, $selected_kp_ids, $scope = 'expand_all', $min_rank = null, $pure_graph = null, $allow_fallback = null) {
        $kp_ids = krs_parse_kp_ids($selected_kp_ids);

        $use_scope = ($scope === 'refine_r1' || $scope === 'expand_all') ? $scope : 'expand_all';
        $use_min_rank = ($min_rank !== null)
            ? (float)$min_rank
            : (defined('KRS_STAGE2_MIN_RANK') ? (float)KRS_STAGE2_MIN_RANK : 0.5);
        $use_pure = ($pure_graph !== null)
            ? (bool)$pure_graph
            : (defined('KRS_STAGE2_PURE_GRAPH') ? (bool)KRS_STAGE2_PURE_GRAPH : true);
        $use_fallback = ($allow_fallback !== null) ? (bool)$allow_fallback : false;

        $r1_unique = array();
        $r1_rank_map = array();
        if (is_array($r1_docs)) {
            foreach ($r1_docs as $d) {
                if (!isset($d['idDocument'])) {
                    continue;
                }
                $did = (int)$d['idDocument'];
                if (!isset($r1_rank_map[$did])) {
                    $r1_rank_map[$did] = isset($d['rank']) ? min(1.0, max(0.0, (float)$d['rank'])) : 0.0;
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
            return ($use_fallback && $use_scope === 'refine_r1') ? array_values($r1_unique) : array();
        }

        krs_ensure_graph_engine();
        global $onto, $list_noext_keyphrase;

        $valid_kp_texts = array();
        if (!$use_pure) {
            if (!isset($list_noext_keyphrase) || !is_array($list_noext_keyphrase)) {
                $list_noext_keyphrase = krs_fetch_noext_keyphrases($link);
            }
            foreach ($kp_ids as $kid) {
                if (isset($list_noext_keyphrase[$kid])) {
                    continue;
                }
                $raw_ktext = (string)$onto->id_to_keyphrase($kid);
                $ktext = trim(function_exists('mb_strtolower') ? mb_strtolower($raw_ktext, 'UTF-8') : strtolower($raw_ktext));
                if ($ktext !== '') {
                    $valid_kp_texts[$kid] = $ktext;
                }
            }
        }
        $title_total = count($valid_kp_texts);

        // --- BAT DAU CHUAN BI MO RONG 1-HOP (THU NGHIEM) ---
        $enable_1hop = !defined('KRS_STAGE2_1HOP_ENABLED') ? true : (bool)KRS_STAGE2_1HOP_ENABLED;
        $hop_direction = 'both'; // Thu lan luot: 'both', 'up' (len cha), hoac 'down' (xuong con)
        // Kiem tra lai bang relationship trong DB de chinh xac nghia tung ma 1..6
       
        $hop_rel_weights = krs_fetch_relationship_weights($link, 0.80);
        if (count($hop_rel_weights) === 0) {
            $hop_rel_weights = array(
                1 => 0.7920, // acronym_synonym
                2 => 0.7520, // nearSynonym
                6 => 0.7120, // a_kind_of
                5 => 0.6720, // a_part_of
                3 => 0.6320, // extension
                4 => 0.5520  // related
            );
        }
        
        $hop_neighbors = array();
        $doc_kp_cache = array();
        $seed_kp_map = array();
        foreach ($kp_ids as $skid) {
            $seed_kp_map[$skid] = true;
        }

        if ($enable_1hop) {
            $raw_neighbors = krs_fetch_1hop_neighbors($link, $kp_ids, $hop_rel_weights, $hop_direction, 25);
            if (count($raw_neighbors) > 0) {
                $df_counts = array();
                foreach ($pool as $pdoc) {
                    $pdid = (int)$pdoc['idDocument'];
                    $pset = krs_extract_doc_kp_set(isset($pdoc['kg_id']) ? (string)$pdoc['kg_id'] : '');
                    $doc_kp_cache[$pdid] = $pset;
                    foreach ($pset as $pkid => $flag) {
                        if (isset($raw_neighbors[$pkid])) {
                            $df_counts[$pkid] = isset($df_counts[$pkid]) ? ($df_counts[$pkid] + 1) : 1;
                        }
                    }
                }
                // Chan sieu dinh xuat hien > 20% tong so tai lieu (toi thieu cho phep 15 tai lieu)
                $max_df = max(15, (int)floor(count($pool) * 0.20));
                foreach ($raw_neighbors as $nid => $ninfo) {
                    $df_n = isset($df_counts[$nid]) ? $df_counts[$nid] : 0;
                    if ($df_n > 0 && $df_n <= $max_df) {
                        $hop_neighbors[$nid] = $ninfo;
                    }
                }
            }
        }
        // --- KET THUC CHUAN BI MO RONG 1-HOP ---
        
        $h2 = build_keyphrase_graph($kp_ids);
        $results = array();
        $seen_out = array();

        foreach ($pool as $doc) {
            $did = (int)$doc['idDocument'];
            if (isset($seen_out[$did])) {
                continue;
            }
            $seen_out[$did] = true;

            $kg_raw = isset($doc['kg_id']) ? (string)$doc['kg_id'] : '';
            $g = new keyphrase_graph($kg_raw);
            $graph_rank = (float)rel($g, $h2);
            $base_graph_rank = $graph_rank;
            $hop_rank = 0.0;
            $matched_1hop_ids = array();

            if ($enable_1hop && count($hop_neighbors) > 0) {
                $dset = isset($doc_kp_cache[$did]) ? $doc_kp_cache[$did] : krs_extract_doc_kp_set($kg_raw);
                $best_w = 0.0;
                $hop_hits = 0;
                $seed_hits = 0;

                foreach ($hop_neighbors as $nid => $ninfo) {
                    if (isset($dset[$nid])) {
                        $hop_hits++;
                        $matched_1hop_ids[] = $nid;
                        if ($ninfo['weight'] > $best_w) {
                            $best_w = $ninfo['weight'];
                        }
                    }
                }

                if ($hop_hits > 0) {
                    foreach ($seed_kp_map as $sid => $flag) {
                        if (isset($dset[$sid])) {
                            $seed_hits++;
                        }
                    }
                    // Thuong nhe khi khop nhieu lang gieng hoac co kem nut goc, khoa tran 0.85
                    $bonus = (0.04 * min(3, $hop_hits - 1)) + (0.05 * min(2, $seed_hits));
                    $hop_rank = min(0.85, $best_w + $bonus);
                }
            }

            if ($hop_rank > $graph_rank) {
                $graph_rank = $hop_rank;
            }
            $title_hits = 0;
            if (!$use_pure && $title_total > 0) {
                $raw_title = isset($doc['title']) ? (string)$doc['title'] : '';
                $title_low = function_exists('mb_strtolower') ? mb_strtolower($raw_title, 'UTF-8') : strtolower($raw_title);
                if ($title_low !== '') {
                    foreach ($valid_kp_texts as $ktext) {
                        if (strpos($title_low, $ktext) !== false) {
                            $title_hits++;
                        }
                    }
                }
            }

            $sum = $use_pure
                ? krs_compute_normalized_rank($graph_rank, 0, 0, 0.6)
                : krs_compute_normalized_rank($graph_rank, $title_hits, $title_total, 0.6);

            if ($sum >= $use_min_rank) {
                $doc['rank'] = $sum;
                $doc['stage2_rank'] = $sum;
                $doc['title_rank'] = ($title_total > 0) ? ((float)$title_hits / (float)$title_total) : 0.0;
                $doc['rank_stage'] = 2;
                $doc['match_mode'] = ($base_graph_rank >= $use_min_rank) ? 'direct' : '1hop';
                $doc['matched_1hop_ids'] = $matched_1hop_ids;
                $results[] = $doc;
            }
        }

        usort($results, 'krs_compare_stage2_docs');

        if (count($results) === 0 && $use_fallback && $use_scope === 'refine_r1') {
            return array_values($r1_unique);
        }
        
        if (isset($_GET['krs_debug']) && $_GET['krs_debug'] === '1') {
            $direct_cnt = 0;
            $hop_only_cnt = 0;
            foreach ($results as $rd) {
                if (isset($rd['match_mode']) && $rd['match_mode'] === 'direct') {
                    $direct_cnt++;
                } else {
                    $hop_only_cnt++;
                }
            }
            echo '<pre style="background:#fffbeb;border:1px solid #f59e0b;padding:10px;font-size:12px;">';
            echo "scope={$use_scope} | min_rank={$use_min_rank} | pure=" . ($use_pure ? 1 : 0) . " | pool=" . count($pool) . "\n";
            echo "enable_1hop=" . ($enable_1hop ? 1 : 0) . " | rel_table_exists=" . (krs_table_exists($link, 'keyphrase_keyphrase_relation') ? 1 : 0) . "\n";
            echo "mysqli_last_error=" . mysqli_error($link) . "\n";
            echo "seed_kp_ids=" . implode(',', $kp_ids) . "\n";
            echo "rel_weights=" . json_encode($hop_rel_weights) . "\n";
            echo "raw_neighbors=" . (isset($raw_neighbors) ? count($raw_neighbors) : -1) . " | kept_after_df=" . count($hop_neighbors) . "\n";
            echo "direct_count={$direct_cnt} | hop_only_count={$hop_only_cnt} | total_r2=" . count($results) . "\n";
            echo "kept_neighbor_ids=" . implode(',', array_keys($hop_neighbors)) . "\n";
            echo '</pre>';
        }
        
        return $results;
    }
}

if (!function_exists('krs_merge_stage1_stage2_results')) {
    function krs_merge_stage1_stage2_results($r1_docs, $r2_docs) {
        $merged_map = array();
        $r1_ids = array();
        $r2_unique = array();
        $added_docs = array();
        $overlap_count = 0;

        if (is_array($r1_docs)) {
            foreach ($r1_docs as $d) {
                if (!isset($d['idDocument'])) {
                    continue;
                }
                $did = (int)$d['idDocument'];
                if (isset($merged_map[$did])) {
                    continue;
                }
                $r1_rank = isset($d['rank']) ? min(1.0, max(0.0, (float)$d['rank'])) : 0.0;
                $d['stage1_rank'] = $r1_rank;
                $d['stage2_rank'] = 0.0;
                $d['rank'] = $r1_rank;
                $d['krs_origin'] = 'stage1';
                $merged_map[$did] = $d;
                $r1_ids[$did] = true;
            }
        }

        if (is_array($r2_docs)) {
            $seen_r2 = array();
            foreach ($r2_docs as $d2) {
                if (!isset($d2['idDocument'])) {
                    continue;
                }
                $did = (int)$d2['idDocument'];
                if (isset($seen_r2[$did])) {
                    continue;
                }
                $seen_r2[$did] = true;
                $r2_rank = isset($d2['rank']) ? min(1.0, max(0.0, (float)$d2['rank'])) : 0.0;

                if (isset($merged_map[$did])) {
                    $overlap_count++;
                    $existing = $merged_map[$did];
                    $existing['stage2_rank'] = $r2_rank;
                    $existing['rank'] = max((float)$existing['stage1_rank'], $r2_rank);
                    $existing['krs_origin'] = 'both';
                    $merged_map[$did] = $existing;

                    $d2['stage1_rank'] = (float)$existing['stage1_rank'];
                    $d2['stage2_rank'] = $r2_rank;
                    $d2['krs_origin'] = 'both';
                    $r2_unique[] = $d2;
                } else {
                    $d2['stage1_rank'] = 0.0;
                    $d2['stage2_rank'] = $r2_rank;
                    $d2['rank'] = $r2_rank;
                    $d2['krs_origin'] = 'stage2_new';
                    $merged_map[$did] = $d2;
                    $added_docs[] = $d2;
                    $r2_unique[] = $d2;
                }
            }
        }

        $merged_docs = array_values($merged_map);
        usort($merged_docs, 'krs_compare_stage2_docs');
        usort($added_docs, 'krs_compare_stage2_docs');
        usort($r2_unique, 'krs_compare_stage2_docs');

        return array(
            'merged_docs' => $merged_docs,
            'added_docs' => $added_docs,
            'r2_docs' => $r2_unique,
            'r1_count' => count($r1_ids),
            'r2_count' => count($r2_unique),
            'added_count' => count($added_docs),
            'overlap_count' => $overlap_count,
            'total_count' => count($merged_docs)
        );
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
        foreach ($g->relation_list() as $rel_idx => $rel_item) {
            $src_id = 0;
            $dst_id = 0;
            $rel_id = 0;
            if (is_array($rel_item) && isset($rel_item['source']) && isset($rel_item['target']) && isset($rel_item['relationship'])) {
                $src_id = (int)$rel_item['source'];
                $dst_id = (int)$rel_item['target'];
                $rel_id = (int)$rel_item['relationship'];
            } elseif (method_exists($g, 'in_relation_keyphrase')) {
                $pair = $g->in_relation_keyphrase($rel_idx);
                if (isset($pair[0]) && isset($pair[1])) {
                    $src_id = (int)$pair[0];
                    $dst_id = (int)$pair[1];
                    $rel_id = (int)$rel_item;
                }
            }
            if ($src_id > 0 && $dst_id > 0) {
                $rel_desc = (isset($onto) && is_object($onto) && method_exists($onto, 'relation_to_description'))
                    ? (string)$onto->relation_to_description($rel_id)
                    : ('rel #' . $rel_id);
                $edges[] = array(
                    'source_id' => $src_id,
                    'source_text' => (string)$onto->id_to_keyphrase($src_id),
                    'target_id' => $dst_id,
                    'target_text' => (string)$onto->id_to_keyphrase($dst_id),
                    'rel_id' => $rel_id,
                    'rel_desc' => $rel_desc
                );
            }
        }

        return array('nodes' => $nodes, 'edges' => $edges);
    }
}

if (!function_exists('krs_build_cache_key')) {
    function krs_build_cache_key($query, $kp_source, $id_query, $kp_ids, $scope, $min_rank, $pure_graph) {
        $sorted_kps = krs_parse_kp_ids($kp_ids);
        sort($sorted_kps);
        $payload = array(
            'q' => krs_normalize_query($query),
            'src' => (string)$kp_source,
            'idq' => (int)$id_query,
            'kps' => $sorted_kps,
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
if (!function_exists('krs_fetch_relationship_weights')) {
    function krs_fetch_relationship_weights($link, $decay = 0.80) {
        $weights = array();
        if (!$link || !krs_table_exists($link, 'relationship')) {
            return $weights;
        }
        $sql = 'SELECT id_relationship, `var` FROM `relationship`';
        $res = mysqli_query($link, $sql);
        if (!$res) {
            return $weights;
        }
        while ($row = mysqli_fetch_assoc($res)) {
            $rid = (int)$row['id_relationship'];
            $base = isset($row['var']) && is_numeric($row['var']) ? (float)$row['var'] : 0.0;
            if ($rid > 0 && $base > 0.0) {
                $weights[$rid] = round($base * (float)$decay, 4);
            }
        }
        mysqli_free_result($res);
        return $weights;
    }
}