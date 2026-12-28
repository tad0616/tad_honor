<?php
use XoopsModules\Tadtools\TadFiles;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');
if (file_exists(dirname(__DIR__) . '/preloads/autoloader.php')) {
    require_once dirname(__DIR__) . '/preloads/autoloader.php';
}
/**
 * 附件工具，TadTools 版本不足時提示升級
 *
 * @return TadFiles
 */
function tad_honor_files()
{
    if (!class_exists(TadFiles::class)) {
        $autoloader = XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
        if (is_file($autoloader)) {
            require $autoloader;
        }
    }
    if (!class_exists(TadFiles::class)) {
        xoops_loadLanguage('main', 'tad_honor');
        redirect_header(XOOPS_URL . '/', 5, _MD_TADHONOR_NEED_TADTOOLS);
    }

    return TadFiles::module('tad_honor');
}

/**
 * 清理富文字 HTML，移除 script、事件屬性、javascript: 等危險內容
 *
 * 1. 有 HTMLPurifier（XOOPS 2.7.x 的 xoops_lib/vendor 內含）時用 HTMLPurifier 允許清單
 * 2. 沒有時（部分 XOOPS 2.5.x）改用 Xmf\FilterInput 白名單：只保留基本排版標籤與屬性，
 *    內嵌 iframe、<style> 標籤等會被移除；style 屬性只保留文字顏色、大小、字型等排版 CSS
 * 3. 兩者都沒有時回傳 null，由呼叫端決定替代處理（輸出時改為跳脫），不輸出未過濾的 HTML
 *
 * @param string|null $html
 * @return string|null
 */
function tad_honor_purify_html(?string $html = null)
{
    static $purifier = null;

    if (null === $purifier) {
        if (!class_exists('HTMLPurifier') || !class_exists('HTMLPurifier_Config')) {
            $purifier = false;
        } else {
            $config = \HTMLPurifier_Config::createDefault();
            $config->set('Core.Encoding', 'UTF-8');
            // 不寫入定義快取檔，避免目錄權限問題
            $config->set('Cache.DefinitionImpl', null);
            // 保留「另開視窗」連結（HTMLPurifier 會自動補 rel="noopener noreferrer"）
            $config->set('Attr.AllowedFrameTargets', ['_blank']);
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true]);
            // 保留 AccessibilityFixer 寫入時加上的無障礙屬性（HTMLPurifier 預設不認得 role／aria-*）
            $config->set('HTML.DefinitionID', 'tad_honor_content');
            $config->set('HTML.DefinitionRev', 1);
            $def = $config->maybeGetRawHTMLDefinition();
            if ($def) {
                foreach (['a', 'img', 'span', 'div', 'p', 'table'] as $element) {
                    $def->addAttribute($element, 'role', 'Text');
                    $def->addAttribute($element, 'aria-label', 'Text');
                }
            }
            $purifier = new \HTMLPurifier($config);
        }
    }

    $html = (string) $html;
    if ('' === trim($html)) {
        return '';
    }

    if (false !== $purifier) {
        return $purifier->purify($html);
    }

    return tad_honor_filter_html_basic($html);
}

/**
 * 沒有 HTMLPurifier 時的備援：以 Xmf\FilterInput 白名單保留基本排版標籤與屬性
 *
 * 內嵌 iframe、style、script 等連同內容一併移除；屬性只保留白名單，
 * 網址只允許 http(s)、mailto、tel 或相對路徑（見 class/HtmlFilter.php）。Xmf 也不存在時回傳 null。
 *
 * @param string $html
 * @return string|null
 */
function tad_honor_filter_html_basic(string $html)
{
    if (!class_exists('Xmf\FilterInput') || !class_exists('XoopsModules\Tad_honor\HtmlFilter')) {
        return null;
    }

    // 先連同內容移除不允許的區塊元素，避免 script／style 內文殘留成文字
    $html = (string) preg_replace('#<(script|style|iframe|object|embed|noscript|template|textarea|select|svg|math)\b[^>]*>.*?</\1\s*>#is', '', $html);

    $tags = [
        'p', 'br', 'hr', 'div', 'span', 'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'sub', 'sup',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'pre', 'code',
        'ul', 'ol', 'li', 'dl', 'dt', 'dd',
        'a', 'img',
        'table', 'caption', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
    ];
    $attrs = [
        'href', 'target', 'rel', 'src', 'alt', 'title', 'width', 'height',
        'colspan', 'rowspan', 'scope', 'class', 'role', 'aria-label', 'style',
    ];

    return (string) \XoopsModules\Tad_honor\HtmlFilter::getInstance($tags, $attrs, 0, 0, 1)->process($html);
}
