<?php

require_once dirname(__FILE__) . '/../functions/keyphrase_graph.php';
require_once dirname(__FILE__) . '/preprocess.php';

$list_noext_keyphrase = array();
$key_list = select($linkDatabase, 'id_keyphrase, text', 'keyphrase', 'auto_extract = 0');
if ($key_list) {
    while ($e = mysqli_fetch_assoc($key_list)) {
        $list_noext_keyphrase[(int)$e['id_keyphrase']] = (string)$e['text'];
    }
    mysqli_free_result($key_list);
}

if (!function_exists('krs_compute_normalized_rank')) {
    /**
     * Cong thuc xep hang chuan hoa trong doan [0.0, 1.0]:
     *   rank = s_graph + gamma * s_title * (1 - s_graph)
     */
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

function compare_document_rank($doc1, $doc2) {
    $r1 = isset($doc1['rank']) ? (float)$doc1['rank'] : 0.0;
    $r2 = isset($doc2['rank']) ? (float)$doc2['rank'] : 0.0;
    if ($r1 != $r2) {
        return ($r1 > $r2) ? -1 : 1;
    }
    $t1 = isset($doc1['title_rank']) ? (float)$doc1['title_rank'] : 0.0;
    $t2 = isset($doc2['title_rank']) ? (float)$doc2['title_rank'] : 0.0;
    if ($t1 != $t2) {
        return ($t1 > $t2) ? -1 : 1;
    }
    $id1 = isset($doc1['idDocument']) ? (int)$doc1['idDocument'] : 0;
    $id2 = isset($doc2['idDocument']) ? (int)$doc2['idDocument'] : 0;
    if ($id1 == $id2) {
        return 0;
    }
    return ($id1 < $id2) ? -1 : 1;
}

function symnonym($id_list) {
    global $linkDatabase;
    $result = array();
    if (!is_array($id_list)) {
        return $result;
    }
    foreach ($id_list as $raw_id) {
        $id = (int)$raw_id;
        if ($id <= 0) {
            continue;
        }
        $a = select($linkDatabase, 'id_target', 'keyphrase_keyphrase_relation', "id_source = $id AND id_relationship in (1,2)");
        if ($a) {
            while ($b = mysqli_fetch_array($a)) {
                $tid = (int)$b['id_target'];
                if (!in_array($tid, $result)) {
                    $result[] = $tid;
                }
            }
            mysqli_free_result($a);
        }

        $a = select($linkDatabase, 'id_source', 'keyphrase_keyphrase_relation', "id_target = $id AND id_relationship in (5,6)");
        if ($a) {
            while ($b = mysqli_fetch_array($a)) {
                $sid = (int)$b['id_source'];
                if (!in_array($sid, $result)) {
                    $result[] = $sid;
                }
            }
            mysqli_free_result($a);
        }
    }
    return $result;
}

function surrounding($current_keyphrase) {
    global $linkDatabase;
    global $relation_cost;
    $queue = array();
    $cid = (int)$current_keyphrase;
    if ($cid <= 0) {
        return $queue;
    }

    $a = select($linkDatabase, '*', 'keyphrase_keyphrase_relation', "`id_source` = $cid");
    if ($a) {
        while ($b = mysqli_fetch_array($a)) {
            $rel_id = $b['id_relationship'];
            $queue[(int)$b['id_target']] = (isset($relation_cost) && isset($relation_cost[$rel_id])) ? $relation_cost[$rel_id] : 0;
        }
        mysqli_free_result($a);
    }

    $a = select($linkDatabase, '*', 'keyphrase_keyphrase_relation', "`id_target` = $cid");
    if ($a) {
        while ($b = mysqli_fetch_array($a)) {
            $sid = (int)$b['id_source'];
            $rel_id = $b['id_relationship'];
            if (!isset($queue[$sid])) {
                $queue[$sid] = (isset($relation_cost) && isset($relation_cost[$rel_id])) ? $relation_cost[$rel_id] : 0;
            }
        }
        mysqli_free_result($a);
    }

    return $queue;
}

function same_group($keyphrase_list) {
    global $linkDatabase;
    $kq = array();
    if (!is_array($keyphrase_list) || count($keyphrase_list) === 0) {
        return $kq;
    }

    $is_debug = (defined('__DEBUG__') && __DEBUG__);
    $first = true;

    foreach ($keyphrase_list as $raw_kp) {
        $cid = (int)$raw_kp;
        if ($cid <= 0) {
            continue;
        }
        $temp = array();
        $where = "id_class IN (SELECT DISTINCT id_class FROM `keyphrase_class_relation` WHERE id_keyphrase = $cid)";
        $a = select($linkDatabase, 'DISTINCT id_keyphrase', '`keyphrase_class_relation`', $where);

        if ($a === false) {
            if ($is_debug) {
                echo htmlspecialchars($where, ENT_QUOTES, 'UTF-8');
            }
            continue;
        }
        while ($b = mysqli_fetch_array($a)) {
            $temp[] = (int)$b[0];
        }
        mysqli_free_result($a);

        if ($first) {
            $kq = $temp;
            $first = false;
        } else {
            $kq = array_values(array_intersect($kq, $temp));
            if (count($kq) === 0) {
                break;
            }
        }
    }
    return $kq;
}

function sub_concept($keyphrase_list) {
    global $linkDatabase;
    $kq = array();
    if (!is_array($keyphrase_list)) {
        return $kq;
    }

    foreach ($keyphrase_list as $raw_kp) {
        $cid = (int)$raw_kp;
        if ($cid <= 0) {
            continue;
        }
        $part_of = select($linkDatabase, 'DISTINCT `id_source`', 'keyphrase_keyphrase_relation', "id_target = $cid AND id_relationship = 5");
        if ($part_of) {
            while ($kp = mysqli_fetch_array($part_of)) {
                $kq[] = (int)$kp[0];
            }
            mysqli_free_result($part_of);
        }
        $kind_of = select($linkDatabase, 'DISTINCT `id_source`', 'keyphrase_keyphrase_relation', "id_target = $cid AND id_relationship = 6");
        if ($kind_of) {
            while ($kp = mysqli_fetch_array($kind_of)) {
                $kq[] = (int)$kp[0];
            }
            mysqli_free_result($kind_of);
        }
    }
    return array_values(array_unique($kq));
}

function keyphrase_match($input) {
    global $onto;
    global $list_noext_keyphrase;

    $kq = array();
    $return = array();
    if (!is_array($input) || count($input) === 0) {
        $_SESSION['keyphrase_match'] = $kq;
        return $return;
    }

    $MAX_DISTANCE_OVER_LENGTH_RATIO = 0.1;
    $is_debug = (defined('__DEBUG__') && __DEBUG__);
    $kp_all = (isset($onto) && is_array($onto->list_keyphrases())) ? $onto->list_keyphrases() : array();

    $candidates = array();
    $seen_phrase = array();
    $full_word = trim(implode(' ', $input));
    if ($full_word !== '') {
        $seen_phrase[strtolower($full_word)] = true;
        $candidates[] = $full_word;
    }
    for ($word_len = 0; $word_len < 3; $word_len++) {
        $max_i = count($input) - $word_len;
        for ($i = 0; $i < $max_i; $i++) {
            $phrase = trim(implode(' ', array_slice($input, $i, $word_len + 1)));
            if ($phrase === '') {
                continue;
            }
            $low_p = strtolower($phrase);
            if (!isset($seen_phrase[$low_p])) {
                $seen_phrase[$low_p] = true;
                $candidates[] = $phrase;
            }
        }
    }

    foreach ($candidates as $word) {
        if (strlen($word) > 255) {
            continue;
        }
        $word_low = strtolower($word);
        $temp = array();
        $MAX_EDIT_DISTANCE = min(strlen($word) * $MAX_DISTANCE_OVER_LENGTH_RATIO, 3);

        foreach ($kp_all as $id => $kp) {
            if (strlen($kp) > 255) {
                continue;
            }
            $lev = levenshtein(strtolower($kp), $word_low);
            if ($lev < 0) {
                continue;
            }
            if ($lev == 0) {
                if (isset($list_noext_keyphrase[$id])) {
                    if ($is_debug) {
                        echo htmlspecialchars("'$kp' la thuat ngu pho bien trong CNTT.", ENT_QUOTES, 'UTF-8');
                    }
                    continue;
                }
                $return[] = (int)$id;
            }
            if ($MAX_EDIT_DISTANCE > $lev) {
                $temp[$kp] = $lev;
            }
        }
        asort($temp);
        $kq[$word] = $temp;
    }

    $return = array_values(array_unique($return));
    $_SESSION['keyphrase_match'] = $kq;
    return $return;
}

function result_semantic_filter($original_keyphrase_ids) {
    global $onto, $list_noext_keyphrase;

    if (!isset($_SESSION['resultFull']) || !is_array($_SESSION['resultFull'])) {
        $_SESSION['resultFull'] = array();
        return;
    }
    if (!is_array($original_keyphrase_ids) || count($original_keyphrase_ids) === 0) {
        $_SESSION['resultFull'] = array();
        return;
    }

    $cache = array();
    $h = build_keyphrase_graph($original_keyphrase_ids);
    $min_rank = defined('MIN_RANK') ? (float)MIN_RANK : 0.5;

    // Chuan bi san danh sach text keyphrase hop le de tinh s_title
    $valid_kp_texts = array();
    foreach ($original_keyphrase_ids as $kg_id) {
        $kid = (int)$kg_id;
        if ($kid <= 0 || isset($list_noext_keyphrase[$kid])) {
            continue;
        }
        $raw_kp = (string)$onto->id_to_keyphrase($kid);
        $kp_text = trim(function_exists('mb_strtolower') ? mb_strtolower($raw_kp, 'UTF-8') : strtolower($raw_kp));
        if ($kp_text !== '') {
            $valid_kp_texts[$kid] = $kp_text;
        }
    }
    $title_total = count($valid_kp_texts);

    for ($i = 0; $i < count($_SESSION['resultFull']); $i++) {
        $doc_id = (int)$_SESSION['resultFull'][$i]['idDocument'];
        if (isset($cache[$doc_id])) {
            $sum = $cache[$doc_id]['rank'];
            $title_ratio = $cache[$doc_id]['title_rank'];
        } else {
            $raw_title = isset($_SESSION['resultFull'][$i]['title']) ? (string)$_SESSION['resultFull'][$i]['title'] : '';
            $title_low = function_exists('mb_strtolower') ? mb_strtolower($raw_title, 'UTF-8') : strtolower($raw_title);

            $title_hits = 0;
            if ($title_low !== '' && $title_total > 0) {
                foreach ($valid_kp_texts as $kp_text) {
                    if (strpos($title_low, $kp_text) !== false) {
                        $title_hits++;
                    }
                }
            }
            $title_ratio = ($title_total > 0) ? ((float)$title_hits / (float)$title_total) : 0.0;

            $kg_raw = isset($_SESSION['resultFull'][$i]['kg_id']) ? (string)$_SESSION['resultFull'][$i]['kg_id'] : '';
            $g = new keyphrase_graph($kg_raw);
            $graph_rank = (float)rel($g, $h);

            $sum = krs_compute_normalized_rank($graph_rank, $title_hits, $title_total, 0.6);
            $cache[$doc_id] = array(
                'rank' => $sum,
                'title_rank' => $title_ratio
            );
        }

        if ($sum >= $min_rank) {
            $_SESSION['resultFull'][$i]['rank'] = $sum;
            $_SESSION['resultFull'][$i]['title_rank'] = $title_ratio;
            $_SESSION['resultFull'][$i]['rank_stage'] = 1;
        } else {
            array_splice($_SESSION['resultFull'], $i, 1);
            $i--;
        }
    }
}

function filter_semantic_filter($original_keyphrase_ids) {
    if (!isset($_SESSION['result_unique']) || !is_array($_SESSION['result_unique'])) {
        return array();
    }
    if (!is_array($original_keyphrase_ids) || count($original_keyphrase_ids) === 0) {
        return array();
    }

    $h = build_keyphrase_graph($original_keyphrase_ids);
    $kq = $_SESSION['result_unique'];
    $min_rank = defined('MIN_RANK') ? (float)MIN_RANK : 0.5;
    $is_debug = (defined('__DEBUG__') && __DEBUG__);

    if ($is_debug) {
        echo count($kq);
    }

    for ($i = 0; $i < count($kq); $i++) {
        $kg_raw = isset($kq[$i]['kg_id']) ? (string)$kq[$i]['kg_id'] : '';
        $g = new keyphrase_graph($kg_raw);
        $sum = krs_compute_normalized_rank((float)rel($g, $h), 0, 0, 0.6);

        if ($sum >= $min_rank) {
            $kq[$i]['rank'] = $sum;
        } else {
            if ($is_debug) {
                echo 'DISCARD ' . PHP_EOL;
            }
            array_splice($kq, $i, 1);
            $i--;
        }
    }

    usort($kq, 'compare_document_rank');
    return $kq;
}