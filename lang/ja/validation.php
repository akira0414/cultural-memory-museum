<?php

return [
    'required' => ':attributeを入力してください。',
    'required_with' => ':valuesを入力する場合は:attributeも入力してください。',
    'required_if' => ':attributeが必要です。',
    'accepted' => ':attributeに同意してください。',
    'email' => ':attributeの形式が正しくありません。',
    'unique' => ':attributeは既に使用されています。',
    'confirmed' => ':attributeが一致しません。',
    'string' => ':attributeは文字列で入力してください。',
    'integer' => ':attributeは整数で入力してください。',
    'boolean' => ':attributeの値が正しくありません。',
    'in' => ':attributeの選択が正しくありません。',
    'not_in' => ':attributeは選択できません。',
    'file' => ':attributeには有効なファイルを選択してください。',
    'uploaded' => ':attributeのアップロードに失敗しました。サイズを確認してください。',
    'date_format' => ':attributeは:format形式で入力してください。',
    'min' => ['string' => ':attributeは:min文字以上で入力してください。', 'numeric' => ':attributeは:min以上にしてください。'],
    'max' => ['string' => ':attributeは:max文字以内で入力してください。', 'numeric' => ':attributeは:max以下にしてください。', 'file' => ':attributeは:max KB以下にしてください。'],
    'gte' => ['numeric' => ':attributeは:value以降にしてください。'],
    'password' => [
        'letters' => ':attributeには英字を含めてください。',
        'numbers' => ':attributeには数字を含めてください。',
        'mixed' => ':attributeには大文字と小文字を含めてください。',
        'symbols' => ':attributeには記号を含めてください。',
    ],
    'attributes' => [
        'email' => 'メールアドレス', 'password' => 'パスワード', 'name' => '表示名',
        'review_note' => '審査コメント', 'intent' => '送信方法', 'year_start' => '開始年', 'year_end' => '終了年',
    ],
];
