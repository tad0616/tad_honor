<?php
//榮譽榜搜尋程式
/**
 * @param $queryarray
 * @param $andor
 * @param $limit
 * @param $offset
 * @param $userid
 * @return array
 */
function tad_honor_search($queryarray, $andor, $limit, $offset, $userid)
{
    global $xoopsDB;

    $andor = ('OR' === strtoupper((string) $andor)) ? 'OR' : 'AND';
    $limit = max(0, (int) $limit);
    $offset = max(0, (int) $offset);
    $userid = (int) $userid;

    $terms = [];
    if (is_array($queryarray)) {
        foreach ($queryarray as $v) {
            $v = trim((string) $v);
            if ('' !== $v) {
                //跳脫 LIKE 萬用字元，讓 % 與 _ 以字面搜尋
                $terms[] = $xoopsDB->escape(addcslashes($v, '%_\\'));
            }
        }
    }

    $sql = 'SELECT `honor_sn`, `honor_title`, `honor_date`, `honor_uid` FROM `' . $xoopsDB->prefix('tad_honor') . '` WHERE 1';
    if (0 !== $userid) {
        $sql .= ' AND `honor_uid` = ' . $userid;
    }
    if (!empty($terms)) {
        $groups = [];
        foreach ($terms as $term) {
            $groups[] = "(`honor_title` LIKE '%{$term}%' OR `honor_unit` LIKE '%{$term}%' OR `honor_content` LIKE '%{$term}%')";
        }
        $sql .= ' AND (' . implode(" {$andor} ", $groups) . ')';
    }
    $sql .= ' ORDER BY `honor_date` DESC, `honor_sn` DESC';
    $result = $xoopsDB->query($sql, $limit, $offset);
    $ret = [];
    if (!$result) {
        return $ret;
    }
    while (false !== ($myrow = $xoopsDB->fetchArray($result))) {
        $time = strtotime((string) $myrow['honor_date']);
        $ret[] = [
            'image' => 'images/coins.png',
            'link' => 'index.php?honor_sn=' . (int) $myrow['honor_sn'],
            'title' => $myrow['honor_title'],
            'time' => false === $time ? 0 : $time,
            'uid' => (int) $myrow['honor_uid'],
        ];
    }

    return $ret;
}
