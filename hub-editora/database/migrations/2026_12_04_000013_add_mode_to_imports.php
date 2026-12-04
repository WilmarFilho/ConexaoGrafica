<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modo da importação: `full` lê a obra e analisa capítulo por capítulo (livro com
 * DOI); `ficha` lê só as páginas iniciais (dados da obra, autores com instituição
 * e minicurrículo), para o livro do catálogo que não registra DOI.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('imports', function (Blueprint $table) {
            $table->string('mode', 10)->default('full')->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('imports', fn (Blueprint $table) => $table->dropColumn('mode'));
    }
};
