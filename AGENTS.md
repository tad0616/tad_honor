# tad_honor（榮譽榜）開發指引

## 模組概述

- 用途：XOOPS 榮譽榜模組，提供榮譽榜的發布、列表、單筆檢視、附件上傳下載、最新榮譽榜與跑馬燈區塊、站內搜尋，以及後台從 fred_honorboard／tadnews 匯入資料。依賴 tadtools 模組。
- 重要入口與目錄：
  - `index.php`：前台入口，依 `op` 分流（列表、單筆、表單、新增、更新、刪除、附件下載）。
  - `admin/`：後台（`main.php`、`import.php`、`import_tadnews.php`）。
  - `blocks/`：`tad_honor_list.php`（最新榮譽榜）、`tad_honor_marquee.php`（榮譽榜跑馬燈）。
  - `templates/`、`templates/blocks/`：Smarty 樣板（`<{ }>` 分隔符）。
  - `xoops_version.php`：模組定義（版本、區塊、偏好設定 `honor_unit`、`show_confetti`）；宣告 `min_php` 7.4、`min_xoops` 2.5.10，版本宣告不是測試結果。
  - `sql/mysql.sql`：資料表 `tad_honor`、`tad_honor_files_center`。
  - `include/`：`onInstall.php`、`onUpdate.php`、`onUninstall.php`、`tad_honor_search.php`（站內搜尋）。
  - `language/tchinese_utf8/`、`language/english/`：語系常數與 changelog。

## 開工前讀什麼

| 任務主題 | 先讀文件 |
|---|---|
| 版本、區塊、偏好設定 | `xoops_version.php` |
| 歷次變更與釋出紀錄 | `README`、`language/tchinese_utf8/changelog.txt` |
| 資料表結構 | `sql/mysql.sql`、`class/Update.php` |
| 前台流程與權限 | `index.php` |
| 後台匯入 | `admin/import.php`、`admin/import_tadnews.php` |

## 編碼慣例

- 使用 tadtools 的 `Utility`、`AccessibilityFixer` 與 `Xmf\Request` 處理查詢、無障礙修正與輸入；無障礙修正一律使用 `AccessibilityFixer::of()`，不得使用 `Wcag::amend()`；介面以 Bootstrap 5 為主，列表使用 BootstrapTable。
- 列表資料快取在 `uploads/tad_honor_data.json`，是所有訪客共用的檔案：不得把依使用者權限而異的內容（編輯／刪除按鈕等）寫入快取，操作按鈕一律依目前使用者權限即時產生。新增、更新、刪除資料後必須清除此快取。
- 編輯榮譽榜時保留原發布者 `honor_uid`，不得改成編輯者；僅管理員或具發布權限的原發布者可編輯／刪除既有資料。
- 相關連結僅允許 `http://` 或 `https://`；輸出到樣板前跳脫使用者輸入，避免 XSS。
- 使用者可見文字一律走語系常數（`language/*/main.php`、`admin.php`、`blocks.php`、`modinfo.php`），不要硬編碼在程式或樣板中。

## 邊界

- 本模組依賴 tadtools，未安裝 tadtools 的站台無法運作；不要把 tadtools 的功能複製進本模組。
- `class/jquery.marquee/` 為第三方函式庫，非必要不修改其原始碼。

## 驗證

- 修改 PHP 後執行 `php -l` 檢查所有變更的 PHP 檔案，並以 `git diff --check` 確認無空白錯誤。
- 涉及安裝／更新流程或資料表時，在測試站（XOOPS + tadtools）覆蓋模組並於後台更新模組，確認索引補齊、舊 JSON 快取清除、列表與區塊顯示正常後再釋出。

## 瀏覽網站

需要瀏覽或操作網頁時使用 ego-browser skill。需要登入時記下 TaskSpace ID，呼叫 `handOff()` 後停下（不呼叫 `finish()`），等我回覆「已登入」或「登入完成」再接回同一個 TaskSpace。

## 修補追蹤與交接

若模組根目錄有 `MODULE-CHECK.md`，接手稽核或修補前先讀問題清單與最近一筆紀錄（最新在最上方），再依問題編號核對原始碼及驗證結果。「已修正但未驗證」不等於結案。追蹤檔不是開發指引，也不構成修改授權。
