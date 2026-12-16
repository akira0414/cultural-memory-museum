# 線上文化博物館｜Laravel 會員資料庫版

採用 Laravel 13、PHP 8.4、Blade、原生 JavaScript 與 SQLite，採檔案館目錄風，使用亞麻紙色、細線框、等寬字體編號與年代索引。已實作真正的會員帳號、資料庫與伺服器檔案儲存。原有 8 筆虛構館藏保留並標示為示範資料。

## 已完成

- 電子郵件註冊、密碼雜湊、登入、登出、Session、CSRF 與登入失敗頻率限制。
- 會員中心：自己的投稿、草稿、審核狀態；修改草稿或退回資料後可重新送審。
- 實際上傳照片、影片、文件、音檔，連同備註、年代、地點、人物、來源與授權存入資料庫。
- 管理員核准或退回投稿；只有核准資料出現在公開搜尋。
- 關鍵字、類型、地點、年代搜尋、排序與分頁；實際媒體預覽。
- 未公開資料限投稿人及管理員讀取。公開資料提供預覽，原始檔下載限投稿人及管理員。

## 啟動

需要 PHP 8.4、Composer 2，啟用 pdo_sqlite、fileinfo、mbstring、zip、DOM/XML、OpenSSL、cURL 等 Laravel 必要擴充。不需要 npm。

Windows 可執行 `./start-preview.ps1`，會安裝依賴、建立缺少的設定、初始化 SQLite 並啟動網站，保留既有設定及會員資料。

手動首次安裝，在專案目錄執行：

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File database/database.sqlite
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

開啟 http://127.0.0.1:8000 。之後只需再次啟動，不要重新建立資料庫。正式資料庫禁止執行 `migrate:fresh`。

手動啟動時請設定 PHP `upload_max_filesize=100M`、`post_max_size=110M`、`max_execution_time=120`；啟動腳本已帶入這些參數。

## 會員與管理員操作

1. 開啟 `/register` 註冊自己的帳號，使用驗證郵件完成電子郵件驗證；沒有預設帳號或密碼。本機郵件測試方式見下方說明。
2. 登入後進入 `/upload`，儲存草稿，或補齊資料與授權確認後送審。
3. 站務人員在伺服器為已註冊帳號授予管理員權限：

```powershell
php artisan museum:admin admin@example.com
```

請將範例電子郵件換成自己的已註冊帳號。一般會員無法自行取得管理員權限。

4. 管理員登入後開啟 `/admin`，檢視投稿、核准或填寫退回原因。
5. 核准後訪客可在 `/collections` 搜尋該資料；待審與已公開投稿鎖定修改，保持審核內容一致。

## 資料與檔案

- SQLite：`database/database.sqlite`。
- 上傳原檔：`storage/app/private/originals/`，經權限控管路由提供內容，不建立公開儲存捷徑。
- 接受 JPG、PNG、WebP、MP4、WebM、MP3、WAV、M4A、OGG、PDF、TXT、DOCX。每筆一個檔案，最多 100 MB，檢查內容與副檔名。
- TXT、DOCX 純文字預覽最多 20,000 字元，DOCX 不重現完整排版。PDF 使用瀏覽器閱讀器；影音播放視編碼與瀏覽器支援而定。
- 圖片最多 4,000 萬像素；DOCX 額外限制壓縮內容與解壓大小。
- 備份需包含資料庫、上傳目錄及應用金鑰。SQLite 使用 WAL，應使用 SQLite 備份方式或停機取得一致副本。
- 交付 ZIP 排除實際資料庫、會員資料、上傳檔、`.env`、vendor 與快取，安裝後由遷移建立乾淨環境。

## 驗收

```powershell
php vendor/bin/phpunit --no-progress
```

本次 41 項測試、434 項斷言全部通過。測試採記憶體 SQLite 與測試檔案磁碟，不重建使用中的資料庫。

另以真實本機 HTTP、Cookie、CSRF、multipart 驗證註冊、登入、上傳、審核、公開搜尋、登出再登入及影音分段讀取；產生的測試帳號與檔案已清除。亦檢查手機導覽、登入及註冊表單顯示。

## 對外上線範圍

目前可在本機使用，尚未部署公開網域。公開營運需配置正式 Web Server、HTTPS、審核與備份；網站根目錄設為 `public`，正式環境設定 `APP_ENV=production`、`APP_DEBUG=false`、`SESSION_SECURE_COOKIE=true`。

電子郵件驗證及忘記密碼／重設密碼流程已完成。現階段依使用者選擇採本機郵件紀錄，尚未設定正式 SMTP，也未驗證真實信箱收件。惡意程式掃描、影音轉檔與雲端物件儲存仍屬後續項目。

## 程式位置

