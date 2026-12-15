# 線上文化博物館｜AI 工具操作指引

本檔適用於整個儲存庫。開始前先確認任務涉及 Laravel 主站、App API 或 GitHub Pages 靜態展示。未指定版本時，以 Laravel 主站為準。使用繁體中文（臺灣）回覆，檔案採 UTF-8。

## 開工前

1. 執行 `git status --short`，辨識使用者尚未提交的修改。只改本次任務需要的檔案，保留既有變更。
2. 先讀相關程式與測試。安裝細節見 `README.md`、`docs/SETUP.md`，API 契約見 `docs/app-api.md`。若文件與實作不符，指出差異並依目前程式確認行為。
3. 查設定名稱與預設值時，先看 `.env.example` 和 `config/`。不要輸出或提交實際金鑰、密碼、權杖、驗證連結、會員資料或私有檔案。避免讀取或複製 `.keys.tmp`。

## 本機設定與啟動

在專案根目錄執行命令。使用 Laravel 13、Composer 2 和 SQLite。Windows 預覽腳本要求 PHP 8.4.1 以上。用 `php -v` 和 `php -m` 確認命令列版本及擴充，對照 CI 的 pdo_sqlite、fileinfo、mbstring、zip、dom、xml、intl。依鎖檔安裝套件用 `composer install`。

| 情境 | 操作 |
| --- | --- |
| 首次建立獨立的本機展示環境 | 在 PowerShell 執行 `.\start-preview.ps1`。腳本會補齊缺少的依賴、環境檔和 SQLite 檔，每次都會執行 `php artisan migrate --seed --force`。先確認目標資料庫可寫入示範資料。 |
| 環境已初始化，只需看網站 | 執行 `php artisan serve --host=127.0.0.1 --port=8000`，開啟 http://127.0.0.1:8000 。按 Ctrl+C 停止。 |
| 使用 WAMP／Apache | 將站台的 DocumentRoot 指向本專案的 `public/`，讓 `APP_URL` 對應實際網址。確認 Apache 使用的 PHP 版本和擴充。 |

- 範本預設為 `APP_ENV=local`、`APP_DEBUG=false`、`DB_CONNECTION=sqlite`。未指定資料庫路徑時使用 `database/database.sqlite`。不要覆寫既有 `.env`、重產已有的 `APP_KEY` 或為了預覽清空資料庫。
- 本機預設 `MAIL_MAILER=log`，驗證信與密碼重設信寫入日誌。測試寄信時避免將日誌內容貼到回覆中。
- 修改上傳限制時，同步檢查 `StoreCollectionRequest`、`MediaInspector` 和實際伺服器的 PHP 設定。應用程式上限為 100 MiB。預覽腳本設定 `upload_max_filesize=100M` 和 `post_max_size=110M`，單獨執行 Artisan 時需另查 PHP 設定。

## 依任務定位原始碼

| 任務 | 優先查看 |
| --- | --- |
| 網頁路由、登入與權限 | `routes/web.php`、`bootstrap/app.php`、`app/Http/Controllers/` |
| App API | `routes/api.php`、`app/Http/Controllers/Api/`、`config/sanctum.php`。維持 `/api/v1` 的認證、限流和回應格式，契約有變時同步更新文件及測試。 |
| 館藏搜尋與篩選 | `app/Support/CollectionFilters.php`、`app/Services/CollectionRepository.php` |
| 投稿與媒體 | `app/Http/Requests/StoreCollectionRequest.php`、`app/Services/CollectionWriter.php`、`app/Services/MediaInspector.php`、`config/filesystems.php` |
| 共用版面與互動 | `resources/views/layouts/app.blade.php`、`resources/views/components/`、`public/app.js`。使用 Blade、原生 CSS 和 JavaScript，無需 npm 或 Vite。 |
| 語系 | `app/Http/Middleware/SetLocale.php` 預設繁中。新增介面文字沿用 `__()`，同步更新 `lang/en.json` 和 `lang/ja.json`。切換 `?lang=zh_TW`、`?lang=en`、`?lang=ja` 檢查顯示。 |

### 介面與資料規則

- 延續檔案館目錄風格，使用紙色背景、高對比墨字、細框和等寬編號。修改樣式前依載入順序檢查 `public/` 下的 style.css → reference-ui.css → ui-polish.css → member.css → archival.css → paper.css。優先修改負責該元件的規則。
- 公開搜尋只顯示 `published`。草稿 `draft` 和退回件 `rejected` 可由投稿人修改並送審。待審 `pending` 和已公開件鎖定投稿人編輯。保留信箱驗證及管理員審核流程。
- 私有原檔位於 `storage/app/private/`。透過有權限檢查的媒體路由提供檔案。不要將私有目錄連結至公開目錄。修改可見性時，同時檢查列表、詳情、媒體和 API。

## GitHub Pages 靜態展示

展示版只用虛構資料，不收集帳密或投稿。CI 只保留 `pages/pages.css` 和 `pages/pages.js` 作為展示專用原始檔。其他內容請改 Blade、`resources/data/`、`public/` 或 `scripts/build-pages.php`。重建會改寫輸出，先檢查 `pages/` 是否有未提交的工作。

需要驗證展示版時，依序執行下列命令。部署條件見 `.github/workflows/tests.yml`。

```powershell
php scripts/build-pages.php akira0414/cultural-memory-museum
php scripts/check-pages.php
```

## 交付前檢查

- PHP 程式變更先用 `php -l` 檢查修改的非 Blade PHP 檔，再執行 `php vendor/bin/phpunit --no-progress`。`phpunit.xml` 指定記憶體 SQLite。可用 `--filter MuseumTest`、`--filter AccountRecoveryTest` 或 `--filter AppApiTest` 聚焦相關流程。
- 修改介面時，在桌面和手機寬度操作受影響的流程，檢查鍵盤焦點、文字溢出、錯誤提示及空白狀態。會員、上傳與審核流程在 Laravel 主站驗證。
- 僅修改文件時，核對路徑、命令及設定值即可。最後查看差異，回報修改檔案、實際驗證結果及未驗證項目。未經要求不要推送或部署。
