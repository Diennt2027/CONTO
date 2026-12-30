<?php
header('Content-Type: text/html; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', '1');

$t0 = microtime(true);
require_once dirname(__FILE__) . '/admin/config.php';
require_once dirname(__FILE__) . '/functions/function.php';
require_once dirname(__FILE__) . '/functions/ontology.php';
require_once dirname(__FILE__) . '/search/preprocess.php';
require_once dirname(__FILE__) . '/functions/keyphrase_graph.php';
require_once dirname(__FILE__) . '/search/stage_pipeline.php';

global $linkDatabase, $onto;

function t4_h($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>CONTO - Step 4 Test</title>
<style type="text/css">
body { font-family: Arial, Helvetica, sans-serif; font-size: 13px; color: #222; margin: 16px 22px; line-height: 1.45; }
h2 { color: #0e3d94; border-bottom: 1px solid #d5dce7; padding-bottom: 4px; margin-top: 20px; }
table { border-collapse: collapse; width: 100%; margin: 8px 0 12px 0; font-size: 12.5px; }
th, td { border: 1px solid #cfd7e6; padding: 6px 8px; text-align: left; }
th { background: #eef3fc; }
.ok { color: #137333; font-weight: bold; }
</style>
</head>
<body>
<h2>1. Bang <code>keyphrase_relationship</code></h2>
<table>
    <tr><th>id_relationship</th><th>description</th><th>var</th></tr>
    <?php
    $res_rel = mysqli_query($linkDatabase, 'SELECT id_relationship, description, var FROM `keyphrase_relationship` ORDER BY id_relationship ASC');
    if ($res_rel) {
        while ($r = mysqli_fetch_assoc($res_rel)) {
            echo '<tr><td>' . (int)$r['id_relationship'] . '</td><td>' . t4_h($r['description']) . '</td><td>' . t4_h($r['var']) . '</td></tr>';
        }
        mysqli_free_result($res_rel);
    }
    ?>
</table>

<h2>2. Do phu <code>document.kg_id</code> &amp; tai lieu thieu tac gia</h2>
<table>
    <tr><th>Chi so</th><th>Gia tri</th></tr>
    <?php
    $res_cov = mysqli_query($linkDatabase,
        "SELECT COUNT(*) AS tong_doc, "
        . "SUM(CASE WHEN kg_id IS NULL OR TRIM(kg_id) = '' THEN 1 ELSE 0 END) AS kg_rong, "
        . "SUM(CASE WHEN kg_id LIKE '%\"edge\":[]%' THEN 1 ELSE 0 END) AS chi_co_dinh, "
        . "SUM(CASE WHEN kg_id IS NOT NULL AND TRIM(kg_id) <> '' AND kg_id NOT LIKE '%\"edge\":[]%' THEN 1 ELSE 0 END) AS co_canh "
        . "FROM `document`"
    );
    if ($res_cov && ($rc = mysqli_fetch_assoc($res_cov))) {
        echo '<tr><td>Tong document</td><td>' . (int)$rc['tong_doc'] . '</td></tr>';
        echo '<tr><td>kg_id rong</td><td>' . (int)$rc['kg_rong'] . '</td></tr>';
        echo '<tr><td>Chi co dinh (edge:[])</td><td>' . (int)$rc['chi_co_dinh'] . '</td></tr>';
        echo '<tr><td>Co canh edge</td><td>' . (int)$rc['co_canh'] . '</td></tr>';
        mysqli_free_result($res_cov);
    }

    $res_noauth = mysqli_query($linkDatabase,
        'SELECT COUNT(*) AS c FROM `document` d '
        . 'LEFT JOIN `document_author` da ON da.idDocument = d.idDocument '
        . 'WHERE da.idDocument IS NULL'
    );
    if ($res_noauth && ($ra = mysqli_fetch_assoc($res_noauth))) {
        echo '<tr><td>Tai lieu thieu document_author (bi SQL_SELECT bo sot)</td><td><strong>' . (int)$ra['c'] . '</strong></td></tr>';
        mysqli_free_result($res_noauth);
    }

    echo '<tr><td>Bang defined_query / defined_query_keyphrase</td><td>'
        . (krs_table_exists($linkDatabase, 'defined_query') ? '<span class="ok">CO</span>' : 'CHUA CO')
        . ' / '
        . (krs_table_exists($linkDatabase, 'defined_query_keyphrase') ? '<span class="ok">CO</span>' : 'CHUA CO')
        . '</td></tr>';
    ?>
</table>

<h2>3. Kiem tra <code>ontology</code> &amp; <code>keyphrase_graph</code> (Doc #5)</h2>
<?php
$doc5 = null;
$sample_docs = array();
$res_d = mysqli_query($linkDatabase, 'SELECT idDocument, title, kg_id FROM `document` WHERE idDocument IN (1, 4, 5) ORDER BY idDocument ASC');
if ($res_d) {
    while ($rd = mysqli_fetch_assoc($res_d)) {
        $rd['rank'] = 1.0;
        $sample_docs[] = $rd;
        if ((int)$rd['idDocument'] === 5) {
            $doc5 = $rd;
        }
    }
    mysqli_free_result($res_d);
}
echo '<p>Keyphrases trong <code>$onto</code>: <strong>' . count($onto->list_keyphrases()) . '</strong> | Relationships: <strong>' . count($onto->list_relationships()) . '</strong></p>';

if ($doc5 !== null) {
    $g5 = new keyphrase_graph($doc5['kg_id']);
    $adj_4582 = $g5->adjacency_destination_keyphrase(4582);
    echo '<p>Doc #5 vertices: <strong>' . count($g5->keyphrase_list()) . '</strong> | edges: <strong>' . count($g5->relation_list()) . '</strong></p>';
    echo '<p><code>adjacency_destination_keyphrase(4582)</code> = <code>' . t4_h(json_encode($adj_4582)) . '</code></p>';
    echo '<p><code>alpha(4582, 128)</code> = ' . t4_h(alpha(4582, 128)) . ' | <code>alpha(128, 128)</code> = ' . t4_h(alpha(128, 128)) . ' | <code>beta(4, 4)</code> = ' . t4_h(beta(4, 4)) . '</p>';
}
?>

<h2>4. Kiem tra Pipeline <code>1C (hybrid)</code> tren 3 tai lieu mau (1, 4, 5)</h2>
<?php
$resolved = krs_resolve_stage2_candidates($linkDatabase, 'C++ programming volume', $sample_docs, array(1228, 4582), 0, 'hybrid');
echo '<p><code>source_type</code>: <strong>' . t4_h($resolved['source_type']) . '</strong> | <code>scope</code>: <strong>' . t4_h($resolved['scope']) . '</strong> | So keyphrase goi y: <strong>' . count($resolved['candidates']) . '</strong></p>';

echo '<table><tr><th>ID</th><th>Keyphrase</th><th>df</th><th>edge_hits</th><th>in_query</th></tr>';
$picked = array();
foreach ($resolved['candidates'] as $c) {
    echo '<tr><td>' . (int)$c['id'] . '</td><td>' . t4_h($c['text']) . '</td><td>' . (int)$c['df'] . '</td><td>' . (int)$c['edge_hits'] . '</td><td>' . (int)$c['in_query'] . '</td></tr>';
    if (count($picked) < 3) {
        $picked[] = (int)$c['id'];
    }
}
echo '</table>';

$r2 = krs_run_stage2($linkDatabase, $sample_docs, $picked, 'refine_r1', 0.5, true, false);
echo '<p>Chay thu <code>krs_run_stage2()</code> voi ID [' . t4_h(implode(', ', $picked)) . ']: <strong>' . count($r2) . '</strong> tai lieu dat nguong &gt;= 0.5</p>';
echo '<table><tr><th>idDocument</th><th>Title</th><th>stage1_rank</th><th>stage2_rank</th></tr>';
foreach ($r2 as $row) {
    echo '<tr><td>' . (int)$row['idDocument'] . '</td><td>' . t4_h($row['title']) . '</td><td>' . t4_h($row['stage1_rank']) . '</td><td><strong>' . t4_h(round($row['rank'], 4)) . '</strong></td></tr>';
}
echo '</table>';

$elapsed = round((microtime(true) - $t0) * 1000, 1);
echo '<p class="ok">Hoan tat trong ' . $elapsed . ' ms (xoa file nay sau khi kiem tra).</p>';
?>
</body>
</html>