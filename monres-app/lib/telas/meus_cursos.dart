import 'package:flutter/material.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';
import 'package:provider/provider.dart';

import '../config.dart';
import '../estado/app_estado.dart';
import '../tema.dart';
import '../ui/cartoes.dart';
import '../ui/comuns.dart';
import 'detalhe.dart';
import 'entrar.dart';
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
              texto: 'Entre com a mesma conta do site para ver os cursos em que você está inscrito.',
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
    if (e.cargaMeus == Carga.carregando && e.meusCursos.isEmpty) {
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
    final link = e.inicio?.contato.vendas?.whatsapp ?? whatsappVendasPadrao;
    return RefreshIndicator(
      color: Cores.coral,
      onRefresh: e.carregarMeusCursos,
      child: e.meusCursos.isEmpty
          ? ListView(
              children: [
                Aviso(
                  icone: Icons.school_rounded,
                  titulo: 'Nenhum curso ainda',
                  texto: 'Quando você se inscrever em um curso, ele aparece aqui.',
                  acao: 'Ver cursos',
                  onAcao: () => e.abrirCategoria(null),
                ),
              ],
            )
          : ListView.separated(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
              itemCount: e.meusCursos.length,
              separatorBuilder: (_, _) => const SizedBox(height: 14),
              itemBuilder: (_, i) {
                final c = e.meusCursos[i];
                return Surgir(
                  indice: i,
                  child: CartaoCurso(
                    curso: c,
                    categoria: e.categoria(c.categoriaId),
                    heroTag: 'meu-${c.id}',
                    onTap: () => abrirCurso(context, c, heroTag: 'meu-${c.id}'),
                    rodape: InkWell(
                      onTap: () => abrirLink(
                        context,
                        whatsComTexto(link, 'Olá! Sou aluno do curso "${c.titulo}" e gostaria de falar com a equipe.'),
                      ),
                      child: const Padding(
                        padding: EdgeInsets.symmetric(vertical: 12),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            FaIcon(FontAwesomeIcons.whatsapp, size: 18, color: Cores.marinho),
                            SizedBox(width: 8),
                            Text(
                              'Falar com a equipe',
                              style: TextStyle(color: Cores.marinho, fontWeight: FontWeight.w700),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                );
              },
            ),
    );
  }
}
