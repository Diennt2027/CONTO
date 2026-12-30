<?php
if (session_id() == '') {
    session_start();
}

require_once dirname(__FILE__) . '/admin/config.php';

if (!defined('DEBUG_OUTPUT')) {
    define('DEBUG_OUTPUT', false);
}
if (!defined('MIN_RANK')) {
    define('MIN_RANK', 0.5);
}
if (!defined('FILTER_TYPE')) {
    define('FILTER_TYPE', '1');
}
if (!defined('FILTER_YEAR')) {
    define('FILTER_YEAR', '2');
}
if (!defined('FILTER_LANG')) {
    define('FILTER_LANG', '3');
}
if (!defined('FILTER_SUB_CONCEPT')) {
    define('FILTER_SUB_CONCEPT', '4');
}
if (!defined('FILTER_TYPE_AJAX')) {
    define('FILTER_TYPE_AJAX', '5');
}
if (!defined('FILTER_YEAR_AJAX')) {
    define('FILTER_YEAR_AJAX', '6');
}
if (!defined('FILTER_LANG_AJAX')) {
    define('FILTER_LANG_AJAX', '7');
}
if (!defined('FILTER_SUB_CONCEPT_AJAX')) {
    define('FILTER_SUB_CONCEPT_AJAX', '8');
}
if (!defined('FILTER_YEAR_AJAX_UI')) {
    define('FILTER_YEAR_AJAX_UI', '9');
}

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
$krs_kp_source_cfg = defined('KRS_STAGE2_KP_SOURCE') ? KRS_STAGE2_KP_SOURCE : 'hybrid';
$krs_scope_cfg = defined('KRS_STAGE2_SCOPE') ? KRS_STAGE2_SCOPE : 'refine_r1';
$krs_min_rank_cfg = defined('KRS_STAGE2_MIN_RANK') ? (float)KRS_STAGE2_MIN_RANK : 0.5;
$krs_pure_cfg = defined('KRS_STAGE2_PURE_GRAPH') ? (bool)KRS_STAGE2_PURE_GRAPH : true;
$krs_allow_fallback_cfg = defined('KRS_STAGE2_ALLOW_FALLBACK') ? (bool)KRS_STAGE2_ALLOW_FALLBACK : false;
$krs_max_kp = defined('KRS_STAGE2_MAX_QUERY_KP') ? (int)KRS_STAGE2_MAX_QUERY_KP : 15;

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

$krs_bypass_paren = false;
if ($krs_mode === 'designated') {
    $krs_bypass_paren = true;
} elseif (defined('KRS_BYPASS_TOPIC_PAREN') && KRS_BYPASS_TOPIC_PAREN && $str !== '') {
    if ($krs_id_query > 0) {
        $krs_bypass_paren = true;
    } elseif (krs_fetch_defined_query($linkDatabase, $str, 0) !== null) {
        $krs_bypass_paren = true;
    }
}

$req_stage_raw = isset($_GET['krs_stage']) ? trim((string)$_GET['krs_stage']) : '';
if ($krs_mode === 'legacy') {
    $krs_active_stage = 0;
} elseif ($req_stage_raw === '1') {
    $krs_active_stage = 1;
} elseif ($req_stage_raw === '2') {
    $krs_active_stage = 2;
} else {
    $krs_active_stage = ($krs_flow_cfg === 'auto') ? 2 : 1;
}

$krs_source_override = ($krs_mode === 'designated') ? 'hybrid' : $krs_kp_source_cfg;
if ($krs_mode === 'designated' && $krs_id_query > 0) {
    $krs_source_override = 'defined';
}

$req_scope = isset($_GET['krs_scope']) ? trim((string)$_GET['krs_scope']) : '';
$krs_active_scope = ($req_scope === 'refine_r1' || $req_scope === 'expand_all') ? $req_scope : $krs_scope_cfg;

$req_min_rank = (isset($_GET['krs_min_rank']) && $_GET['krs_min_rank'] !== '' && is_numeric($_GET['krs_min_rank']))
    ? (float)$_GET['krs_min_rank']
    : $krs_min_rank_cfg;
if ($req_min_rank < 0.0) {
    $req_min_rank = 0.0;
}
if ($req_min_rank > 1.0) {
    $req_min_rank = 1.0;
}

$krs_effective_pure = isset($_GET['krs_pure']) ? ($_GET['krs_pure'] === '1') : $krs_pure_cfg;
$krs_url_kp_ids = isset($_GET['kp_ids']) ? krs_parse_kp_ids($_GET['kp_ids']) : array();

$krs_show_picker = false;
$krs_s2_error = '';
$krs_stage1_info = null;
$krs_resolved = null;
$krs_selected_kp_ids = array();
$krs_selected_kp_texts = array();
$krs_stage1_count = 0;
$krs_persist_params = array('mode' => $krs_mode);
$lstResult = array();
$sql_filter = array();
$pageTotal = 0;

