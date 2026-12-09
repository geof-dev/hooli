<?php

namespace App;

/**
 * What the Hooli app knows about ingredients and medicines, in English, as exported from the app by
 * scripts/export-kb.mjs into resources/data/kb.json. The site's ingredient and medicine pages read it, so they
 * say what the app says.
 */
final class Kb
{
    /** @var array{exported: string, substances: array<string, array<string, mixed>>, medicines: array<string, array<string, mixed>>}|null */
    private static ?array $data = null;

    /** @return array<string, mixed>|null */
    public static function substance(string $id): ?array
    {
        return self::data()['substances'][$id] ?? null;
    }

    /** @return array<string, mixed>|null */
    public static function medicine(string $id): ?array
    {
        return self::data()['medicines'][$id] ?? null;
    }

    /** The day the file was exported from the app, as YYYY-MM-DD. */
    public static function exported(): string
    {
        return self::data()['exported'];
    }

    private static function data(): array
    {
        return self::$data ??= json_decode(file_get_contents(resource_path('data/kb.json')), true, flags: JSON_THROW_ON_ERROR);
    }
}
