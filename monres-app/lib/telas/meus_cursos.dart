import 'package:flutter/material.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../config.dart';
import '../dados/modelos.dart';
import '../estado/app_estado.dart';
import '../tema.dart';
import '../ui/agenda.dart';
import '../ui/cartoes.dart';
import '../ui/comuns.dart';
import '../ui/inscricao.dart';
import 'detalhe.dart';
import 'entrar.dart';
import 'reserva.dart';
import 'shell.dart';

class TelaMeusCursos extends StatelessWidget {
  const TelaMeusCursos({super.key, required this.abrirMenu});
  final VoidCallback abrirMenu;

  @override
  Widget build(BuildContext context) {
    final e = context.watch<AppEstado>();
    return Scaffold(
      appBar: Cabecalho(abrirMenu: abrirMenu, titulo: 'Meus cursos'),
      body: AnimatedSwitcher(
        duration: const Duration(milliseconds: 280),
        child: !e.logado ? const _Deslogado(key: ValueKey('fora')) : _Lista(key: const ValueKey('dentro'), e: e),
      ),
    );
  }
}

class _Deslogado extends StatelessWidget {
  const _Deslogado({super.key});

  @override
  Widget build(BuildContext context) {
    return Center(
      child: SingleChildScrollView(
        child: Column(
          children: [
            const Aviso(
              icone: Icons.bookmark_rounded,
              titulo: 'Seus cursos em um só lugar',
              texto: 'Entre para reservar sua vaga nos cursos e acompanhar cada etapa, da pré-inscrição à confirmação.',
            ),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 40),
              child: Column(
                children: [
                  FilledButton(onPressed: () => abrirEntrar(context), child: const Text('Entrar')),
                  const SizedBox(height: 10),
                  OutlinedButton(onPressed: () => abrirCadastro(context), child: const Text('Criar conta')),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _Lista extends StatelessWidget {
  const _Lista({super.key, required this.e});
  final AppEstado e;

  @override
  Widget build(BuildContext context) {
    if (e.cargaMeus == Carga.carregando && e.inscricoes.isEmpty) {
      return ListView.separated(
        padding: const EdgeInsets.all(16),
        itemCount: 3,
        separatorBuilder: (_, _) => const SizedBox(height: 14),
        itemBuilder: (_, _) => const EsqueletoCartao(),
      );
    }
    if (e.cargaMeus == Carga.erro) {
      return Center(
        child: Aviso(
          icone: Icons.wifi_off_rounded,
          titulo: 'Não foi possível carregar',
          texto: 'Verifique sua internet e tente de novo.',
          acao: 'Tentar de novo',
          onAcao: e.carregarMeusCursos,
        ),
      );
    }
    final ativas = e.inscricoesAtivas;
    final historico = e.inscricoesHistorico;
    return RefreshIndicator(
      color: Cores.coral,
      onRefresh: e.carregarMeusCursos,
      child: e.inscricoes.isEmpty
          ? ListView(
              children: [
                Aviso(
                  icone: Icons.school_rounded,
                  titulo: 'Nenhum curso ainda',
                  texto: 'Reserve sua vaga em um curso e acompanhe aqui cada etapa, da pré-inscrição à confirmação.',
                  acao: 'Ver cursos',
                  onAcao: () => e.abrirCategoria(null),
                ),
              ],
            )
          : ListView(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
              children: [
                for (var i = 0; i < ativas.length; i++) _item(context, ativas[i], i),
                if (historico.isNotEmpty) ...[
                  Padding(
                    padding: EdgeInsets.fromLTRB(4, ativas.isEmpty ? 0 : 10, 4, 12),
                    child: const Text(
                      'HISTÓRICO',
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: Cores.textoSuave,
                        letterSpacing: .9,
                      ),
                    ),
                  ),
                  for (var i = 0; i < historico.length; i++) _item(context, historico[i], ativas.length + i),
                ],
              ],
            ),
    );
  }

  Widget _item(BuildContext context, Inscricao i, int indice) {
    final c = i.curso;
    return Padding(
      padding: const EdgeInsets.only(bottom: 14),
      child: Surgir(
        indice: indice,
        child: CartaoCurso(
          curso: c,
          categoria: e.categoria(c.categoriaId),
          heroTag: 'meu-${c.id}',
          onTap: () => abrirCurso(context, c, heroTag: 'meu-${c.id}'),
          rodape: _Rodape(i),
        ),
      ),
    );
  }
}

/// Parte de baixo do cartão: situação, as três etapas e o que dá para fazer agora.
class _Rodape extends StatelessWidget {
  const _Rodape(this.i);
  final Inscricao i;

  static final _data = DateFormat('dd/MM/yyyy');

  @override
  Widget build(BuildContext context) {
    final e = context.read<AppEstado>();
    final c = i.curso;
    final cor = corStatus(i.status);
    final link = e.inicio?.contato.vendas?.whatsapp ?? whatsappVendasPadrao;
    final recado = i.confirmada
        ? 'Olá! Sou aluno do curso "${c.titulo}" e gostaria de falar com a equipe.'
        : 'Olá! Fiz a pré-inscrição no curso "${c.titulo}" pelo aplicativo e gostaria de falar com a equipe.';
    return Padding(
      padding: const EdgeInsets.fromLTRB(14, 12, 14, 4),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Align(
                  alignment: Alignment.centerLeft,
                  child: Etiqueta(i.statusTexto, cor: cor, icone: iconeStatus(i.status)),
                ),
              ),
              const SizedBox(width: 8),
              if (i.data != null)
                Text(
                  '${i.status == 'cancelada' ? 'em' : 'desde'} ${_data.format(i.data!)}',
                  style: const TextStyle(fontSize: 12.5, color: Cores.textoSuave),
                ),
            ],
          ),
          if (i.ativa && i.etapa >= 0) ...[const SizedBox(height: 14), EtapasInscricao(i.etapa)],
          if (i.ativa && i.descricao.isNotEmpty) ...[
            const SizedBox(height: 10),
            Text(i.descricao, style: const TextStyle(fontSize: 13.5, color: Cores.textoSuave, height: 1.4)),
          ],
          const SizedBox(height: 4),
          Wrap(
            spacing: 2,
            children: [
              if (i.ativa && c.inicio != null)
                TextButton.icon(
                  onPressed: () => adicionarNaAgenda(context, c),
                  icon: const Icon(Icons.event_available_rounded, size: 19),
                  label: const Text('Agenda'),
                ),
              TextButton.icon(
                style: TextButton.styleFrom(foregroundColor: Cores.marinho),
                onPressed: () => abrirLink(context, whatsComTexto(link, recado)),
                icon: const FaIcon(FontAwesomeIcons.whatsapp, size: 18),
                label: const Text('Equipe'),
              ),
              if (i.podeCancelar)
                TextButton(
                  style: TextButton.styleFrom(foregroundColor: Cores.textoSuave),
                  onPressed: () => cancelarPreInscricao(context, i),
                  child: const Text('Cancelar'),
                ),
              if (i.status == 'cancelada' && !c.jaPassou)
                TextButton.icon(
                  onPressed: () => abrirReserva(context, c),
                  icon: const Icon(Icons.how_to_reg_rounded, size: 19),
                  label: const Text('Reservar de novo'),
                ),
            ],
          ),
        ],
      ),
    );
  }
}
