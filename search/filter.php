<?php

$dummy_array = array(
    array('idType', 'date_published', 'language', 'sub_concept'),
    array('Resource type', 'Publish year', 'Language', 'Sub Concept'),
    array('returnTypeName', 'five_year_period', 'dummyFunction', 'dummyFunction'),
    array(FILTER_TYPE_AJAX, FILTER_YEAR_AJAX_UI, FILTER_LANG_AJAX, FILTER_SUB_CONCEPT_AJAX)
);

if (!function_exists('dummyFunction')) {
    function dummyFunction($lang) {
        return $lang;
    }
}

if (!function_exists('dummyAuthorName')) {
    function dummyAuthorName($idAuthor) {
        return trim(returnAuthorFilterName($idAuthor));
    }
}

$filter_base_params = array('searchInput' => $str);
if (isset($krs_persist_params) && is_array($krs_persist_params)) {
    foreach ($krs_persist_params as $pk => $pv) {
        $filter_base_params[$pk] = $pv;
    }
}

if (isset($sql_filter) && is_array($sql_filter)) {
    for ($i = 0; $i < count($sql_filter); $i++) {
        if ($sql_filter[$i] !== false && is_array($sql_filter[$i]) && count($sql_filter[$i]) > 0) {
            echo '<p class="menu_head active"> ' . htmlspecialchars($dummy_array[1][$i], ENT_QUOTES, 'UTF-8') . ' </p>';
            echo '<div class="menu_body">';
            foreach ($sql_filter[$i] as $value => $count) {
                $p_arr = $filter_base_params;
                $p_arr['filter'] = 'true';
                $p_arr['filter_type'] = $dummy_array[3][$i];
                $p_arr['filter_value'] = $value;
                $link = 'search.php?' . http_build_query($p_arr);
                $label = ($value === '') ? 'Vietnamese' : $dummy_array[2][$i]($value);
                echo '<a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">'
                    . htmlspecialchars((string)$label, ENT_QUOTES, 'UTF-8')
                    . ($count ? ' (' . (int)$count . ')' : '')
                    . '</a>';
            }
            echo '</div>';
        }
    }
}

if (isset($_SESSION['sub_concept']) && is_array($_SESSION['sub_concept']) && count($_SESSION['sub_concept']) > 0) {
    echo '<hr><p class="menu_head active">Sub concept</p>';
    echo '<div class="menu_body">';
    foreach ($_SESSION['sub_concept'] as $kp) {
        $p_arr = $filter_base_params;
        $p_arr['filter'] = 'true';
        $p_arr['filter_type'] = FILTER_SUB_CONCEPT_AJAX;
        $p_arr['filter_value'] = (int)$kp;
        $link = 'search.php?' . http_build_query($p_arr);
        $kp_label = (isset($onto) && method_exists($onto, 'id_to_keyphrase')) ? $onto->id_to_keyphrase($kp) : ('#' . (int)$kp);
        echo '<a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">*- '
            . htmlspecialchars((string)$kp_label, ENT_QUOTES, 'UTF-8')
            . '</a>';
    }
    echo '</div>';
}



?>