<?php
use Xmf\Request;
use XoopsModules\Tadtools\AccessibilityFixer;
use XoopsModules\Tadtools\BootstrapTable;
use XoopsModules\Tadtools\CkEditor;
use XoopsModules\Tadtools\FormValidator;
use XoopsModules\Tadtools\TadUpFiles;
use XoopsModules\Tadtools\Utility;
/*-----------引入檔案區--------------*/
require_once __DIR__ . '/header.php';
$xoopsOption['template_main'] = 'tad_honor_index.tpl';
require_once XOOPS_ROOT_PATH . '/header.php';
require_once __DIR__ . '/include/functions.php';
$json_file = XOOPS_ROOT_PATH . '/uploads/tad_honor_data.json';
/*-----------執行動作判斷區----------*/
$op = Request::getString('op');
$honor_sn = Request::getInt('honor_sn');
$files_sn = Request::getInt('files_sn');

switch ($op) {

    //新增資料
    case 'insert_tad_honor':
        $honor_sn = insert_tad_honor();
        header("location: index.php?honor_sn={$honor_sn}");
        exit;

    //更新資料
    case 'update_tad_honor':
        update_tad_honor($honor_sn);
        header("location: index.php?honor_sn={$honor_sn}");
        exit;

    case 'tad_honor_form':
        tad_honor_form($honor_sn);
        break;

    case 'delete_tad_honor':
        delete_tad_honor($honor_sn);
        header('location: index.php');
        exit;

    //下載檔案
    case 'tufdl':
        $TadUpFiles = new TadUpFiles('tad_honor');
        $TadUpFiles->add_file_counter($files_sn);
        exit;

    default:
        if (empty($honor_sn)) {
            list_tad_honor();
            $op = 'list_tad_honor';
        } else {
            show_one_tad_honor($honor_sn);
            $op = 'show_one_tad_honor';
        }
        break;

}

/*-----------秀出結果區--------------*/
$xoopsTpl->assign('now_op', $op);
$xoopsTpl->assign('tad_honor_adm', $tad_honor_adm);
$xoopsTpl->assign('toolbar', Utility::toolbar_bootstrap($interface_menu, false, $interface_icon));
$xoopsTpl->assign('show_confetti', $xoopsModuleConfig['show_confetti'] ?? 0);
$xoTheme->addStylesheet('modules/' . $xoopsModule->getVar('dirname') . '/css/module.css');
require_once XOOPS_ROOT_PATH . '/footer.php';

/*-----------功能函數區--------------*/

//目前使用者是否有發布權限（管理員亦包含在內）
function tad_honor_can_post()
{
    global $tad_honor_adm;

    return !empty($tad_honor_adm) || Utility::power_chk('tad_honor_post', 1);
}

//目前使用者是否可編輯／刪除某筆資料（管理員，或具發布權限的原發布者）
function tad_honor_can_manage($honor_uid)
{
    global $xoopsUser, $tad_honor_adm;

    if (!empty($tad_honor_adm)) {
        return true;
    }
    $uid = $xoopsUser ? (int) $xoopsUser->uid() : 0;

    return $uid > 0 && $uid === (int) $honor_uid && Utility::power_chk('tad_honor_post', 1);
}

//安全地清除列表 JSON 快取（檔案不存在時不產生警告）
function tad_honor_clear_json_cache()
{
    global $json_file;

    if (!empty($json_file) && is_file($json_file)) {
        unlink($json_file);
    }
}

//僅允許 http/https 連結，避免 javascript: 等危險協定被寫入 href
function tad_honor_valid_url($url)
{
    $url = trim((string) $url);
    if ('' === $url) {
        return '';
    }
    if (!preg_match('#^https?://[^\s<>\'"]+$#i', $url)) {
        return null;
    }

    return $url;
}

