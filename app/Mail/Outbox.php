<?php

namespace App\Mail;

use App\Models\Message;
use App\Models\Setting;
use App\Models\User;
use App\Support\HtmlSanitizer;
use App\Support\Locales;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Sends mail from a mailbox through the SMTP relay saved in the admin
 * settings (Brevo), and files a copy in the sender's Sent folder.
 */
class Outbox
{
    /** SMTP relays the admin can pick in Settings → Sending; "custom" is any other SMTP server. */
    public const PROVIDERS = [
        'brevo' => ['name' => 'Brevo', 'host' => 'smtp-relay.brevo.com', 'port' => 587, 'api' => true, 'url' => 'https://app.brevo.com/settings/keys/smtp'],
        'smtp2go' => ['name' => 'SMTP2GO', 'host' => 'mail.smtp2go.com', 'port' => 587, 'api' => false, 'url' => 'https://app.smtp2go.com/settings/users/'],
        'mailgun' => ['name' => 'Mailgun', 'host' => 'smtp.mailgun.org', 'port' => 587, 'api' => false, 'url' => 'https://app.mailgun.com/'],
        'postmark' => ['name' => 'Postmark', 'host' => 'smtp.postmarkapp.com', 'port' => 587, 'api' => false, 'url' => 'https://account.postmarkapp.com/servers'],
        'sendgrid' => ['name' => 'SendGrid', 'host' => 'smtp.sendgrid.net', 'port' => 587, 'login' => 'apikey', 'api' => false, 'url' => 'https://app.sendgrid.com/settings/api_keys'],
        'ses' => ['name' => 'Amazon SES', 'host' => 'email-smtp.eu-west-1.amazonaws.com', 'port' => 587, 'api' => false, 'url' => 'https://console.aws.amazon.com/ses/home#/smtp'],
        'resend' => ['name' => 'Resend', 'host' => 'smtp.resend.com', 'port' => 465, 'login' => 'resend', 'api' => false, 'url' => 'https://resend.com/api-keys'],
        'custom' => ['name' => 'SMTP', 'host' => '', 'port' => 587, 'api' => false],
    ];

    public static function provider(): string
    {
        $key = (string) Setting::get('smtp_provider', 'brevo');

        return isset(self::PROVIDERS[$key]) ? $key : 'custom';
    }

    public static function smtp(): array
    {
        return [
            'host' => Setting::get('smtp_host', 'smtp-relay.brevo.com'),
            'port' => (int) Setting::get('smtp_port', '587'),
            'username' => Setting::get('smtp_username'),
            'password' => Setting::get('smtp_password'),
        ];
    }

    public static function configured(): bool
    {
        $smtp = self::smtp();

        return $smtp['host'] && $smtp['username'] && $smtp['password'];
    }

    public static function transport(): TransportInterface
    {
        // Tests bind their own, so sending can be checked without a relay.
        if (app()->bound('openmeru.transport')) {
            return app('openmeru.transport');
        }
        if (! self::configured()) {
            throw new RuntimeException('SMTP is not configured. Save the Brevo SMTP settings in /admin first.');
        }

        $smtp = self::smtp();
        $transport = new EsmtpTransport($smtp['host'], $smtp['port'], $smtp['port'] === 465);
        $transport->setUsername($smtp['username']);
        $transport->setPassword($smtp['password']);

        return $transport;
    }

