<?php
if (session_id() == '') {
    session_start();
}

require_once dirname(__FILE__) . '/admin/config.php';

if (!defined('DEBUG_OUTPUT')) { define('DEBUG_OUTPUT', false); }
if (!defined('MIN_RANK')) { define('MIN_RANK', 0.5); }
if (!defined('FILTER_TYPE')) { define('FILTER_TYPE', '1'); }
if (!defined('FILTER_YEAR')) { define('FILTER_YEAR', '2'); }
if (!defined('FILTER_LANG')) { define('FILTER_LANG', '3'); }
if (!defined('FILTER_SUB_CONCEPT')) { define('FILTER_SUB_CONCEPT', '4'); }
if (!defined('FILTER_TYPE_AJAX')) { define('FILTER_TYPE_AJAX', '5'); }
if (!defined('FILTER_YEAR_AJAX')) { define('FILTER_YEAR_AJAX', '6'); }
if (!defined('FILTER_LANG_AJAX')) { define('FILTER_LANG_AJAX', '7'); }
if (!defined('FILTER_SUB_CONCEPT_AJAX')) { define('FILTER_SUB_CONCEPT_AJAX', '8'); }
if (!defined('FILTER_YEAR_AJAX_UI')) { define('FILTER_YEAR_AJAX_UI', '9'); }

require_once dirname(__FILE__) . '/functions/function.php';
require_once dirname(__FILE__) . '/functions/f_upload.php';
require_once dirname(__FILE__) . '/search/stage_pipeline.php';
require_once dirname(__FILE__) . '/search/query.php';

global $linkDatabase, $onto;

if (!function_exists('krs_s_h')) {
    function krs_s_h($s) {
        return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    }
}

$time_start = microtime(true);
$str = isset($_GET['searchInput']) ? trim((string)$_GET['searchInput']) : '';
$p = isset($_GET['p']) ? max(1, intval($_GET['p'])) : 1;
$x = ($p - 1) * NUMBER_RESULT_PER_PAGE;

$krs_stage2_enabled = (defined('KRS_STAGE2_ENABLED') && KRS_STAGE2_ENABLED);
$krs_flow_cfg = defined('KRS_STAGE2_FLOW') ? KRS_STAGE2_FLOW : 'confirm';
$krs_scope_cfg = 'expand_all';
$krs_min_rank_cfg = defined('KRS_STAGE2_MIN_RANK') ? (float)KRS_STAGE2_MIN_RANK : 0.5;
$krs_pure_cfg = defined('KRS_STAGE2_PURE_GRAPH') ? (bool)KRS_STAGE2_PURE_GRAPH : true;

$raw_mode = isset($_GET['mode']) ? trim((string)$_GET['mode']) : '';
if ($raw_mode === 'legacy') {
    $krs_mode = 'legacy';
} elseif ($raw_mode === 'designated') {
    $krs_mode = 'designated';
} else {
    $krs_mode = $krs_stage2_enabled ? '2stage' : 'legacy';
}

$krs_id_query = isset($_GET['id_query']) ? (int)$_GET['id_query'] : 0;
$krs_is_filter = (isset($_GET['filter']) && $_GET['filter'] === 'true');
$krs_submitted_s2 = (isset($_GET['submitted_s2']) && $_GET['submitted_s2'] === '1');
$krs_force_r1 = (isset($_GET['refresh_r1']) && $_GET['refresh_r1'] === '1');

// Kiem tra xem cau truy van cua user co ton tai trong bang defined_query hay khong
$krs_dq_row = ($str !== '') ? krs_fetch_defined_query($linkDatabase, $str, $krs_id_query) : null;
$krs_has_defined_kps = ($krs_dq_row !== null && isset($krs_dq_row['kp_ids']) && count($krs_dq_row['kp_ids']) > 0);

$krs_bypass_paren = false;
if ($krs_mode === 'designated') {
    $krs_bypass_paren = true;
} elseif (defined('KRS_BYPASS_TOPIC_PAREN') && KRS_BYPASS_TOPIC_PAREN && $krs_dq_row !== null) {
    $krs_bypass_paren = true;
}

$req_stage_raw = isset($_GET['krs_stage']) ? trim((string)$_GET['krs_stage']) : '';
if ($krs_mode === 'legacy') {
    $krs_active_stage = 0;
} elseif (!$krs_has_defined_kps) {
    // Truy van KHONG ton tai trong defined_query (hoac khong co keyphrases_da_chon) -> KHONG xay dung h2, KHONG chay GD2
    $krs_active_stage = 1;
} elseif ($req_stage_raw === '1') {
    $krs_active_stage = 1;
} elseif ($req_stage_raw === '2') {
    $krs_active_stage = 2;
} else {
    $krs_active_stage = ($krs_flow_cfg === 'auto') ? 2 : 1;
}

$req_scope = isset($_GET['krs_scope']) ? trim((string)$_GET['krs_scope']) : '';
$krs_active_scope = ($req_scope === 'refine_r1' || $req_scope === 'expand_all') ? $req_scope : $krs_scope_cfg;

$req_min_rank = (isset($_GET['krs_min_rank']) && $_GET['krs_min_rank'] !== '' && is_numeric($_GET['krs_min_rank']))
    ? (float)$_GET['krs_min_rank']
    : $krs_min_rank_cfg;
if ($req_min_rank < 0.0) { $req_min_rank = 0.0; }
if ($req_min_rank > 1.0) { $req_min_rank = 1.0; }

$krs_effective_pure = isset($_GET['krs_pure']) ? ($_GET['krs_pure'] === '1') : $krs_pure_cfg;
$krs_url_kp_ids = isset($_GET['kp_ids']) ? krs_parse_kp_ids($_GET['kp_ids']) : array();

$req_view = isset($_GET['krs_view']) ? trim((string)$_GET['krs_view']) : 'all';
$krs_view = ($req_view === 'added' || $req_view === 'r2_only') ? $req_view : 'all';

$krs_show_picker = false;
$krs_not_in_defined = false;
$krs_s2_error = '';
$krs_stage1_info = null;
$krs_resolved = null;
$krs_defined_kp_ids = array();
$krs_selected_kp_ids = array();
$krs_selected_kp_texts = array();
$krs_stage1_count = 0;
$krs_stage2_count = 0;
$krs_added_count = 0;
$krs_overlap_count = 0;
$krs_total_merged_count = 0;
$krs_persist_params = array('mode' => $krs_mode);
$lstResult = array();
$sql_filter = array();
$pageTotal = 0;

