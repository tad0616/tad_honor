<?php

/**
 * @param $module
 * @return bool
 */
function xoops_module_uninstall_tad_honor(&$module)
{
    $date = date('Ymd');
    $source = XOOPS_ROOT_PATH . '/uploads/tad_honor';
    $target = XOOPS_ROOT_PATH . "/uploads/tad_honor_bak_{$date}";
    if (is_dir($source) && !file_exists($target)) {
        rename($source, $target);
    }
    $json_file = XOOPS_ROOT_PATH . '/uploads/tad_honor_data.json';
    if (is_file($json_file)) {
        unlink($json_file);
    }

    return true;
}