    /** Point Laravel's own mailer (password reset notices) at the same relay. */
    public static function applyToLaravel(): void
    {
        $smtp = self::smtp();
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $smtp['host'],
            'mail.mailers.smtp.port' => $smtp['port'],
            'mail.mailers.smtp.username' => $smtp['username'],
            'mail.mailers.smtp.password' => $smtp['password'],
            'mail.from.address' => Setting::get('system_from', 'hello@'.config('inbound.domain')),
            'mail.from.name' => 'OpenMeru Mail',
        ]);
        Mail::purge('smtp');
    }

    /**
     * @param  array{to: string[], cc: string[], bcc: string[], subject: string, body: string}  $data
     * @param  UploadedFile[]  $uploads
     * @param  iterable<\App\Models\Attachment>  $carried  files of another message sent along, as when forwarding
     */
    public function send(User $user, array $data, array $uploads = [], ?Message $replyTo = null, ?Message $draft = null, iterable $carried = []): Message
    {
        $domain = Str::after($user->email, '@');
        $messageId = Str::uuid()->toString().'@'.$domain;
        $text = $this->withSignature($user, $data['body']);
        // Formatted body from the editor (already cleaned); plain text otherwise.
        $rich = HtmlSanitizer::clean($data['html'] ?? '');
        $html = $rich !== ''
            ? $this->wrapHtml($rich.$this->signatureHtml($user))
            : ($user->signature_html ? $this->wrapHtml(nl2br(e(rtrim($data['body'])), false).$this->signatureHtml($user)) : $this->toHtml($text));

        $email = (new Email)
            ->from(new Address($user->email, $user->name))
            ->subject($data['subject'])
            ->text($text)
            ->html($html);

        foreach ($data['to'] as $address) {
            $email->addTo($address);
        }
        foreach ($data['cc'] as $address) {
            $email->addCc($address);
        }
        foreach ($data['bcc'] as $address) {
            $email->addBcc($address);
        }

        $headers = $email->getHeaders();
        $headers->addIdHeader('Message-ID', $messageId);

        if ($replyTo && $replyTo->message_id) {
            $references = array_values(array_filter(array_merge(
                preg_split('/\s+/', trim((string) $replyTo->references)) ?: [],
                [$replyTo->message_id]
            )));
            $headers->addIdHeader('In-Reply-To', $replyTo->message_id);
            $headers->addIdHeader('References', array_map(fn ($id) => trim($id, '<>'), $references));
        }

        foreach ($uploads as $file) {
            $email->attachFromPath($file->getRealPath(), $file->getClientOriginalName(), $file->getMimeType());
        }
        // Files already stored with the draft (a scheduled message keeps its attachments there).
        foreach (collect($draft?->attachments ?? [])->concat($carried) as $attachment) {
            $path = Storage::disk('local')->path($attachment->path);
            if (is_file($path)) {
                $email->attachFromPath($path, $attachment->filename, $attachment->mime ?: null);
            }
        }

        (new Mailer(self::transport()))->send($email);

        $message = $draft ?? new Message;
        $message->user_id = $user->id;
        $message->forceFill([
            'folder' => 'sent',
            'message_id' => $messageId,
            'in_reply_to' => $replyTo?->message_id,
            'references' => $replyTo ? trim(($replyTo->references ? $replyTo->references.' ' : '').$replyTo->message_id) : null,
            'from_name' => $user->name,
            'from_email' => $user->email,
            'to' => $data['to'],
            'cc' => $data['cc'],
            'bcc' => $data['bcc'],
            'subject' => $data['subject'],
            'text_body' => $text,
            'html_body' => $rich !== '' ? $rich.$this->signatureHtml($user) : ($user->signature_html ? nl2br(e(rtrim($data['body'])), false).$this->signatureHtml($user) : null),
            'snippet' => Message::makeSnippet($text, null),
            'is_read' => true,
            'has_attachments' => count($uploads) > 0 || collect($carried)->isNotEmpty() || ($draft && $draft->attachments()->exists()),
            'date' => now(),
            'scheduled_at' => null,
        ])->save();

        foreach ($carried as $original) {
            $message->attachments()->create($original->copyAttributes($user->id));
        }
        foreach ($uploads as $file) {
            $path = $file->store('attachments/'.$user->id, 'local');
            $message->attachments()->create([
                'filename' => $file->getClientOriginalName(),
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
                'path' => $path,
            ]);
        }

        return $message;
    }

    /**
     * Automatic forwarding: re-sends a received message from the mailbox's
     * own address (the original sender is kept as Reply-To), since the relay
     * only accepts senders on the mailbox domain.
     */
    public function forwardCopy(User $user, Message $message): void
    {
        $from = $message->from_name ? $message->from_name.' <'.$message->from_email.'>' : (string) $message->from_email;
        // Written in the mailbox owner's language.
        $locale = Locales::supported($user->locale) ? $user->locale : 'en';
        $header = __('forwarded', [], $locale)."\n"
            .__('from', [], $locale).": {$from}\n"
            .__('mail.date', [], $locale).': '.optional($message->date)->format('d/m/Y H:i \U\T\C')."\n"
            .__('subject', [], $locale).': '.$message->subject."\n"
            .__('to', [], $locale).': '.implode(', ', $message->to ?? [])."\n\n";

        $email = (new Email)
            ->from(new Address($user->email, $user->name))
            ->to($user->forward_to)
            ->subject((string) ($message->subject ?: __('noSubject', [], $locale)))
            ->text($header.($message->text_body ?? strip_tags((string) $message->html_body)));

        // Pictures inside the text live behind this mailbox's sign-in: they travel with the copy.
        $html = (string) $message->html_body;
        $inside = [];
        foreach ($message->attachments as $attachment) {
            $link = '#https?://[^"\'\s<>)]+?/attachments/'.$attachment->id.'(?=["\'\s<>)])#';
            if (preg_match($link, $html)) {
                $html = preg_replace($link, 'cid:inline-'.$attachment->id, $html);
                $inside[$attachment->id] = true;
            }
        }

        if ($html !== '') {
            $email->html('<div style="font-family:Arial,sans-serif;font-size:13px;color:#555;border-bottom:1px solid #ddd;padding-bottom:8px;margin-bottom:12px">'
                .nl2br(e($header), false).'</div>'.$html);
        }
        if ($message->reply_to || $message->from_email) {
            $email->replyTo($message->reply_to ?: $message->from_email);
        }
        $email->getHeaders()->addTextHeader('X-OpenMeru-Forwarded', $user->email);

        foreach ($message->attachments as $attachment) {
            $path = Storage::disk('local')->path($attachment->path);
            if (! is_file($path)) {
                continue;
            }
            if (isset($inside[$attachment->id])) {
                $email->embedFromPath($path, 'inline-'.$attachment->id, $attachment->mime ?: null);
            } else {
                $email->attachFromPath($path, $attachment->filename, $attachment->mime ?: null);
            }
        }

        (new Mailer(self::transport()))->send($email);
    }

    private function withSignature(User $user, string $body): string
    {
        $signature = trim((string) $user->signature);
        if ($signature === '' && $user->signature_html) {
            // Text version of the styled signature, for mail clients that show plain text.
            $signature = trim(html_entity_decode(strip_tags(preg_replace('#<(br|/p|/div|/li|/h[1-6])\s*/?>#i', "\n", (string) $user->signature_html)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $signature = preg_replace("/\n{3,}/", "\n\n", $signature) ?? $signature;
        }

        return $signature === '' ? $body : rtrim($body)."\n\n-- \n".$signature;
    }

    private function signatureHtml(User $user): string
    {
        if ($user->signature_html) {
            return '<div style="margin-top:18px">'.$user->signature_html.'</div>';
        }
        $signature = trim((string) $user->signature);

        return $signature === '' ? '' : '<p>-- <br>'.nl2br(e($signature), false).'</p>';
    }

    /** Sends a draft as it was saved (a scheduled message when its time comes). */
    public function sendDraft(Message $draft): Message
    {
        $user = $draft->user;
        $replyTo = $draft->in_reply_to ? Message::where('user_id', $user->id)->where('message_id', $draft->in_reply_to)->first() : null;
        $data = [
            'to' => $draft->to ?? [],
            'cc' => $draft->cc ?? [],
            'bcc' => $draft->bcc ?? [],
            'subject' => (string) $draft->subject,
            'body' => (string) $draft->text_body,
            'html' => (string) $draft->html_body,
        ];

        return $this->send($user, $data, [], $replyTo, $draft);
    }

    private function wrapHtml(string $inner): string
    {
        return '<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.55;color:#1b2230">'.$inner.'</div>';
    }

    private function toHtml(string $text): string
    {
        $escaped = nl2br(e($text), false);

        return '<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.55;color:#1b2230">'.$escaped.'</div>';
    }
}
