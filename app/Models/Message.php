<?php

namespace App\Models;

use App\Support\ImageProxy;
use App\Support\Welcome;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Message extends Model
{
    public const FOLDERS = ['inbox', 'sent', 'drafts', 'spam', 'trash', 'archive'];

    protected $guarded = ['id', 'user_id'];

    protected function casts(): array
    {
        return [
            'to' => 'array',
            'cc' => 'array',
            'bcc' => 'array',
            'is_read' => 'boolean',
            'is_starred' => 'boolean',
            'has_attachments' => 'boolean',
            'date' => 'datetime',
            'scheduled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    public static function makeSnippet(?string $text, ?string $html): string
    {
        $source = $text !== null && trim($text) !== '' ? $text : strip_tags((string) $html);
        $source = html_entity_decode($source, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return mb_substr(trim(preg_replace('/\s+/u', ' ', $source)), 0, 200);
    }

    /** A server's own additions may word some messages per language: returns [subject, body] or null. */
    public static ?\Closure $localizer = null;

    private function localized(): ?array
    {
        return self::$localizer ? (self::$localizer)($this) : null;
    }

    /** The founder's welcome note follows the interface language. */
    private function welcomeText(): ?array
    {
        return $this->message_id === Welcome::MESSAGE_ID && $this->from_email === Welcome::EMAIL
            ? Welcome::content(app()->getLocale())
            : null;
    }

    public function summary(): array
    {
        $welcome = $this->welcomeText();
        $local = $this->localized();

        return [
            'id' => $this->id,
            'folder' => $this->folder,
            'from_name' => $this->from_name,
            'from_email' => $this->from_email,
            'to' => $this->to ?? [],
            'subject' => $welcome['subject'] ?? $local[0] ?? $this->subject,
            'snippet' => $welcome['snippet'] ?? ($local ? self::makeSnippet($local[1], null) : $this->snippet),
            'is_read' => $this->is_read,
            'is_starred' => $this->is_starred,
            'has_attachments' => $this->has_attachments,
            'date' => optional($this->date)->toIso8601String(),
            'scheduled_at' => optional($this->scheduled_at)->toIso8601String(),
        ];
    }

    /** Pictures stored with the message were linked with the address of the day: point them at this one. */
    private function ownAttachmentLinks(?string $html): ?string
    {
        if (! $html || ! str_contains($html, '/attachments/')) {
            return $html;
        }
        $mine = $this->attachments->keyBy('id');

        return preg_replace_callback('#https?://[^"\'\s<>)]+?/attachments/(\d+)(?=["\'\s<>)])#', fn ($m) => $mine->has((int) $m[1]) ? route('attachments.show', (int) $m[1]) : $m[0], $html);
    }

    public function detail(): array
    {
        return $this->summary() + [
            'cc' => $this->cc ?? [],
            'bcc' => $this->bcc ?? [],
            'reply_to' => $this->reply_to,
            'message_id' => $this->message_id,
            'text_body' => $this->welcomeText()['text'] ?? $this->localized()[1] ?? $this->text_body,
            'html_body' => ImageProxy::rewrite($this->ownAttachmentLinks($this->welcomeText()['html'] ?? $this->html_body)),
            'attachments' => $this->attachments->map(fn (Attachment $a) => [
                'id' => $a->id,
                'filename' => $a->filename,
                'mime' => $a->mime,
                'size' => $a->size,
                'url' => route('attachments.show', $a),
            ])->values(),
        ];
    }
}
