# SDD 課程介紹頁設計

## 目的

在首頁課程區塊新增 SDD 規格驅動開發的入口，讓對 SDD 有興趣的工程師看懂課程內容並聯繫講師上課。

## 範圍

要做：

- 首頁課程區塊在 Laravel 基礎下方新增一張卡片，連到 `/courses/sdd`。
- 公開頁面 `/courses/sdd`，版型與 `/courses/laravel` 相同，沿用終端機風格。
- 兩門課共用詢問表單。`course_inquiries` 新增 `course` 欄位，信件主旨與 Filament 後台列表顯示是哪門課。

不做：線上報名、金流、開課日期與名額管理、自動回覆信、第三門課以上的通用管理。

## 方案比較

| 方案 | 優點 | 代價 |
| :--- | :--- | :--- |
| **A. 加 `course` 欄位，共用表單，已選定** | 詢問可區分課程，體驗一致 | 一個 migration，信件與後台各改一處 |
| B. SDD 頁不放表單 | 不改資料庫 | 沒有紀錄，與 Laravel 基礎頁不一致 |

## 頁面內容

由上而下：標題「SDD 規格驅動開發」與一句話說明，適合對象，課程大綱，講師，聯絡表單。

- 適合對象：會寫 API，想讓前後端用同一份規格並行開發的工程師。
- 大綱取自 `sdd-four-steps.md`，四個步驟：設計 OpenAPI 契約、Mocking、SDK 與 Stub 生成、契約測試與 CI 驗證。
- 講師簡介沿用 Laravel 基礎頁。頁面不寫價格、時數與日期。
- 對象與大綱是草稿，由講師校閱。
- 首頁卡片沿用 `topic-card` 樣式，不放圖片，以文字符號代替。

## 資料與通知

- `course_inquiries` 新增 `course` 字串欄位，預設值 `laravel`，既有資料自動歸為 Laravel 基礎。
- 課程代碼由路由決定，不從表單欄位取得，訪客無法偽造。代碼為 `laravel` 與 `sdd`。
- SDD 的表單送到 `POST /courses/sdd/inquiries`，名稱 `courses.sdd.inquiries.store`，與 Laravel 基礎共用同一個 Controller 與 Form Request，沿用 `throttle:6,1` 與 honeypot。
- 通知信主旨改為 `課程詢問：{課程名稱}，{name}`，信件內文加一行課程名稱。
- Filament 列表新增課程欄位與篩選器，仍只供查看與刪除。

## 測試

- 首頁有 SDD 卡片連結，`/courses/sdd` 可開啟並含表單。
- SDD 表單送出建立 `course` 為 `sdd` 的紀錄並排入通知信，Laravel 基礎仍為 `laravel`。
- 表單欄位偽造 `course` 不影響結果。
- 缺漏欄位回傳中文錯誤，並導回 `/courses/sdd#contact`。
- honeypot 有值時不儲存、不寄信。
- 通知信主旨含課程名稱。
- 後台列表顯示課程欄位，非管理者無法進入。
- 既有 Laravel 基礎的測試維持通過。

## 留給實作者決定

路由與 Controller 如何帶入課程代碼，課程名稱對照放在列舉還是設定，卡片的文字符號。