//讀取並驗證表單輸入，避免未定義索引、超長欄位與不合法日期／連結
function tad_honor_get_input()
{
    $honor_title = trim(Request::getString('honor_title', '', 'POST'));
    $honor_date = trim(Request::getString('honor_date', '', 'POST'));
    $honor_unit = trim(Request::getString('honor_unit', '', 'POST'));
    //富文字內容需保留 HTML，使用 getText（getString 會剝除標籤），再以 HTMLPurifier 過濾危險內容
    $raw_content = Request::getText('honor_content', '', 'POST');
    $purified = tad_honor_purify_html($raw_content);
    $honor_content = AccessibilityFixer::of(null === $purified ? $raw_content : $purified);
    $honor_url = tad_honor_valid_url(Request::getString('honor_url', '', 'POST'));

    //驗證失敗時回到原本的表單（編輯時保留流水號）
    $honor_sn = Request::getInt('honor_sn', 0, 'POST');
    $form_url = 'index.php?op=tad_honor_form' . ($honor_sn > 0 ? "&honor_sn={$honor_sn}" : '');
    if ('' === $honor_title) {
        redirect_header($form_url, 3, _MD_TADHONOR_TITLE_REQUIRED);
    }
    $date = DateTime::createFromFormat('Y-m-d', $honor_date);
    if (false === $date || $date->format('Y-m-d') !== $honor_date) {
        redirect_header($form_url, 3, _MD_TADHONOR_INVALID_DATE);
    }
    if (null === $honor_url) {
        redirect_header($form_url, 3, _MD_TADHONOR_INVALID_URL);
    }

    return [
        'honor_title' => mb_substr($honor_title, 0, 255),
        'honor_date' => $honor_date,
        'honor_unit' => mb_substr($honor_unit, 0, 255),
        'honor_content' => $honor_content,
        'honor_url' => mb_substr($honor_url, 0, 255),
    ];
}

//XOOPS表單安全檢查：狀態變更操作只接受 POST 並驗證 Token，不因伺服器位址而跳過
function tad_honor_check_token()
{
    if ('POST' !== ($_SERVER['REQUEST_METHOD'] ?? '') || !$GLOBALS['xoopsSecurity']->check()) {
        $error = implode('<br>', $GLOBALS['xoopsSecurity']->getErrors());
        redirect_header('index.php', 3, $error);
    }
}

//產生表單 Token 隱藏欄位（表單、刪除確認共用）
function tad_honor_token_form()
{
    require_once XOOPS_ROOT_PATH . '/class/xoopsformloader.php';
    $token = new \XoopsFormHiddenToken();

    return $token->render();
}

//以流水號秀出某筆tad_honor資料內容
/**
 * @param int $honor_sn
 */
function show_one_tad_honor($honor_sn = 0)
{
    global $xoopsTpl, $xoopsUser, $tad_honor_adm;

    $honor_sn = (int) $honor_sn;
    if (empty($honor_sn)) {
        return;
    }

    $all = get_tad_honor($honor_sn);
    if (empty($all)) {
        redirect_header('index.php', 3, _MD_TADHONOR_NOT_FOUND);
    }

    $myts = \MyTextSanitizer::getInstance();
    $honor_title = $myts->htmlSpecialChars($all['honor_title']);
    $honor_date = $myts->htmlSpecialChars($all['honor_date']);
    $honor_unit = $myts->htmlSpecialChars($all['honor_unit']);
    //輸出前再過濾一次，涵蓋過濾機制上線前的舊資料與匯入資料；
    //沒有 HTMLPurifier 時改為跳脫輸出，不輸出未過濾的 HTML
    $purified = tad_honor_purify_html($myts->displayTarea($all['honor_content'], 1, 1, 0, 1, 0));
    $honor_content = null === $purified ? nl2br($myts->htmlSpecialChars((string) $all['honor_content'])) : $purified;
    $honor_url = $myts->htmlSpecialChars(tad_honor_valid_url($all['honor_url']) ?? '');
    $honor_uid = (int) $all['honor_uid'];

    //計數器欄位值 +1，並顯示加一後的值
    add_tad_honor_counter($honor_sn);
    $honor_counter = (int) $all['honor_counter'] + 1;

    //將 uid 編號轉換成使用者姓名（或帳號）
    $uid_name = \XoopsUser::getUnameFromId($honor_uid, 1);
    if (empty($uid_name)) {
        $uid_name = \XoopsUser::getUnameFromId($honor_uid, 0);
    }
    $uid_name = $myts->htmlSpecialChars((string) $uid_name);

    $TadUpFiles = new TadUpFiles('tad_honor');
    $TadUpFiles->set_col('honor_sn', $honor_sn);
    $show_honor_sn_files = $TadUpFiles->show_files('up_honor_sn', true, 'thumb', true);

    $can_post = tad_honor_can_post();
    $can_manage = tad_honor_can_manage($honor_uid);
    if ($can_manage) {
        $xoopsTpl->assign('token_form', tad_honor_token_form());
    }

    $xoopsTpl->assign('show_honor_sn_files', $show_honor_sn_files);
    $xoopsTpl->assign('honor_sn', $honor_sn);
    $xoopsTpl->assign('honor_title', $honor_title);
    $xoopsTpl->assign('honor_title_link', "<a href='index.php?honor_sn={$honor_sn}'>{$honor_title}</a>");
    $xoopsTpl->assign('honor_date', $honor_date);
    $xoopsTpl->assign('honor_unit', $honor_unit);
    $xoopsTpl->assign('honor_counter', $honor_counter);
    $xoopsTpl->assign('honor_content', $honor_content);
    $xoopsTpl->assign('honor_url', $honor_url);
    $xoopsTpl->assign('honor_uid', $honor_uid);
    $xoopsTpl->assign('uid_name', $uid_name);
    $xoopsTpl->assign('lang_views_info', sprintf(_MD_TADHONOR_HONOR_VIEWS_INFO, $honor_unit, $uid_name, $honor_date, $honor_counter));
    $xoopsTpl->assign('now_op', 'show_one_tad_honor');
    $xoopsTpl->assign('uid', $xoopsUser ? (int) $xoopsUser->uid() : 0);
    $xoopsTpl->assign('post_power', $can_post);
    $xoopsTpl->assign('can_manage', $can_manage);
}

