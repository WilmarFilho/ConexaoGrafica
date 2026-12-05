<?php

namespace App\Editorial;

use App\Models\Book;
use App\Models\Chapter;
use App\Models\Contribution;

/**
 * Marcadores internos que não podem ir ao site (auditoria de SEO, P0·01): o resumo do
 * capítulo 1 de Atualidades foi ao ar com "Alteração de teste" e uma descrição dizia que
 * o texto definitivo "virá na migração". O rascunho pode ter o marcador; enviar à revisão
 * e publicar, não.
 */
class PlaceholderText
{
    /** Frases de homologação conhecidas. "teste" sozinho fica de fora: é termo médico. */
    private const PATTERN = '/lorem\s+ipsum|altera[çc][ãa]o\s+de\s+teste|(?:texto|resumo|t[íi]tulo|descri[çc][ãa]o|conte[úu]do)\s+(?:de\s+)?teste\b|(?:vir[áa]|vem)\s+(?:com|na)\s+(?:a\s+)?migra[çc][ãa]o|(?:texto|resumo|descri[çc][ãa]o|conte[úu]do)\s+de\s+exemplo|texto\s+provis[óo]rio|\bplaceholder\b/iu';

    public static function find(?string $text): ?string
    {
        if ($text === null || $text === '') {
            return null;
        }

        return preg_match(self::PATTERN, $text, $m) ? $m[0] : null;
    }

    /**
     * Campos que vão ao site com marcador encontrado.
     *
     * @return list<string> ex.: ['capítulo 1, resumo: "Alteração de teste"']
     */
    public static function hits(Book $book): array
    {
        $book->loadMissing(['contributions.person', 'chapters.contributions.person']);
        $hits = [];
        $check = function (string $where, ?string $text) use (&$hits) {
            if ($found = self::find($text)) {
                $hits[] = $where.': "'.$found.'"';
            }
        };

        foreach (['title' => 'título', 'subtitle' => 'subtítulo', 'abstract' => 'resumo', 'abstract_en' => 'resumo em inglês'] as $field => $label) {
            $check('livro, '.$label, $book->{$field});
        }

        $people = $book->contributions;
        foreach ($book->chapters as $chapter) {
            /** @var Chapter $chapter */
            $where = 'capítulo '.$chapter->sequence;
            $check($where.', título', $chapter->title);
            $check($where.', subtítulo', $chapter->subtitle);
            $check($where.', resumo', $chapter->abstract_approved);
            $people = $people->merge($chapter->contributions);
        }

        $people->unique('person_id')->each(function (Contribution $c) use ($check) {
            $check('minicurrículo de '.$c->person?->name, $c->person?->bio);
        });

        return $hits;
    }
}
