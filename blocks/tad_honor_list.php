<?php
use XoopsModules\Tadtools\Utility;
if (!class_exists('XoopsModules\Tadtools\Utility') && defined('XOOPS_ROOT_PATH') && file_exists(XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php')) {
    require_once XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}
if (file_exists(dirname(__DIR__) . '/preloads/autoloader.php')) {
    require_once dirname(__DIR__) . '/preloads/autoloader.php';
}
//區塊主函式 (tad_honor_list)
/**
 * @param $options
 * @return mixed
 */
function tad_honor_list($options)
{
    global $xoopsDB, $xoTheme;
    $xoTheme->addStylesheet('modules/tad_honor/css/module.css');

    //{$options[0]} : 顯示幾筆榮譽榜資料？
    $limit = isset($options[0]) ? (int) $options[0] : 10;
    $limit = max(1, min(100, $limit));
    $block['options0'] = $limit;
    //只取區塊需要顯示的欄位，不讀詳細內容
    $sql = 'SELECT `honor_sn`, `honor_title`, `honor_date` FROM `' . $xoopsDB->prefix('tad_honor') . '` ORDER BY `honor_date` DESC, `honor_sn` DESC LIMIT ?';
    $result = Utility::query($sql, 'i', [$limit]) or Utility::web_error($sql, __FILE__, __LINE__);

    $content = [];
    while (false !== ($all = $xoopsDB->fetchArray($result))) {
        $all['honor_sn'] = (int) $all['honor_sn'];
        $content[] = $all;
    }
    $block['content'] = $content;

    return $block;
}

//區塊編輯函式 (tad_honor_list_edit)
/**
 * @param $options
 * @return string
 */
function tad_honor_list_edit($options)
{
    $limit = isset($options[0]) ? max(1, min(100, (int) $options[0])) : 10;
    $form = "
    <ol class='my-form'>
        <li class='my-row'>
            <label class='my-label' for='tad-honor-list-limit'>" . _MB_TADHONOR_LIST_OPT0 . "</label>
            <div class='my-content'>
                <input type='number' min='1' max='100' class='my-input' id='tad-honor-list-limit' name='options[0]' value='{$limit}' size=6>
            </div>
        </li>
    </ol>";

    return $form;
}
