<?php

use App\Markdown;
use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;

// The pages' Markdown is kept parsed in the file cache (App\Markdown), here in a folder of the test's own.
beforeEach(function () {
    $this->folder = storage_path('framework/testing/markdown-'.getmypid());
    File::ensureDirectoryExists($this->folder);
    config(['cache.stores.file' => ['driver' => 'file', 'path' => "$this->folder/cache"]]);
});

afterEach(fn () => File::deleteDirectory($this->folder));

it('parses a page once, and afresh as soon as it changes', function () {
    $parsed = 0;
    Event::listen(function (KeyWritten $event) use (&$parsed) {
        $parsed += $event->storeName === 'file' ? 1 : 0;
    });

    file_put_contents($page = "$this->folder/page.md", "---\ntitle: A page\npoints: [one, two]\n---\n\n## Before\n\nSome words.\n");
    $read = Markdown::read($page);
    expect($read['meta'])->toBe(['title' => 'A page', 'points' => ['one', 'two']])
        ->and($read['html'])->toContain('<h2 id="before">Before</h2>')
        ->and(Markdown::read($page))->toBe($read)
        ->and($parsed)->toBe(1)
        ->and("$this->folder/cache")->toBeDirectory();

    file_put_contents($page, "---\ntitle: The page, changed\n---\n\n## After\n\nOther words.\n");
    $changed = Markdown::read($page);
    expect($changed['meta'])->toBe(['title' => 'The page, changed'])
        ->and($changed['contents'])->toBe(['after' => 'After'])
        ->and($parsed)->toBe(2);
});

it('reads a page all the same when the cache can\'t be used', function () {
    // A file stands where the cache's folder should be: nothing can be kept there.
    file_put_contents("$this->folder/cache", '');
    file_put_contents($page = "$this->folder/page.md", "---\ntitle: A page\n---\n\n## Before\n\nSome words.\n");

    expect(Markdown::read($page)['meta'])->toBe(['title' => 'A page']);
});
