<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * openmeru.com/docs: the README rendered as a documentation page with a
 * section menu, so the guide lives in one place (the repository) and the
 * site never drifts from it.
 */
class DocsController extends Controller
{
    public const REPO = 'https://github.com/WeslleyHarakawa/OpenMeru';

    public function show(): View
    {
        // The README is the English guide; docs/i18n holds it in the other interface languages.
        $translated = base_path('docs/i18n/'.app()->getLocale().'.md');
        $markdown = (string) file_get_contents(is_file($translated) ? $translated : base_path('README.md'));
        // The logo banner and the screenshots belong to the GitHub page, not the docs.
        $markdown = preg_replace('/^<p align="center">.*?<\/p>\s*/s', '', $markdown);
        $markdown = preg_replace('/^## Screenshots\n.*?(?=^## )/ms', '', $markdown);
        $markdown = str_replace('](docs/', ']('.self::REPO.'/blob/main/docs/', $markdown);

        $html = (string) Str::markdown($markdown, ['html_input' => 'allow', 'allow_unsafe_links' => false]);

        $sections = [];
        $html = preg_replace_callback('/<h2>(.*?)<\/h2>/', function ($m) use (&$sections) {
            $title = trim(strip_tags($m[1]));
            $id = Str::slug($title) ?: 'section';
            if (in_array($id, array_column($sections, 'id'), true) || $id === 'section') {
                $id .= '-'.(count($sections) + 1);
            }
            $sections[] = ['id' => $id, 'title' => $title];

            return '<h2 id="'.$id.'">'.$m[1].'</h2>';
        }, $html);

        return view('docs', ['html' => $html, 'sections' => $sections, 'repo' => self::REPO]);
    }
}
