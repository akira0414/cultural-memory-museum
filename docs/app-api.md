# 外部 App API v1

供原生 App 使用。由 Laravel 提供，GitHub Pages 靜態站無法處理這些請求。請先在網站註冊會員。未驗證信箱也能登入及讀取已發布館藏。API 不提供投稿、審核、私有原檔下載或其他會員的帳號資料。

## 伺服器設定

在 PHP 8.4.1 以上的專案環境執行 `composer install` 和 `php artisan migrate`。正式站請啟用 HTTPS，將 `APP_URL` 設為 App 可連線的網站根網址，並關閉 `APP_DEBUG`。若有快取設定，請重新產生。排程器每天清理過期超過 24 小時的權杖，未執行排程也會檢查有效期限。

本機可用 `http://127.0.0.1:8000/api/v1`。手機上的 127.0.0.1 指向手機本身，實機測試請改用手機可連到的 HTTPS 測試站，並同步設定 APP_URL，讓圖片及預覽網址可用。

## JavaScript 串接範例

```js
const base = "https://museum.example.org/api/v1";

async function api(path, { method = "GET", token, body } = {}) {
  const headers = { Accept: "application/json" };
  if (body) headers["Content-Type"] = "application/json";
  if (token) headers.Authorization = `Bearer ${token}`;
  const res = await fetch(base + path, { method, headers, body: JSON.stringify(body) });
  if (res.status === 204) return;
  const json = await res.json();
  if (!res.ok) throw Object.assign(new Error(json.message), {
    status: res.status, errors: json.errors, retryAfter: res.headers.get("Retry-After")
  });
  return json;
}

async function example(email, password) {
  const session = await api("/login", {
    method: "POST", body: { email, password, device_name: "手機" }
  });
  const token = session.access_token;
  try {
    const { data: user } = await api("/me", { token });
    const query = new URLSearchParams({ q: "街角", type: "照片", per_page: "10" });
    const { data, meta } = await api("/collections?" + query, { token });
    const detail = data.length ? await api("/collections/" + data[0].id, { token }) : null;
    return { user, data, meta, detail: detail?.data };
  } finally {
    await api("/logout", { method: "POST", token });
  }
}
```

範例完成後會登出。實際 App 可將權杖存入系統安全儲存區，使用者登出時再撤銷並清除。請勿將密碼或權杖寫入網址或日誌。只有 API 請求需要 Authorization，圖片及公開預覽請直接使用回傳的網址。

## 端點與回應

| 方法及路徑 | 用途 | 成功回應 |
| --- | --- | --- |
| POST /login | JSON 必填 email、password，可選 device_name（最多 80 字） | 200，含 token_type、access_token、expires_at、user |
| GET /me | 本人資料 | 200，data 為會員物件 |
| GET /collections | 已發布館藏 | 200，data 為陣列，meta 為分頁資訊 |
| GET /collections/{id} | 已發布館藏詳情 | 200，data 為單筆物件 |
| POST /logout | 撤銷本次登入的權杖 | 204，無內容 |

登入後請傳送 `Authorization: Bearer <access_token>`。權杖有效 30 天，expires_at 為 UTC ISO 8601 時間。每次登入獨立核發，重設密碼後全部失效。會員物件包含 id、name、email、email_verified。

列表支援下列查詢參數，均可省略。

| 參數 | 可用值 |
| --- | --- |
| q、place | 關鍵字、完整地點，各最多 200 字 |
| type | 照片、影片、文檔、音檔 |
| era | 年代起始年，如 1960，1000 至 2090 的 10 倍數 |
| yearFrom、yearTo | 起訖年份，1000 至 2100 |
| sort | default（最新發布優先）、year-desc、year-asc、title |
| page、per_page | 頁碼 1 至 100000，每頁 1 至 100 筆，預設第 1 頁、24 筆 |

meta 包含 current_page、last_page、per_page、total。每筆包含 id、title、type、year、year_label、place、person、keywords、license、image、preview_url、is_demo。詳情另含 description、source、event、people、preview_text。缺少年份或預覽時對應欄位可為 null。示範館藏可能只有示意圖。使用媒體前請確認各筆 license。

## 錯誤處理

錯誤 JSON 含 message。401 表示登入失敗或需重新登入，404 表示館藏不存在或尚未發布，422 的 errors 提供各欄位錯誤，429 請依 Retry-After 秒數稍後重試。同一信箱與 IP 連續失敗 5 次會暫停登入，與網站共用計數。登入每 IP 每分鐘最多 20 次，其餘端點每會員每分鐘合計 120 次。
