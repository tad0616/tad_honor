<?php

use XoopsModules\Tadtools\Utility;
use XoopsModules\Tad_honor\Update;

if (!class_exists('XoopsModules\Tadtools\Utility')) {
    require XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}
if (!class_exists('XoopsModules\Tad_honor\Update')) {
    include dirname(__DIR__) . '/preloads/autoloader.php';
}

/**
 * @param $module
 * @param $old_version
 * @return bool
 */
function xoops_module_update_tad_honor(&$module, $old_version)
{
    global $xoopsDB;

    Utility::mk_dir(XOOPS_ROOT_PATH . '/uploads/tad_honor');
    Utility::mk_dir(XOOPS_ROOT_PATH . '/uploads/tad_honor/file');
    Utility::mk_dir(XOOPS_ROOT_PATH . '/uploads/tad_honor/image');
    Utility::mk_dir(XOOPS_ROOT_PATH . '/uploads/tad_honor/image/.thumbs');

    //新增檔案欄位
    if (Update::chk_fc_tag()) {
        Update::go_fc_tag();
    }
    //補索引並放大點閱次數欄位
    Update::go_indexes();
    //列表 JSON 格式已變更，清除舊快取讓它重新產生
    $json_file = XOOPS_ROOT_PATH . '/uploads/tad_honor_data.json';
    if (is_file($json_file)) {
        unlink($json_file);
    }

    return true;
}
