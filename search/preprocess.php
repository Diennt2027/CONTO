<?php

require_once dirname(__FILE__) . '/../functions/ontology.php';

if (!class_exists('PQueue')) {
    class PQueue extends SplPriorityQueue {
        public function compare($priority1, $priority2) {
            if ($priority1 === $priority2) {
                return 0;
            }
            return ($priority1 < $priority2) ? -1 : 1;
        }
    }
}

if (!isset($alpha_cache) || !is_array($alpha_cache)) {
    $alpha_cache = array();
}

if (!function_exists('_debug_trackback')) {
    function _debug_trackback($track_back, $target) {
        $a = ' ' . $target . '<br/>';
        while (isset($track_back[$target]) && $track_back[$target]) {
            $a = $track_back[$target] . ' -&gt; ' . $a;
            $target = $track_back[$target];
        }
        echo $a;
    }
}

if (!function_exists('alpha')) {
    function alpha($k1, $k2, $debug = false) {
        global $onto, $alpha_cache;

        if ($k1 === null || $k2 === null || $k1 === '' || $k2 === '') {
            return 0.0;
        }

        // Giu chieu dao tham so giong thuat toan goc CONTO
        $tmp = $k1;
        $k1 = (int)$k2;
        $k2 = (int)$tmp;

        if ($k1 === $k2) {
            return 1.0;
        }

        if (!is_array($alpha_cache)) {
            $alpha_cache = array();
        }
        if (count($alpha_cache) > 50000) {
            $alpha_cache = array();
        }

        $cache_key = $k1 . ',' . $k2;
        if (isset($alpha_cache[$cache_key])) {
            return $alpha_cache[$cache_key];
        }

        if (!isset($onto) || !isset($onto->relationship_var) || !is_array($onto->relationship_var)) {
            $alpha_cache[$cache_key] = 0.0;
            return 0.0;
        }

        $threshold = defined('KRS_ALPHA_THRESHOLD') ? (float)KRS_ALPHA_THRESHOLD : 0.65;
        $max_visit = defined('KRS_ALPHA_MAX_VISIT') ? (int)KRS_ALPHA_MAX_VISIT : 100;
        $debug_out = (defined('DEBUG_OUTPUT') && DEBUG_OUTPUT);

        $kqueue = new PQueue();
        $kqueue->setExtractFlags(SplPriorityQueue::EXTR_BOTH);
        $kqueue->insert($k1, 1.0);

        $best_seen = array($k1 => 1.0);
        $visit_node = array();
        $track_back = array($k1 => false);

        while (!$kqueue->isEmpty()) {
            $current = $kqueue->extract();
            $cur_node = (int)$current['data'];
            $cur_val = (float)$current['priority'];

            if (isset($visit_node[$cur_node])) {
                continue;
            }
            $visit_node[$cur_node] = $cur_val;

            if ($cur_node === $k2) {
                $alpha_cache[$cache_key] = $cur_val;
                if ($debug) {
                    _debug_trackback($track_back, $k2);
                }
                if ($debug_out) {
                    echo "\nhas visited " . count($visit_node) . ' node';
                }
                return $cur_val;
            }

            if (count($visit_node) > $max_visit) {
                $alpha_cache[$cache_key] = 0.0;
                return 0.0;
            }

            foreach ($onto->relationship_var as $id_rel => $rel_value) {
                $rv = (float)$rel_value;
                if ($rv <= 0.0) {
                    continue;
                }
                if ($rv > 1.0) {
                    $rv = 1.0;
                }

                $val = $rv * $cur_val;
                if ($val <= $threshold) {
                    continue;
                }

                // Chieu nguoc (doi voi quan he doi xung trong ontology.php)
                if (isset($onto->opposite_dir_adjacency[$id_rel][$cur_node])) {
                    foreach ($onto->opposite_dir_adjacency[$id_rel][$cur_node] as $nbr => $flag) {
                        $nbr_id = (int)$nbr;
                        if (!isset($visit_node[$nbr_id]) && (!isset($best_seen[$nbr_id]) || $val > $best_seen[$nbr_id])) {
                            $best_seen[$nbr_id] = $val;
                            $kqueue->insert($nbr_id, $val);
                            if ($debug) {
                                $track_back[$nbr_id] = $cur_node;
                            }
                        }
                    }
                }

                // Chieu xuoi
                if (isset($onto->adjacency_list[$id_rel][$cur_node])) {
                    foreach ($onto->adjacency_list[$id_rel][$cur_node] as $nbr) {
                        $nbr_id = (int)$nbr;
                        if (!isset($visit_node[$nbr_id]) && (!isset($best_seen[$nbr_id]) || $val > $best_seen[$nbr_id])) {
                            $best_seen[$nbr_id] = $val;
                            $kqueue->insert($nbr_id, $val);
                            if ($debug) {
                                $track_back[$nbr_id] = $cur_node;
                            }
                        }
                    }
                }
            }
        }

        $alpha_cache[$cache_key] = 0.0;
        return 0.0;
    }
}

if (!function_exists('beta')) {
    function beta($r1, $r2) {
        global $onto;
        if ($r1 == $r2) {
            return 1.0;
        }
        $v1 = isset($onto) ? $onto->relation_value($r1) : 0.0;
        $v2 = isset($onto) ? $onto->relation_value($r2) : 0.0;
        $diff = abs($v1 - $v2);
        $score = 1.0 - (2.0 * $diff);
        if ($score < 0.0) {
            return 0.0;
        }
        if ($score > 1.0) {
            return 1.0;
        }
        return $score;
    }
}
?>