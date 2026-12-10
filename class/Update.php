<?php

namespace XoopsModules\Tad_honor;

/*
Update Class Definition

You may not change or alter any portion of this comment or credits of
supporting developers from this source code or any supporting source code
which is considered copyrighted (c) material of the original comment or credit
authors.

This program is distributed in the hope that it will be useful, but
WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

/**
 * Class Update
 */
class Update
{
    private static function columnExists($table, $column)
    {
        global $xoopsDB;
        $result = $xoopsDB->queryF("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
        if (!$result) {
            return false;
        }

        return (bool) $xoopsDB->fetchArray($result);
    }

    private static function indexExists($table, $index)
    {
        global $xoopsDB;
        $result = $xoopsDB->queryF("SHOW INDEX FROM `{$table}` WHERE `Key_name` = '{$index}'");
        if (!$result) {
            return false;
        }

        return (bool) $xoopsDB->fetchArray($result);
    }

    //檔案中心是否缺少 tag 等欄位
    public static function chk_fc_tag()
    {
        global $xoopsDB;
        $table = $xoopsDB->prefix('tad_honor_files_center');

        return !self::columnExists($table, 'tag')
            || !self::columnExists($table, 'upload_date')
            || !self::columnExists($table, 'uid');
    }

    //只補缺少的欄位，避免欄位已存在時整句 ALTER 失敗
    public static function go_fc_tag()
    {
        global $xoopsDB;
        $table = $xoopsDB->prefix('tad_honor_files_center');
        $columns = [
            'upload_date' => "ADD `upload_date` DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00' COMMENT '上傳時間'",
            'uid' => "ADD `uid` MEDIUMINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '上傳者'",
            'tag' => "ADD `tag` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '註記'",
        ];
        foreach ($columns as $column => $definition) {
            if (!self::columnExists($table, $column)) {
                $xoopsDB->queryF("ALTER TABLE `{$table}` {$definition}");
            }
        }
    }

    /**
     * 補上列表排序、發布者與附件查詢需要的索引，
     * 並放大點閱次數欄位（舊版 smallint 上限 65535，熱門榮譽榜會溢位）。
     * 皆先檢查再執行，可重複呼叫。
     */
    public static function go_indexes()
    {
        global $xoopsDB;
        $honor_table = $xoopsDB->prefix('tad_honor');
        $files_table = $xoopsDB->prefix('tad_honor_files_center');

        $indexes = [
            [$honor_table, 'honor_date', 'ADD INDEX `honor_date` (`honor_date`)'],
            [$honor_table, 'honor_uid', 'ADD INDEX `honor_uid` (`honor_uid`)'],
            [$files_table, 'col_name_sn', 'ADD INDEX `col_name_sn` (`col_name`(32), `col_sn`)'],
        ];
        foreach ($indexes as $index) {
            list($table, $name, $definition) = $index;
            if (!self::indexExists($table, $name)) {
                $xoopsDB->queryF("ALTER TABLE `{$table}` {$definition}");
            }
        }

        $result = $xoopsDB->queryF("SHOW COLUMNS FROM `{$honor_table}` LIKE 'honor_counter'");
        $column = $result ? $xoopsDB->fetchArray($result) : false;
        if ($column && false !== stripos((string) $column['Type'], 'smallint')) {
            $xoopsDB->queryF("ALTER TABLE `{$honor_table}` MODIFY `honor_counter` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '點閱次數'");
        }
    }
}
