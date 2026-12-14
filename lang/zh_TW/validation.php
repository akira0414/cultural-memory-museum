<?php

return [
    'required' => '請填寫 :attribute。', 'required_with' => '填寫 :values 時，也需要填寫 :attribute。',
    'required_if' => '此操作需要填寫 :attribute。', 'accepted' => '請確認並勾選 :attribute。',
    'email' => ':attribute 的格式不正確。', 'unique' => ':attribute 已被使用。',
    'confirmed' => ':attribute 的兩次輸入不一致。', 'string' => ':attribute 必須是文字。',
    'integer' => ':attribute 必須是整數。', 'boolean' => ':attribute 的值不正確。',
    'in' => ':attribute 不在允許的選項內。', 'not_in' => ':attribute 目前不允許此操作。',
    'file' => ':attribute 必須是有效檔案。', 'uploaded' => ':attribute 上傳失敗，請檢查檔案大小並重新選取。',
    'date_format' => ':attribute 請使用 :format 格式。',
    'min' => ['string' => ':attribute 至少需要 :min 個字。', 'numeric' => ':attribute 不可小於 :min。'],
    'max' => ['string' => ':attribute 最多 :max 個字。', 'numeric' => ':attribute 不可大於 :max。', 'file' => ':attribute 超過大小上限（:max KB）。'],
    'gte' => ['numeric' => ':attribute 不得早於 :value。'],
    'password' => ['letters' => ':attribute 至少需要一個英文字母。', 'numbers' => ':attribute 至少需要一個數字。',
        'mixed' => ':attribute 需要包含大小寫字母。', 'symbols' => ':attribute 需要包含符號。'],
    'attributes' => ['email' => '電子郵件', 'password' => '密碼', 'name' => '顯示名稱',
        'review_note' => '審核說明', 'intent' => '送出方式', 'year_start' => '起始年份', 'year_end' => '結束年份'],
];
