<?php
defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 以 HTMLPurifier 允許清單清理富文字 HTML（移除 script、事件屬性、javascript: 等危險內容）
 *
 * HTMLPurifier 由 XOOPS 核心的 xoops_lib/vendor 提供；
 * 找不到時回傳 null，由呼叫端決定替代處理（輸出時改為跳脫），不輸出未過濾的 HTML。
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

    if (false === $purifier) {
        return null;
    }

    $html = (string) $html;
    if ('' === trim($html)) {
        return '';
    }

    return $purifier->purify($html);
}