//新增tad_honor計數器
/**
 * @param int $honor_sn
 */
function add_tad_honor_counter($honor_sn = 0)
{
    global $xoopsDB;
    $honor_sn = (int) $honor_sn;
    if (empty($honor_sn)) {
        return;
    }
    $sql = 'UPDATE `' . $xoopsDB->prefix('tad_honor') . '` SET `honor_counter` = `honor_counter` + 1 WHERE `honor_sn` = ?';
    Utility::query($sql, 'i', [$honor_sn]) or Utility::web_error($sql, __FILE__, __LINE__);
}

//刪除tad_honor某筆資料資料
/**
 * @param int $honor_sn
 */
function delete_tad_honor($honor_sn = 0)
{
    global $xoopsDB;
    $honor_sn = (int) $honor_sn;
    if (empty($honor_sn)) {
        return;
    }
    $all = get_tad_honor($honor_sn);
    if (empty($all)) {
        return;
    }
    if (!tad_honor_can_manage($all['honor_uid'])) {
        redirect_header('index.php', 3, _TAD_PERMISSION_DENIED);
    }
    //刪除只接受 POST + Token，避免 GET 連結或跨站請求觸發
    tad_honor_check_token();
    $sql = 'DELETE FROM `' . $xoopsDB->prefix('tad_honor') . '` WHERE `honor_sn` = ?';
    Utility::query($sql, 'i', [$honor_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

    $TadUpFiles = new TadUpFiles('tad_honor');
    $TadUpFiles->set_col('honor_sn', $honor_sn);
    $TadUpFiles->del_files();
    tad_honor_clear_json_cache();
}

//列出所有tad_honor資料
function list_tad_honor()
{
    global $xoopsTpl, $xoopsUser, $json_file;
    if (!is_file($json_file)) {
        mk_tad_honor_json();
    }

    $can_post = tad_honor_can_post();
    if ($can_post) {
        $xoopsTpl->assign('token_form', tad_honor_token_form());
    }

    $xoopsTpl->assign('post_power', $can_post);
    $xoopsTpl->assign('uid', $xoopsUser ? (int) $xoopsUser->uid() : 0);
    //快取更新後讓瀏覽器抓新版 JSON，避免看到舊列表
    $xoopsTpl->assign('json_version', is_file($json_file) ? filemtime($json_file) : time());
    //列表未用到編輯／凍結欄位／sticky header，不載入這些擴充以減少資源
    BootstrapTable::render(false, false, false);
}

/**
 * 產生列表用 JSON 快取。
 *
 * 快取是所有訪客共用的，因此只放公開欄位：
 * 不放詳細內容（大幅縮小檔案）、不放依個人權限而異的操作按鈕
 * （舊版會把產生快取當下使用者的編輯／刪除按鈕洩漏給所有人，
 * 或反過來讓管理員看不到按鈕），按鈕改由樣板依目前使用者即時產生。
 */
function mk_tad_honor_json()
{
    global $xoopsDB, $json_file;

    $myts = \MyTextSanitizer::getInstance();

    //一次查出哪些榮譽榜有附件，避免逐筆呼叫 show_files 造成 N+1 查詢
    $has_files = [];
    $sql = 'SELECT DISTINCT `col_sn` FROM `' . $xoopsDB->prefix('tad_honor_files_center') . '` WHERE `col_name` = ?';
    $result = Utility::query($sql, 's', ['honor_sn']) or Utility::web_error($sql, __FILE__, __LINE__);
    while (false !== ($row = $xoopsDB->fetchArray($result))) {
        $has_files[(int) $row['col_sn']] = true;
    }

    $TadUpFiles = new TadUpFiles('tad_honor');
    if (method_exists($TadUpFiles, 'set_fancybox')) {
        $TadUpFiles->set_fancybox(false);
    }
    if (property_exists($TadUpFiles, 'showDownloadFileJs')) {
        //下載 JS 由列表樣板統一提供一份，不重複寫入每一列的 JSON
        $TadUpFiles->showDownloadFileJs = false;
    }

    $sql = 'SELECT `honor_sn`, `honor_title`, `honor_date`, `honor_unit`, `honor_uid` FROM `' . $xoopsDB->prefix('tad_honor') . '` ORDER BY `honor_date` DESC, `honor_sn` DESC';
    $result = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    $all_content = [];
    while (false !== ($honor = $xoopsDB->fetchArray($result))) {
        $honor_sn = (int) $honor['honor_sn'];
        $list_file = '';
        if (isset($has_files[$honor_sn])) {
            $TadUpFiles->set_col('honor_sn', $honor_sn);
            $list_file = (string) $TadUpFiles->show_files('up_honor_sn', true, 'small', true, false, null, null, false);
        }
        $honor_title = $myts->htmlSpecialChars($honor['honor_title']);
        $all_content[] = [
            'honor_sn' => $honor_sn,
            'honor_title' => $honor_title,
            'honor_date' => $myts->htmlSpecialChars($honor['honor_date']),
            'honor_unit' => $myts->htmlSpecialChars($honor['honor_unit']),
            'honor_uid' => (int) $honor['honor_uid'],
            'honor_title_link' => "<a href='" . XOOPS_URL . "/modules/tad_honor/index.php?honor_sn={$honor_sn}'>{$honor_title}</a>{$list_file}",
        ];
    }

    $json = json_encode($all_content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (false !== $json) {
        //先寫暫存檔再 rename，避免讀取端讀到寫一半的 JSON
        $tmp_file = $json_file . '.' . getmypid() . '.tmp';
        if (false !== file_put_contents($tmp_file, $json, LOCK_EX)) {
            rename($tmp_file, $json_file);
        }
    }

    return $all_content;
}

//更新tad_honor某一筆資料
/**
 * @param int $honor_sn
 * @return int
 */
function update_tad_honor($honor_sn = 0)
{
    global $xoopsDB;
    $honor_sn = (int) $honor_sn;

    $all = get_tad_honor($honor_sn);
    if (empty($all)) {
        redirect_header('index.php', 3, _MD_TADHONOR_NOT_FOUND);
    }
    if (!tad_honor_can_manage($all['honor_uid'])) {
        redirect_header('index.php', 3, _TAD_PERMISSION_DENIED);
    }
    tad_honor_check_token();
    $input = tad_honor_get_input();

    //保留原發布者，不因管理員編輯而被改成編輯者
    $sql = 'UPDATE `' . $xoopsDB->prefix('tad_honor') . '` SET
    `honor_title` = ?,
    `honor_date` = ?,
    `honor_unit` = ?,
    `honor_content` = ?,
    `honor_url` = ?
    WHERE `honor_sn` = ?';
    Utility::query($sql, 'sssssi', [$input['honor_title'], $input['honor_date'], $input['honor_unit'], $input['honor_content'], $input['honor_url'], $honor_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

    $TadUpFiles = new TadUpFiles('tad_honor');
    $TadUpFiles->set_col('honor_sn', $honor_sn);
    $TadUpFiles->upload_file('up_honor_sn', '', '', '', '', true, false);
    tad_honor_clear_json_cache();

    return $honor_sn;
}

//新增資料到tad_honor中
/**
 * @return int
 */
function insert_tad_honor()
{
    global $xoopsDB, $xoopsUser;

    if (!tad_honor_can_post()) {
        redirect_header('index.php', 3, _TAD_PERMISSION_DENIED);
    }
    tad_honor_check_token();
    $input = tad_honor_get_input();
    $uid = $xoopsUser ? (int) $xoopsUser->uid() : 0;

    $sql = 'INSERT INTO `' . $xoopsDB->prefix('tad_honor') . '` (`honor_title`, `honor_date`, `honor_unit`, `honor_counter`, `honor_content`, `honor_url`, `honor_uid`) VALUES (?, ?, ?, 0, ?, ?, ?)';
    Utility::query($sql, 'sssssi', [$input['honor_title'], $input['honor_date'], $input['honor_unit'], $input['honor_content'], $input['honor_url'], $uid]) or Utility::web_error($sql, __FILE__, __LINE__);

    //取得最後新增資料的流水編號
    $honor_sn = (int) $xoopsDB->getInsertId();

    $TadUpFiles = new TadUpFiles('tad_honor');
    $TadUpFiles->set_col('honor_sn', $honor_sn);
    $TadUpFiles->upload_file('up_honor_sn', '', '', '', '', true, false);
    tad_honor_clear_json_cache();

    return $honor_sn;
}

//tad_honor編輯表單
function tad_honor_form($honor_sn = 0)
{
    global $xoopsTpl, $xoopsModuleConfig, $xoopsUser;

    $honor_sn = (int) $honor_sn;
    $DBV = [];
    if (!empty($honor_sn)) {
        $DBV = get_tad_honor($honor_sn);
        if (empty($DBV)) {
            redirect_header('index.php', 3, _MD_TADHONOR_NOT_FOUND);
        }
        if (!tad_honor_can_manage($DBV['honor_uid'])) {
            redirect_header('index.php', 3, _TAD_PERMISSION_DENIED);
        }
    } elseif (!tad_honor_can_post()) {
        redirect_header('index.php', 3, _TAD_PERMISSION_DENIED);
    }

    $honor_title = $DBV['honor_title'] ?? '';
    $honor_date = $DBV['honor_date'] ?? date('Y-m-d');
    $honor_unit = $DBV['honor_unit'] ?? '';
    $honor_content = $DBV['honor_content'] ?? '';
    //舊資料送進編輯器前也先過濾（CkEditor 只跳脫 &，未過濾的 HTML 可能跳出 textarea）
    $purified = tad_honor_purify_html($honor_content);
    if (null !== $purified) {
        $honor_content = $purified;
    }
    $honor_url = $DBV['honor_url'] ?? '';
    $honor_uid = isset($DBV['honor_uid']) ? (int) $DBV['honor_uid'] : ($xoopsUser ? (int) $xoopsUser->uid() : 0);

    $xoopsTpl->assign('honor_sn', $honor_sn);
    $xoopsTpl->assign('honor_title', $honor_title);
    $xoopsTpl->assign('honor_date', $honor_date);
    $xoopsTpl->assign('honor_unit', $honor_unit);
    $xoopsTpl->assign('honor_counter', isset($DBV['honor_counter']) ? (int) $DBV['honor_counter'] : 0);
    $xoopsTpl->assign('honor_content', $honor_content);
    $xoopsTpl->assign('honor_url', $honor_url);
    $xoopsTpl->assign('honor_uid', $honor_uid);

    $unit_array = [];
    foreach (explode(';', (string) ($xoopsModuleConfig['honor_unit'] ?? '')) as $unit) {
        $unit = trim($unit);
        if ('' !== $unit) {
            $unit_array[] = ['name' => $unit];
        }
    }
    //舊資料的單位若已不在設定清單中，仍保留為選項，避免編輯時被默默改掉
    if ('' !== $honor_unit && !in_array($honor_unit, array_column($unit_array, 'name'), true)) {
        $unit_array[] = ['name' => $honor_unit];
    }
    $xoopsTpl->assign('unit_array', $unit_array);

    $op = empty($honor_sn) ? 'insert_tad_honor' : 'update_tad_honor';

    $FormValidator = new FormValidator('#myForm', true);
    $FormValidator->render();

    //詳細內容
    $CkEditor = new CkEditor('tad_honor', 'honor_content', $honor_content);
    $CkEditor->setHeight(250);
    $editor = $CkEditor->render();
    $xoopsTpl->assign('honor_content_editor', $editor);

    $TadUpFiles = new TadUpFiles('tad_honor');
    $TadUpFiles->set_col('honor_sn', $honor_sn);
    $up_honor_sn_form = $TadUpFiles->upform(true, 'up_honor_sn', '');
    $xoopsTpl->assign('up_honor_sn_form', $up_honor_sn_form);

    //加入Token安全機制
    $xoopsTpl->assign('token_form', tad_honor_token_form());
    $xoopsTpl->assign('now_op', 'tad_honor_form');
    $xoopsTpl->assign('next_op', $op);
}

//以流水號取得某筆tad_honor資料
/**
 * @param int $honor_sn
 * @return array
 */
function get_tad_honor($honor_sn = 0)
{
    global $xoopsDB;
    $honor_sn = (int) $honor_sn;
    if (empty($honor_sn)) {
        return [];
    }
    $sql = 'SELECT * FROM `' . $xoopsDB->prefix('tad_honor') . '` WHERE `honor_sn` = ?';
    $result = Utility::query($sql, 'i', [$honor_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

    $data = $xoopsDB->fetchArray($result);

    return is_array($data) ? $data : [];
}
