<?php
header('Content-Type: text/html; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', '1');

function audit_h($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function audit_bt($ident) {
    return '`' . str_replace('`', '``', (string)$ident) . '`';
}

$base = dirname(__FILE__);

$files_to_check = array(
    'index.php',
    'search.php',
    'top_navigationBar.php',
    'search/query.php',
    'search/query_parser.php',
    'search/semantic_main.php',
    'search/preprocess.php',
    'search/metadata.php',
    'search/filter.php',
    'search/result_list.php',
    'functions/function.php',
    'functions/f_upload.php',
    'functions/type_structure.php',
    'functions/keyphrase_graph.php',
    'admin/config.php',
    'admin/admin2.php',
    'admin/pages/p_defined_query.php'
);

$cfg_path = $base . '/admin/config.php';
$cfg_loaded = false;
if (file_exists($cfg_path)) {
    ob_start();
    require_once $cfg_path;
    ob_end_clean();
    $cfg_loaded = true;
}

global $linkDatabase;
$db_ok = (isset($linkDatabase) && ($linkDatabase instanceof mysqli));
?>
<!DOCTYPE html>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>CONTO - Step 1 Audit</title>
<style type="text/css">
body { font-family: Arial, Helvetica, sans-serif; font-size: 13px; color: #222; margin: 16px 22px; line-height: 1.45; }
h2 { color: #0e3d94; border-bottom: 1px solid #d5dce7; padding-bottom: 4px; margin-top: 22px; }
table { border-collapse: collapse; width: 100%; margin: 8px 0 14px 0; font-size: 12.5px; }
th, td { border: 1px solid #cfd7e6; padding: 6px 8px; text-align: left; vertical-align: top; }
th { background: #eef3fc; }
.ok { color: #137333; font-weight: bold; }
.miss { color: #a50e0e; font-weight: bold; }
code { background: #f4f6fa; padding: 1px 4px; border-radius: 3px; }
</style>
</head>
<body>
<h2>1. M&#244;i tr&#432;&#7901;ng PHP &amp; MySQL</h2>
<table>
    <tr><th style="width:240px;">M&#7909;c</th><th>Gi&#225; tr&#7883;</th></tr>
    <tr><td>Th&#432; m&#7909;c g&#7889;c</td><td><code><?php echo audit_h($base); ?></code></td></tr>
    <tr><td>Phi&#234;n b&#7843;n PHP</td><td><?php echo audit_h(PHP_VERSION); ?></td></tr>
    <tr><td>N&#7841;p <code>admin/config.php</code></td><td class="<?php echo $cfg_loaded ? 'ok' : 'miss'; ?>"><?php echo $cfg_loaded ? 'OK' : 'Kh&#244;ng t&#236;m th&#7845;y'; ?></td></tr>
    <tr><td>K&#7871;t n&#7889;i <code>$linkDatabase</code></td><td class="<?php echo $db_ok ? 'ok' : 'miss'; ?>"><?php echo $db_ok ? 'OK' : 'Ch&#432;a k&#7871;t n&#7889;i / kh&#225;c t&#234;n bi&#7871;n'; ?></td></tr>
    <?php if ($db_ok) {
        $db_name = '';
        $res_db = mysqli_query($linkDatabase, 'SELECT DATABASE() AS dbn');
        if ($res_db) {
            if ($row = mysqli_fetch_assoc($res_db)) {
                $db_name = (string)$row['dbn'];
            }
            mysqli_free_result($res_db);
        }
    ?>
    <tr><td>MySQL Server</td><td><?php echo audit_h(mysqli_get_server_info($linkDatabase)); ?></td></tr>
    <tr><td>Database &#273;ang d&#249;ng</td><td><strong><?php echo audit_h($db_name); ?></strong></td></tr>
    <tr><td>Charset k&#7871;t n&#7889;i</td><td><?php echo audit_h(mysqli_character_set_name($linkDatabase)); ?></td></tr>
    <tr><td><code>DEBUG_OUTPUT</code> / <code>MIN_RANK</code></td><td>
        <?php echo defined('DEBUG_OUTPUT') ? (DEBUG_OUTPUT ? 'true' : 'false') : '(ch&#432;a &#273;&#7883;nh ngh&#297;a)'; ?> /
        <?php echo defined('MIN_RANK') ? audit_h(MIN_RANK) : '(ch&#432;a &#273;&#7883;nh ngh&#297;a)'; ?>
    </td></tr>
    <?php } ?>
</table>

<h2>2. Ki&#7875;m tra danh s&#225;ch file c&#7889;t l&#245;i</h2>
<table>
    <tr><th style="width:280px;">&#272;&#432;&#7901;ng d&#7851;n</th><th style="width:110px;">Tr&#7841;ng th&#225;i</th><th>K&#237;ch th&#432;&#7899;c (bytes)</th></tr>
    <?php foreach ($files_to_check as $rel) {
        $full = $base . '/' . $rel;
        $exists = file_exists($full);
    ?>
    <tr>
        <td><code><?php echo audit_h($rel); ?></code></td>
        <td class="<?php echo $exists ? 'ok' : 'miss'; ?>"><?php echo $exists ? 'C&#211;' : 'KH&#212;NG C&#211;'; ?></td>
        <td><?php echo $exists ? (int)filesize($full) : '-'; ?></td>
    </tr>
    <?php } ?>
</table>

<?php if ($db_ok) {
    $all_tables = array();
    $res_t = mysqli_query($linkDatabase, 'SHOW TABLES');
    if ($res_t) {
        while ($row = mysqli_fetch_row($res_t)) {
            $all_tables[] = (string)$row[0];
        }
        mysqli_free_result($res_t);
    }

    $key_tables = array('document', 'keyphrase', 'keyphrase_keyphrase_relation', 'keyphrase_class_relation', 'defined_query', 'defined_query_keyphrase');
?>
<h2>3. C&#225;c b&#7843;ng trong CSDL (<?php echo count($all_tables); ?> b&#7843;ng)</h2>
<p><?php echo audit_h(implode(', ', $all_tables)); ?></p>

<table>
    <tr><th style="width:260px;">B&#7843;ng tr&#7885;ng t&#226;m</th><th style="width:110px;">S&#7889; d&#242;ng</th><th>C&#225;c c&#7897;t</th></tr>
    <?php foreach ($key_tables as $kt) {
        if (!in_array($kt, $all_tables, true)) {
            echo '<tr><td><code>' . audit_h($kt) . '</code></td><td class="miss">Ch&#432;a c&#243;</td><td>-</td></tr>';
            continue;
        }
        $cnt = 0;
        $res_c = mysqli_query($linkDatabase, 'SELECT COUNT(*) AS c FROM ' . audit_bt($kt));
        if ($res_c) {
            if ($rc = mysqli_fetch_assoc($res_c)) {
                $cnt = (int)$rc['c'];
            }
            mysqli_free_result($res_c);
        }
        $cols = array();
        $res_col = mysqli_query($linkDatabase, 'SHOW COLUMNS FROM ' . audit_bt($kt));
        if ($res_col) {
            while ($rcol = mysqli_fetch_assoc($res_col)) {
                $cols[] = $rcol['Field'] . ' (' . $rcol['Type'] . ')';
            }
            mysqli_free_result($res_col);
        }
        echo '<tr><td><code>' . audit_h($kt) . '</code></td><td>' . number_format($cnt) . '</td><td>' . audit_h(implode(', ', $cols)) . '</td></tr>';
    } ?>
</table>

<?php
    if (in_array('document', $all_tables, true)) {
        $doc_cols = array();
        $res_dc = mysqli_query($linkDatabase, 'SHOW COLUMNS FROM `document`');
        if ($res_dc) {
            while ($rd = mysqli_fetch_assoc($res_dc)) {
                $doc_cols[strtolower($rd['Field'])] = $rd['Field'];
            }
            mysqli_free_result($res_dc);
        }
        $c_id = isset($doc_cols['iddocument']) ? $doc_cols['iddocument'] : (isset($doc_cols['id_document']) ? $doc_cols['id_document'] : '');
        $c_title = isset($doc_cols['title']) ? $doc_cols['title'] : '';
        $c_kg = isset($doc_cols['kg_id']) ? $doc_cols['kg_id'] : '';

        if ($c_id !== '' && $c_kg !== '') {
            echo '<h2>4. M&#7851;u d&#7919; li&#7879;u <code>document.' . audit_h($c_kg) . '</code></h2>';
            $sel = audit_bt($c_id) . ' AS doc_id, ' . audit_bt($c_kg) . ' AS kg_val';
            if ($c_title !== '') {
                $sel .= ', ' . audit_bt($c_title) . ' AS doc_title';
            }
            $sql_s = 'SELECT ' . $sel . ' FROM `document` WHERE ' . audit_bt($c_kg) . ' IS NOT NULL AND TRIM(' . audit_bt($c_kg) . ") <> '' LIMIT 3";
            $res_s = mysqli_query($linkDatabase, $sql_s);
            if ($res_s) {
                echo '<table><tr><th style="width:80px;">ID</th><th style="width:32%;">Title</th><th>kg_id</th></tr>';
                while ($rs = mysqli_fetch_assoc($res_s)) {
                    echo '<tr><td>' . audit_h($rs['doc_id']) . '</td><td>' . audit_h(isset($rs['doc_title']) ? $rs['doc_title'] : '') . '</td><td><code>' . audit_h($rs['kg_val']) . '</code></td></tr>';
                }
                echo '</table>';
                mysqli_free_result($res_s);
            }
        }
    }
}
?>
</body>
</html>