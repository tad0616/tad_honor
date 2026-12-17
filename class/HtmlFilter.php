<?php

namespace XoopsModules\Tad_honor;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 沒有 HTMLPurifier 時使用的白名單過濾器（以 Xmf\FilterInput 為基礎）
 *
 * 與 Xmf\FilterInput 的差異：
 * 1. 不先把整段 HTML 的實體解碼，避免 &lt;、&amp; 等文字被誤當成標籤而遺失
 * 2. 屬性值只在第一個「=」切開並保留空白，網址的查詢參數與 alt 文字不會被截斷
 * 3. href／src 只允許 http、https、mailto、tel 或相對路徑；target 只允許 _blank
 *
 * 使用前須先確認 class_exists('Xmf\FilterInput')。
 */
class HtmlFilter extends \Xmf\FilterInput
{
    /**
     * 不解碼實體，保留原本已跳脫的文字
     *
     * @param string $source
     * @return string
     */
    protected function decode($source)
    {
        return $source;
    }

    /**
     * 過濾單一標籤內的屬性
     *
     * @param array $attrSet 例如 ['href="https://example.com/?a=1&amp;b=2"', 'target="_blank"']
     * @return array
     */
    protected function filterAttr($attrSet)
    {
        $newSet = [];
        foreach ((array) $attrSet as $attr) {
            $attr = trim((string) $attr);
            if ('' === $attr) {
                continue;
            }
            $parts = explode('=', $attr, 2);
            $name = strtolower(trim($parts[0]));
            if (
                !preg_match('/^[a-z][a-z0-9_:.-]*$/', $name)
                || 0 === strncmp($name, 'on', 2)
                || in_array($name, $this->attrBlacklist, true)
                || in_array($name, $this->attrArray, true) === (bool) $this->attrMethod
            ) {
                continue;
            }

            $value = isset($parts[1]) ? trim($parts[1]) : '';
            $first = substr($value, 0, 1);
            if (strlen($value) >= 2 && ('"' === $first || "'" === $first) && substr($value, -1) === $first) {
                $value = substr($value, 1, -1);
            }
            $decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            // 以瀏覽器解讀的方式判斷危險內容：移除控制字元與空白後轉小寫
            $check = strtolower((string) preg_replace('/[\x00-\x20]+/', '', $decoded));

            if ('href' === $name || 'src' === $name) {
                if (preg_match('/^([a-z][a-z0-9+.-]*):/', $check, $m) && !in_array($m[1], ['http', 'https', 'mailto', 'tel'], true)) {
                    continue;
                }
            } elseif ('target' === $name) {
                if ('_blank' !== $check) {
                    continue;
                }
            } elseif ('style' === $name) {
                $decoded = $this->filterStyle($decoded);
                if ('' === $decoded) {
                    continue;
                }
            } elseif (false !== strpos($check, 'javascript:') || false !== strpos($check, 'expression(')) {
                continue;
            }

            $newSet[] = $name . '="' . htmlspecialchars($decoded, ENT_QUOTES, 'UTF-8') . '"';
        }

        return $newSet;
    }

    /**
     * 過濾 style 屬性：只保留排版用的 CSS 屬性，值不得含 url()、expression() 等危險寫法
     *
     * @param string $style 例如 'color:#d35400; font-size:2rem;'
     * @return string 過濾後的 style，全部不合格時回傳空字串
     */
    protected function filterStyle(string $style): string
    {
        $allowedProps = [
            'color', 'background-color', 'font-size', 'font-family', 'font-weight', 'font-style',
            'text-decoration', 'text-decoration-line', 'text-align', 'text-indent', 'line-height',
            'letter-spacing', 'vertical-align', 'width', 'height', 'max-width',
            'margin', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
            'padding', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left',
            'border', 'border-width', 'border-style', 'border-color', 'border-collapse', 'border-spacing',
            'float', 'list-style-type',
        ];
        $allowedFuncs = ['rgb', 'rgba', 'hsl', 'hsla'];

        // 含註解、跳脫字元或角括號的 style 一律不保留，避免繞過檢查
        if (preg_match('#/\*|\\\\|[<>]#', $style)) {
            return '';
        }

        $result = [];
        foreach (explode(';', $style) as $declaration) {
            $parts = explode(':', $declaration, 2);
            if (2 !== count($parts)) {
                continue;
            }
            $prop = strtolower(trim($parts[0]));
            $value = trim($parts[1]);
            if ('' === $value || !in_array($prop, $allowedProps, true)) {
                continue;
            }
            // 值只允許文字、數字、空白與 # . , % ' " ( ) - + ! _（字型名稱可能是中文）
            if (!preg_match('/^[\p{L}\p{N}\s#.,%\'"()\-+!_]+$/u', $value)) {
                continue;
            }
            // 括號只允許顏色函式，排除 url()、expression() 等
            if (false !== strpos($value, '(')) {
                preg_match_all('/([a-z-]*)\s*\(/i', $value, $m);
                $funcs = array_map('strtolower', $m[1]);
                if (array_diff($funcs, $allowedFuncs)) {
                    continue;
                }
            }
            $result[] = $prop . ':' . $value;
        }

        return $result ? implode('; ', $result) . ';' : '';
    }
}