if ($str !== '') {
    if ($krs_mode === 'legacy') {
        $krs_persist_params = array('mode' => 'legacy');
        if ($krs_is_filter) {
            if (!isset($_SESSION['result_unique']) || !is_array($_SESSION['result_unique']) || !isset($_SESSION['search_string']) || $_SESSION['search_string'] != $str) {
                query($str);
            }
            $FILTER_TYPE = isset($_GET['filter_type']) ? $_GET['filter_type'] : '';
            $FILTER_VALUE = isset($_GET['filter_value']) ? $_GET['filter_value'] : '';
            $lstResult = returnResult_FILTER($FILTER_TYPE, $FILTER_VALUE);
        } else {
            $lstResult = query($str);
        }
        $sql_filter = query_initFILTER($str);
        $pageTotal = (is_array($lstResult) && count($lstResult) > 0) ? (int)ceil(count($lstResult) / NUMBER_RESULT_PER_PAGE) : 0;
    } else {
        if (!$krs_has_defined_kps) {
            // TRUY VAN KHONG CO TRONG BANG defined_query:
            // Chi chay Giai doan 1 (R1), KHONG dung do thi h2, KHONG chay Giai doan 2, hien thi thang ket qua len
            $krs_not_in_defined = true;
            $krs_show_picker = false;

            $krs_stage1_info = krs_query_stage1($str, $krs_bypass_paren, $krs_force_r1);
            $r1_docs = (isset($krs_stage1_info['result_unique']) && is_array($krs_stage1_info['result_unique']))
                ? $krs_stage1_info['result_unique']
                : array();
            $krs_stage1_count = count($r1_docs);

            $_SESSION['search_string'] = $str;
            $_SESSION['result_unique'] = $r1_docs;

            $krs_persist_params = array('mode' => $krs_mode, 'krs_stage' => '1');

            if ($krs_is_filter) {
                $FILTER_TYPE = isset($_GET['filter_type']) ? $_GET['filter_type'] : '';
                $FILTER_VALUE = isset($_GET['filter_value']) ? $_GET['filter_value'] : '';
                $lstResult = returnResult_FILTER($FILTER_TYPE, $FILTER_VALUE);
            } else {
                $lstResult = $r1_docs;
            }

            $sql_filter = query_initFILTER($str);
            $pageTotal = (is_array($lstResult) && count($lstResult) > 0) ? (int)ceil(count($lstResult) / NUMBER_RESULT_PER_PAGE) : 0;
        } else {
            // TRUY VAN CO TRONG BANG defined_query VA CO keyphrases_da_chon
            if ($krs_active_stage === 2 && $krs_submitted_s2 && count($krs_url_kp_ids) === 0) {
                $krs_active_stage = 1;
                $krs_s2_error = 'Vui lòng chọn ít nhất 1 keyphrase trước khi bấm Tìm tiếp (Giai đoạn 2).';
            }

            if ($krs_active_stage === 1) {
                // GIAI DOAN 1: Hien thi R1 + Tich san DUNG TOAN BO keyphrase tu cot keyphrases_da_chon
                $krs_stage1_info = krs_query_stage1($str, $krs_bypass_paren, $krs_force_r1);
                $r1_docs = (isset($krs_stage1_info['result_unique']) && is_array($krs_stage1_info['result_unique']))
                    ? $krs_stage1_info['result_unique']
                    : array();
                $krs_stage1_count = count($r1_docs);

                $krs_resolved = krs_resolve_stage2_candidates(
                    $linkDatabase,
                    $str,
                    $r1_docs,
                    $krs_stage1_info['stage1_kps'],
                    $krs_id_query,
                    'defined'
                );
                $krs_defined_kp_ids = $krs_resolved['defined_kp_ids'];

                // Mac dinh tich san DUNG TOAN BO keyphrases_da_chon; neu quay lai tu GD2 thi giu lai lua chon URL
                if (count($krs_url_kp_ids) > 0) {
                    $existing_ids = array();
                    for ($ci = 0; $ci < count($krs_resolved['candidates']); $ci++) {
                        $cid = (int)$krs_resolved['candidates'][$ci]['id'];
                        $existing_ids[$cid] = true;
                        $krs_resolved['candidates'][$ci]['checked'] = in_array($cid, $krs_url_kp_ids);
                    }
                    $extra_ids = array();
                    foreach ($krs_url_kp_ids as $uid) {
                        if (!isset($existing_ids[$uid])) {
                            $extra_ids[] = $uid;
                        }
                    }
                    if (count($extra_ids) > 0) {
                        $extra_texts = krs_fetch_keyphrase_texts($linkDatabase, $extra_ids);
                        foreach ($extra_ids as $eid) {
                            $krs_resolved['candidates'][] = array(
                                'id' => $eid,
                                'text' => isset($extra_texts[$eid]) ? $extra_texts[$eid] : ('Keyphrase #' . $eid),
                                'df' => 0,
                                'edge_hits' => 0,
                                'in_query' => 0,
                                'checked' => true,
                                'custom' => 1
                            );
                        }
                    }
                }

                $_SESSION['search_string'] = $str;
                $_SESSION['result_unique'] = $r1_docs;

                $krs_persist_params = array('mode' => $krs_mode, 'krs_stage' => '1');
                if ($krs_id_query > 0) {
                    $krs_persist_params['id_query'] = $krs_id_query;
                }

                if ($krs_is_filter) {
                    $FILTER_TYPE = isset($_GET['filter_type']) ? $_GET['filter_type'] : '';
                    $FILTER_VALUE = isset($_GET['filter_value']) ? $_GET['filter_value'] : '';
                    $lstResult = returnResult_FILTER($FILTER_TYPE, $FILTER_VALUE);
                } else {
                    $lstResult = $r1_docs;
                }

                $sql_filter = query_initFILTER($str);
                $pageTotal = (is_array($lstResult) && count($lstResult) > 0) ? (int)ceil(count($lstResult) / NUMBER_RESULT_PER_PAGE) : 0;
                $krs_show_picker = true;
            } else {
                // GIAI DOAN 2: Dung do thi h2 tu danh sach keyphrase da chon (mac dinh toan bo keyphrases_da_chon) ->
                // so khop do thi tai lieu -> gop them ket qua (R1 U R2)
                $krs_selected_kp_ids = (count($krs_url_kp_ids) > 0) ? $krs_url_kp_ids : $krs_dq_row['kp_ids'];

                $s1_sess = (!$krs_force_r1) ? krs_get_stage1_session() : null;
                if (
                    $s1_sess !== null
                    && isset($s1_sess['raw_query'])
                    && krs_normalize_query($s1_sess['raw_query']) === krs_normalize_query($str)
                    && function_exists('krs_fetch_docs_by_ids')
                ) {
                    $s1_ids = isset($s1_sess['doc_ids']) ? $s1_sess['doc_ids'] : array();
                    $s1_ranks = isset($s1_sess['doc_ranks']) ? $s1_sess['doc_ranks'] : array();
                    $krs_stage1_info = array(
                        'cache_key' => isset($s1_sess['cache_key']) ? $s1_sess['cache_key'] : '',
                        'stage1_kps' => isset($s1_sess['stage1_kps']) ? $s1_sess['stage1_kps'] : array(),
                        'result_unique' => krs_fetch_docs_by_ids($linkDatabase, $s1_ids, $s1_ranks)
                    );
                } else {
                    $krs_stage1_info = krs_query_stage1($str, $krs_bypass_paren, $krs_force_r1);
                }

                $r1_docs = (isset($krs_stage1_info['result_unique']) && is_array($krs_stage1_info['result_unique']))
                    ? $krs_stage1_info['result_unique']
                    : array();
                $krs_stage1_count = count($r1_docs);

                $krs_selected_kp_texts = krs_fetch_keyphrase_texts($linkDatabase, $krs_selected_kp_ids);
                $s2_base_key = krs_build_cache_key($str, 'defined', (int)$krs_dq_row['id_query'], $krs_selected_kp_ids, $krs_active_scope, $req_min_rank, $krs_effective_pure);
                $r1_ck = isset($krs_stage1_info['cache_key']) ? (string)$krs_stage1_info['cache_key'] : '';
                $s2_cache_key = md5($s2_base_key . '|' . $r1_ck . '|view=' . $krs_view);

                $can_use_s2_cache = (
                    ($krs_is_filter || isset($_GET['p']))
                    && isset($_SESSION['krs_stage2_cache'])
                    && is_array($_SESSION['krs_stage2_cache'])
                    && isset($_SESSION['krs_stage2_cache']['cache_key'])
                    && $_SESSION['krs_stage2_cache']['cache_key'] === $s2_cache_key
                    && isset($_SESSION['result_unique'])
                    && is_array($_SESSION['result_unique'])
                );

                if (!$can_use_s2_cache) {
                    $r2_docs = krs_run_stage2($linkDatabase, $r1_docs, $krs_selected_kp_ids, $krs_active_scope, $req_min_rank, $krs_effective_pure, false);
                    $merged = krs_merge_stage1_stage2_results($r1_docs, $r2_docs);

                    $krs_stage1_count = (int)$merged['r1_count'];
                    $krs_stage2_count = (int)$merged['r2_count'];
                    $krs_added_count = (int)$merged['added_count'];
                    $krs_overlap_count = (int)$merged['overlap_count'];
                    $krs_total_merged_count = (int)$merged['total_count'];

                    if ($krs_view === 'added') {
                        $display_docs = $merged['added_docs'];
                    } elseif ($krs_view === 'r2_only') {
                        $display_docs = $merged['r2_docs'];
                    } else {
                        $display_docs = $merged['merged_docs'];
                    }

                    $_SESSION['search_string'] = $str;
                    $_SESSION['keyphrase_match'] = array();
                    $_SESSION['result_unique'] = $display_docs;
                    $_SESSION['krs_stage2_cache'] = array(
                        'cache_key' => $s2_cache_key,
                        'stage1_count' => $krs_stage1_count,
                        'stage2_count' => $krs_stage2_count,
                        'added_count' => $krs_added_count,
                        'overlap_count' => $krs_overlap_count,
                        'total_merged_count' => $krs_total_merged_count,
                        'view' => $krs_view,
                        'kp_ids' => $krs_selected_kp_ids,
                        'scope' => $krs_active_scope,
                        'min_rank' => $req_min_rank,
                        'pure_graph' => $krs_effective_pure ? 1 : 0
                    );
                } else {
                    $krs_stage1_count = (int)$_SESSION['krs_stage2_cache']['stage1_count'];
                    $krs_stage2_count = (int)$_SESSION['krs_stage2_cache']['stage2_count'];
                    $krs_added_count = isset($_SESSION['krs_stage2_cache']['added_count']) ? (int)$_SESSION['krs_stage2_cache']['added_count'] : 0;
                    $krs_overlap_count = isset($_SESSION['krs_stage2_cache']['overlap_count']) ? (int)$_SESSION['krs_stage2_cache']['overlap_count'] : 0;
                    $krs_total_merged_count = isset($_SESSION['krs_stage2_cache']['total_merged_count']) ? (int)$_SESSION['krs_stage2_cache']['total_merged_count'] : count($_SESSION['result_unique']);
                }

                $krs_persist_params = array(
                    'mode' => $krs_mode,
                    'krs_stage' => '2',
                    'kp_ids' => implode(',', $krs_selected_kp_ids),
                    'krs_scope' => $krs_active_scope,
                    'krs_min_rank' => (string)$req_min_rank,
                    'krs_pure' => $krs_effective_pure ? '1' : '0',
                    'krs_view' => $krs_view
                );
                if ($krs_id_query > 0) {
                    $krs_persist_params['id_query'] = $krs_id_query;
                }

                if ($krs_is_filter) {
                    $FILTER_TYPE = isset($_GET['filter_type']) ? $_GET['filter_type'] : '';
                    $FILTER_VALUE = isset($_GET['filter_value']) ? $_GET['filter_value'] : '';
                    $lstResult = returnResult_FILTER($FILTER_TYPE, $FILTER_VALUE);
                } else {
                    $lstResult = isset($_SESSION['result_unique']) ? $_SESSION['result_unique'] : array();
                }

                $sql_filter = query_initFILTER($str);
                $pageTotal = (is_array($lstResult) && count($lstResult) > 0) ? (int)ceil(count($lstResult) / NUMBER_RESULT_PER_PAGE) : 0;
            }
        }
    }
}
?>
<!DOCTYPE HTML>
<html lang="vi">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title><?php echo ($str !== '') ? ('KNOWLEDGE RETRIEVAL SYSTEM - ' . krs_s_h($str)) : 'KNOWLEDGE RETRIEVAL SYSTEM'; ?></title>
<link rel="shortcut icon" type="image/x-icon" href="src/img/iconKhotainguyen.ico" />
<link href="src/css/reset.css" type="text/css" rel="stylesheet" />
<link href="src/css/style.css" type="text/css" rel="stylesheet" />
<script type="text/javascript" src="src/js/jquery-1.5.min.js"></script>
<script type="text/javascript" src="src/js/function.js"></script>
<script type="text/javascript" src="src/js/jquery.MetaData.js"></script>
<script type="text/javascript" src="src/js/jquery.rating.js"></script>
<link href="src/css/jquery.rating.css" type="text/css" rel="stylesheet" />
<script type="text/javascript" src="src/js/jquery.jcarousel.min.js"></script>
<link href="src/css/skin.css" type="text/css" rel="stylesheet" />
<style type="text/css">
body { background: #f3f7fe; color: #162a4a; font-family: "Segoe UI", Roboto, Arial, Helvetica, sans-serif; }
.krs-topbar { background: linear-gradient(135deg, #071e4c 0%, #0e3d94 55%, #1a66e3 100%); color: #fff; padding: 14px 24px; box-shadow: 0 4px 18px rgba(7,30,76,.22); }
.krs-topbar-inner { max-width: 1180px; margin: 0 auto; display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
.krs-top-brand { color: #fff; text-decoration: none; font-weight: 800; font-size: 18px; white-space: nowrap; }
.krs-top-form { flex: 1 1 420px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.krs-top-input { flex: 1 1 240px; height: 38px; padding: 0 12px; border-radius: 8px; border: 1px solid #93c5fd; font-size: 14px; color: #102547; background: #fff; }
.krs-top-btn { height: 38px; padding: 0 18px; border: none; border-radius: 8px; background: #38bdf8; color: #062147; font-weight: 700; font-size: 13.5px; cursor: pointer; }
.krs-top-btn:hover { background: #7dd3fc; }
.krs-top-links a { color: #dbeafe; text-decoration: none; font-size: 13px; font-weight: 600; margin-left: 12px; }
.krs-top-links a:hover { color: #fff; text-decoration: underline; }
.krs-picker-container { max-width: 1180px; margin: 18px auto 10px auto; padding: 0 12px; }
.krs-step-bar { display: flex; gap: 10px; margin-bottom: 12px; flex-wrap: wrap; }
.krs-step-pill { padding: 6px 13px; border-radius: 999px; font-size: 12.5px; font-weight: 700; background: #e5effe; color: #3a5683; border: 1px solid #c5daf8; }
.krs-step-pill.is-done { background: #e6f6ed; border-color: #8fd1ad; color: #126939; }
.krs-step-pill.is-active { background: #1558d6; border-color: #1558d6; color: #fff; }
.krs-card { background: #fff; border: 1px solid #d5e3fa; border-radius: 14px; padding: 16px 20px; box-shadow: 0 8px 22px rgba(10,44,109,.07); margin-bottom: 14px; }
.krs-card-header { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-bottom: 8px; }
.krs-card-title { font-size: 16.5px; font-weight: 800; color: #0b2d6f; margin: 0; }
.krs-card-desc { font-size: 13px; color: #46618e; margin-bottom: 12px; }
.krs-alert-info { background: #eef5ff; border: 1px solid #b8d3fb; border-left: 4px solid #1558d6; color: #163770; padding: 10px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 12px; }
.krs-alert-err { background: #fef2f2; border: 1px solid #f5b5b5; border-left: 4px solid #b91c1c; color: #991b1b; padding: 10px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 12px; }
.krs-badge { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; background: #e7f0ff; color: #1552bd; border: 1px solid #96bcfa; vertical-align: middle; }
.krs-badge-green { background: #e8f5ee; color: #146c3d; border-color: #93d3ae; }
.krs-badge-amber { background: #fff4df; color: #9a5700; border-color: #f6cd77; }
.krs-kp-grid { display: flex; flex-wrap: wrap; gap: 8px; margin: 10px 0 14px 0; max-height: 250px; overflow-y: auto; padding-right: 4px; }
.krs-kp-item { flex: 1 1 260px; max-width: 100%; border: 1px solid #cfe0f9; border-radius: 10px; padding: 8px 10px; background: #f8fbff; display: flex; align-items: flex-start; gap: 8px; font-size: 12.5px; }
.krs-kp-item:hover { background: #eef5ff; border-color: #82aef5; }
.krs-kp-meta { font-size: 11px; color: #56709b; margin-top: 2px; }
.krs-opts-row { display: flex; flex-wrap: wrap; gap: 14px; align-items: center; padding: 10px 14px; background: #f4f8ff; border: 1px solid #d7e4fb; border-radius: 10px; margin-bottom: 12px; font-size: 12.5px; }
.krs-opts-row label { font-weight: 600; color: #1c3a6e; }
.krs-opts-row select, .krs-opts-row input[type="text"] { height: 30px; padding: 0 8px; border: 1px solid #bdd2f3; border-radius: 6px; background: #fff; font-size: 12.5px; }
.krs-btn-primary { display: inline-block; padding: 9px 20px; border: none; border-radius: 9px; background: linear-gradient(135deg, #2171f3 0%, #0e3d94 100%); color: #fff; font-weight: 700; font-size: 13.5px; cursor: pointer; text-decoration: none; box-shadow: 0 6px 16px rgba(21,88,214,.25); }
.krs-btn-primary:hover { background: #0e3d94; text-decoration: none; }
.krs-btn-secondary { display: inline-block; padding: 7px 13px; border: 1px solid #a8c5f5; border-radius: 8px; background: #f2f7ff; color: #1348a6; font-weight: 600; font-size: 12.5px; cursor: pointer; text-decoration: none; }
.krs-btn-secondary:hover { background: #e3eeff; text-decoration: none; }
.krs-btn-tab { display: inline-block; padding: 6px 12px; border: 1px solid #b8d0f8; border-radius: 7px; background: #f4f8ff; color: #164499; font-weight: 600; font-size: 12.5px; text-decoration: none; }
.krs-btn-tab.is-active { background: #1558d6; border-color: #1558d6; color: #fff; }
.krs-ajax-box { border-top: 1px dashed #c8daf7; padding-top: 12px; margin-top: 12px; }
.krs-ajax-list { margin-top: 8px; display: flex; flex-wrap: wrap; gap: 6px; max-height: 160px; overflow-y: auto; }
.krs-ajax-chip { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border: 1px solid #bfd5f7; border-radius: 999px; background: #fff; font-size: 12px; color: #173a75; cursor: pointer; }
.krs-ajax-chip:hover { background: #1558d6; color: #fff; border-color: #1558d6; }
.krs-graph-box { margin: 10px 0; padding: 10px 14px; background: #f7faff; border: 1px solid #cfe0f9; border-radius: 10px; font-size: 12.5px; display: none; }
.krs-summary-bar { max-width: 1180px; margin: 14px auto 0 auto; padding: 12px 16px; background: #fff; border: 1px solid #c9dcf9; border-left: 4px solid #1558d6; border-radius: 10px; box-shadow: 0 4px 14px rgba(14,53,128,.06); font-size: 13px; color: #1c3663; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.krs-tag-list { margin-top: 6px; display: flex; flex-wrap: wrap; gap: 5px; }
.krs-tag { display: inline-block; padding: 2px 8px; border-radius: 6px; background: #eef4fe; border: 1px solid #cfe0fa; color: #1246a6; font-size: 11.5px; font-weight: 600; }
#mainResult { max-width: 1180px; margin: 14px auto 30px auto; padding: 0 12px; }
.result_info_right a:not([href*="detail.php"]) { display: none !important; }
.messageBox, #boxOverlay { display: none !important; }
</style>
<script type="text/javascript">
$(document).ready(function(){
    var wWidth = $(window).width();
    if ($("section.result_list").length > 0) {
        var resW = Math.max(520, Math.round(wWidth * 0.80) - 360);
        $("section.result_list").css({'width': resW});
        var l = Math.max(260, $("section.result_list").width() - $(".result_info_left").width() - 35);
        $(".result_info_right").css({'width': l});
    }
    $("#firstPane p.menu_head").click(function(event){
        if (event.target == this) {
            $(this).next("div.menu_body").slideToggle(350);
            $(this).toggleClass("activeMenu");
        }
    });
    if ($.fn.rating) {
        $('.starIMG').rating({
            callback: function(value, link){ alert("The value selected was '" + value + "'"); }
        });
    }
});
</script>
</head>
<body>

<div class="krs-topbar">
    <div class="krs-topbar-inner">
        <a href="index.php" class="krs-top-brand">IT KNOWLEDGE RETRIEVAL SYSTEM</a>
        <form method="get" action="search.php" class="krs-top-form">
            <input type="text" name="searchInput" class="krs-top-input" value="<?php echo krs_s_h($str); ?>" placeholder="Nhập câu truy vấn..." />
            <button type="submit" class="krs-top-btn">Search</button>
        </form>
        <div class="krs-top-links">
            <a href="index.php">Home</a>
        </div>
    </div>
</div>

<?php if ($str === ''): ?>
    <div class="krs-picker-container">
        <div class="krs-card">
            <h2 class="krs-card-title">Nhập nội dung để bắt đầu tìm kiếm</h2>
            <p class="krs-card-desc">Bạn có thể nhập từ khóa trên thanh tìm kiếm hoặc quay về <a href="index.php">Trang chủ</a> để chọn Query mẫu.</p>
        </div>
    </div>
<?php else: ?>

    <?php if ($krs_not_in_defined): ?> 
<!--        <div class="krs-summary-bar" style="border-left-color:#d97706;">
            <div>
                <span class="krs-badge krs-badge-amber">GIAI ĐOẠN 1 (R1)</span>
                &nbsp;Truy vấn <strong><?php echo krs_s_h($str); ?></strong> không tồn tại trong bảng <code>defined_query</code> (hoặc chưa có <code>keyphrases_da_chon</code>).
                Hệ thống <strong>không xây dựng đồ thị h2</strong> và không chạy Giai đoạn 2; hiển thị trực tiếp <strong><?php echo $krs_stage1_count; ?></strong> kết quả tìm được
                <?php if ($krs_is_filter): ?>&nbsp;(đang lọc hiển thị: <strong><?php echo count($lstResult); ?></strong>)<?php endif; ?>.
            </div>
        </div>-->
                
                <div class="krs-picker-container">
            <div class="krs-step-bar">
                <span class="krs-step-pill is-done">The existing CK-ONTO model: Retrieved <?php echo $krs_stage1_count; ?> documents</span>
<!--                <span class="krs-step-pill is-active">2. Keyphrase từ defined_query (keyphrases_da_chon) cho đồ thị h2</span>
                <span class="krs-step-pill">3. Hiển thị cộng dồn R1 &cup; R2</span>-->
            </div>

            <div class="krs-card">
<!--                <div class="krs-card-header">
                    <h2 class="krs-card-title">Mở rộng tìm kiếm (Giai đoạn 2) &mdash; Danh sách <code>keyphrases_da_chon</code> tạo đồ thị h2</h2>
                    <button type="button" class="krs-btn-secondary" id="krs_toggle_picker_body">Thu gọn / Mở rộng</button>
                </div>-->

                <div id="krs_picker_body">
<!--                    <p class="krs-card-desc">
                        Truy vấn: <strong><?php echo krs_s_h($str); ?></strong> &nbsp;|&nbsp;
                        Khớp bảng <code>defined_query</code>:
                        <span class="krs-badge krs-badge-green">Defined Query #<?php echo (int)$krs_resolved['defined_query_id']; ?></span>
                        <?php if ($krs_resolved['knowledge_type'] !== ''): ?>
                            &nbsp;<span class="krs-badge"><?php echo krs_s_h($krs_resolved['knowledge_type']); ?></span>
                        <?php endif; ?>
                    </p>-->

<!--                    <div class="krs-alert-info">
                        <strong>Giai đoạn 1</strong> đã hiển thị <strong><?php echo $krs_stage1_count; ?> tài liệu (R1)</strong> bên dưới.
                        Hệ thống đã lấy đúng toàn bộ <strong><?php echo count($krs_defined_kp_ids); ?> keyphrase</strong> từ cột <code>keyphrases_da_chon</code> của dòng <code>query_text</code> tương ứng và tích sẵn bên dưới.
                        Bấm <strong>Tìm tiếp &amp; hiển thị thêm kết quả (Giai đoạn 2)</strong> để dựng đồ thị <strong>h2</strong> và bổ sung kết quả mới.
                        <?php if ($krs_resolved['defined_query_note'] !== ''): ?>
                            <br/><em>Ghi chú defined_query: <?php echo krs_s_h($krs_resolved['defined_query_note']); ?></em>
                        <?php endif; ?>
                    </div>-->

                    <?php if ($krs_s2_error !== ''): ?>
                        <div class="krs-alert-err"><?php echo krs_s_h($krs_s2_error); ?></div>
                    <?php endif; ?>

                    <form method="get" action="search.php" id="krs_stage2_form">
                        <input type="hidden" name="searchInput" id="krs_s2_searchInput" value="<?php echo krs_s_h($str); ?>" />
                        <input type="hidden" name="mode" id="krs_s2_mode" value="<?php echo krs_s_h($krs_mode); ?>" />
                        <input type="hidden" name="krs_stage" value="2" />
                        <input type="hidden" name="submitted_s2" value="1" />
                        <input type="hidden" name="krs_view" value="all" />
                        <input type="hidden" id="krs_s2_id_query" value="<?php echo (int)$krs_resolved['defined_query_id']; ?>" />

                        <div style="display: none;" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:6px;">
                            <strong style="font-size:13px;color:#123775;">Danh sách keyphrase (<span id="krs_checked_cnt">0</span> đang chọn)</strong>
                            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                <button type="button" class="krs-btn-secondary" id="krs_btn_restore_defined">Chọn đúng keyphrases_da_chon (<?php echo count($krs_defined_kp_ids); ?>)</button>
                                <button type="button" class="krs-btn-secondary" id="krs_btn_check_all">Chọn tất cả</button>
                                <button type="button" class="krs-btn-secondary" id="krs_btn_uncheck_all">Bỏ chọn hết</button>
                                <button type="button" class="krs-btn-secondary" id="krs_btn_preview_graph">Xem trước đồ thị h2</button>
                            </div>
                        </div>

                        <div style="display: none;" class="krs-kp-grid" id="krs_kp_grid">
                            <?php foreach ($krs_resolved['candidates'] as $cand): ?>
                                <?php $cid = (int)$cand['id']; $is_chk = !empty($cand['checked']); ?>
                                <label class="krs-kp-item">
                                    <input type="checkbox" name="kp_ids[]" class="krs-kp-cb" value="<?php echo $cid; ?>" <?php echo $is_chk ? 'checked="checked"' : ''; ?> />
                                    <div>
                                        <div>
                                            <strong>[<?php echo $cid; ?>]</strong> <?php echo krs_s_h($cand['text']); ?>
                                            <?php if (!empty($cand['custom'])): ?>
                                                <span class="krs-badge">Thêm ngoài</span>
                                            <?php else: ?>
                                                <span class="krs-badge krs-badge-green">keyphrases_da_chon</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="krs-kp-meta">df trong R1: <?php echo (int)$cand['df']; ?> &bull; cạnh trong R1: <?php echo (int)$cand['edge_hits']; ?></div>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <div class="krs-graph-box" id="krs_graph_preview_box"></div>

                        <div style="display: none;" class="krs-opts-row">
                            <div>
                                <label for="krs_scope_sel">Phạm vi tìm Giai đoạn 2:</label>
                                <select name="krs_scope" id="krs_scope_sel">
                                    <option value="expand_all" <?php echo ($krs_active_scope === 'expand_all') ? 'selected="selected"' : ''; ?>>Toàn kho tài liệu (tìm thêm kết quả mới &amp; gộp vào R1)</option>
                                    <option value="refine_r1" <?php echo ($krs_active_scope === 'refine_r1') ? 'selected="selected"' : ''; ?>>Chỉ chấm lại trong R1</option>
                                </select>
                            </div>
                            <div>
                                <label for="krs_min_rank_inp">Ngưỡng MIN_RANK:</label>
                                <input type="text" name="krs_min_rank" id="krs_min_rank_inp" value="<?php echo krs_s_h($req_min_rank); ?>" style="width:64px;" />
                            </div>
                            <div>
                                <label>
                                    <input type="checkbox" name="krs_pure" id="krs_pure_cb" value="1" <?php echo $krs_effective_pure ? 'checked="checked"' : ''; ?> />
                                    Chấm thuần đồ thị rel(g, h2)
                                </label>
                            </div>
                        </div>

                        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                            <button type="submit" class="krs-btn-primary" id="krs_btn_run_s2">The proposed C-ONTO model</button>
<!--                            <a href="search.php?<?php echo krs_s_h(http_build_query(array('searchInput' => $str, 'mode' => $krs_mode, 'krs_stage' => '1', 'refresh_r1' => '1'))); ?>" class="krs-btn-secondary">Chạy lại Giai đoạn 1</a>-->
                        </div>
                    </form>

                    <div style="display: none;" class="krs-ajax-box">
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                            <strong style="font-size:12.5px;color:#123775;">Thêm keyphrase từ kho (25,650):</strong>
                            <input type="text" id="krs_ajax_q" placeholder="Nhập tên hoặc ID keyphrase..." style="height:30px;padding:0 10px;border:1px solid #bdd2f3;border-radius:6px;width:240px;" />
                            <button type="button" class="krs-btn-secondary" id="krs_ajax_btn">Tìm keyphrase</button>
                            <span id="krs_ajax_status" style="font-size:12px;color:#546e99;"></span>
                        </div>
                        <div class="krs-ajax-list" id="krs_ajax_results"></div>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($krs_show_picker): ?>
        <div class="krs-picker-container">
            <div class="krs-step-bar">
                <span class="krs-step-pill is-done">The existing CK-ONTO model: Retrieved <?php echo $krs_stage1_count; ?> documents</span>
<!--                <span class="krs-step-pill is-active">2. Keyphrase từ defined_query (keyphrases_da_chon) cho đồ thị h2</span>
                <span class="krs-step-pill">3. Hiển thị cộng dồn R1 &cup; R2</span>-->
            </div>

            <div class="krs-card">
<!--                <div class="krs-card-header">
                    <h2 class="krs-card-title">Mở rộng tìm kiếm (Giai đoạn 2) &mdash; Danh sách <code>keyphrases_da_chon</code> tạo đồ thị h2</h2>
                    <button type="button" class="krs-btn-secondary" id="krs_toggle_picker_body">Thu gọn / Mở rộng</button>
                </div>-->

                <div id="krs_picker_body">
<!--                    <p class="krs-card-desc">
                        Truy vấn: <strong><?php echo krs_s_h($str); ?></strong> &nbsp;|&nbsp;
                        Khớp bảng <code>defined_query</code>:
                        <span class="krs-badge krs-badge-green">Defined Query #<?php echo (int)$krs_resolved['defined_query_id']; ?></span>
                        <?php if ($krs_resolved['knowledge_type'] !== ''): ?>
                            &nbsp;<span class="krs-badge"><?php echo krs_s_h($krs_resolved['knowledge_type']); ?></span>
                        <?php endif; ?>
                    </p>-->

<!--                    <div class="krs-alert-info">
                        <strong>Giai đoạn 1</strong> đã hiển thị <strong><?php echo $krs_stage1_count; ?> tài liệu (R1)</strong> bên dưới.
                        Hệ thống đã lấy đúng toàn bộ <strong><?php echo count($krs_defined_kp_ids); ?> keyphrase</strong> từ cột <code>keyphrases_da_chon</code> của dòng <code>query_text</code> tương ứng và tích sẵn bên dưới.
                        Bấm <strong>Tìm tiếp &amp; hiển thị thêm kết quả (Giai đoạn 2)</strong> để dựng đồ thị <strong>h2</strong> và bổ sung kết quả mới.
                        <?php if ($krs_resolved['defined_query_note'] !== ''): ?>
                            <br/><em>Ghi chú defined_query: <?php echo krs_s_h($krs_resolved['defined_query_note']); ?></em>
                        <?php endif; ?>
                    </div>-->

                    <?php if ($krs_s2_error !== ''): ?>
                        <div class="krs-alert-err"><?php echo krs_s_h($krs_s2_error); ?></div>
                    <?php endif; ?>

                    <form method="get" action="search.php" id="krs_stage2_form">
                        <input type="hidden" name="searchInput" id="krs_s2_searchInput" value="<?php echo krs_s_h($str); ?>" />
                        <input type="hidden" name="mode" id="krs_s2_mode" value="<?php echo krs_s_h($krs_mode); ?>" />
                        <input type="hidden" name="krs_stage" value="2" />
                        <input type="hidden" name="submitted_s2" value="1" />
                        <input type="hidden" name="krs_view" value="all" />
                        <input type="hidden" id="krs_s2_id_query" value="<?php echo (int)$krs_resolved['defined_query_id']; ?>" />

                        <div style="display: none;" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:6px;">
                            <strong style="font-size:13px;color:#123775;">Danh sách keyphrase (<span id="krs_checked_cnt">0</span> đang chọn)</strong>
                            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                <button type="button" class="krs-btn-secondary" id="krs_btn_restore_defined">Chọn đúng keyphrases_da_chon (<?php echo count($krs_defined_kp_ids); ?>)</button>
                                <button type="button" class="krs-btn-secondary" id="krs_btn_check_all">Chọn tất cả</button>
                                <button type="button" class="krs-btn-secondary" id="krs_btn_uncheck_all">Bỏ chọn hết</button>
                                <button type="button" class="krs-btn-secondary" id="krs_btn_preview_graph">Xem trước đồ thị h2</button>
                            </div>
                        </div>

                        <div style="display: none;" class="krs-kp-grid" id="krs_kp_grid">
                            <?php foreach ($krs_resolved['candidates'] as $cand): ?>
                                <?php $cid = (int)$cand['id']; $is_chk = !empty($cand['checked']); ?>
                                <label class="krs-kp-item">
                                    <input type="checkbox" name="kp_ids[]" class="krs-kp-cb" value="<?php echo $cid; ?>" <?php echo $is_chk ? 'checked="checked"' : ''; ?> />
                                    <div>
                                        <div>
                                            <strong>[<?php echo $cid; ?>]</strong> <?php echo krs_s_h($cand['text']); ?>
                                            <?php if (!empty($cand['custom'])): ?>
                                                <span class="krs-badge">Thêm ngoài</span>
                                            <?php else: ?>
                                                <span class="krs-badge krs-badge-green">keyphrases_da_chon</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="krs-kp-meta">df trong R1: <?php echo (int)$cand['df']; ?> &bull; cạnh trong R1: <?php echo (int)$cand['edge_hits']; ?></div>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <div class="krs-graph-box" id="krs_graph_preview_box"></div>

                        <div style="display: none;" class="krs-opts-row">
                            <div>
                                <label for="krs_scope_sel">Phạm vi tìm Giai đoạn 2:</label>
                                <select name="krs_scope" id="krs_scope_sel">
                                    <option value="expand_all" <?php echo ($krs_active_scope === 'expand_all') ? 'selected="selected"' : ''; ?>>Toàn kho tài liệu (tìm thêm kết quả mới &amp; gộp vào R1)</option>
                                    <option value="refine_r1" <?php echo ($krs_active_scope === 'refine_r1') ? 'selected="selected"' : ''; ?>>Chỉ chấm lại trong R1</option>
                                </select>
                            </div>
                            <div>
                                <label for="krs_min_rank_inp">Ngưỡng MIN_RANK:</label>
                                <input type="text" name="krs_min_rank" id="krs_min_rank_inp" value="<?php echo krs_s_h($req_min_rank); ?>" style="width:64px;" />
                            </div>
                            <div>
                                <label>
                                    <input type="checkbox" name="krs_pure" id="krs_pure_cb" value="1" <?php echo $krs_effective_pure ? 'checked="checked"' : ''; ?> />
                                    Chấm thuần đồ thị rel(g, h2)
                                </label>
                            </div>
                        </div>

                        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                            <button type="submit" class="krs-btn-primary" id="krs_btn_run_s2">The proposed C-ONTO model</button>
<!--                            <a href="search.php?<?php echo krs_s_h(http_build_query(array('searchInput' => $str, 'mode' => $krs_mode, 'krs_stage' => '1', 'refresh_r1' => '1'))); ?>" class="krs-btn-secondary">Chạy lại Giai đoạn 1</a>-->
                        </div>
                    </form>

                    <div style="display: none;" class="krs-ajax-box">
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                            <strong style="font-size:12.5px;color:#123775;">Thêm keyphrase từ kho (25,650):</strong>
                            <input type="text" id="krs_ajax_q" placeholder="Nhập tên hoặc ID keyphrase..." style="height:30px;padding:0 10px;border:1px solid #bdd2f3;border-radius:6px;width:240px;" />
                            <button type="button" class="krs-btn-secondary" id="krs_ajax_btn">Tìm keyphrase</button>
                            <span id="krs_ajax_status" style="font-size:12px;color:#546e99;"></span>
                        </div>
                        <div class="krs-ajax-list" id="krs_ajax_results"></div>
                    </div>
                </div>
            </div>
        </div>

        <script type="text/javascript">
        (function($){
            var definedKpIds = <?php echo json_encode($krs_defined_kp_ids); ?>;

            function escHtml(s) {
                return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
            }
            function getCheckedIds() {
                var ids = [];
                $('#krs_kp_grid input.krs-kp-cb').each(function(){ if (this.checked) { ids.push(String(this.value)); } });
                return ids;
            }
            function updateCount() {
                $('#krs_checked_cnt').text(getCheckedIds().length);
            }
            function bindCheckboxEvents() {
                $('#krs_kp_grid input.krs-kp-cb').unbind('change.krs').bind('change.krs', function(){
                    updateCount();
                });
            }

            $('#krs_toggle_picker_body').click(function(){ $('#krs_picker_body').slideToggle(220); });
            $('#krs_btn_restore_defined').click(function(){
                var map = {};
                for (var i = 0; i < definedKpIds.length; i++) { map[String(definedKpIds[i])] = true; }
                $('#krs_kp_grid input.krs-kp-cb').each(function(){ this.checked = !!map[String(this.value)]; });
                updateCount();
            });
            $('#krs_btn_check_all').click(function(){
                $('#krs_kp_grid input.krs-kp-cb').each(function(){ this.checked = true; });
                updateCount();
            });
            $('#krs_btn_uncheck_all').click(function(){
                $('#krs_kp_grid input.krs-kp-cb').each(function(){ this.checked = false; });
                updateCount();
            });

            $('#krs_stage2_form').submit(function(e){
                var ids = getCheckedIds();
                if (ids.length === 0) {
                    alert('Vui lòng chọn ít nhất 1 keyphrase trước khi Tìm tiếp.');
                    return false;
                }
                e.preventDefault();
                var params = {
                    searchInput: $('#krs_s2_searchInput').val(),
                    mode: $('#krs_s2_mode').val(),
                    krs_stage: '2',
                    submitted_s2: '1',
                    kp_ids: ids.join(','),
                    krs_scope: $('#krs_scope_sel').val(),
                    krs_min_rank: $('#krs_min_rank_inp').val(),
                    krs_pure: $('#krs_pure_cb').is(':checked') ? '1' : '0',
                    krs_view: 'all'
                };
                var idq = parseInt($('#krs_s2_id_query').val(), 10);
                if (!isNaN(idq) && idq > 0) { params.id_query = idq; }
                window.location.href = 'search.php?' + $.param(params);
                return false;
            });

            $('#krs_btn_preview_graph').click(function(){
                var ids = getCheckedIds();
                var $box = $('#krs_graph_preview_box');
                if (ids.length === 0) { $box.show().html('<em>Chưa chọn keyphrase nào.</em>'); return; }
                $box.show().html('<em>Đang tải xem trước đồ thị...</em>');
                $.ajax({
                    type: 'GET', url: 'search/krs_ajax.php', dataType: 'json',
                    data: { action: 'preview_graph', kp_ids: ids.join(',') },
                    success: function(res) {
                        if (!res || !res.ok) { $box.html('<em>Không tải được đồ thị.</em>'); return; }
                        var html = '<strong>Đồ thị h2:</strong> ' + res.node_count + ' đỉnh | ' + res.edge_count + ' cạnh trực tiếp | ' + res.isolated_count + ' đỉnh cô lập';
                        if (res.edges && res.edges.length > 0) {
                            html += '<div style="margin-top:6px;">';
                            for (var i = 0; i < res.edges.length; i++) {
                                var e = res.edges[i];
                                html += '<div>&bull; [' + e.source_id + '] ' + escHtml(e.source_text) + ' <em>--(' + e.rel_id + ': ' + escHtml(e.rel_desc) + ')--&gt;</em> [' + e.target_id + '] ' + escHtml(e.target_text) + '</div>';
                            }
                            html += '</div>';
                        } else {
                            html += '<div style="margin-top:4px;color:#64748b;"><em>Không có cạnh trực tiếp giữa các keyphrase đã chọn (chỉ khớp đỉnh hoặc qua alpha).</em></div>';
                        }
                        $box.html(html);
                    },
                    error: function() { $box.html('<em>Lỗi gọi search/krs_ajax.php.</em>'); }
                });
            });

            function runKpSearch() {
                var q = $.trim($('#krs_ajax_q').val());
                $('#krs_ajax_status').text('Đang tìm...');
                $.ajax({
                    type: 'GET', url: 'search/krs_ajax.php', dataType: 'json',
                    data: { action: 'search_kp', q: q, limit: 25, offset: 0 },
                    success: function(res) {
                        if (!res || !res.ok) { $('#krs_ajax_status').text('Lỗi truy vấn.'); return; }
                        $('#krs_ajax_status').text('Tìm thấy ' + res.total + ' (hiện ' + res.items.length + ')');
                        var $list = $('#krs_ajax_results').empty();
                        for (var i = 0; i < res.items.length; i++) {
                            (function(item){
                                var $btn = $('<span class="krs-ajax-chip">+ [' + item.id + '] ' + escHtml(item.text) + '</span>');
                                $btn.click(function(){
                                    var $ex = $('#krs_kp_grid input.krs-kp-cb[value="' + item.id + '"]');
                                    if ($ex.length > 0) { $ex.each(function(){ this.checked = true; }); updateCount(); return; }
                                    var $card = $('<label class="krs-kp-item"><input type="checkbox" name="kp_ids[]" class="krs-kp-cb" value="' + item.id + '" checked="checked" /><div><div><strong>[' + item.id + ']</strong> ' + escHtml(item.text) + ' <span class="krs-badge">Thêm ngoài</span></div><div class="krs-kp-meta">Thêm từ kho keyphrase</div></div></label>');
                                    $('#krs_kp_grid').append($card);
                                    bindCheckboxEvents();
                                    updateCount();
                                });
                                $list.append($btn);
                            })(res.items[i]);
                        }
                    },
                    error: function() { $('#krs_ajax_status').text('Lỗi kết nối AJAX.'); }
                });
            }

            $('#krs_ajax_btn').click(runKpSearch);
            $('#krs_ajax_q').keydown(function(e){ if (e.keyCode === 13) { e.preventDefault(); runKpSearch(); return false; } });
            bindCheckboxEvents();
            updateCount();
        })(jQuery);
        </script>

        <div style="display: none;" class="krs-summary-bar">
            <div>
                <span class="krs-badge">GIAI ĐOẠN 1 (R1)</span>
                &nbsp;Kết quả tìm theo truy vấn <strong><?php echo krs_s_h($str); ?></strong>:
                <strong><?php echo $krs_stage1_count; ?></strong> tài liệu
                <?php if ($krs_is_filter): ?>&nbsp;(đang lọc hiển thị: <strong><?php echo count($lstResult); ?></strong>)<?php endif; ?>
            </div>
            <div style="font-size:12px;color:#476491;">Bấm nút <strong>Tìm tiếp (Giai đoạn 2)</strong> phía trên để dựng đồ thị h2 từ <code>keyphrases_da_chon</code> và bổ sung tài liệu mới.</div>
        </div>

    <?php elseif ($krs_active_stage === 2): ?>
        <?php
        $edit_params = array(
            'searchInput' => $str,
            'mode' => $krs_mode,
            'krs_stage' => '1',
            'kp_ids' => implode(',', $krs_selected_kp_ids),
            'krs_scope' => $krs_active_scope,
            'krs_min_rank' => (string)$req_min_rank,
            'krs_pure' => $krs_effective_pure ? '1' : '0'
        );
        if ($krs_dq_row !== null) { $edit_params['id_query'] = (int)$krs_dq_row['id_query']; }
        $view_base_params = $edit_params;
        $view_base_params['krs_stage'] = '2';
        $view_base_params['submitted_s2'] = '1';
        $p_all = $view_base_params; $p_all['krs_view'] = 'all';
        $p_added = $view_base_params; $p_added['krs_view'] = 'added';
        $p_r2 = $view_base_params; $p_r2['krs_view'] = 'r2_only';
        ?>
        <div class="krs-summary-bar">
            <div style="flex:1 1 560px;">
                <div>
                    <span class="krs-badge krs-badge-green"> Total documents retrieved:</span>
                    &nbsp; The existing CK-ONTO model retrieved: <strong><?php echo $krs_stage1_count; ?></strong> documents &nbsp;|&nbsp;
                    The proposed C-ONTO model retrieved: <strong style="color:#146c3d;">+<?php echo $krs_added_count; ?></strong> additional documents.
<!--                    (tổng khớp đồ thị h2: <?php echo $krs_stage2_count; ?>, trùng R1: <?php echo $krs_overlap_count; ?>) &nbsp;|&nbsp;
                    <strong>Tổng hiển thị (R1 &cup; R2): <?php echo $krs_total_merged_count; ?> tài liệu</strong>-->
                </div>
                <div style="display: none;" style="margin-top:4px;font-size:12px;color:#476491;">
                    Nguồn keyphrase: <strong>Defined Query #<?php echo (int)$krs_dq_row['id_query']; ?> (<code>keyphrases_da_chon</code>)</strong> &bull;
                    Phạm vi GĐ2: <strong><?php echo ($krs_active_scope === 'expand_all') ? 'Toàn kho' : 'Trong R1'; ?></strong> &bull;
                    MIN_RANK: <strong><?php echo krs_s_h($req_min_rank); ?></strong> &bull;
                    <?php echo $krs_effective_pure ? 'Thuần đồ thị rel(g, h2)' : 'Đồ thị + ưu tiên tiêu đề'; ?>
                </div>
                <div style="display: none;" class="krs-tag-list">
                    <?php foreach ($krs_selected_kp_ids as $skid): ?>
                        <?php $sk_text = isset($krs_selected_kp_texts[$skid]) ? $krs_selected_kp_texts[$skid] : ('#' . $skid); ?>
                        <span class="krs-tag">[<?php echo (int)$skid; ?>] <?php echo krs_s_h($sk_text); ?></span>
                    <?php endforeach; ?>
                </div>
                <div style="display: none;" style="margin-top:9px;display:flex;gap:6px;flex-wrap:wrap;">
                    <a href="search.php?<?php echo krs_s_h(http_build_query($p_all)); ?>" class="krs-btn-tab <?php echo ($krs_view === 'all') ? 'is-active' : ''; ?>">Tất cả R1 + Tìm thêm (<?php echo $krs_total_merged_count; ?>)</a>
                    <a href="search.php?<?php echo krs_s_h(http_build_query($p_added)); ?>" class="krs-btn-tab <?php echo ($krs_view === 'added') ? 'is-active' : ''; ?>">Chỉ tài liệu mới thêm ở GĐ2 (+<?php echo $krs_added_count; ?>)</a>
                    <a href="search.php?<?php echo krs_s_h(http_build_query($p_r2)); ?>" class="krs-btn-tab <?php echo ($krs_view === 'r2_only') ? 'is-active' : ''; ?>">Chỉ tài liệu khớp đồ thị h2 (<?php echo $krs_stage2_count; ?>)</a>
                </div>
            </div>
            <div style="display: none;" style="display:flex;gap:8px;flex-wrap:wrap;">
                <a href="search.php?<?php echo krs_s_h(http_build_query($edit_params)); ?>" class="krs-btn-secondary">Quay lại GĐ1 / Chọn lại Keyphrase</a>
            </div>
        </div>

    <?php else: ?>
        <div class="krs-summary-bar">
            <div>
                <span class="krs-badge krs-badge-amber">THE EXISTING CK-ONTO MODEL</span>
                &nbsp;Search results for <strong><?php echo krs_s_h($str); ?></strong>
            </div>
            <a href="search.php?<?php echo krs_s_h(http_build_query(array('searchInput' => $str, 'mode' => '2stage', 'krs_stage' => '1'))); ?>" class="krs-btn-secondary">PROPOSED THE C-ONTO MODEL</a>
        </div>
    <?php endif; ?>

    <div id="mainResult">
        <aside class="left_col">
            <div id="firstPane">
                <p class="captionMenu">Types of documents</p>
                <?php require_once dirname(__FILE__) . '/search/filter.php'; ?>
            </div>
        </aside>
        <section class="result_list">
            <?php require_once dirname(__FILE__) . '/search/result_list.php'; ?>
        </section>
    </div>
    <div class="clear"></div>

<?php endif; ?>

<footer></footer>
</body>
</html>
<!-- END OF SARCH.PHP -->