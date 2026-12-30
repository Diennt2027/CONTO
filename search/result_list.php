<?php

if (!function_exists('krs_rl_h')) {
    function krs_rl_h($s) {
        return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('krs_rl_excerpt')) {
    function krs_rl_excerpt($text, $limit = 420) {
        $s = trim((string)$text);
        if ($s === '') {
            return '';
        }
        if (function_exists('mb_strlen') && function_exists('mb_substr')) {
            if (mb_strlen($s, 'UTF-8') <= $limit) {
                return $s;
            }
            return mb_substr($s, 0, $limit, 'UTF-8') . '...';
        }
        if (strlen($s) <= $limit) {
            return $s;
        }
        return substr($s, 0, $limit) . '...';
    }
}

if (!function_exists('krs_rl_page_url')) {
    function krs_rl_page_url($str, $persist, $is_filter, $ftype, $fval, $page) {
        $params = array('searchInput' => $str);
        if (is_array($persist)) {
            foreach ($persist as $k => $v) {
                $params[$k] = $v;
            }
        }
        if ($is_filter) {
            $params['filter'] = 'true';
            $params['filter_type'] = $ftype;
            $params['filter_value'] = $fval;
        }
        $params['p'] = (int)$page;
        return 'search.php?' . http_build_query($params);
    }
}

$rl_persist = (isset($krs_persist_params) && is_array($krs_persist_params)) ? $krs_persist_params : array();
$rl_is_filter = (isset($_GET['filter']) && $_GET['filter'] === 'true');
$rl_ftype = $rl_is_filter && isset($_GET['filter_type']) ? $_GET['filter_type'] : '';
$rl_fval = $rl_is_filter && isset($_GET['filter_value']) ? $_GET['filter_value'] : '';

$suggestion_message = '';
if (isset($_SESSION['keyphrase_match']) && is_array($_SESSION['keyphrase_match'])) {
    foreach ($_SESSION['keyphrase_match'] as $word => $list) {
        if (!is_array($list)) {
            continue;
        }
        $line = '';
        $idx_s = 0;
        foreach ($list as $suggest => $lev) {
            $idx_s++;
            if ($idx_s > 3 || $lev < 2) {
                break;
            }
            $s_safe = krs_rl_h($suggest);
            $line = ($line !== '') ? ($line . ' ho&#7863;c ' . $s_safe) : $s_safe;
        }
        if ($line !== '') {
            $suggestion_message .= 'Thay <strong>' . krs_rl_h($word) . '</strong> b&#7857;ng ' . $line . '.<br/>';
        }
    }
}

if ($suggestion_message !== '' && (!isset($krs_active_stage) || (int)$krs_active_stage !== 2)) {
    echo '<div class="krs-suggest-box">&#272;&#7875; c&#243; k&#7871;t qu&#7843; t&#7889;t h&#417;n b&#7841;n c&#243; th&#7875; c&#226;n nh&#7855;c &#273;i&#7873;u ch&#7881;nh m&#7897;t s&#7889; t&#7915; kh&#243;a:<br/>' . $suggestion_message . '</div>';
}

if (!$lstResult || !is_array($lstResult) || count($lstResult) === 0) {
    echo '<div class="krs-empty-box">';
    if (isset($krs_active_stage) && (int)$krs_active_stage === 2) {
        echo '<strong>Giai &#273;o&#7841;n 2 kh&#244;ng t&#236;m th&#7845;y t&#224;i li&#7879;u n&#224;o &#273;&#7841;t ng&#432;&#7905;ng ng&#7919; ngh&#297;a</strong> v&#7899;i danh s&#225;ch keyphrase &#273;&#227; ch&#7885;n (kh&#244;ng fallback full-text).<br/>';
        $back_url = 'search.php?' . http_build_query(array('searchInput' => $str, 'krs_stage' => '1'));
        $expand_params = $rl_persist;
        $expand_params['searchInput'] = $str;
        $expand_params['krs_stage'] = '2';
        $expand_params['krs_scope'] = 'expand_all';
        $expand_url = 'search.php?' . http_build_query($expand_params);
        echo '<a href="' . krs_rl_h($back_url) . '" class="krs-btn-inline">Ch&#7885;n l&#7841;i keyphrase</a> ';
        if (isset($krs_active_scope) && $krs_active_scope === 'refine_r1') {
            echo '<a href="' . krs_rl_h($expand_url) . '" class="krs-btn-inline-ghost">Th&#7917; m&#7903; r&#7897;ng to&#224;n kho</a>';
        }
    } else {
        echo 'No relevant documents were found !';
    }
    echo '</div>';
    $rowTotal = 0;
    $pageTotal = 0;
} else {
    $total_found = count($lstResult);
    $toIndex = ($x + NUMBER_RESULT_PER_PAGE > $total_found) ? ($total_found - $x) : NUMBER_RESULT_PER_PAGE;
    $time_elapsed = round(microtime(true) - (float)$time_start, 4);
?>
    <div class="page">
        <span id="showRersultTime">
            Found <?php echo $total_found . (($total_found === 1) ? ' result' : ' results'); ?> in <?php echo $time_elapsed; ?> seconds
        </span>
        <ul>
            <?php for ($i = 1; $i <= $pageTotal; $i++) {
                $purl = krs_rl_page_url($str, $rl_persist, $rl_is_filter, $rl_ftype, $rl_fval, $i);
            ?>
                <li><a <?php echo ($i == $p) ? 'class="xPage"' : ''; ?> href="<?php echo krs_rl_h($purl); ?>"><?php echo $i; ?></a></li>
                <?php if ($i != $pageTotal) { ?><li>/</li><?php } ?>
            <?php } ?>
        </ul>
        <div class="clear"></div>
    </div>
    <hr />
<?php
    for ($i = 0; $i < $toIndex; $i++, $x++) {
        $doc = $lstResult[$x];
        $doc_id = (int)$doc['idDocument'];
        $doc_title = isset($doc['title']) ? (string)$doc['title'] : '';
        $doc_cover = isset($doc['file_name_cover']) ? (string)$doc['file_name_cover'] : '';
        $doc_desc = isset($doc['description']) ? (string)$doc['description'] : '';
        $doc_lang = isset($doc['language']) ? (string)$doc['language'] : '';
        $doc_date = isset($doc['date_published']) ? (string)$doc['date_published'] : '';
        $doc_type = isset($doc['idType']) ? $doc['idType'] : 0;
        $doc_rating = isset($doc['rating']) ? (float)$doc['rating'] : 0.0;
        $doc_rank = isset($doc['rank']) ? (float)$doc['rank'] : null;
        $doc_s1 = isset($doc['stage1_rank']) ? (float)$doc['stage1_rank'] : null;
        $doc_stage = isset($doc['rank_stage']) ? (int)$doc['rank_stage'] : 1;
        $pub_info = returnPublisher($doc_id);
        $pub_name = (is_array($pub_info) && isset($pub_info['name'])) ? (string)$pub_info['name'] : '';
?>
        <article class="eachResult">
            <div class="result_info_left">
                <a class="btnAdd" href="#" title="Add"><img src="src/img/imStarAdd.png" alt="Add" /></a>
                <img class="imgCover" src="image/<?php echo krs_rl_h($doc_cover); ?>" alt="<?php echo krs_rl_h($doc_title); ?>" width="94" height="117" />
            </div>
            <div class="result_info_right">
             <h3><?php echo krs_rl_h($doc_title); ?></h3>
                <img class="result_imgExtension" src="src/img/exntension/imgPDF.png" alt="PDF" />
                <span class="spanRank">
                    <?php
                    if ($doc_rank !== null) {
                        echo ($doc_stage === 2 ? 'STAGE 2 RANK ' : 'RANK ') . round($doc_rank, 3);
                        if ($doc_stage === 2 && $doc_s1 !== null) {
                            echo ' <small>(S1: ' . round($doc_s1, 3) . ')</small>';
                        }
                    }
                    ?>
                </span>
<!--                <p class="result_author"><?php echo krs_rl_h(returnAuthorName($doc_id)); ?></p>
                <p class="result_date"><?php echo krs_rl_h(returnPublishYear($doc_date)); ?></p>
                <p class="result_content"><?php echo krs_rl_h(krs_rl_excerpt($doc_desc, 420)); ?></p>-->
                <div class="ratingStar">
                    <form>
                        <?php
                        $posStar = (int)round($doc_rating * 2);
                        $valueRate = 0.5;
                        for ($start = 1; $start <= 10; $start++, $valueRate += 0.5) {
                        ?>
                            <input name="adv_<?php echo $doc_id; ?>" type="radio" class="starIMG {split:2}" value="<?php echo $valueRate; ?>" <?php if ($start === $posStar) echo 'checked="checked"'; ?> />
                        <?php } ?>
                    </form>
                </div>
            </div>
            <div class="clear"></div>

            <!-- Hover Preview -->
            <div class="messageBox">
                <div id="titleMessage"><img class="close" src="src/img/iconClose.png" title="Close" /></div>
                <div id="contentMessage">
                    <div id="prvLeft">
                        <img src="image/<?php echo krs_rl_h($doc_cover); ?>" alt="cover" width="94" height="117" />
                    </div>
                    <div id="prvRight">
                        <table>
                            <tr>
                                <td width="75"><p>Title</p></td>
                                <td width="480"><a href="detail.php?id=<?php echo $doc_id; ?>" title="<?php echo krs_rl_h($doc_title); ?>"><?php echo krs_rl_h($doc_title); ?></a></td>
                            </tr>
                            <tr>
                                <td><p>Description</p></td>
                                <td><?php echo krs_rl_h($doc_desc); ?></td>
                            </tr>
                            <tr>
                                <td><p>Type</p></td>
                                <td><?php echo krs_rl_h(returnTypeName($doc_type)); ?></td>
                            </tr>
                            <tr>
                                <td><p>Publisher</p></td>
                                <td><?php echo krs_rl_h($pub_name); ?></td>
                            </tr>
                            <tr>
                                <td><p>Publish Date</p></td>
                                <td><?php echo krs_rl_h($doc_date); ?></td>
                            </tr>
                            <tr>
                                <td><p>Language</p></td>
                                <td><?php echo krs_rl_h($doc_lang); ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="clear"></div>
                    <div id="prvRefernceArea">
                        <p class="detail_1" id="dtReference">Reference</p>
                        <div id="prvReference_left">
                            <ul class="reference_detail">
                                <?php returnDocument_relation($doc_id); ?>
                            </ul>
                        </div>
                        <div id="prvReference_right" class="reference_slider"></div>
                        <div class="clear"></div>
                    </div>
                </div>
            </div>
        </article>
<?php
    }
?>
    <div class="page">
        <ul>
            <?php for ($i = 1; $i <= $pageTotal; $i++) {
                $purl = krs_rl_page_url($str, $rl_persist, $rl_is_filter, $rl_ftype, $rl_fval, $i);
            ?>
                <li><a <?php echo ($i == $p) ? 'class="xPage"' : ''; ?> href="<?php echo krs_rl_h($purl); ?>"><?php echo $i; ?></a></li>
                <?php if ($i != $pageTotal) { ?><li>/</li><?php } ?>
            <?php } ?>
        </ul>
        <div class="clear"></div>
    </div>
<?php
}
?>