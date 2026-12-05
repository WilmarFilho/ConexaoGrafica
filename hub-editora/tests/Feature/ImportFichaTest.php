<?php

namespace Tests\Feature;

use App\Editorial\BookWorkflow;
use App\Editorial\Import\Ai\AiGateway;
use App\Editorial\Import\Integrator;
use App\Editorial\WordPress\Payload;
use App\Jobs\ProcessImport;
use App\Models\Book;
use App\Models\Import;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeAiGateway;
use Tests\Support\PdfFixture;
use Tests\TestCase;

/**
 * Importação só-ficha: livro do catálogo sem DOI. Lê as páginas iniciais (obra e
 * pessoas com minicurrículo), não segmenta nem analisa capítulos, e a integração
 * cria o livro sem DOI, preenche a biografia vazia e não troca a descrição da loja.
 */
class ImportFichaTest extends TestCase
{
    use RefreshDatabase;

    private FakeAiGateway $ai;

    private string $pdf;

    private const BIO = 'Professora da Faculdade de Medicina da UFG, doutora em Genética.';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['hub.ai.key' => 'sk-proj-teste-nunca-usada', 'hub.ai.model' => 'gpt-6-astra', 'hub.ai.gs_bin' => null]);

        $this->ai = new class extends FakeAiGateway
        {
            public function frontMatter(): array
            {
                $fm = parent::frontMatter();
                $fm['contributors'][0]['bio'] = ImportFichaTestBio::TEXT;
                foreach (array_keys($fm['contributors']) as $i) {
                    $fm['contributors'][$i]['bio'] ??= null;
                }

                return $fm;
            }
        };
        $this->app->instance(AiGateway::class, $this->ai);
        $this->pdf = PdfFixture::write();
    }

    protected function tearDown(): void
    {
        @unlink($this->pdf);
        parent::tearDown();
    }

    public function test_ficha_reads_only_the_front_matter_with_bios(): void
    {
        $import = Import::receive($this->pdf, 'neuro.pdf', null, null, Import::MODE_FICHA);
        $this->assertSame(Import::MODE_FICHA, $import->mode);

        ProcessImport::dispatchSync($import->id);
        $import->refresh();

        $this->assertSame(Import::SUGGESTED, $import->status);
        $this->assertSame(['front_matter', 'front_matter_people'], array_column($this->ai->calls, 'stage'), 'sem capítulos nem resumo da IA');
        $this->assertArrayHasKey('bio', $this->ai->calls[1]['schema']['properties']['contributors']['items']['properties']);
        $this->assertStringContainsString('minicurrículo', $this->ai->calls[1]['instructions']);

        $r = $import->result;
        $this->assertSame([], $r['chapters']);
        $this->assertSame([], $r['warnings']);
        $this->assertSame(self::BIO, $r['book']['contributors'][0]['bio']);
        $this->assertNull($r['book']['contributors'][1]['bio']);
        $this->assertSame('obra ainda não aprovada (só a ficha, sem capítulos)', $import->approvalSummary());
    }

    public function test_full_import_keeps_the_schema_without_bio(): void
    {
        $import = Import::receive($this->pdf, 'tratado.pdf');
        $this->assertSame(Import::MODE_FULL, $import->mode);

        ProcessImport::dispatchSync($import->id);

        $people = $this->ai->calls[1]['schema']['properties']['contributors']['items']['properties'];
        $this->assertArrayNotHasKey('bio', $people);
    }

    public function test_integrating_a_ficha_creates_a_book_without_doi_and_fills_empty_bios(): void
    {
        // Autor que já existe com biografia escrita à mão: não é trocada.
        Person::create(['name' => 'Ana Exemplo Rocha', 'bio' => 'Escrita à mão.']);

        $import = Import::receive($this->pdf, 'neuro.pdf', null, null, Import::MODE_FICHA);
        ProcessImport::dispatchSync($import->id);
        $import->refresh();

        $r = $import->result;
        $r['book']['contributors'][2]['bio'] = 'Sugestão da IA que não deve entrar.';
        $r['book']['approved'] = true;
        $import->forceFill(['result' => $r, 'status' => Import::APPROVED, 'approved_at' => now()])->save();
        $this->assertTrue($import->isFullyApproved());

        $book = Integrator::integrate($import->fresh(), User::factory()->create(['role' => 'editor']));

        $this->assertFalse($book->registersDoi());
        $this->assertSame(0, $book->chapters()->count());
        $this->assertSame(self::BIO, Person::where('name', 'Maria Exemplo da Silva')->value('bio'));
        $this->assertSame('Escrita à mão.', Person::where('name', 'Ana Exemplo Rocha')->value('bio'));

        $payload = Payload::contributor($book->contributions()->with('person')->orderBy('sequence')->first());
        $this->assertSame(self::BIO, $payload['bio']);

        // Sem DOI: autores sem ORCID/instituição e obra sem capítulos não travam a revisão.
        $book->forceFill(['type' => 'edited_book'])->save();
        $book->contributions()->update(['institution_id' => null, 'affiliation_text' => null]);
        $items = collect(BookWorkflow::checklist($book->fresh()))->keyBy('key');
        $this->assertSame('info', $items['contributors']['stage']);
        $this->assertSame('info', $items['chapters']['stage']);

        // Com DOI continuam travando.
        $book->forceFill(['registers_doi' => true])->save();
        $items = collect(BookWorkflow::checklist($book->fresh()))->keyBy('key');
        $this->assertSame('review', $items['contributors']['stage']);
        $this->assertSame('review', $items['chapters']['stage']);
    }

    public function test_chapters_of_a_book_without_doi_are_a_plain_table_of_contents(): void
    {
        $book = Book::create(['title' => 'Ultrassonografia Pediátrica', 'registers_doi' => false, 'publication_year' => 2026, 'type' => 'edited_book', 'subject_area' => 'Medicina', 'abstract' => 'Resumo da obra.']);
        $chapter = $book->chapters()->create(['sequence' => 1, 'number' => '1', 'section' => 'Seção 01', 'title' => 'Fígado e Vias Biliares', 'first_page' => 31, 'last_page' => 54]);
        $chapter->contributions()->create(['person_id' => Person::create(['name' => 'Lisa Suzuki'])->id, 'role' => 'author', 'sequence' => 1]);

        // Sumário do catálogo: rascunho, autor sem ORCID nem instituição; nada disso trava.
        $items = collect(BookWorkflow::checklist($book->fresh()))->keyBy('key');
        $this->assertFalse($items['chapters_complete']['ok']);
        $this->assertSame('info', $items['chapters_complete']['stage']);
        $this->assertSame('info', $items['chapters_approved']['stage']);

        // Sem DOI o capítulo vai ao site sem DOI (o site não cria página para ele).
        $payload = Payload::chapter($chapter->fresh()->load('contributions.person'), $book->fresh());
        $this->assertSame('', $payload['doi']);
        $this->assertSame('Lisa Suzuki', $payload['contributors'][0]['name']);

        $book->forceFill(['registers_doi' => true])->save();
        $items = collect(BookWorkflow::checklist($book->fresh()))->keyBy('key');
        $this->assertSame('review', $items['chapters_complete']['stage']);
        $this->assertSame('approve', $items['chapters_approved']['stage']);
    }

    public function test_ficha_does_not_replace_the_store_description_already_on_the_book(): void
    {
        $book = Book::create(['title' => 'Neuro-oftalmologia', 'registers_doi' => false, 'publication_year' => 2026,
            'subject_area' => 'Medicina', 'abstract' => 'Descrição revisada da loja.']);

        $this->ai = new class extends FakeAiGateway
        {
            public function frontMatter(): array
            {
                return ['abstract' => 'Apresentação impressa no PDF.'] + parent::frontMatter();
            }
        };
        $this->app->instance(AiGateway::class, $this->ai);

        $import = Import::receive($this->pdf, 'neuro.pdf', null, $book->id, Import::MODE_FICHA);
        ProcessImport::dispatchSync($import->id);
        $import->refresh();
        $r = $import->result;
        $r['book']['approved'] = true;
        $import->forceFill(['result' => $r, 'status' => Import::APPROVED, 'approved_at' => now()])->save();

        Integrator::integrate($import->fresh(), User::factory()->create(['role' => 'editor']));

        $this->assertSame('Descrição revisada da loja.', $book->fresh()->abstract);
        $this->assertFalse($book->fresh()->registersDoi());
    }
}

/** Texto do minicurrículo usado pelo gateway falso (classe anônima não lê constante privada). */
final class ImportFichaTestBio
{
    public const TEXT = 'Professora da Faculdade de Medicina da UFG, doutora em Genética.';
}
