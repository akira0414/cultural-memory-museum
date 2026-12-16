# 線上文化博物館｜Cultural Memory Museum

> **[開啟 GitHub Pages 線上展示 →](https://akira0414.github.io/cultural-memory-museum/)**
>
> GitHub Pages 提供最新介面的靜態展示：可搜尋八筆虛構館藏、篩選媒體類型、放大圖片、播放示範影音及翻閱示範文件。真正的會員、驗證郵件、密碼重設、檔案上傳與審核功能由 Laravel 執行，請依下方步驟啟動本機環境。靜態展示不收集帳號、密碼或上傳檔案。

以 Laravel 13 建立的繁體中文文化典藏網站，讓社會大眾搜尋地方生活記憶，並由完成電子郵件驗證的會員投稿照片、影片、文件與聲音。

網站從 PDF 與提供的 UI 參考稿延伸，採檔案館目錄風：亞麻紙色、舊報紙灰、高對比墨字、細線框，以及等寬字體編號與年代索引。程式同時涵蓋資料整理、私有原檔保存、投稿審核與公開搜尋，將操作流程及資料可見性整合於同一個網站。

## 功能特色

- 繁體中文首頁、響應式館藏卡片與手機篩選介面
- 公開館藏關鍵字、類型、地點、年代搜尋、排序與分頁
- 照片放大、影音播放、PDF 閱讀及 TXT／DOCX 純文字預覽
- 會員註冊、登入、登出及會員投稿中心
- 電子郵件驗證、簽章時效檢查及重新寄送
- 忘記密碼、限時一次性重設連結及舊登入失效
- 實際檔案上傳、內容類型檢查、UUID 檔名與私有儲存
- 草稿編輯、送審、核准公開、退回補件及重新投稿
- 管理員審核與投稿人權限隔離
- CSRF、分流程限流、權杖雜湊及資料庫交易
- PHPUnit 功能測試與 GitHub Actions

## GitHub Pages 展示版

展示網址：**https://akira0414.github.io/cultural-memory-museum/**

| 項目 | Pages 展示 | Laravel 應用程式 |
| --- | --- | --- |
| 首頁、館藏卡片與四類媒體 | 可操作 | 可操作 |
| 搜尋、篩選及排序 | 瀏覽器處理八筆示範資料 | 查詢資料庫中的已公開館藏 |
| 註冊、登入、驗證與密碼重設 | 顯示功能說明 | 真實帳號、Session 與郵件流程 |
| 上傳及審核 | 顯示功能說明 | 私有原檔儲存及管理員審核 |
| 資料來源 | 固定虛構示例 | SQLite 與會員投稿 |

GitHub Pages 無法執行 PHP 或資料庫後端；因此不把本機資料庫、會員帳號、驗證連結或投稿檔案發布到 Pages。

靜態展示位於 `pages/`，由 `scripts/build-pages.php` 在全新的**記憶體 SQLite** 中遷移並建立示範資料，再輸出 Blade 頁面。產生過程不讀取正在使用的會員資料庫或私有原檔。

重新產生展示：

```bash
php scripts/build-pages.php akira0414/cultural-memory-museum
```

## CI/CD

[GitHub Actions 工作流程](.github/workflows/tests.yml) 會在每次推送、Pull Request 和手動執行時，使用 PHP 8.4 驗證 Composer 設定、檢查 PHP 語法、依鎖檔安裝套件並執行 PHPUnit。接著以記憶體 SQLite 重建展示版，檢查本機連結、示範資料及禁止發布的檔案。

只有推送至 `main` 或手動選取 `main` 且所有檢查通過時，才會將同一次執行產生的靜態檔案部署到 GitHub Pages。其他分支及 Pull Request 只做驗證。Laravel 後端與資料庫不會部署。

- 首次啟用請在儲存庫 **Settings → Pages → Source** 選擇 **GitHub Actions**。
- 手動重新發布請到 **Actions → Laravel CI and Pages CD → Run workflow** 選取 `main`。
- CI 只保留 `pages/pages.css` 和 `pages/pages.js` 兩個展示專用原始檔。其他展示內容請修改 Blade 範本、`resources/data/`、`public/` 或匯出腳本，直接修改產生的 HTML 不會發布。

## 系統架構

```mermaid
flowchart LR
    Visitor[訪客] --> Search[公開館藏搜尋]
    Contributor[會員] --> Auth[登入與電子郵件驗證]
    Auth --> Form[投稿與草稿]
    Form --> Inspect[檔案檢查]
    Inspect --> DB[(SQLite 中繼資料)]
    Inspect --> Files[私有原檔儲存]
    Admin[管理員] --> Review[審核與退回]
    Review --> DB
    DB --> Published[已核准公開館藏]
    Published --> Search
    Files --> Media[受權限控管的媒體路由]
    Auth --> Mail[驗證信與重設信]
```

### 投稿生命週期

```mermaid
stateDiagram-v2
    [*] --> draft: 建立草稿
    draft --> pending: 補齊欄位與授權後送審
    pending --> published: 管理員核准
    pending --> rejected: 管理員退回並說明原因
    rejected --> draft: 投稿人修改並存稿
    rejected --> pending: 補件後重新送審
```

待審與已公開資料鎖定修改，避免審核中的內容被替換。只有 `published` 出現在公開搜尋；草稿、待審及退回資料限投稿人與管理員查看。

## 使用版本

| 技術 | 版本／用途 |
| --- | --- |
| PHP | 8.4 以上，依 Composer 鎖檔需求 |
| Laravel | 13；本次驗證為 13.46.0 |
| Composer | 2 |
| SQLite | 預設資料庫，WAL 與外鍵 |
| Blade | 伺服器產生頁面 |
| CSS／JavaScript | 原生資源，不需 npm 或 Vite |
| PHPUnit | 12；本次驗證為 12.5.48 |

PHP 需啟用 Laravel 必要擴充，以及 `pdo_sqlite`、`fileinfo`、`mbstring`、`zip`、`dom`、`xml`；建議同時啟用 `intl`。本專案的鎖檔依賴需要 PHP 8.4，即使部分套件宣告較低版本，也請使用 8.4 以上。

## 快速開始

### Windows PowerShell

```powershell
git clone https://github.com/akira0414/cultural-memory-museum.git
cd cultural-memory-museum
./start-preview.ps1
```

腳本會安裝依賴、建立缺少的 `.env` 與 SQLite、執行遷移及種子資料，並啟動 http://127.0.0.1:8000 。既有設定與會員資料會保留。

手動首次安裝：

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File database/database.sqlite
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

### macOS／Linux

```bash
git clone https://github.com/akira0414/cultural-memory-museum.git
cd cultural-memory-museum
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

重新啟動只需執行啟動腳本或 `php artisan serve`，不要重建資料庫。`migrate:fresh` 會刪除資料，只限隔離測試環境。

### 主要頁面

| 頁面 | 本機路徑 |
| --- | --- |
| 首頁 | `/` |
| 公開館藏 | `/collections` |
| 註冊／登入 | `/register`、`/login` |
| 電子郵件驗證 | `/email/verify` |
| 忘記密碼 | `/forgot-password` |
| 會員中心 | `/member` |
| 投稿 | `/upload` |
| 管理員審核 | `/admin` |
| 健康檢查 | `/up` |

## 會員及管理員

沒有預設管理員或共用密碼，Seeder 不會建立任何帳號。

1. 在 `/register` 註冊自己的帳號。
2. 使用驗證郵件完成驗證，再進入投稿頁。
3. 如需站務審核，由伺服器管理者為**已註冊帳號**授權：

```bash
php artisan museum:admin your-email@example.com
```

4. 重新登入後開啟 `/admin`，核准投稿或填寫退回原因。

| 權限 | 訪客 | 未驗證會員 | 已驗證會員 | 已驗證管理員 |
| --- | --- | --- | --- | --- |
| 公開搜尋及預覽 | ✓ | ✓ | ✓ | ✓ |
| 會員中心及驗證提示 | — | ✓ | ✓ | ✓ |
| 新增／修改自己的草稿 | — | — | ✓ | ✓ |
| 查看他人的未公開投稿 | — | — | — | ✓ |
| 審核投稿 | — | — | — | ✓ |

## 電子郵件與密碼重設

預設為本機測試模式：

```dotenv
APP_URL=http://127.0.0.1:8000
MAIL_MAILER=log
```

郵件會記錄於私有 `storage/logs/mail.log`，**不會寄到真實信箱**。在本機查看對應收件者的驗證或重設連結：

```powershell
Get-Content -LiteralPath storage/logs/mail.log -Tail 250
```

- 驗證連結有效 60 分鐘，需登入相同帳號；可每 60 秒重新寄送一次。
- 重設連結有效 60 分鐘，成功使用後立即失效；新申請取代舊連結。
- 密碼至少要有 8 個字元，請同時使用英文字母和數字。密碼最多 72 位元組，請再輸入一次確認。
- 重設成功後須用新密碼登入，其他 Session 及記住登入憑證失效。
- 申請重設時使用一致回覆，不公開該信箱是否已註冊。

正式寄信請改用 `MAIL_MAILER=smtp`，於伺服器 `.env` 填入供應商設定，再執行 `php artisan config:clear`。寄信機密與郵件紀錄不得提交至 Git。

完整 SMTP、部署與排程設定見 [操作說明](docs/SETUP.md)。

## 檔案與資料保護

| 項目 | 實作 |
| --- | --- |
| 中繼資料 | `database/database.sqlite` |
| 原始檔 | `storage/app/private/originals/` |
| 支援格式 | JPG、PNG、WebP、MP4、WebM、MP3、WAV、M4A、OGG、PDF、TXT、DOCX |
| 上傳限制 | 每筆一檔，最多 100 MB；圖片最多 4,000 萬像素 |
| 文件預覽 | TXT／DOCX 轉純文字，最多 20,000 字元；PDF 使用瀏覽器閱讀器 |
| 私有權限 | 投稿人或管理員可查看未公開資料；原始檔下載限投稿人與管理員 |
| 內容檢查 | MIME 與副檔名比對、檔頭、DOCX 解壓大小及內容限制 |
| 交易補償 | 資料庫寫入失敗清除新原檔；更換檔案於提交成功後清除舊檔 |
| 帳號保護 | 密碼與重設權杖雜湊、CSRF、簽章期限及分流程限流 |

手動啟動上傳功能時，PHP 設定需允許 `upload_max_filesize=100M`、`post_max_size=110M`；Windows 腳本已帶入參數。影片及音檔能否播放取決於瀏覽器支援的編碼。

SQLite 適合初期單站使用；高併發營運需另行驗證資料庫與儲存方案。`lockForUpdate()` 在 SQLite 不提供與 MySQL 相同的資料列鎖定行為。

## 自動化測試

```bash
composer test
# 或
php vendor/bin/phpunit --no-progress
```

本次驗收 **41 項測試、434 項斷言全部通過**，使用記憶體 SQLite 與測試儲存，不重建正在使用的資料庫。

涵蓋註冊雜湊、登入／登出、驗證連結正確與過期、郵件重新寄送、密碼重設時效及一次性、舊登入撤銷、實際檔案儲存、擁有權、審核公開、搜尋分頁、格式拒絕及交易失敗清理。

另以真實本機 HTTP、Cookie、CSRF、multipart 與 log 郵件驗證完整帳號及投稿流程。

## 專案結構

```text
app/Http/Controllers/   帳號、搜尋、投稿、審核與媒體
app/Models/             User、ArchiveItem、StoredMedia
app/Notifications/      繁體中文驗證與密碼重設郵件
app/Services/           檔案檢查、儲存及館藏查詢
database/               遷移與示範資料
resources/views/        Blade 介面
public/                 Laravel 公開資源
pages/                  GitHub Pages 靜態展示
scripts/build-pages.php 隔離示範資料匯出
tests/Feature/          功能與權限測試
docs/SETUP.md           詳細操作與部署設定
```

## 部署範圍與素材

GitHub Pages 僅是介面展示，完整 Laravel 應用程式尚未部署至公開 PHP 主機。正式營運前需完成 HTTPS、SMTP 真實收件、備份還原、檔案掃描、容量管理與投稿授權政策；網站根目錄須為 `public`。

示範故事、人物、年代及地點為虛構。部分介面圖片由使用者提供的參考檔而來，不代表圖片的真實歷史資訊；示範影片與音訊為原創動畫／合成聲音。公開程式碼不代表授予第三方素材的再利用權，本專案目前未另行指定開源授權。


## 檔案館目錄風介面

- 亞麻紙色與舊報紙灰、1px 細線、等寬年代及 CAT. 編號。
- 館藏類型標籤即時換頁；年代索引會保留其他搜尋條件並重設分頁。
- 類型側欄自動提交；自訂起訖年份時清除年代捷徑，避免條件互相衝突。
- 原生下拉選單保留鍵盤及手機操作，箭頭距右側 18px，文字保留 48px 右內距。
- 閱讀設定使用 90%–120% 拖曳滑桿，每格 5%，支援鍵盤並保留此分頁偏好。
- 麵包屑水平排列；登入頁的忘記密碼在按鈕上方靠右，註冊提示置中。


## 紙張卡片與復原帳號防濫用

本次更新保留圖片原色，改用紙張邊緣、紙角及柔和陰影，卡片會隨視窗自動換欄；搜尋列的下拉選項保有獨立寬度與箭頭留白。年代改成可點選的線條／節點時間軸。移除滑鼠 hover／active 外框，保留鍵盤操作的內側焦點提示；提供輕量卡片抬升、圖片縮放與結果進場效果，尊重減少動態效果設定。

忘記密碼現在必須完成伺服器驗證的一次性挑戰，具備 5 分鐘期限、Session 綁定、重放拒絕、隱藏陷阱欄位，以及每 IP 每分鐘 5 次、每信箱每小時 3 次的申請限制。寄信鎖避免同一信箱的並行重複申請。既有的 60 秒寄信間隔、限時一次性重設連結及一致回覆仍保留。

**本機測試計算題不能取代正式反機器人服務。** 正式環境必須在私有 `.env` 設定：

```dotenv
RECOVERY_VERIFICATION=turnstile
TURNSTILE_SITE_KEY=你的網站金鑰
TURNSTILE_SECRET_KEY=你的私密金鑰
```

於 Cloudflare Turnstile 管理介面允許實際網站網域，並確保 `APP_URL` 正確；程式會向 Siteverify 進行後端驗證，檢查 hostname 與 `password_reset` action，另以快取拒絕權杖重放。變更後執行 `php artisan config:clear`。Secret Key 不可提交到 Git。尚未設定金鑰時，正式環境不允許退回本機計算題，會暫停密碼復原服務。

本次已用本機郵件完成實際註冊、驗證、重設及重新登入驗收；Turnstile 的成功、失敗、錯誤網域／action 及重放以隔離模擬回應測試。尚未提供正式金鑰，因此不宣稱已完成真實 Turnstile 外部驗收。多台伺服器正式營運時，應使用所有節點共用的快取／鎖儲存（例如 Redis）。