if ($str !== '') {
    if ($krs_mode === 'legacy') {
        // CHE DO LEGACY (1 BUOC)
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
        // CHE DO 2 GIAI DOAN (1C HYBRID)
        if ($krs_active_stage === 2 && $krs_submitted_s2 && count($krs_url_kp_ids) === 0) {
            $krs_active_stage = 1;
            $krs_s2_error = 'Vui l&#242;ng ch&#7885;n &#237;t nh&#7845;t 1 keyphrase tr&#432;&#7899;c khi b&#7845;m T&#236;m ti&#7871;p (Giai &#273;o&#7841;n 2).';
        }

        if ($krs_active_stage === 1) {
            // GIAI DOAN 1: chay & luu bo dem, KHONG hien thi danh sach tai lieu R1
            $krs_stage1_info = krs_query_stage1($str, $krs_bypass_paren, $krs_force_r1);
            $krs_stage1_count = count($krs_stage1_info['result_unique']);
            $krs_resolved = krs_resolve_stage2_candidates(
                $linkDatabase,
                $str,
                $krs_stage1_info['result_unique'],
                $krs_stage1_info['stage1_kps'],
                $krs_id_query,
                $krs_source_override
            );
            if ($req_scope === '' && isset($krs_resolved['scope']) && ($krs_resolved['scope'] === 'refine_r1' || $krs_resolved['scope'] === 'expand_all')) {
                $krs_active_scope = $krs_resolved['scope'];
            }

            // Neu quay lai tu Giai doan 2 -> giu lai danh sach keyphrase da chon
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
                        if (isset($extra_texts[$eid])) {
                            $krs_resolved['candidates'][] = array(
                                'id' => $eid,
                                'text' => $extra_texts[$eid],
                                'df' => 0,
                                'edge_hits' => 0,
                                'in_query' => 0,
                                'checked' => true,
                                'custom' => 1
                            );
                        }
                    }
                }
            }

            // Dat result_unique ve rong de khong lo ket qua R2 cu
            $_SESSION['result_unique'] = array();
            $krs_show_picker = true;
        } else {
            // GIAI DOAN 2: loc & xep hang bang danh sach keyphrase -> hien thi R2
            $krs_selected_kp_ids = $krs_url_kp_ids;
            $need_r1 = ($krs_active_scope === 'refine_r1' || count($krs_selected_kp_ids) === 0);

            if ($need_r1) {
                $krs_stage1_info = krs_query_stage1($str, $krs_bypass_paren, $krs_force_r1);
                $krs_stage1_count = count($krs_stage1_info['result_unique']);
            } else {
                $s1_sess = krs_get_stage1_session();
                if ($s1_sess !== null && isset($s1_sess['raw_query']) && krs_normalize_query($s1_sess['raw_query']) === krs_normalize_query($str)) {
                    $s1_ids = isset($s1_sess['doc_ids']) ? $s1_sess['doc_ids'] : array();
                    $s1_ranks = isset($s1_sess['doc_ranks']) ? $s1_sess['doc_ranks'] : array();
                    $krs_stage1_info = array(
                        'cache_key' => isset($s1_sess['cache_key']) ? $s1_sess['cache_key'] : '',
                        'stage1_kps' => isset($s1_sess['stage1_kps']) ? $s1_sess['stage1_kps'] : array(),
                        'result_unique' => krs_fetch_docs_by_ids($linkDatabase, $s1_ids, $s1_ranks)
                    );
                    $krs_stage1_count = count($s1_ids);
                } else {
                    $krs_stage1_info = array('cache_key' => '', 'stage1_kps' => array(), 'result_unique' => array());
                    $krs_stage1_count = 0;
                }
            }

            if (count($krs_selected_kp_ids) === 0) {
                $krs_resolved = krs_resolve_stage2_candidates(
                    $linkDatabase,
                    $str,
                    $krs_stage1_info['result_unique'],
                    $krs_stage1_info['stage1_kps'],
                    $krs_id_query,
                    $krs_source_override
                );
                if ($req_scope === '' && isset($krs_resolved['scope']) && ($krs_resolved['scope'] === 'refine_r1' || $krs_resolved['scope'] === 'expand_all')) {
                    $krs_active_scope = $krs_resolved['scope'];
                }
                foreach ($krs_resolved['candidates'] as $c) {
                    if (!empty($c['checked'])) {
                        $krs_selected_kp_ids[] = (int)$c['id'];
                    }
                }
                $krs_selected_kp_ids = krs_parse_kp_ids($krs_selected_kp_ids);
            }

            if (count($krs_selected_kp_ids) > $krs_max_kp) {
                $krs_selected_kp_ids = array_slice($krs_selected_kp_ids, 0, $krs_max_kp);
            }

            $krs_selected_kp_texts = krs_fetch_keyphrase_texts($linkDatabase, $krs_selected_kp_ids);
            $s2_cache_key = krs_build_cache_key(
                $str,
                $krs_source_override,
                $krs_id_query,
                $krs_selected_kp_ids,
                $krs_active_scope,
                $req_min_rank,
                $krs_effective_pure
            );
            if ($krs_active_scope === 'refine_r1' && isset($krs_stage1_info['cache_key'])) {
                $s2_cache_key = md5($s2_cache_key . '|' . $krs_stage1_info['cache_key']);
            }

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
                $r2_docs = krs_run_stage2(
                    $linkDatabase,
                    $krs_stage1_info['result_unique'],
                    $krs_selected_kp_ids,
                    $krs_active_scope,
                    $req_min_rank,
                    $krs_effective_pure,
                    $krs_allow_fallback_cfg
                );

                $_SESSION['keyphrase_match'] = array();
                $_SESSION['result_unique'] = $r2_docs;
                $_SESSION['krs_stage2_cache'] = array(
                    'cache_key' => $s2_cache_key,
                    'stage1_count' => $krs_stage1_count,
                    'stage2_count' => count($r2_docs),
                    'kp_ids' => $krs_selected_kp_ids,
                    'scope' => $krs_active_scope,
                    'min_rank' => $req_min_rank,
                    'pure_graph' => $krs_effective_pure ? 1 : 0
                );
            } else {
                $krs_stage1_count = (int)$_SESSION['krs_stage2_cache']['stage1_count'];
            }

            $krs_persist_params = array(
                'mode' => $krs_mode,
                'krs_stage' => '2',
                'kp_ids' => implode(',', $krs_selected_kp_ids),
                'krs_scope' => $krs_active_scope,
                'krs_min_rank' => (string)$req_min_rank,
                'krs_pure' => $krs_effective_pure ? '1' : '0'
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
?>
<!DOCTYPE HTML>
<html lang="vi">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title><?php echo ($str !== '') ? ('Knowledge Retrieval System - ' . krs_s_h($str)) : 'Knowledge Retrieval System'; ?></title>
<link rel="shortcut icon" type="image/x-icon" href="src/img/iconKhotainguyen.ico" />
<link href="src/css/reset.css" type="text/css" rel="stylesheet" />
<link href="src/css/style.css" type="text/css" rel="stylesheet" />
<script type="text/javascript" src="src/js/jquery-1.5.min.js"></script>
<script type="text/javascript" src="src/js/jquery.hoverIntent.minified.js"></script>
<script type="text/javascript" src="src/js/function.js"></script>
<script type="text/javascript" src="src/js/jquery.MetaData.js"></script>
<script type="text/javascript" src="src/js/jquery.rating.js"></script>
<link href="src/css/jquery.rating.css" type="text/css" rel="stylesheet" />
<script type="text/javascript" src="src/js/jquery.jcarousel.min.js"></script>
<link href="src/css/skin.css" type="text/css" rel="stylesheet" />
<style type="text/css">
body {
    background: #f3f7fe;
    color: #162a4a;
    font-family: "Segoe UI", Roboto, Arial, Helvetica, sans-serif;
}
.krs-topbar {
    background: #0d3b8e;
    background: linear-gradient(135deg, #071e4c 0%, #0e3d94 55%, #1a66e3 100%);
    color: #ffffff;
    padding: 14px 24px;
    box-shadow: 0 4px 18px rgba(7, 30, 76, 0.22);
}
.krs-topbar-inner {
    max-width: 1180px;
    margin: 0 auto;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
}
.krs-top-brand {
    color: #ffffff;
    text-decoration: none;
    font-weight: 800;
    font-size: 18px;
    letter-spacing: -0.2px;
    white-space: nowrap;
}
.krs-top-brand span { color: #7dd3fc; }
.krs-top-form {
    flex: 1 1 420px;
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.krs-top-input {
    flex: 1 1 240px;
    height: 38px;
    padding: 0 12px;
    border-radius: 8px;
    border: 1px solid #93c5fd;
    font-size: 14px;
    color: #102547;
    background: #ffffff;
}
.krs-top-select {
    height: 38px;
    padding: 0 8px;
    border-radius: 8px;
    border: 1px solid #93c5fd;
    font-size: 12.5px;
    color: #102547;
    background: #eef5ff;
}
.krs-top-btn {
    height: 38px;
    padding: 0 18px;
    border: none;
    border-radius: 8px;
    background: #38bdf8;
    color: #062147;
    font-weight: 700;
    font-size: 13.5px;
    cursor: pointer;
}
.krs-top-btn:hover { background: #7dd3fc; }
.krs-top-links a {
    color: #dbeafe;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    margin-left: 12px;
}
.krs-top-links a:hover { color: #ffffff; text-decoration: underline; }

/* Stage 2 Intermediate Picker */
.krs-picker-container {
    max-width: 1060px;
    margin: 24px auto 40px auto;
    padding: 0 18px;
}
.krs-step-bar {
    display: flex;
    gap: 10px;
    margin-bottom: 16px;
    flex-wrap: wrap;
}
.krs-step-pill {
    padding: 7px 14px;
    border-radius: 999px;
    font-size: 12.5px;
    font-weight: 700;
    background: #e5effe;
    color: #3a5683;
    border: 1px solid #c5daf8;
}
.krs-step-pill.is-done { background: #e6f6ed; border-color: #8fd1ad; color: #126939; }
.krs-step-pill.is-active { background: #1558d6; border-color: #1558d6; color: #ffffff; }

.krs-card {
    background: #ffffff;
    border: 1px solid #d5e3fa;
    border-radius: 14px;
    padding: 20px 22px;
    box-shadow: 0 10px 28px rgba(10, 44, 109, 0.08);
    margin-bottom: 18px;
}
.krs-card-title {
    font-size: 18px;
    font-weight: 800;
    color: #0b2d6f;
    margin-bottom: 6px;
}
.krs-card-desc {
    font-size: 13.5px;
    color: #46618e;
    margin-bottom: 14px;
}
.krs-alert-info {
    background: #eef5ff;
    border: 1px solid #b8d3fb;
    border-left: 4px solid #1558d6;
    color: #163770;
    padding: 11px 14px;
    border-radius: 8px;
    font-size: 13px;
    margin-bottom: 14px;
}
.krs-alert-err {
    background: #fef2f2;
    border: 1px solid #f5b5b5;
    border-left: 4px solid #b91c1c;
    color: #991b1b;
    padding: 10px 14px;
    border-radius: 8px;
    font-size: 13px;
    margin-bottom: 14px;
}
.krs-badge {
    display: inline-block;
    padding: 2px 9px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    background: #e7f0ff;
    color: #1552bd;
    border: 1px solid #96bcfa;
    vertical-align: middle;
}
.krs-badge-green { background: #e8f5ee; color: #146c3d; border-color: #93d3ae; }
.krs-badge-amber { background: #fff4df; color: #9a5700; border-color: #f6cd77; }

.krs-kp-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin: 12px 0 16px 0;
}
.krs-kp-item {
    flex: 1 1 280px;
    max-width: 100%;
    border: 1px solid #cfe0f9;
    border-radius: 10px;
    padding: 9px 11px;
    background: #f8fbff;
    display: flex;
    align-items: flex-start;
    gap: 8px;
    font-size: 13px;
}
.krs-kp-item:hover { background: #eef5ff; border-color: #82aef5; }
.krs-kp-meta { font-size: 11.5px; color: #56709b; margin-top: 2px; }
.krs-opts-row {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
    align-items: center;
    padding: 13px 15px;
    background: #f4f8ff;
    border: 1px solid #d7e4fb;
    border-radius: 10px;
    margin-bottom: 16px;
    font-size: 13px;
}
.krs-opts-row label { font-weight: 600; color: #1c3a6e; }
.krs-opts-row select,
.krs-opts-row input[type="text"] {
    height: 32px;
    padding: 0 8px;
    border: 1px solid #bdd2f3;
    border-radius: 6px;
    background: #ffffff;
    font-size: 13px;
}
.krs-btn-primary {
    display: inline-block;
    padding: 10px 22px;
    border: none;
    border-radius: 9px;
    background: #1558d6;
    background: linear-gradient(135deg, #2171f3 0%, #0e3d94 100%);
    color: #ffffff;
    font-weight: 700;
    font-size: 14px;
    cursor: pointer;
    text-decoration: none;
    box-shadow: 0 6px 16px rgba(21, 88, 214, 0.25);
}
.krs-btn-primary:hover { background: #0e3d94; text-decoration: none; }
.krs-btn-secondary {
    display: inline-block;
    padding: 8px 14px;
    border: 1px solid #a8c5f5;
    border-radius: 8px;
    background: #f2f7ff;
    color: #1348a6;
    font-weight: 600;
    font-size: 13px;
    cursor: pointer;
    text-decoration: none;
}
.krs-btn-secondary:hover { background: #e3eeff; text-decoration: none; }

.krs-ajax-box {
    border-top: 1px dashed #c8daf7;
    padding-top: 14px;
    margin-top: 14px;
}
.krs-ajax-list {
    margin-top: 10px;
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    max-height: 180px;
    overflow-y: auto;
}
.krs-ajax-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border: 1px solid #bfd5f7;
    border-radius: 999px;
    background: #ffffff;
    font-size: 12px;
    color: #173a75;
    cursor: pointer;
}
.krs-ajax-chip:hover { background: #1558d6; color: #ffffff; border-color: #1558d6; }
.krs-graph-box {
    margin-top: 12px;
    padding: 12px 14px;
    background: #f7faff;
    border: 1px solid #cfe0f9;
    border-radius: 10px;
    font-size: 12.5px;
    display: none;
}

/* Stage 2 Summary Strip above results */
.krs-summary-bar {
    max-width: 1180px;
    margin: 16px auto 0 auto;
    padding: 12px 16px;
    background: #ffffff;
    border: 1px solid #c9dcf9;
    border-left: 4px solid #1558d6;
    border-radius: 10px;
    box-shadow: 0 4px 14px rgba(14, 53, 128, 0.06);
    font-size: 13px;
    color: #1c3663;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}
.krs-tag-list { margin-top: 6px; display: flex; flex-wrap: wrap; gap: 5px; }
.krs-tag {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 6px;
    background: #eef4fe;
    border: 1px solid #cfe0fa;
    color: #1246a6;
    font-size: 11.5px;
    font-weight: 600;
}
.krs-suggest-box {
    padding: 10px 14px;
    background: #fffbeb;
    border: 1px solid #f7d98e;
    border-radius: 8px;
    margin-bottom: 12px;
    font-size: 13px;
    color: #78350f;
}
.krs-empty-box {
    padding: 22px 18px;
    background: #ffffff;
    border: 1px dashed #a8c5f5;
    border-radius: 10px;
    font-size: 14px;
    color: #36507a;
    line-height: 1.6;
}
.krs-btn-inline {
    display: inline-block;
    margin-top: 10px;
    padding: 7px 14px;
    border-radius: 7px;
    background: #1558d6;
    color: #ffffff !important;
    text-decoration: none;
    font-weight: 700;
    font-size: 12.5px;
}
.krs-btn-inline-ghost {
    display: inline-block;
    margin-top: 10px;
    padding: 6px 13px;
    border-radius: 7px;
    border: 1px solid #a8c5f5;
    background: #f4f8ff;
    color: #1558d6 !important;
    text-decoration: none;
    font-weight: 700;
    font-size: 12.5px;
}
#mainResult { max-width: 1180px; margin: 16px auto 30px auto; padding: 0 12px; }
</style>
<script type="text/javascript">
$(document).ready(function(){
    var wHeight = $(window).height();
    var wWidth = $(window).width();
    if ($("section.result_list").length > 0) {
        var resW = Math.max(520, Math.round(wWidth * 0.80) - 360);
        $("section.result_list").css({'width': resW});
        var l = Math.max(260, $("section.result_list").width() - $(".result_info_left").width() - 35);
        $(".result_info_right").css({'width': l});
    }

    $(".messageBox").css({'top': Math.max(20, wHeight / 2 - 200), 'left': Math.max(20, wWidth / 2 - 375)});

    $("#firstPane p.menu_head").click(function(event){
        if (event.target == this) {
            $(this).next("div.menu_body").slideToggle(350);
            $(this).toggleClass("activeMenu");
        }
    });

    if ($.fn.rating) {
        $('.starIMG').rating({
            callback: function(value, link){
                alert("The value selected was '" + value + "'");
            }
        });
    }

    $(".close").click(function(){
        $(".messageBox").fadeOut(200);
        $("#boxOverlay").fadeOut(200);
    });

    if ($.fn.hoverIntent) {
        var hiConfig = {
            sensitivity: 3,
            interval: 200,
            timeout: 500,
            over: function() {
                var h = $('body').height();
                if (h < $(window).height()) { h = $(window).height(); }
                $("#boxOverlay").css({'width': $(window).width(), 'height': h});
                $("#boxOverlay").stop().fadeIn(400);
                $(this).parent('.result_info_left').siblings('.messageBox').fadeIn(300);
            },
            out: function() {}
        };
        $('img.imgCover').hoverIntent(hiConfig);
    }

    $('#boxOverlay').click(function(){
        $(".messageBox").fadeOut(200);
        $("#boxOverlay").fadeOut(200);
    });
});
</script>
</head>
<body>
<div id="boxOverlay"></div>

<div class="krs-topbar">
    <div class="krs-topbar-inner">
        <a href="index.php" class="krs-top-brand">IT KNOWLEDGE RETRIEVAL SYSTEM</a>
        <form method="get" action="search.php" class="krs-top-form">
            <input type="text" name="searchInput" class="krs-top-input" value="<?php echo krs_s_h($str); ?>" placeholder="Input a query..." />
<!--            <select name="mode" class="krs-top-select">
                <option value="2stage" <?php echo ($krs_mode === '2stage') ? 'selected="selected"' : ''; ?>>2 giai &#273;o&#7841;n (1C Hybrid)</option>
                <option value="designated" <?php echo ($krs_mode === 'designated') ? 'selected="selected"' : ''; ?>>Ch&#7881; &#273;&#7883;nh (Defined Query)</option>
                <option value="legacy" <?php echo ($krs_mode === 'legacy') ? 'selected="selected"' : ''; ?>>Legacy (1 b&#432;&#7899;c)</option>
            </select>-->
            <button type="submit" class="krs-top-btn">Search</button>
        </form>
        <div class="krs-top-links">
            <a href="index.php">Home</a>
<!--            <a href="admin/admin2.php?nav=defined_query">Defined Query</a>-->
        </div>
    </div>
</div>

<?php if ($str === '') { ?>
    <div class="krs-picker-container">
        <div class="krs-card">
            <h2 class="krs-card-title">Enter content to start searching.</h2>
            <p class="krs-card-desc">You can enter a keyword in the search bar or return to the home page.</p>
        </div>
    </div>

<?php } elseif ($krs_show_picker) {
    $src_label = ($krs_resolved['source_type'] === 'defined_query')
        ? ('Defined Query #' . (int)$krs_resolved['defined_query_id'])
        : 'T&#7921; &#273;&#7897;ng gom t&#7915; kg_id c&#7911;a R1';
    $src_badge_cls = ($krs_resolved['source_type'] === 'defined_query') ? 'krs-badge krs-badge-green' : 'krs-badge krs-badge-amber';
?>
    <div class="krs-picker-container">
        <div class="krs-step-bar">
            <span class="krs-step-pill is-done">&#10003; Giai &#273;o&#7841;n 1: &#272;&#227; l&#7885;c <?php echo $krs_stage1_count; ?> t&#224;i li&#7879;u trung gian</span>
            <span class="krs-step-pill is-active">2. Ch&#7885;n danh s&#225;ch Keyphrase &amp; T&#236;m ti&#7871;p</span>
            <span class="krs-step-pill">3. Hi&#7875;n th&#7883; k&#7871;t qu&#7843; R2</span>
        </div>

        <div class="krs-card">
            <h2 class="krs-card-title">B&#432;&#7899;c trung gian &mdash; Ch&#7885;n Keyphrase cho Giai &#273;o&#7841;n 2</h2>
            <p class="krs-card-desc">
                Truy v&#7845;n: <strong><?php echo krs_s_h($str); ?></strong> &nbsp;|&nbsp;
                Ngu&#7891;n &#273;&#7873; xu&#7845;t: <span class="<?php echo $src_badge_cls; ?>"><?php echo $src_label; ?></span>
                <?php if ($krs_resolved['knowledge_type'] !== '') { ?>
                    &nbsp;<span class="krs-badge"><?php echo krs_s_h($krs_resolved['knowledge_type']); ?></span>
                <?php } ?>
            </p>

            <div class="krs-alert-info">
                H&#7879; th&#7889;ng &#273;&#227; ho&#224;n t&#7845;t <strong>Giai &#273;o&#7841;n 1</strong> v&#7899;i <strong><?php echo $krs_stage1_count; ?> t&#224;i li&#7879;u &#7913;ng vi&#234;n (R1)</strong> v&#224; <strong>ch&#432;a hi&#7875;n th&#7883; k&#7871;t qu&#7843;</strong> theo &#273;&#250;ng quy tr&#236;nh. H&#227;y r&#224; so&#225;t ho&#7863;c b&#7893; sung keyphrase b&#234;n d&#432;&#7899;i (t&#7889;i &#273;a <?php echo $krs_max_kp; ?> &#273;&#7881;nh &#273;&#7875; t&#7889;i &#432;u t&#7889;c &#273;&#7897; so kh&#7899;p &#273;&#7891; th&#7883;) r&#7891;i b&#7845;m <strong>T&#236;m ti&#7871;p (Giai &#273;o&#7841;n 2)</strong>.
                <?php if ($krs_resolved['defined_query_note'] !== '') { ?>
                    <br/><em>Ghi ch&#250; defined_query: <?php echo krs_s_h($krs_resolved['defined_query_note']); ?></em>
                <?php } ?>
            </div>

            <?php if ($krs_s2_error !== '') { ?>
                <div class="krs-alert-err"><?php echo $krs_s2_error; ?></div>
            <?php } ?>

            <form method="get" action="search.php" id="krs_stage2_form">
                <input type="hidden" name="searchInput" value="<?php echo krs_s_h($str); ?>" />
                <input type="hidden" name="mode" value="<?php echo krs_s_h($krs_mode); ?>" />
                <input type="hidden" name="krs_stage" value="2" />
                <input type="hidden" name="submitted_s2" value="1" />
                <?php if ($krs_id_query > 0) { ?>
                    <input type="hidden" name="id_query" value="<?php echo $krs_id_query; ?>" />
                <?php } ?>

                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:6px;">
                    <strong style="font-size:13.5px;color:#123775;">Danh s&#225;ch keyphrase (<span id="krs_checked_cnt">0</span> / <?php echo $krs_max_kp; ?> &#273;&#227; ch&#7885;n)</strong>
                    <div>
                        <button type="button" class="krs-btn-secondary" id="krs_btn_check_all">Ch&#7885;n t&#7845;t c&#7843; (&le;<?php echo $krs_max_kp; ?>)</button>
                        <button type="button" class="krs-btn-secondary" id="krs_btn_uncheck_all">B&#7887; ch&#7885;n h&#7871;t</button>
                        <button type="button" class="krs-btn-secondary" id="krs_btn_preview_graph">Xem tr&#432;&#7899;c &#273;&#7891; th&#7883; h2</button>
                    </div>
                </div>

                <div class="krs-kp-grid" id="krs_kp_grid">
                    <?php if (count($krs_resolved['candidates']) > 0) {
                        foreach ($krs_resolved['candidates'] as $cand) {
                            $cid = (int)$cand['id'];
                            $is_chk = !empty($cand['checked']);
                    ?>
                        <label class="krs-kp-item">
                            <input type="checkbox" name="kp_ids[]" class="krs-kp-cb" value="<?php echo $cid; ?>" <?php echo $is_chk ? 'checked="checked"' : ''; ?> />
                            <div>
                                <div>
                                    <strong>[<?php echo $cid; ?>]</strong> <?php echo krs_s_h($cand['text']); ?>
                                    <?php if (!empty($cand['in_query'])) { ?>
                                        <span class="krs-badge krs-badge-green">Trong query</span>
                                    <?php } ?>
                                    <?php if (!empty($cand['custom'])) { ?>
                                        <span class="krs-badge">Th&#234;m ngo&#224;i</span>
                                    <?php } ?>
                                </div>
                                <div class="krs-kp-meta">
                                    df trong R1: <?php echo (int)$cand['df']; ?> &bull; c&#7841;nh trong R1: <?php echo (int)$cand['edge_hits']; ?>
                                </div>
                            </div>
                        </label>
                    <?php
                        }
                    } else { ?>
                        <div class="krs-empty-box" id="krs_empty_kp_msg" style="width:100%;">
                            Ch&#432;a c&#243; keyphrase &#273;&#7873; xu&#7845;t t&#7915; Giai &#273;o&#7841;n 1. H&#227;y t&#236;m v&#224; th&#234;m keyphrase b&#7857;ng &#244; b&#234;n d&#432;&#7899;i (n&#234;n chuy&#7875;n ph&#7841;m vi sang <strong>To&#224;n kho 227 t&#224;i li&#7879;u</strong>).
                        </div>
                    <?php } ?>
                </div>

                <div class="krs-graph-box" id="krs_graph_preview_box"></div>

                <div class="krs-opts-row">
                    <div>
                        <label for="krs_scope_sel">Ph&#7841;m vi Giai &#273;o&#7841;n 2:</label>
                        <select name="krs_scope" id="krs_scope_sel">
                            <option value="refine_r1" <?php echo ($krs_active_scope === 'refine_r1') ? 'selected="selected"' : ''; ?>>L&#7885;c l&#7841;i trong R1 (R2 &sube; R1)</option>
                            <option value="expand_all" <?php echo ($krs_active_scope === 'expand_all') ? 'selected="selected"' : ''; ?>>M&#7903; r&#7897;ng to&#224;n kho (227 t&#224;i li&#7879;u)</option>
                        </select>
                    </div>
                    <div>
                        <label for="krs_min_rank_inp">Ng&#432;&#7905;ng MIN_RANK:</label>
                        <input type="text" name="krs_min_rank" id="krs_min_rank_inp" value="<?php echo krs_s_h($req_min_rank); ?>" style="width:68px;" />
                    </div>
                    <div>
                        <label>
                            <input type="hidden" name="krs_pure" value="0" />
                            <input type="checkbox" name="krs_pure" value="1" <?php echo $krs_effective_pure ? 'checked="checked"' : ''; ?> />
                            Ch&#7845;m thu&#7847;n &#273;&#7891; th&#7883; rel(g, h2)
                        </label>
                    </div>
                </div>

                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    <button type="submit" class="krs-btn-primary">T&#236;m ti&#7871;p (Giai &#273;o&#7841;n 2) &rarr;</button>
                    <a href="search.php?<?php echo krs_s_h(http_build_query(array('searchInput' => $str, 'mode' => $krs_mode, 'krs_stage' => '1', 'refresh_r1' => '1'))); ?>" class="krs-btn-secondary">Ch&#7841;y l&#7841;i Giai &#273;o&#7841;n 1</a>
                    <a href="admin/admin2.php?nav=defined_query" class="krs-btn-secondary">Qu&#7843;n l&#253; Defined Query</a>
                </div>
            </form>

            <!-- Them nhanh keyphrase tu 25,650 keyphrase qua AJAX -->
            <div class="krs-ajax-box">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <strong style="font-size:13px;color:#123775;">Th&#234;m keyphrase t&#7915; kho (25,650):</strong>
                    <input type="text" id="krs_ajax_q" placeholder="Nh&#7853;p t&#234;n ho&#7863;c ID keyphrase..." style="height:32px;padding:0 10px;border:1px solid #bdd2f3;border-radius:6px;width:240px;" />
                    <button type="button" class="krs-btn-secondary" id="krs_ajax_btn">T&#236;m keyphrase</button>
                    <span id="krs_ajax_status" style="font-size:12px;color:#546e99;"></span>
                </div>
                <div class="krs-ajax-list" id="krs_ajax_results"></div>
            </div>
        </div>
    </div>

    <script type="text/javascript">
    (function($){
        var maxKp = <?php echo (int)$krs_max_kp; ?>;

        function escHtml(s) {
            return String(s || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function getCheckedIds() {
            var ids = [];
            $('#krs_kp_grid input.krs-kp-cb').each(function(){
                if (this.checked) {
                    ids.push(this.value);
                }
            });
            return ids;
        }

        function updateCount() {
            var ids = getCheckedIds();
            $('#krs_checked_cnt').text(ids.length);
        }

        function bindCheckboxEvents() {
            $('#krs_kp_grid input.krs-kp-cb').unbind('change.krs').bind('change.krs', function(){
                if (this.checked && getCheckedIds().length > maxKp) {
                    this.checked = false;
                    alert('Ch\u1ec9 ch\u1ecdn t\u1ed1i \u0111a ' + maxKp + ' keyphrase cho \u0111\u1ed3 th\u1ecb h2.');
                }
                updateCount();
            });
        }

        $('#krs_btn_check_all').click(function(){
            var cnt = 0;
            $('#krs_kp_grid input.krs-kp-cb').each(function(){
                if (cnt < maxKp) {
                    this.checked = true;
                    cnt++;
                } else {
                    this.checked = false;
                }
            });
            updateCount();
        });

        $('#krs_btn_uncheck_all').click(function(){
            $('#krs_kp_grid input.krs-kp-cb').each(function(){
                this.checked = false;
            });
            updateCount();
        });

        $('#krs_stage2_form').submit(function(){
            if (getCheckedIds().length === 0) {
                alert('Vui l\u00f2ng ch\u1ecdn \u00edt nh\u1ea5t 1 keyphrase tr\u01b0\u1edbc khi T\u00ecm ti\u1ebfp.');
                return false;
            }
            return true;
        });

        $('#krs_btn_preview_graph').click(function(){
            var ids = getCheckedIds();
            var $box = $('#krs_graph_preview_box');
            if (ids.length === 0) {
                $box.show().html('<em>Ch\u01b0a ch\u1ecdn keyphrase n\u00e0o.</em>');
                return;
            }
            $box.show().html('<em>\u0110ang t\u1ea3i xem tr\u01b0\u1edbc \u0111\u1ed3 th\u1ecb...</em>');
            $.ajax({
                type: 'GET',
                url: 'search/krs_ajax.php',
                dataType: 'json',
                data: { action: 'preview_graph', kp_ids: ids.join(',') },
                success: function(res) {
                    if (!res || !res.ok) {
                        $box.html('<em>Kh\u00f4ng t\u1ea3i \u0111\u01b0\u1ee3c \u0111\u1ed3 th\u1ecb.</em>');
                        return;
                    }
                    var html = '<strong>\u0110\u1ed3 th\u1ecb h2:</strong> ' + res.node_count + ' \u0111\u1ec9nh | ' + res.edge_count + ' c\u1ea1nh tr\u1ef1c ti\u1ebfp | ' + res.isolated_count + ' \u0111\u1ec9nh c\u00f4 l\u1eadp';
                    if (res.edges && res.edges.length > 0) {
                        html += '<div style="margin-top:6px;">';
                        for (var i = 0; i < res.edges.length; i++) {
                            var e = res.edges[i];
                            html += '<div>&bull; [' + e.source_id + '] ' + escHtml(e.source_text) + ' <em>--(' + e.rel_id + ': ' + escHtml(e.rel_desc) + ')--&gt;</em> [' + e.target_id + '] ' + escHtml(e.target_text) + '</div>';
                        }
                        html += '</div>';
                    } else {
                        html += '<div style="margin-top:4px;color:#64748b;"><em>Kh\u00f4ng c\u00f3 c\u1ea1nh tr\u1ef1c ti\u1ebfp gi\u1eefa c\u00e1c keyphrase \u0111\u00e3 ch\u1ecdn (ch\u1ec9 kh\u1edbp \u0111\u1ec9nh ho\u1eb7c qua alpha).</em></div>';
                    }
                    $box.html(html);
                },
                error: function() {
                    $box.html('<em>L\u1ed7i g\u1ecdi search/krs_ajax.php.</em>');
                }
            });
        });

        function runKpSearch() {
            var q = $.trim($('#krs_ajax_q').val());
            $('#krs_ajax_status').text('\u0110ang t\u00ecm...');
            $.ajax({
                type: 'GET',
                url: 'search/krs_ajax.php',
                dataType: 'json',
                data: { action: 'search_kp', q: q, limit: 25, offset: 0 },
                success: function(res) {
                    if (!res || !res.ok) {
                        $('#krs_ajax_status').text('L\u1ed7i truy v\u1ea5n.');
                        return;
                    }
                    $('#krs_ajax_status').text('T\u00ecm th\u1ea5y ' + res.total + ' (hi\u1ec7n ' + res.items.length + ')');
                    var $list = $('#krs_ajax_results').empty();
                    for (var i = 0; i < res.items.length; i++) {
                        (function(item){
                            var $btn = $('<span class="krs-ajax-chip">+ [' + item.id + '] ' + escHtml(item.text) + '</span>');
                            $btn.click(function(){
                                if ($('#krs_kp_grid input.krs-kp-cb[value="' + item.id + '"]').length > 0) {
                                    $('#krs_kp_grid input.krs-kp-cb[value="' + item.id + '"]').each(function(){
                                        this.checked = true;
                                    });
                                    updateCount();
                                    return;
                                }
                                if (getCheckedIds().length >= maxKp) {
                                    alert('\u0110\u00e3 \u0111\u1ea1t gi\u1edbi h\u1ea1n ' + maxKp + ' keyphrase.');
                                    return;
                                }
                                $('#krs_empty_kp_msg').remove();
                                var $card = $('<label class="krs-kp-item"><input type="checkbox" name="kp_ids[]" class="krs-kp-cb" value="' + item.id + '" checked="checked" /><div><div><strong>[' + item.id + ']</strong> ' + escHtml(item.text) + ' <span class="krs-badge">Th\u00eam ngo\u00e0i</span></div><div class="krs-kp-meta">Th\u00eam t\u1eeb kho keyphrase</div></div></label>');
                                $('#krs_kp_grid').append($card);
                                bindCheckboxEvents();
                                updateCount();
                            });
                            $list.append($btn);
                        })(res.items[i]);
                    }
                },
                error: function() {
                    $('#krs_ajax_status').text('L\u1ed7i k\u1ebft n\u1ed1i AJAX.');
                }
            });
        }

        $('#krs_ajax_btn').click(runKpSearch);
        $('#krs_ajax_q').keydown(function(e){
            if (e.keyCode === 13) {
                e.preventDefault();
                runKpSearch();
                return false;
            }
        });

        bindCheckboxEvents();
        updateCount();
    })(jQuery);
    </script>

<?php } else { ?>

    <?php if ($krs_active_stage === 2) {
        $edit_params = array(
            'searchInput' => $str,
            'mode' => $krs_mode,
            'krs_stage' => '1',
            'kp_ids' => implode(',', $krs_selected_kp_ids),
            'krs_scope' => $krs_active_scope,
            'krs_min_rank' => (string)$req_min_rank,
            'krs_pure' => $krs_effective_pure ? '1' : '0'
        );
        if ($krs_id_query > 0) {
            $edit_params['id_query'] = $krs_id_query;
        }
        $toggle_scope_params = $edit_params;
        $toggle_scope_params['krs_stage'] = '2';
        $toggle_scope_params['krs_scope'] = ($krs_active_scope === 'refine_r1') ? 'expand_all' : 'refine_r1';
    ?>
        <div class="krs-summary-bar">
            <div style="flex:1 1 560px;">
                <div>
                    <span class="krs-badge krs-badge-green">GIAI &#272;O&#7840;N 2</span>
                    &nbsp;R1: <strong><?php echo $krs_stage1_count; ?></strong> t&#224;i li&#7879;u &rarr;
                    R2: <strong><?php echo isset($_SESSION['krs_stage2_cache']['stage2_count']) ? (int)$_SESSION['krs_stage2_cache']['stage2_count'] : count($lstResult); ?></strong> t&#224;i li&#7879;u &bull;
                    Ph&#7841;m vi: <strong><?php echo ($krs_active_scope === 'refine_r1') ? 'Trong R1' : 'To&#224;n kho'; ?></strong> &bull;
                    MIN_RANK: <strong><?php echo krs_s_h($req_min_rank); ?></strong> &bull;
                    <?php echo $krs_effective_pure ? 'Thu&#7847;n &#273;&#7891; th&#7883;' : 'C&#243; &#432;u ti&#234;n ti&#234;u &#273;&#7873;'; ?>
                </div>
                <div class="krs-tag-list">
                    <?php foreach ($krs_selected_kp_ids as $skid) {
                        $sk_text = isset($krs_selected_kp_texts[$skid]) ? $krs_selected_kp_texts[$skid] : ('#' . $skid);
                    ?>
                        <span class="krs-tag">[<?php echo (int)$skid; ?>] <?php echo krs_s_h($sk_text); ?></span>
                    <?php } ?>
                </div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <a href="search.php?<?php echo krs_s_h(http_build_query($edit_params)); ?>" class="krs-btn-secondary">Ch&#7885;n l&#7841;i Keyphrase</a>
                <a href="search.php?<?php echo krs_s_h(http_build_query($toggle_scope_params)); ?>" class="krs-btn-secondary">
                    <?php echo ($krs_active_scope === 'refine_r1') ? 'M&#7903; r&#7897;ng to&#224;n kho' : 'Thu h&#7865;p trong R1'; ?>
                </a>
            </div>
        </div>
    <?php } else { ?>
     
        <div class="krs-summary-bar">
            <div>
                <span class="krs-badge krs-badge-amber">LEGACY (1 B&#431;&#7898;C)</span>
                &nbsp;K&#7871;t qu&#7843; t&#236;m ki&#7871;m tr&#7921;c ti&#7871;p cho <strong><?php echo krs_s_h($str); ?></strong>
            </div>
            <a href="search.php?<?php echo krs_s_h(http_build_query(array('searchInput' => $str, 'mode' => '2stage', 'krs_stage' => '1'))); ?>" class="krs-btn-secondary">Chuy&#7875;n sang 2 giai &#273;o&#7841;n</a>
        </div>
     
    <?php } ?>

    <div id="mainResult">
        <aside class="left_col">
            <div id="firstPane">
                <p class="captionMenu">Ph&#226;n lo&#7841;i k&#7871;t qu&#7843  ;</p>
                <?php require_once dirname(__FILE__) . '/search/filter.php'; ?>
            </div>
        </aside>
        <section class="result_list">
            <?php require_once dirname(__FILE__) . '/search/result_list.php'; ?>
        </section>
    </div>
    <div class="clear"></div>

<?php } ?>

<footer></footer>
</body>
</html>