<?php

namespace App\Jobs;

use App\Editorial\Import\Ai\AiAccountProblem;
use App\Editorial\Import\Ai\AiException;
use App\Editorial\Import\Analyzer;
use App\Editorial\Import\PdfText;
use App\Models\Import;
use App\Models\SyncLog;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Processa uma importação de PDF (Conexão DOI, frente C) pela fila `database`:
 *
 *   received → extracting (texto por página + dados da obra via IA)
 *            → segmenting (capítulos ↔ páginas; um capítulo por chamada à IA;
 *                          no fim, resumo e palavras-chave da obra se o PDF não os traz)
 *            → suggested (proposta completa em imports.result)
 *            → error (mensagem em imports.error; Import::reprocess() volta a received)
 *
 * A proposta nunca grava em books/chapters: isso é a aprovação, na tela de revisão.
 * Cada etapa registra em SyncLog (import.*). O result é salvo a cada capítulo, então
 * a revisão pode acompanhar o progresso e um erro no meio não perde o que já saiu.
 */
class ProcessImport implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /** Uma tentativa só: falha fica registrada no Import e o reprocessamento é manual. */
    public int $tries = 1;

    /** Livro de 500 páginas e 74 capítulos leva dezenas de minutos. */
    public int $timeout = 3 * 3600;

    /** Fila própria: um livro grande leva horas e não pode segurar os pedidos da loja. */
    public const QUEUE = 'longos';

    public function __construct(public int $importId)
    {
        $this->onQueue(self::QUEUE);
    }

    public function uniqueId(): string
    {
        return (string) $this->importId;
    }

    public function handle(Analyzer $analyzer, PdfText $pdfText): void
    {
        $import = Import::find($this->importId);
        if (! $import || $import->status !== Import::RECEIVED) {
            return;
        }

        try {
            $this->run($import, $analyzer, $pdfText);
        } catch (Throwable $e) {
            // Saldo ou chave da IA: instrução em português em vez do JSON do provedor, e e-mail.
            $problem = AiAccountProblem::detect($e);
            $msg = $problem ? AiAccountProblem::message($problem) : mb_substr($e->getMessage(), 0, 1000);
            $import->forceFill([
                'status' => Import::ERROR,
                'error' => $msg,
                'usage' => $analyzer->usage->toArray(),
            ])->save();
            SyncLog::record(null, SyncLog::IN, 'import.failed', $import, "Importação #{$import->id} falhou: {$msg}",
                ['file' => $import->original_name, 'reason' => $problem ?? ($e instanceof AiException ? $e->reason : get_class($e)),
                    'detail' => $problem ? mb_substr($e->getMessage(), 0, 500) : null], 'error');
            if ($problem) {
                AiAccountProblem::notify($import, $problem);
            }
        }
    }

    /** Leitura da obra pela IA e segmentação dos capítulos; grava o ponto de retomada. */
    private function readBook(Import $import, Analyzer $analyzer, array $pages): array
    {
        $front = $analyzer->frontMatter($import->absolutePath(), $pages);
        SyncLog::record(null, SyncLog::OUT, 'import.front_matter', $import,
            sprintf('Obra "%s": %d pessoa(s), sumário com %d capítulo(s)', $front['data']['title'] ?? '?',
                count($front['data']['contributors'] ?? []), array_sum(array_map(fn ($s) => count($s['chapters'] ?? []), $front['data']['toc'] ?? []))),
            ['mode' => $front['mode'], 'pages' => $front['pages'], 'usage' => $analyzer->usage->toArray()['by_stage']['front_matter'] ?? null]);

        $import->forceFill(['status' => Import::SEGMENTING])->save();

        $segmentation = $analyzer->segment($pages, $front['data']);
        if ($segmentation['chapters'] === []) {
            throw new \RuntimeException('A IA não encontrou sumário com capítulos nas páginas iniciais; confira se o PDF está completo.');
        }
        $import->forceFill(['checkpoint' => ['front' => $front, 'segmentation' => $segmentation], 'usage' => $analyzer->usage->toArray()])->save();

        $located = count(array_filter($segmentation['chapters'], fn ($c) => $c['pdf_first_page'] !== null));
        SyncLog::record(null, SyncLog::IN, 'import.segmented', $import,
            sprintf('%d capítulo(s) no sumário, %d localizado(s) no texto, deslocamento de página %s', count($segmentation['chapters']), $located,
                $segmentation['offset'] === null ? 'desconhecido' : (string) $segmentation['offset']),
            ['offset' => $segmentation['offset'], 'anchors' => $segmentation['anchors']]);

        return [$front, $segmentation];
    }

    /**
     * Só a ficha: lê as páginas iniciais (obra e pessoas com minicurrículo) e para.
     * Sem segmentação, capítulos nem resumo da IA: o livro do catálogo sem DOI usa a
     * descrição já revisada da loja.
     */
    private function fichaOnly(Import $import, Analyzer $analyzer, array $pages, int $withText): void
    {
        $front = $analyzer->frontMatter($import->absolutePath(), $pages, withBio: true);
        SyncLog::record(null, SyncLog::OUT, 'import.front_matter', $import,
            sprintf('Obra "%s" (só ficha): %d pessoa(s), %d com minicurrículo', $front['data']['title'] ?? '?',
                count($front['data']['contributors'] ?? []),
                count(array_filter((array) ($front['data']['contributors'] ?? []), fn ($c) => filled($c['bio'] ?? null)))),
            ['mode' => $front['mode'], 'pages' => $front['pages'], 'usage' => $analyzer->usage->toArray()['by_stage']['front_matter'] ?? null]);

        $meta = ['original_name' => $import->original_name, 'pages' => count($pages), 'pages_with_text' => $withText];
        $segmentation = ['offset' => null, 'anchors' => 0, 'chapters' => []];
        $result = $analyzer->buildResult($meta, $front, $segmentation, []);
        $result['mode'] = Import::MODE_FICHA;
        $usage = $analyzer->usage->toArray();

        $import->forceFill(['status' => Import::SUGGESTED, 'result' => $result, 'usage' => $usage, 'error' => null,
            'checkpoint' => ['front' => $front]])->save();

        SyncLog::record(null, SyncLog::OUT, 'import.suggested', $import,
            sprintf('Ficha pronta: %d pessoa(s); %d chamada(s), US$ %s', count($result['people'] ?? []),
                $usage['calls'], number_format($usage['cost_usd'], 2, ',', '.')),
            ['summary' => $result['summary'], 'usage' => array_diff_key($usage, ['calls_log' => 1])]);
    }

    private function run(Import $import, Analyzer $analyzer, PdfText $pdfText): void
    {
        $model = (string) config('hub.ai.model');
        if ((string) config('hub.ai.key') === '') {
            throw new \RuntimeException('Chave da IA não configurada (OPENAI_API_KEY ou ANTHROPIC_API_KEY, conforme HUB_AI_PROVIDER); a importação com IA está desligada.');
        }

        // 1. Extração ---------------------------------------------------------
        $import->forceFill(['status' => Import::EXTRACTING, 'error' => null, 'model' => $model, 'prompt_version' => Analyzer::PROMPT_VERSION])->save();

        $pages = $pdfText->extract($import->absolutePath());
        $withText = PdfText::pagesWithText($pages);
        $import->forceFill(['pages' => count($pages)])->save();
        SyncLog::record(null, SyncLog::IN, 'import.extracted', $import,
            sprintf('%d página(s), %d com texto', count($pages), $withText), ['pages' => count($pages), 'with_text' => $withText]);

        if ($pages === [] || $withText === 0) {
            throw new \RuntimeException('O PDF não tem camada de texto (parece digitalizado); OCR está fora do escopo desta versão.');
        }

        if ($import->isFichaOnly()) {
            $this->fichaOnly($import, $analyzer, $pages, $withText);

            return;
        }

        // Retomada: leitura da obra e segmentação já pagas numa execução anterior
        // não são pedidas de novo, nem os capítulos que já saíram.
        $checkpoint = (array) ($import->checkpoint ?? []);
        if (filled($checkpoint['front'] ?? null) && filled($checkpoint['segmentation'] ?? null)) {
            $analyzer->usage->seed((array) $import->usage);
            $front = $checkpoint['front'];
            $segmentation = $checkpoint['segmentation'];
            $done = collect($import->result['chapters'] ?? [])
                ->filter(fn ($c) => ($c['status'] ?? null) === 'suggested')
                ->keyBy('sequence')->all();
            $import->forceFill(['status' => Import::SEGMENTING])->save();
            SyncLog::record(null, SyncLog::IN, 'import.resumed', $import,
                sprintf('Retomada: leitura da obra reaproveitada e %d capítulo(s) já analisado(s)', count($done)),
                ['done' => array_keys($done)]);
        } else {
            $done = [];
            [$front, $segmentation] = $this->readBook($import, $analyzer, $pages);
        }

        $meta = ['original_name' => $import->original_name, 'pages' => count($pages), 'pages_with_text' => $withText];
        $bookContributors = $analyzer->bookContributors($front['data']);
        $bookTitle = (string) ($front['data']['title'] ?? $import->original_name);

        $chapters = array_values($done);
        $import->forceFill(['result' => $analyzer->buildResult($meta, $front, $segmentation, $chapters)])->save();

        foreach ($segmentation['chapters'] as $seg) {
            if (isset($done[$seg['sequence']])) {
                continue;
            }
            $chapter = $analyzer->chapter($pages, $seg, $bookContributors, $bookTitle);
            $chapters[] = $chapter;
            if ($chapter['status'] === 'failed') {
                SyncLog::record(null, SyncLog::OUT, 'import.chapter', $import,
                    sprintf('Capítulo %d "%s" ficou para revisão: %s', $seg['sequence'], $seg['title'], $chapter['error']),
                    ['sequence' => $seg['sequence']], 'warning');
            }
            $import->forceFill([
                'result' => $analyzer->buildResult($meta, $front, $segmentation, $chapters),
                'usage' => $analyzer->usage->toArray(),
            ])->save();
        }

        // 3. Resumo e palavras-chave da obra que o PDF não traz ------------------
        $bookAi = $analyzer->bookSummary($front['data'], $chapters);
        if ($bookAi !== null) {
            $words = $bookAi['abstract'] !== null ? str_word_count(\Illuminate\Support\Str::ascii($bookAi['abstract'])) : 0;
            SyncLog::record(null, SyncLog::OUT, 'import.book_summary', $import,
                sprintf('Sugestão da IA para a obra: %s; %d palavra(s)-chave', $words > 0 ? "resumo com {$words} palavras" : 'sem resumo novo', count($bookAi['keywords'])),
                ['abstract_words' => $words, 'keywords' => $bookAi['keywords']]);
        }

        // 4. Proposta --------------------------------------------------------
        $result = $analyzer->buildResult($meta, $front, $segmentation, $chapters, bookAi: $bookAi);
        $usage = $analyzer->usage->toArray();
        $import->forceFill(['status' => Import::SUGGESTED, 'result' => $result, 'usage' => $usage, 'error' => null])->save();

        SyncLog::record(null, SyncLog::OUT, 'import.suggested', $import,
            sprintf('Proposta pronta: %d capítulo(s), %d analisado(s), %d para revisão; %d chamada(s), US$ %s',
                $result['summary']['chapters'], $result['summary']['analyzed'], $result['summary']['needs_review'],
                $usage['calls'], number_format($usage['cost_usd'], 2, ',', '.')),
            ['summary' => $result['summary'], 'usage' => array_diff_key($usage, ['calls_log' => 1])]);
    }
}
