<?php

require_once dirname(__FILE__) . '/../admin/config.php';

if (!defined('SQL_SELECT')) {
    define('SQL_SELECT', 'SELECT SQL_CALC_FOUND_ROWS A2.*, `type`.`name` AS type_name, `author`.`name` AS author_name '
        . 'FROM `document` AS A2 '
        . 'LEFT JOIN `type` ON A2.`idType` = `type`.`idType` '
        . 'LEFT JOIN `document_author` AS A1 ON A2.`idDocument` = A1.`idDocument` '
        . 'LEFT JOIN `author` ON `author`.`idAuthor` = A1.`idAuthor` '
        . 'WHERE ');
}

function sql_generator($strArray) {
    global $linkDatabase;

    $search_to_field = array(
        'type'        => '`type`.`name`',
        'format'      => 'A2.`format`',
        'title'       => 'A2.`title`',
        'subject'     => 'A2.`idSubject`',
        'description' => 'A2.`description`',
        'publishdate' => 'YEAR(A2.`date_published`)',
        'language'    => 'A2.`language`',
        'authorname'  => '`author`.`name`'
    );

    if (!is_array($strArray)) {
        return SQL_SELECT . '1';
    }

    $and_clauses = array();
    foreach ($strArray as $key => $value) {
        if ($key === 'lstWord' || !is_array($value) || count($value) < 2) {
            continue;
        }
        $field = $value[0];
        if (!isset($search_to_field[$field])) {
            continue;
        }

        $or_clauses = array();
        $num = count($value);
        for ($r = 1; $r < $num; $r++) {
            $raw_val = trim((string)$value[$r]);
            if ($raw_val === '') {
                continue;
            }
            $esc_val = ($linkDatabase)
                ? mysqli_real_escape_string($linkDatabase, $raw_val)
                : addslashes($raw_val);
            $or_clauses[] = "UCASE(" . $search_to_field[$field] . ") LIKE UCASE('%" . $esc_val . "%')";
        }

        if (count($or_clauses) > 0) {
            $and_clauses[] = '(' . implode(' OR ', $or_clauses) . ')';
        }
    }

    if (count($and_clauses) === 0) {
        return SQL_SELECT . '1';
    }
    return SQL_SELECT . implode(' AND ', $and_clauses);
}

function processElementName($wrd) {
    $arrayElement = array('type', 'format', 'title', 'subject', 'description', 'publishdate', 'language', 'authorname');
    $parts = explode(':', (string)$wrd, 2);
    if (count($parts) > 1 && in_array($parts[0], $arrayElement)) {
        return true;
    }
    return false;
}

function Tokenizer($str) {
    $finalArray = array('lstWord' => array());
    $trimmed = trim((string)$str);
    if ($trimmed === '') {
        return $finalArray;
    }

    $tokens = preg_split('/[\s,]+/', $trimmed);
    if (!is_array($tokens) || count($tokens) === 0) {
        return $finalArray;
    }

    $lastElement = 0;
    $open_quote = false;
    $word = '';

    foreach ($tokens as $wrd) {
        if ($wrd === '') {
            continue;
        }

        $len = strlen($wrd);
        if ($len > 0 && $wrd[0] === '"') {
            $open_quote = true;
            $wrd = substr($wrd, 1);
            $len = strlen($wrd);
        }
        if ($len > 0 && $wrd[$len - 1] === '"') {
            $open_quote = false;
            $wrd = substr($wrd, 0, $len - 1);
        }
        $wrd = str_replace('"', '', $wrd);

        if ($wrd !== '') {
            $word = ($word === '') ? $wrd : ($word . ' ' . $wrd);
        }
        if ($open_quote) {
            continue;
        }

        $word = trim($word);
        if ($word === '') {
            continue;
        }

        if (processElementName($word)) {
            $lastElement++;
            $b = explode(':', $word, 2);
            $finalArray[$lastElement] = array($b[0]);
            $val_part = isset($b[1]) ? $b[1] : '';

            if ($val_part !== '') {
                if ($val_part[0] === '"') {
                    $open_quote = true;
                    $word = str_replace('"', '', $val_part);
                    continue;
                }
                $vlen = strlen($val_part);
                if ($vlen > 0 && $val_part[$vlen - 1] === ')') {
                    $val_part = substr($val_part, 0, $vlen - 1);
                }
                $val_part = trim(str_replace('(', '', $val_part));
                if ($val_part !== '') {
                    $finalArray[$lastElement][] = $val_part;
                }
            }
        } else {
            if ($lastElement !== 0) {
                $finalArray[$lastElement][] = $word;
            } else {
                $finalArray['lstWord'][] = $word;
            }
        }

        $word = '';
    }

    // Truong hop nguoi dung mo ngoac kep nhung chua dong
    $word = trim($word);
    if ($word !== '') {
        if ($lastElement !== 0) {
            $finalArray[$lastElement][] = $word;
        } else {
            $finalArray['lstWord'][] = $word;
        }
    }

    return $finalArray;
}
?>