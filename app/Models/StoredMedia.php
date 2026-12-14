<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoredMedia extends Model
{
    protected $guarded = ['id'];
    protected $hidden = ['path', 'checksum'];
    public function item(): BelongsTo { return $this->belongsTo(ArchiveItem::class, 'archive_item_id'); }
}
