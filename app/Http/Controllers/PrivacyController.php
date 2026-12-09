<?php

namespace App\Http\Controllers;

use Illuminate\Support\Carbon;
use Illuminate\View\View;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\FrontMatter\FrontMatterExtension;
use League\CommonMark\MarkdownConverter;

/**
 * The privacy policy, written once per language in resources/privacy/{locale}.md, its title, description and date in
 * the front matter. It says what the app and the site actually do: change it with them.
 */
class PrivacyController extends Controller
{
    public function __invoke(): View
    {
        $policy = $this->read(app()->getLocale());

        return view('privacy', [
            'title' => $policy['title'].' | Hooli',
            'heading' => $policy['title'],
            'description' => $policy['description'],
            'updated' => $policy['updated'],
            'html' => $policy['html'],
        ]);
    }

    /**
     * The Estonian policy, for the app's Estonian users. Estonian is not a language of the site, so this is a plain
     * page of its own, with the words of the page taken from the policy's front matter.
     */
    public function estonian(): View
    {
        $policy = $this->read('et');

        return view('privacy-et', [
            'title' => $policy['title'].' | Hooli',
            'heading' => $policy['title'],
            'description' => $policy['description'],
            'updated' => $policy['updated']->locale('et')->isoFormat('LL'),
            'updatedLabel' => $policy['updated_label'],
            'html' => $policy['html'],
        ]);
    }

    /** @return array{title: string, description: string, updated: Carbon, updated_label: ?string, html: string} */
    private function read(string $locale): array
    {
        $environment = new Environment;
        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new FrontMatterExtension);
        $rendered = (new MarkdownConverter($environment))->convert(file_get_contents(resource_path("privacy/$locale.md")));
        $meta = $rendered->getFrontMatter();

        return [
            'title' => $meta['title'],
            'description' => $meta['description'],
            'updated' => Carbon::parse($meta['updated']),
            'updated_label' => $meta['updated_label'] ?? null,
            'html' => $rendered->getContent(),
        ];
    }
}
