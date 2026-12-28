<?php
use XoopsModules\Tadtools\MColorPicker;
use XoopsModules\Tadtools\Utility;
if (file_exists(dirname(__DIR__) . '/preloads/autoloader.php')) {
    require_once dirname(__DIR__) . '/preloads/autoloader.php';
}
if (!class_exists('XoopsModules\Tadtools\Utility')) {
    require XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}

//正規化跑馬燈選項，避免未設定時出現未定義索引，並擋下 CSS 注入
function tad_honor_marquee_options($options)
{
    $options = is_array($options) ? $options : [];
    $limit = isset($options[0]) && '' !== $options[0] ? (int) $options[0] : 6;
    $limit = max(1, min(100, $limit));

    $font_size = isset($options[1]) && is_numeric($options[1]) ? (float) $options[1] : 1.5;
    if ($font_size >= 12) {
        //舊版以 px 為單位的設定換算成 rem
        $font_size = round($font_size / 16, 2);
    } elseif ($font_size > 3) {
        $font_size = 1.5;
    }
    $font_size = max(0.75, min(3.0, $font_size));

    $bg = isset($options[2]) ? trim((string) $options[2]) : '';
    if (!preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $bg)) {
        $bg = '#f2f2ff';
    }

    $border = isset($options[3]) ? trim((string) $options[3]) : '';
    if (!preg_match('/^\d+(?:\.\d+)?(?:px|rem|em)\s+(?:solid|dashed|dotted|double)\s+(?:#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})|[a-zA-Z]+)$/', $border)) {
        $border = '1px solid #08084d';
    }

    $direction = isset($options[4]) ? trim((string) $options[4]) : 'up';
    if (!in_array($direction, ['up', 'down', 'left', 'right'], true)) {
        $direction = 'up';
    }

    $speed = isset($options[5]) && is_numeric($options[5]) ? (int) $options[5] : 15;
    $speed = max(5, min(200, $speed));

    $button_position = isset($options[6]) ? trim((string) $options[6]) : 'top';
    if (!in_array($button_position, ['top', 'left', 'right', 'top-left', 'top-right', 'bottom-left', 'bottom-right', 'none'], true)) {
        $button_position = 'top';
    }

    return [$limit, $font_size, $bg, $border, $direction, $speed, $button_position];
}

//依背景色亮度挑選對比較高的文字顏色（深色或白色），避免與佈景文字色衝突
function tad_honor_marquee_text_color(string $bg): string
{
    $hex = ltrim($bg, '#');
    if (3 === strlen($hex)) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    $hex = substr($hex, 0, 6);
    if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
        return '#1a1a1a';
    }

    //WCAG 相對亮度
    $luminance = 0;
    foreach ([0 => 0.2126, 2 => 0.7152, 4 => 0.0722] as $pos => $weight) {
        $c = hexdec(substr($hex, $pos, 2)) / 255;
        $c = $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        $luminance += $weight * $c;
    }

    //與 #1a1a1a（亮度約 0.0103）及白色比較對比值，取較高者
    $dark_contrast = ($luminance + 0.05) / (0.0103 + 0.05);
    $light_contrast = 1.05 / ($luminance + 0.05);

    return $dark_contrast >= $light_contrast ? '#1a1a1a' : '#ffffff';
}

//區塊主函式 (tad_honor_marquee)
/**
 * @param $options
 * @return mixed
 */
function tad_honor_marquee($options)
{
    global $xoopsDB, $xoTheme;

    list($limit, $font_size, $bg, $border, $direction, $speed, $button_position) = tad_honor_marquee_options($options);
    $block['options0'] = $limit;
    $block['options1'] = $font_size;
    //計入 TadMarquee 項目上下 padding（共 1.5rem），避免向上／向下捲動時文字上下被裁切
    $block['height'] = round($font_size * 1.5 + 1.5, 2);
    $block['options2'] = $bg;
    $block['text_color'] = tad_honor_marquee_text_color($bg);
    $block['options3'] = $border;
    $block['direction'] = $direction;
    $block['speed'] = $speed;
    $block['button_position'] = $button_position;

    //只取區塊需要顯示的欄位，不讀詳細內容
    $sql = 'SELECT `honor_sn`, `honor_title` FROM `' . $xoopsDB->prefix('tad_honor') . '` ORDER BY `honor_date` DESC, `honor_sn` DESC LIMIT ?';
    $result = Utility::query($sql, 'i', [$limit]) or Utility::web_error($sql, __FILE__, __LINE__);

    $content = [];
    while (false !== ($all = $xoopsDB->fetchArray($result))) {
        $all['honor_sn'] = (int) $all['honor_sn'];
        $content[] = $all;
    }
    $block['content'] = $content;

    //改用 tadtools 的 TadMarquee（純 JavaScript、無 jQuery 依賴）
    $icons = ['trophy', 'cup', 'medal', 'certificate', 'competition', 'medal2'];
    $items = [];
    foreach ($content as $i => $data) {
        $items[] = [
            'type' => 'image',
            'content' => XOOPS_URL . '/modules/tad_honor/images/' . $icons[$i % count($icons)] . '.svg',
            'alt' => '',
            'text' => $data['honor_title'],
            'link' => XOOPS_URL . '/modules/tad_honor/index.php?honor_sn=' . $data['honor_sn'],
        ];
    }
    $block['items_json'] = json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

    $xoTheme->addStylesheet('modules/tad_honor/css/module.css');
    $xoTheme->addStylesheet('modules/tadtools/tad_marquee/tad_marquee.css');
    $xoTheme->addScript('modules/tadtools/tad_marquee/tad_marquee.js');
    return $block;
}

