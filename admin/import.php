<?php
use Xmf\Request;
use XoopsModules\Tadtools\AccessibilityFixer;
use XoopsModules\Tadtools\Utility;
/*-----------引入檔案區--------------*/
$xoopsOption['template_main'] = 'tad_honor_admin.tpl';
require_once __DIR__ . '/header.php';
require_once dirname(__DIR__) . '/include/functions.php';

/*-----------執行動作判斷區----------*/
$op = Request::getString('op');
$honor_sn = Request::getArray('honor_sn');
$json_file = XOOPS_ROOT_PATH . '/uploads/tad_honor_data.json';
switch ($op) {

    case 'import_now':
        import_now($honor_sn);
        header('location: ../index.php');
        exit;

    default:
        list_fred_honorboard();
        $op = 'tad_honor_import';
        break;

}

/*-----------秀出結果區--------------*/
$xoopsTpl->assign('now_op', $op);
$xoopsTpl->assign('tad_honor_adm', $tad_honor_adm);
require_once __DIR__ . '/footer.php';

/*-----------功能函數區--------------*/

//列出所有 list_fred_honorboard 資料
function list_fred_honorboard()
{
    global $xoopsDB, $xoopsTpl;

    $moduleHandler = xoops_getHandler('module');
    $ThexoopsModule = $moduleHandler->getByDirname('fred_honorboard');

    if (!$ThexoopsModule) {
        $xoopsTpl->assign('show_error', '1');
        $xoopsTpl->assign('msg', _MA_TADHONOR_NO_FRED);

        return;
    }
    $xoopsTpl->assign('show_error', '0');

    //只取列表需要的欄位，並直接帶出部門名稱（舊版只顯示部門編號）
    $sql = 'SELECT h.`honor_sn`, h.`honor_person`, h.`honor_title`, h.`honor_content`, h.`write_department`, h.`write_date`, h.`click`, d.`department_name`
        FROM `' . $xoopsDB->prefix('fred_honorboard') . '` AS h
        LEFT JOIN `' . $xoopsDB->prefix('fred_honorboard_department') . '` AS d ON d.`department_sn` = h.`write_department`
        ORDER BY h.`write_date` DESC';
    $result = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    $all_content = [];
    while (false !== ($all = $xoopsDB->fetchArray($result))) {
        if (!empty($all['department_name'])) {
            $all['write_department'] = $all['department_name'];
        }
        unset($all['department_name']);
        $all_content[] = $all;
    }

    $xoopsTpl->assign('all_content', $all_content);
    $xoopsTpl->assign('token_form', tad_honor_import_token_form());
}

//匯入
/**
 * @param array $honor_arr
 */
function import_now($honor_arr = [])
{
    tad_honor_import_check_token();
    global $xoopsDB, $xoopsUser, $xoopsModule, $json_file;
    $uid = $xoopsUser ? (int) $xoopsUser->uid() : 0;

    $ids = array_values(array_unique(array_filter(array_map('intval', (array) $honor_arr))));
    if (empty($ids)) {
        return;
    }

    $dep = [];
    $sql = 'SELECT `department_sn`, `department_name` FROM `' . $xoopsDB->prefix('fred_honorboard_department') . '`';
    $result = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);
    while (list($department_sn, $department_name) = $xoopsDB->fetchRow($result)) {
        $dep[(int) $department_sn] = $department_name;
    }

    //只查勾選的資料，不再把整張表讀出來逐筆比對
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = 'SELECT `honor_sn`, `honor_title`, `honor_content`, `write_department`, `write_date`, `click` FROM `' . $xoopsDB->prefix('fred_honorboard') . "` WHERE `honor_sn` IN ({$placeholders})";
    $result = Utility::query($sql, str_repeat('i', count($ids)), $ids) or Utility::web_error($sql, __FILE__, __LINE__);

    while (false !== ($all = $xoopsDB->fetchArray($result))) {
        $honor_title = mb_substr((string) $all['honor_title'], 0, 255);
        $honor_content = empty($all['honor_content']) ? $honor_title : (string) $all['honor_content'];
        //匯入內容同樣以 HTMLPurifier 過濾危險 HTML，再做無障礙修正
        $purified = tad_honor_purify_html($honor_content);
        $honor_content = AccessibilityFixer::of(null === $purified ? $honor_content : $purified);
        $write_department = $dep[(int) $all['write_department']] ?? (string) $all['write_department'];
        $write_date = substr((string) $all['write_date'], 0, 10);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $write_date)) {
            $write_date = date('Y-m-d');
        }
        $click = (int) $all['click'];

        $sql = 'INSERT INTO `' . $xoopsDB->prefix('tad_honor') . '`
        (`honor_title`, `honor_date`, `honor_unit`, `honor_counter`, `honor_content`, `honor_url`, `honor_uid`)
        VALUES (?, ?, ?, ?, ?, ?, ?)';
        Utility::query($sql, 'sssissi', [$honor_title, $write_date, mb_substr($write_department, 0, 255), $click, $honor_content, '', $uid]) or Utility::web_error($sql, __FILE__, __LINE__);
    }

    if (!empty($dep)) {
        //限定本模組的設定，避免改到其他模組同名的 conf_name
        $conf_value = implode(';', $dep);
        $sql = 'UPDATE `' . $xoopsDB->prefix('config') . '` SET `conf_value` = ? WHERE `conf_name` = ? AND `conf_modid` = ?';
        Utility::query($sql, 'ssi', [$conf_value, 'honor_unit', (int) $xoopsModule->getVar('mid')]) or Utility::web_error($sql, __FILE__, __LINE__);
    }
    if (is_file($json_file)) {
        unlink($json_file);
    }
}

//匯入為狀態變更操作：只接受 POST 並驗證 XOOPS Token
function tad_honor_import_check_token()
{
    if ('POST' !== ($_SERVER['REQUEST_METHOD'] ?? '') || !$GLOBALS['xoopsSecurity']->check()) {
        $error = implode('<br>', $GLOBALS['xoopsSecurity']->getErrors());
        redirect_header('index.php', 3, $error);
    }
}

function tad_honor_import_token_form()
{
    require_once XOOPS_ROOT_PATH . '/class/xoopsformloader.php';
    $token = new \XoopsFormHiddenToken();

    return $token->render();
}
