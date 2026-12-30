<?php
if (session_id() == '') {
    session_start();
}

require_once dirname(__FILE__) . '/admin/config.php';

if (!defined('DEBUG_OUTPUT')) {
    define('DEBUG_OUTPUT', false);
}
if (!defined('MIN_RANK')) {
    define('MIN_RANK', 0.6);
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

function t_h($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// Lay danh sach defined_query de bam nhanh (neu co bang)
$defined_queries = array();
if (krs_table_exists($linkDatabase, 'defined_query')) {
    $res_dq = mysqli_query($linkDatabase, 'SELECT id_query, query_text FROM `defined_query` WHERE is_active = 1 ORDER BY id_query ASC LIMIT 20');
    if ($res_dq) {
        while ($rdq = mysqli_fetch_assoc($res_dq)) {
            $defined_queries[] = $rdq;
        }
        mysqli_free_result($res_dq);
    }
}

$q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$min_rank = (isset($_GET['min_rank']) && $_GET['min_rank'] !== '' && is_numeric($_GET['min_rank']))
    ? (float)$_GET['min_rank']
    : 0.5;
if ($min_rank < 0.0) {
    $min_rank = 0.0;
}
if ($min_rank > 1.0) {
    $min_rank = 1.0;
}

// Neu chua nhap q -> tu dong lay defined_query dau tien hoac 1 tu khoa tu bang keyphrase
if ($q === '') {
    if (count($defined_queries) > 0) {
        $q = (string)$defined_queries[0]['query_text'];
    } else {
        $res_k = mysqli_query($linkDatabase, "SELECT text FROM `keyphrase` WHERE CHAR_LENGTH(TRIM(text)) >= 4 ORDER BY id_keyphrase ASC LIMIT 1");
        if ($res_k) {
            $rk = mysqli_fetch_assoc($res_k);
            if ($rk && isset($rk['text'])) {
                $q = trim((string)$rk['text']);
            }
            mysqli_free_result($res_k);
        }
    }
}

// Tinh bypass_paren giong het search.php de R1 khop 100%
$bypass_paren = false;
if (defined('KRS_BYPASS_TOPIC_PAREN') && KRS_BYPASS_TOPIC_PAREN && $q !== '') {
    if (krs_fetch_defined_query($linkDatabase, $q, 0) !== null) {
        $bypass_paren = true;
    }
}

// 1. Chay Giai doan 1 that
$s1_info = ($q !== '') ? krs_query_stage1($q, $bypass_paren, true) : array('result_unique' => array(), 'stage1_kps' => array());
$r1_docs = isset($s1_info['result_unique']) && is_array($s1_info['result_unique']) ? $s1_info['result_unique'] : array();
$r1_map = array();
foreach ($r1_docs as $d) {
    if (isset($d['idDocument'])) {
        $r1_map[(int)$d['idDocument']] = true;
    }
}

$resolved = ($q !== '')
    ? krs_resolve_stage2_candidates($linkDatabase, $q, $r1_docs, $s1_info['stage1_kps'], 0, 'hybrid')
    : array('candidates' => array(), 'source_type' => 'auto_r1');

// 2. Quet toan bo bang document de lap chi muc keyphrase cua cac tai lieu NGOAI R1
$all_docs = krs_fetch_all_documents($linkDatabase);
$total_docs = count($all_docs);
$docs_with_kg = 0;
$outside_docs_with_kg = array();
$kp_to_outside = array();

foreach ($all_docs as $doc) {
    $did = (int)$doc['idDocument'];
    $kg_raw = isset($doc['kg_id']) ? trim((string)$doc['kg_id']) : '';
    if ($kg_raw === '') {
        continue;
    }
    $kg_arr = json_decode($kg_raw, true);
    if (!is_array($kg_arr) || !isset($kg_arr['keyphrase']) || !is_array($kg_arr['keyphrase'])) {
        continue;
    }
    $kps = krs_parse_kp_ids($kg_arr['keyphrase']);
    if (count($kps) === 0) {
        continue;
    }
    $docs_with_kg++;

    if (!isset($r1_map[$did])) {
        $outside_docs_with_kg[$did] = array(
            'idDocument' => $did,
            'title' => isset($doc['title']) ? (string)$doc['title'] : ('Doc #' . $did),
            'kps' => $kps
        );
        foreach ($kps as $kid) {
            if (!isset($kp_to_outside[$kid])) {
                $kp_to_outside[$kid] = array();
            }
            $kp_to_outside[$kid][] = $did;
        }
    }
}

// 3. Kiem tra mac dinh (tich toan bo candidates giong luc bi +0)
$default_checked_ids = array();
foreach ($resolved['candidates'] as $c) {
    if (!empty($c['checked'])) {
        $default_checked_ids[] = (int)$c['id'];
    }
}
$default_merged = null;
if (count($default_checked_ids) > 0) {
    $def_r2 = krs_run_stage2($linkDatabase, $r1_docs, $default_checked_ids, 'expand_all', $min_rank, true, false);
    $default_merged = krs_merge_stage1_stage2_results($r1_docs, $def_r2);
}

// 4. Tim cac case CHAC CHAN THEM >= +1 (verify bang ham krs_run_stage2 that)
$verified_cases = array();
$tested_sigs = array();

function t_try_case(&$verified_cases, &$tested_sigs, $link, $r1_docs, $kp_ids, $min_rank, $label) {
    $ids = krs_parse_kp_ids($kp_ids);
    if (count($ids) === 0) {
        return false;
    }
    $sig = implode(',', $ids);
    if (isset($tested_sigs[$sig])) {
        return false;
    }
    $tested_sigs[$sig] = true;

    $r2 = krs_run_stage2($link, $r1_docs, $ids, 'expand_all', $min_rank, true, false);
    $merged = krs_merge_stage1_stage2_results($r1_docs, $r2);
    if ((int)$merged['added_count'] >= 1) {
        $verified_cases[] = array(
            'label' => $label,
            'kp_ids' => $ids,
            'kp_texts' => krs_fetch_keyphrase_texts($link, $ids),
            'merged' => $merged
        );
        return true;
    }
    return false;
}

// Nhom A: Dung CHINH cac keyphrase goi y o Giai doan 1 (khong can them ngoai)
$cand_ids_hitting_outside = array();
foreach ($resolved['candidates'] as $c) {
    $cid = (int)$c['id'];
    if (isset($kp_to_outside[$cid]) && count($kp_to_outside[$cid]) > 0) {
        $cand_ids_hitting_outside[] = $cid;
    }
}

// A1: Thu cap 2 keyphrase goi y GD1 (uu tien cap cung xuat hien trong 1 tai lieu ngoai R1)
$pair_found = 0;
$n_hit = count($cand_ids_hitting_outside);
for ($i = 0; $i < $n_hit && $pair_found < 3; $i++) {
    for ($j = $i + 1; $j < $n_hit && $pair_found < 3; $j++) {
        $k1 = $cand_ids_hitting_outside[$i];
        $k2 = $cand_ids_hitting_outside[$j];
        if (t_try_case($verified_cases, $tested_sigs, $linkDatabase, $r1_docs, array($k1, $k2), $min_rank, 'Nhóm A (Chỉ chọn từ gợi ý GĐ1 — 2 keyphrase)')) {
            $pair_found++;
        }
    }
}

// A2: Thu don le 1 keyphrase goi y GD1
$single_found = 0;
for ($i = 0; $i < $n_hit && $single_found < 2; $i++) {
    if (t_try_case($verified_cases, $tested_sigs, $linkDatabase, $r1_docs, array($cand_ids_hitting_outside[$i]), $min_rank, 'Nhóm A (Chỉ chọn từ gợi ý GĐ1 — 1 keyphrase)')) {
        $single_found++;
    }
}

// Nhom B: Ket hop 1 keyphrase GD1 + 2 keyphrase them ngoai tu kho (tu tai lieu ngoai R1)
$base_r1_kp = (count($resolved['candidates']) > 0) ? (int)$resolved['candidates'][0]['id'] : 0;
$extra_found = 0;

// Uu tien tai lieu ngoai R1 co chung keyphrase voi goi y GD1
$priority_outside = array();
foreach ($cand_ids_hitting_outside as $hk) {
    foreach ($kp_to_outside[$hk] as $odid) {
        $priority_outside[$odid] = $hk;
    }
}

foreach ($priority_outside as $odid => $shared_kp) {
    if ($extra_found >= 2) {
        break;
    }
    $odoc = $outside_docs_with_kg[$odid];
    $pick = array($shared_kp);
    foreach ($odoc['kps'] as $okp) {
        if ($okp !== $shared_kp && count($pick) < 3) {
            $pick[] = $okp;
        }
    }
    if (count($pick) >= 2) {
        if (t_try_case($verified_cases, $tested_sigs, $linkDatabase, $r1_docs, $pick, $min_rank, 'Nhóm B (1 keyphrase GĐ1 + thêm keyphrase liên quan từ kho)')) {
            $extra_found++;
        }
    }
}

// Neu van chua du case -> lay 2-3 keyphrase tu tai lieu ngoai R1 dau tien co kg_id
if (count($verified_cases) < 3) {
    foreach ($outside_docs_with_kg as $odid => $odoc) {
        if (count($verified_cases) >= 4) {
            break;
        }
        $pick = array();
        if ($base_r1_kp > 0) {
            $pick[] = $base_r1_kp;
        }
        foreach ($odoc['kps'] as $okp) {
            if (!in_array($okp, $pick) && count($pick) < 3) {
                $pick[] = $okp;
            }
        }
        t_try_case($verified_cases, $tested_sigs, $linkDatabase, $r1_docs, $pick, $min_rank, 'Nhóm B (Thêm keyphrase từ kho AJAX)');
    }
}
?>
<!DOCTYPE HTML>
<html lang="vi">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Kiểm tra case Giai đoạn 2 thêm >= +1 tài liệu</title>
<style type="text/css">
body { font-family: "Segoe UI", Arial, sans-serif; background: #f3f7fe; color: #162a4a; margin: 0; padding: 20px; }
.wrap { max-width: 1120px; margin: 0 auto; }
.card { background: #fff; border: 1px solid #d5e3fa; border-radius: 12px; padding: 18px 20px; margin-bottom: 16px; box-shadow: 0 6px 18px rgba(10,44,109,.06); }
h2 { margin: 0 0 10px 0; color: #0b2d6f; font-size: 19px; }
h3 { margin: 0 0 8px 0; color: #123c8a; font-size: 15px; }
input[type="text"] { height: 34px; padding: 0 10px; border: 1px solid #93c5fd; border-radius: 6px; font-size: 13.5px; }
button, .btn { display: inline-block; padding: 7px 14px; border-radius: 7px; border: none; background: #1558d6; color: #fff; font-weight: 700; font-size: 13px; text-decoration: none; cursor: pointer; }
.btn-ghost { background: #eef5ff; color: #1348a6; border: 1px solid #a8c5f5; }
.badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11.5px; font-weight: 700; background: #e8f5ee; color: #146c3d; border: 1px solid #93d3ae; }
.badge-warn { background: #fff4df; color: #9a5700; border-color: #f6cd77; }
table { width: 100%; border-collapse: collapse; font-size: 13px; margin-top: 8px; }
th, td { border: 1px solid #d7e4fb; padding: 8px 10px; text-align: left; vertical-align: top; }
th { background: #eef5ff; color: #0e357c; }
.tag { display: inline-block; padding: 2px 7px; margin: 2px; border-radius: 5px; background: #eef4fe; border: 1px solid #cfe0fa; font-size: 12px; }
</style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <h2>Tự động tìm case Giai đoạn 2 chắc chắn thêm ít nhất +1 tài liệu</h2>
        <form method="get" action="test_stage2_plus1.php" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <label><strong>Câu truy vấn:</strong></label>
            <input type="text" name="q" value="<?php echo t_h($q); ?>" style="width:360px;" placeholder="Nhập câu truy vấn bạn vừa test..." />
            <label><strong>MIN_RANK:</strong></label>
            <input type="text" name="min_rank" value="<?php echo t_h($min_rank); ?>" style="width:65px;" />
            <button type="submit">Quét tìm case +1</button>
        </form>
        <?php if (count($defined_queries) > 0) { ?>
            <div style="margin-top:10px;font-size:12.5px;">
                <strong>Thử nhanh Defined Query:</strong>
                <?php foreach ($defined_queries as $dq) { ?>
                    <a class="tag" href="test_stage2_plus1.php?q=<?php echo urlencode($dq['query_text']); ?>&amp;min_rank=<?php echo urlencode((string)$min_rank); ?>"><?php echo t_h($dq['query_text']); ?></a>
                <?php } ?>
            </div>
        <?php } ?>
    </div>

    <div class="card">
        <h3>Chẩn đoán dữ liệu hiện tại cho truy vấn: "<?php echo t_h($q); ?>"</h3>
        <ul>
            <li>Tổng tài liệu trong DB: <strong><?php echo $total_docs; ?></strong> (có đồ thị <code>kg_id</code> hợp lệ: <strong><?php echo $docs_with_kg; ?></strong>)</li>
            <li>Kết quả Giai đoạn 1 (<strong>R1</strong>): <strong><?php echo count($r1_docs); ?></strong> tài liệu</li>
            <li>Số tài liệu <strong>ngoài R1</strong> có đồ thị <code>kg_id</code> hợp lệ (tiềm năng tìm thêm ở GĐ2): <strong><?php echo count($outside_docs_with_kg); ?></strong> tài liệu</li>
            <?php if ($default_merged !== null) { ?>
                <li>
                    Khi để mặc định chọn cả <strong><?php echo count($default_checked_ids); ?></strong> keyphrase gợi ý GĐ1 (MIN_RANK = <?php echo t_h($min_rank); ?>):
                    R2 khớp <strong><?php echo (int)$default_merged['r2_count']; ?></strong>,
                    tìm thêm <span class="badge <?php echo ((int)$default_merged['added_count'] > 0) ? '' : 'badge-warn'; ?>">+<?php echo (int)$default_merged['added_count']; ?></span> tài liệu mới.
                </li>
            <?php } ?>
        </ul>
    </div>

    <div class="card">
        <h3>Các case ĐÃ XÁC MINH THẬT 100% (chạy qua krs_run_stage2 đạt thêm &ge; +1 tài liệu)</h3>
        <?php if (count($verified_cases) === 0) { ?>
            <p style="color:#991b1b;">Không tìm thấy case nào đạt thêm +1 với dữ liệu hiện tại. Hãy kiểm tra xem cột <code>document.kg_id</code> của các tài liệu ngoài R1 có bị trống hay không (xem mục Chẩn đoán ở trên).</p>
        <?php } else { ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Loại case &amp; Keyphrase cần chọn</th>
                        <th>Kết quả đã kiểm chứng</th>
                        <th>Tài liệu mới được thêm ở GĐ2 (ví dụ)</th>
                        <th>Bấm test thẳng trên search.php</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($verified_cases as $idx => $vc) {
                    $m = $vc['merged'];
                    $kp_csv = implode(',', $vc['kp_ids']);
                    $url_s1 = 'search.php?' . http_build_query(array(
                        'searchInput' => $q,
                        'mode' => '2stage',
                        'krs_stage' => '1',
                        'kp_ids' => $kp_csv,
                        'krs_scope' => 'expand_all',
                        'krs_min_rank' => (string)$min_rank,
                        'krs_pure' => '1'
                    ));
                    $url_s2 = 'search.php?' . http_build_query(array(
                        'searchInput' => $q,
                        'mode' => '2stage',
                        'krs_stage' => '2',
                        'submitted_s2' => '1',
                        'kp_ids' => $kp_csv,
                        'krs_scope' => 'expand_all',
                        'krs_min_rank' => (string)$min_rank,
                        'krs_pure' => '1',
                        'krs_view' => 'all'
                    ));
                ?>
                    <tr>
                        <td><strong><?php echo ($idx + 1); ?></strong></td>
                        <td>
                            <div style="font-weight:700;margin-bottom:4px;"><?php echo t_h($vc['label']); ?></div>
                            <?php foreach ($vc['kp_ids'] as $kid) {
                                $kt = isset($vc['kp_texts'][$kid]) ? $vc['kp_texts'][$kid] : ('#' . $kid);
                            ?>
                                <span class="tag">[<?php echo (int)$kid; ?>] <?php echo t_h($kt); ?></span>
                            <?php } ?>
                        </td>
                        <td>
                            R1: <strong><?php echo (int)$m['r1_count']; ?></strong><br/>
                            GĐ2 thêm mới: <span class="badge">+<?php echo (int)$m['added_count']; ?></span><br/>
                            Tổng hiển thị: <strong><?php echo (int)$m['total_count']; ?></strong>
                        </td>
                        <td>
                            <?php
                            $shown = 0;
                            foreach ($m['added_docs'] as $ad) {
                                if ($shown >= 3) {
                                    break;
                                }
                                $shown++;
                                $arank = isset($ad['stage2_rank']) ? number_format((float)$ad['stage2_rank'], 3) : '0';
                                echo '<div>&bull; <strong>#' . (int)$ad['idDocument'] . '</strong> ' . t_h($ad['title']) . ' <em>(rel=' . $arank . ')</em></div>';
                            }
                            if ((int)$m['added_count'] > 3) {
                                echo '<div><em>...và ' . ((int)$m['added_count'] - 3) . ' tài liệu mới khác</em></div>';
                            }
                            ?>
                        </td>
                        <td style="white-space:nowrap;">
                            <a class="btn btn-ghost" href="<?php echo t_h($url_s1); ?>" target="_blank" style="margin-bottom:6px;">1. Mở GĐ1 (đã tích sẵn)</a><br/>
                            <a class="btn" href="<?php echo t_h($url_s2); ?>" target="_blank">2. Xem thẳng GĐ2 (+<?php echo (int)$m['added_count']; ?>)</a>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        <?php } ?>
    </div>
</div>
</body>
</html>