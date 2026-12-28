<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\User;

/**
 * The founder's welcome note. It is placed once in the inbox of whoever runs the install
 * (admin mailboxes, never the people they create mailboxes for) and reads in the language
 * of the interface. Nothing is sent over the network; replying writes to the founder.
 */
class Welcome
{
    public const MESSAGE_ID = 'founder-welcome@openmeru.com';

    public const EMAIL = 'weslleyharakawa@gmail.com';

    public const LINKEDIN = 'https://www.linkedin.com/in/weslleyharakawa';

    public const SITE = 'https://openmeru.com';

    public const COFFEE = 'https://buymeacoffee.com/weslleyharakawa';

    public static function deliver(User $user): void
    {
        if (! $user->is_admin || Setting::get('founder_welcome_'.$user->id)) {
            return;
        }
        // Remembered apart from the message, so deleting it does not bring it back.
        Setting::put('founder_welcome_'.$user->id, '1');

        $text = self::content(app()->getLocale());
        $user->messages()->create([
            'folder' => 'inbox',
            'message_id' => self::MESSAGE_ID,
            'from_name' => 'Weslley Harakawa',
            'from_email' => self::EMAIL,
            'to' => [$user->email],
            'subject' => $text['subject'],
            'text_body' => $text['text'],
            'html_body' => $text['html'],
            'snippet' => $text['snippet'],
            'date' => now(),
        ]);
    }

    /** @return array{subject: string, text: string, html: string, snippet: string} */
    public static function content(string $locale): array
    {
        $body = __('founderBody', ['email' => self::EMAIL], $locale);
        $coffee = __('buyCoffee', [], $locale);
        $paragraphs = explode("\n\n", $body);
        $signature = array_pop($paragraphs);
        // The founder's name and the project's are links, wherever the text says them.
        $links = ['Weslley Harakawa' => self::LINKEDIN, 'OpenMeru' => self::SITE];
        $link = fn (array $m) => '<a href="'.$links[$m[0]].'" target="_blank" rel="noopener">'.$m[0].'</a>';
        $paragraph = fn (string $p) => '<p>'.nl2br(preg_replace_callback('/Weslley Harakawa|OpenMeru/', $link, e($p)), false).'</p>';
        $button = '<p><a href="'.self::COFFEE.'" target="_blank" rel="noopener" style="display:inline-block;padding:12px 22px;border-radius:10px;background:#ffdd00;color:#111111;font-weight:700;text-decoration:none">&#9749; '.e($coffee).'</a></p>';

        return [
            'subject' => __('founderSubject', [], $locale),
            'text' => implode("\n\n", $paragraphs)."\n\n".$coffee.': '.self::COFFEE."\n\n".$signature,
            'html' => implode('', array_map($paragraph, $paragraphs)).$button.$paragraph($signature),
            'snippet' => \App\Models\Message::makeSnippet($body, null),
        ];
    }
}