//區塊編輯函式 (tad_honor_marquee_edit)
/**
 * @param $options
 * @return string
 */
function tad_honor_marquee_edit($options)
{
    $MColorPicker = new MColorPicker('.color-picker');
    $MColorPicker->render('bootstrap');

    list($limit, $font_size, $bg, $border, $direction, $speed, $button_position) = tad_honor_marquee_options($options);
    $bg = htmlspecialchars($bg, ENT_QUOTES, 'UTF-8');
    $border = htmlspecialchars($border, ENT_QUOTES, 'UTF-8');

    $form = "
    <style>
    .color-picker {
        width: 80%;
        display: inline-block;
    }
    </style>
    <ol class='my-form'>
        <li class='my-row'>
            <label class='my-label' for='tad-honor-marquee-limit'>" . _MB_TADHONOR_MARQUEE_OPT0 . "</label>
            <div class='my-content'>
                <input type='number' min='1' max='100' class='my-input' id='tad-honor-marquee-limit' name='options[0]' value='{$limit}' size=6>
            </div>
        </li>
        <li class='my-row'>
            <label class='my-label' for='tad-honor-marquee-size'>" . _MB_TADHONOR_MARQUEE_OPT1 . "</label>
            <div class='my-content'>
                <input type='number' min='0.75' max='3' step='0.05' class='my-input' id='tad-honor-marquee-size' name='options[1]' value='{$font_size}' size=6>rem
            </div>
        </li>
        <li class='my-row'>
            <label class='my-label' for='tad-honor-marquee-bg'>" . _MB_TADHONOR_MARQUEE_OPT2 . "</label>
            <div class='my-content'>
                <div class='input-group'>
                    <input type='text' class='my-input color-picker' data-hex='true' id='tad-honor-marquee-bg' name='options[2]' value='{$bg}' size=6>
                </div>
            </div>
        </li>
        <li class='my-row'>
            <label class='my-label' for='tad-honor-marquee-border'>" . _MB_TADHONOR_MARQUEE_OPT3 . "</label>
            <div class='my-content'>
                <input type='text' class='my-input' id='tad-honor-marquee-border' name='options[3]' value='{$border}' size=100>
            </div>
        </li>
        <li class='my-row'>
            <label class='my-label' for='tad-honor-marquee-direction'>" . _MB_TADHONOR_MARQUEE_OPT4 . "</label>
            <div class='my-content'>
                <select class='my-input' id='tad-honor-marquee-direction' name='options[4]'>
                    <option value='up'" . ('up' === $direction ? ' selected' : '') . ">" . _MB_TADHONOR_MARQUEE_DIR_UP . "</option>
                    <option value='down'" . ('down' === $direction ? ' selected' : '') . ">" . _MB_TADHONOR_MARQUEE_DIR_DOWN . "</option>
                    <option value='left'" . ('left' === $direction ? ' selected' : '') . ">" . _MB_TADHONOR_MARQUEE_DIR_LEFT . "</option>
                    <option value='right'" . ('right' === $direction ? ' selected' : '') . ">" . _MB_TADHONOR_MARQUEE_DIR_RIGHT . "</option>
                </select>
            </div>
        </li>
        <li class='my-row'>
            <label class='my-label' for='tad-honor-marquee-speed'>" . _MB_TADHONOR_MARQUEE_OPT5 . "</label>
            <div class='my-content'>
                <input type='number' min='5' max='200' step='5' class='my-input' id='tad-honor-marquee-speed' name='options[5]' value='{$speed}'>
            </div>
        </li>
        <li class='my-row'>
            <label class='my-label' for='tad-honor-marquee-button'>" . _MB_TADHONOR_MARQUEE_OPT6 . "</label>
            <div class='my-content'>
                <select class='my-input' id='tad-honor-marquee-button' name='options[6]'>
                    <option value='top'" . ('top' === $button_position ? ' selected' : '') . ">" . _MB_TADHONOR_MARQUEE_BTN_TOP . "</option>
                    <option value='left'" . ('left' === $button_position ? ' selected' : '') . ">" . _MB_TADHONOR_MARQUEE_BTN_LEFT . "</option>
                    <option value='right'" . ('right' === $button_position ? ' selected' : '') . ">" . _MB_TADHONOR_MARQUEE_BTN_RIGHT . "</option>
                    <option value='top-left'" . ('top-left' === $button_position ? ' selected' : '') . ">" . _MB_TADHONOR_MARQUEE_BTN_TOP_LEFT . "</option>
                    <option value='top-right'" . ('top-right' === $button_position ? ' selected' : '') . ">" . _MB_TADHONOR_MARQUEE_BTN_TOP_RIGHT . "</option>
                    <option value='bottom-left'" . ('bottom-left' === $button_position ? ' selected' : '') . ">" . _MB_TADHONOR_MARQUEE_BTN_BOTTOM_LEFT . "</option>
                    <option value='bottom-right'" . ('bottom-right' === $button_position ? ' selected' : '') . ">" . _MB_TADHONOR_MARQUEE_BTN_BOTTOM_RIGHT . "</option>
                    <option value='none'" . ('none' === $button_position ? ' selected' : '') . ">" . _MB_TADHONOR_MARQUEE_BTN_NONE . "</option>
                </select>
            </div>
        </li>
    </ol>";

    return $form;
}
