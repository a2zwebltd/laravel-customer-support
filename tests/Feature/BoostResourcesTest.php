<?php

use Illuminate\Support\Facades\Blade;
use Symfony\Component\Yaml\Yaml;

function boostPath(string $path = ''): string
{
    return dirname(__DIR__, 2).'/resources/boost'.($path !== '' ? '/'.$path : '');
}

/**
 * @return array<string, mixed>
 */
function boostFrontmatter(string $contents): array
{
    if (! preg_match('/\A---\R(.*?)\R---\R/s', $contents, $matches)) {
        return [];
    }

    if (class_exists(Yaml::class)) {
        return (array) Yaml::parse($matches[1]);
    }

    $data = [];
    foreach (preg_split('/\R/', $matches[1]) as $line) {
        if (preg_match('/^([a-z_-]+):\s*(.*)$/i', $line, $pair)) {
            $data[$pair[1]] = trim($pair[2]);
        }
    }

    return $data;
}

it('ships the boost guideline and skill files', function () {
    expect(boostPath('guidelines/core.blade.php'))->toBeFile()
        ->and(boostPath('skills/customer-support-development/SKILL.md'))->toBeFile();
});

it('gives every skill frontmatter whose name matches its folder', function () {
    $skills = glob(boostPath('skills/*/SKILL.md'));

    expect($skills)->not->toBeEmpty();

    foreach ($skills as $skill) {
        $frontmatter = boostFrontmatter((string) file_get_contents($skill));

        expect($frontmatter['name'] ?? null)->toBe(basename(dirname($skill)))
            ->and(trim((string) ($frontmatter['description'] ?? '')))->not->toBe('');
    }
});

it('renders the guideline through Blade', function () {
    $html = Blade::render((string) file_get_contents(boostPath('guidelines/core.blade.php')));

    expect($html)->toContain('## Laravel Customer Support')
        ->and($html)->toContain('customer-support-development');
});
