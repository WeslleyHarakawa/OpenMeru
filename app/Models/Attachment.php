<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attachment extends Model
{
    protected $guarded = ['id'];

    /** Copies the file for another message of the same mailbox and returns the new record's values. */
    public function copyAttributes(int $userId): array
    {
        $path = 'attachments/'.$userId.'/'.Str::uuid();
        Storage::disk('local')->copy($this->path, $path);

        return ['filename' => $this->filename, 'mime' => $this->mime, 'size' => $this->size, 'content_id' => $this->content_id, 'path' => $path];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }
}
