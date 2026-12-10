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
$nsn = Request::getArray('nsn');
$ncsn = Request::getInt('ncsn');
$json_file = XOOPS_ROOT_PATH . '/uploads/tad_honor_data.json';

switch ($op) {

    case 'import_now':
        import_now($nsn, $ncsn);
        header('location: ../index.php');
        exit;

    case 'list_tadnews':
        list_tadnews($ncsn);
        $op = 'list_tadnews';
        break;
    default:
        list_tadnews_cate();
        $op = 'tad_honor_import_tadnews';
        break;

}

/*-----------秀出結果區--------------*/
$xoopsTpl->assign('now_op', $op);
$xoopsTpl->assign('tad_honor_adm', $tad_honor_adm);
require_once __DIR__ . '/footer.php';

/*-----------功能函數區--------------*/

//列出所有 list_tadnews 資料
function list_tadnews_cate()
{
    global $xoopsDB, $xoopsTpl;

    $moduleHandler = xoops_getHandler('module');
    $ThexoopsModule = $moduleHandler->getByDirname('tadnews');

    if (!$ThexoopsModule) {
        $xoopsTpl->assign('show_error', '1');
        $xoopsTpl->assign('msg', _MA_TADHONOR_NO_TADNEWS);

        return;
    }
    $xoopsTpl->assign('show_error', '0');

    $sql = 'SELECT `ncsn`, `nc_title` FROM `' . $xoopsDB->prefix('tad_news_cate') . '` ORDER BY `ncsn`';
    $result = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    $all_cate = [];
    while (false !== ($all = $xoopsDB->fetchArray($result))) {
        $all_cate[] = $all;
    }

    $xoopsTpl->assign('all_cate', $all_cate);
}

//列出所有 list_tadnews 資料
/**
 * @param $ncsn
 */
function list_tadnews($ncsn)
{
    global $xoopsDB, $xoopsTpl;

    $sql = 'SELECT `nsn`, `news_title`, `news_content`, `uid`, `start_day`, `counter` FROM `' . $xoopsDB->prefix('tad_news') . '` WHERE `ncsn` = ? AND `enable` = 1 ORDER BY `start_day` DESC';
    $result = Utility::query($sql, 'i', [(int) $ncsn]) or Utility::web_error($sql, __FILE__, __LINE__);

    $all_content = [];
    while (false !== ($all = $xoopsDB->fetchArray($result))) {
        $all_content[] = $all;
    }

    $xoopsTpl->assign('all_content', $all_content);
    $xoopsTpl->assign('token_form', tad_honor_import_token_form());
    $xoopsTpl->assign('ncsn', (int) $ncsn);
}

//匯入
/**
 * @param $nsn_arr
 * @param $ncsn
 */
function import_now($nsn_arr, $ncsn)
{
    tad_honor_import_check_token();
    global $xoopsDB, $xoopsModuleConfig, $json_file;

    $ids = array_values(array_unique(array_filter(array_map('intval', (array) $nsn_arr))));
    if (empty($ids)) {
        return;
    }

    $honor_unit = '';
    foreach (explode(';', (string) ($xoopsModuleConfig['honor_unit'] ?? '')) as $unit) {
        $unit = trim($unit);
        if ('' !== $unit) {
            $honor_unit = $unit;
            break;
        }
    }

    //只查勾選的資料，不再把整個分類讀出來逐筆比對
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = 'SELECT `nsn`, `news_title`, `news_content`, `uid`, `start_day`, `counter` FROM `' . $xoopsDB->prefix('tad_news') . "` WHERE `ncsn` = ? AND `enable` = 1 AND `nsn` IN ({$placeholders})";
    $result = Utility::query($sql, 'i' . str_repeat('i', count($ids)), array_merge([(int) $ncsn], $ids)) or Utility::web_error($sql, __FILE__, __LINE__);

    while (false !== ($all = $xoopsDB->fetchArray($result))) {
        $honor_title = mb_substr((string) $all['news_title'], 0, 255);
        $honor_content = empty($all['news_content']) ? $honor_title : (string) $all['news_content'];
        //匯入內容同樣以 HTMLPurifier 過濾危險 HTML，再做無障礙修正
        $purified = tad_honor_purify_html($honor_content);
        $honor_content = AccessibilityFixer::of(null === $purified ? $honor_content : $purified);
        $honor_date = substr((string) $all['start_day'], 0, 10);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $honor_date)) {
            $honor_date = date('Y-m-d');
        }
        $sql = 'INSERT INTO `' . $xoopsDB->prefix('tad_honor') . '`
        (`honor_title`, `honor_date`, `honor_unit`, `honor_counter`, `honor_content`, `honor_url`, `honor_uid`)
        VALUES (?, ?, ?, ?, ?, ?, ?)';
        Utility::query($sql, 'sssissi', [$honor_title, $honor_date, $honor_unit, (int) $all['counter'], $honor_content, '', (int) $all['uid']]) or Utility::web_error($sql, __FILE__, __LINE__);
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
