# XOOPS 模組修補追蹤（封存）

### 2026-12-10 傍晚｜登入後實測（管理員身分，curl＋瀏覽器）與資料庫唯讀檢查

- 新發現：無。
- 已修正：無程式變更。
- 已驗證：MC-001、MC-002、MC-003、MC-004、MC-005、MC-010 改為「已修正且已驗證」（細節見問題清單）。MC-008 以無害標記實測確認 script／事件屬性／javascript: 連結會原樣輸出。資料庫 scs（前綴 xx_）以 SHOW INDEX、EXPLAIN 取得 MC-007 執行計畫。測試期間暫時啟用 bid 76、77 區塊並加上模組頁連結，測後已還原為 visible=0、僅 module_id=-1。
- 重新開啟：無。
- 未執行的驗證與原因：ego-browser 以表單登入後仍未取得登入狀態（curl 以同組帳密可登入），表單頁版面未目視確認（MC-006）；未以合法 Token 實際匯入 fred／tadnews 資料；未做螢幕報讀軟體實測；未以「具發布權限的非管理員」帳號測試權限。
- 建議接手順序：使用者決定 MC-008（建議 HTMLPurifier）→ 目視確認表單頁（MC-006）→ 決定 MC-007、MC-009。測試資料 honor_sn=509「[模組檢查測試] 管理員編輯他人資料」保留於測試站。

### 2026-12-10 下午｜複查：全模組靜態重掃＋本機 XOOPS 2.7.4 訪客身分實測

- 新發現：MC-010（表單輸入直接讀 `$_POST`、驗證失敗導回錯誤表單）。MC-008 經核對核心原始碼確認 displayTarea 不做 HTML 清理，狀態由「待確認」改為「待使用者決定」。
- 已修正：MC-010。變更檔案：index.php（tad_honor_get_input）。
- 已驗證：PHP 8.3.36／8.4.27／8.5.12 對全模組 PHP 檔 php -l 全數通過（含修正後的 index.php）；git diff --check 通過。測試站為 XOOPS 2.7.4（include/version.php），頁面載入 jQuery 4.0.0、Bootstrap 5.3.8。訪客身分：列表頁正常顯示（BootstrapTable 10 列／頁）、共用 JSON 快取 476 筆且不含任何操作按鈕、訪客頁面不輸出刪除表單與新增按鈕；單筆頁無 Smarty／PHP 錯誤；站內搜尋可查到榮譽榜結果，圖示正常。tadtools AccessibilityFixer::of() 經原始碼確認回傳字串。
- 重新開啟：無。
- 未執行的驗證與原因：測試帳號自動登入失敗（登入後仍回到登入頁），已交由使用者手動登入，故 MC-001～MC-003、MC-010 的實際送出／刪除／匯入未測；跑馬燈區塊未放在任何頁面，MC-004 未能於 jQuery 4.0 實測；全域設定所指的 mysql.cnf 不存在，未連線資料庫，MC-007 無 EXPLAIN；未做螢幕報讀實測（MC-005）。
- 建議接手順序：使用者登入後，依序實測新增測試資料→GET／錯誤 Token 刪除應被拒→介面刪除成功→管理員編輯後 honor_uid 不變→匯入頁 GET 被拒且表單帶 Token（不實際匯入）；再將跑馬燈區塊暫放測試頁驗證 MC-004；最後由使用者決定 MC-008、MC-007、MC-009。

### 2026-12-10 08:45｜首次檢查：全模組靜態檢查（前後台入口、區塊、樣板、JS、SQL、升級程式）

- 新發現：MC-001～MC-009（刪除與匯入 CSRF、Token 本機跳過、jQuery 4 跑馬燈、AAA 對比、Bootstrap 舊 class、效能架構、富文字信任模型、版本宣告）。
- 已修正：MC-001～MC-006。變更檔案：index.php、admin/import.php、admin/import_tadnews.php、language/tchinese_utf8/main.php、language/english/main.php、templates/op_list_tad_honor.tpl、templates/op_show_one_tad_honor.tpl、templates/op_tad_honor_import.tpl、templates/op_list_tadnews.tpl、templates/op_tad_honor_form.tpl、templates/blocks/tad_honor_list.tpl、templates/blocks/tad_honor_marquee.tpl、css/module.css、css/admin.css。另建立本追蹤檔 MODULE-CHECK.md。
- 已驗證：PHP 8.3.6 對全模組 30 個 PHP 檔 php -l 全數通過；git diff --check 通過；stub 測試驗證刪除與匯入的 POST／Token 邏輯（GET 與錯誤 Token 拒絕且不執行查詢、合法 POST 允許）全數通過；Node stub 驗證 $.isFunction 相容函式；對比度計算修正後皆 ≥7:1；Smarty 4/5 規則與 Bootstrap 舊 class 靜態重掃乾淨。3.0.1 已修正項目（共用 JSON 快取權限、搜尋欄位、發布者保留、連結協定、索引）經靜態核對仍到位。
- 重新開啟：無。
- 未執行的驗證與原因：無本機驗證設定（local.json 在使用者 Windows 本機），無 XOOPS 2.7.4 測試站與資料庫連線，未做實機頁面、Smarty 編譯、jQuery 4.0、PHP 8.4/8.5 與 EXPLAIN 驗證；修正項目因此維持「已修正但未驗證」。
- 建議接手順序：先於測試站實測刪除、匯入、表單送出與跑馬燈區塊（MC-001～MC-004），再確認富文字清理行為（MC-008），最後決定效能架構與版本宣告（MC-007、MC-009）。