- `app/Models`：會員、館藏、媒體模型。
- `app/Http/Controllers`：帳號、會員投稿、搜尋、媒體授權與審核。
- `app/Services`：檔案檢查及交易式儲存。
- `database/migrations`、`database/seeders`：資料表與示範館藏。
- `resources/views`、`public`：繁體中文介面與樣式。
- `tests/Feature/MuseumTest.php`：功能驗收。

先前 UI／UX 文件屬於介面階段的歷史紀錄；本文件為會員資料庫版操作依據。

## 電子郵件驗證與忘記密碼（本次新增）

- 新註冊會員登入後，先進入驗證提示頁。未驗證可瀏覽公開館藏及會員中心，上傳、編輯、下載原檔及審核需完成驗證。
- 驗證郵件的簽章連結有效 60 分鐘，需使用相同會員登入；可每 60 秒重新寄送一次。過期或遭修改會顯示可重新申請的提示頁。
- 登入頁提供「忘記密碼」入口。申請時使用一致回覆，不公開此信箱是否存在；每 IP 每分鐘最多 5 次，同一帳號寄送間隔至少 60 秒。
- 密碼重設連結有效 60 分鐘，成功使用後失效；重新寄發會取代舊連結。資料庫只儲存權杖雜湊。
- 新密碼至少要有 8 個字元，請同時使用英文字母和數字。密碼最多 72 位元組，請再輸入一次確認。成功後不自動登入，必須重新輸入新密碼。
- 重設後既有 Session 及記住登入憑證失效，電子郵件驗證狀態保留。未驗證帳號重設密碼不會自動變成已驗證。
- 升級前未具密碼指紋的舊 Session 需重新登入；既有未驗證會員需重新寄送驗證郵件，不會自動標記已驗證。

### 本機收取測試郵件

預設 `MAIL_MAILER=log`，不會寄到真實信箱。郵件內容及可點選連結記錄在專案的 `storage/logs/mail.log`。僅在自己的開發電腦使用：

```powershell
Get-Content -LiteralPath storage/logs/mail.log -Tail 250
```

找到對應收件者的「驗證電子郵件」或「重設密碼」連結，複製到瀏覽器。驗證連結需登入同一帳號；重設連結請在登出狀態使用。若複製 HTML 中的連結，將 `&amp;` 還原為 `&`。紀錄已解碼，不需再次做 quoted-printable 解碼。

此紀錄包含有效的驗證／重設連結，應視為敏感資料，不可分享、公開於網站或加入版本控制。公開註冊的伺服器應切換 SMTP，不使用 log 模式；請定期輪替或清除本機測試郵件紀錄。

### 日後設定正式 SMTP

將以下欄位寫入伺服器私有 `.env`（不需把密碼貼到聊天）：

```dotenv
APP_URL=https://你的網站網域
MAIL_MAILER=smtp
MAIL_HOST=供應商提供的SMTP主機
MAIL_PORT=587
MAIL_SCHEME=smtp
MAIL_USERNAME=供應商提供的帳號
MAIL_PASSWORD=供應商提供的應用程式密碼或憑證
MAIL_FROM_ADDRESS=已驗證的寄件信箱
MAIL_FROM_NAME="線上文化博物館"
```

依寄信供應商設定：587 通常使用 smtp／STARTTLS，465 使用 smtps。寄件網域驗證與 SPF、DKIM、DMARC 依供應商指示設定。變更後執行 `php artisan config:clear` 並重新啟動服務，再以自己的真實信箱確認驗證信、重設信及垃圾郵件分類。

郵件連結固定使用 `APP_URL`，請確保與實際使用的協定、網域及埠號一致；更換網域或金鑰後請重新寄發舊驗證連結。郵件同步寄送，SMTP 逾時上限 15 秒；寄送失敗會記錄不含郵件權杖的錯誤，會員可稍後重試。

已加入每日清除過期重設權杖排程。正式伺服器需每分鐘呼叫 `php artisan schedule:run`；本機也可手動執行 `php artisan auth:clear-resets`。未執行排程不影響過期權杖拒絕使用。

### 本次新增驗收範圍

自動測試涵蓋註冊通知、未驗證投稿阻擋、簽章正確／過期／被改動／錯誤帳號、重新寄送、寄信次數限制、雜湊權杖、重設確認不一致、弱密碼、過期權杖、舊連結被取代、成功後不可重用、舊密碼失效、新密碼登入、舊 Session 撤銷及真實郵件模板渲染。

另以正在運行的本機 HTTP 網站實測註冊→讀取本機郵件→驗證→登入→忘記密碼→讀取重設郵件→設定新密碼→拒絕舊密碼→新密碼登入→登出，並確認 CSRF 與另一個登入工作階段失效。臨時測試會員及重設權杖已清除；沒有對外寄信，也沒有變更既有會員密碼。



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

