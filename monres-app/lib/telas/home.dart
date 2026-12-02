import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../estado/app_estado.dart';
import '../tema.dart';
import '../ui/cartoes.dart';
import '../ui/comuns.dart';
import 'contato.dart';
import 'detalhe.dart';
import 'institucional.dart';
import 'internacional.dart';
import 'shell.dart';

class TelaHome extends StatelessWidget {
  const TelaHome({super.key, required this.abrirMenu});
  final VoidCallback abrirMenu;

  @override
  Widget build(BuildContext context) {
    final e = context.watch<AppEstado>();
    final carregando = e.carga == Carga.carregando || e.carga == Carga.nada;

    return Scaffold(
      appBar: Cabecalho(
        abrirMenu: abrirMenu,
        acoes: [
          IconButton(
            icon: const Icon(Icons.search_rounded),
            tooltip: 'Buscar cursos',
            onPressed: () => e.buscarEIr(''),
          ),
        ],
      ),
      body: e.carga == Carga.erro
          ? Center(
              child: Aviso(
                icone: Icons.wifi_off_rounded,
                titulo: 'Sem conexão',
                texto: e.erro ?? 'Verifique sua internet e tente de novo.',
                acao: 'Tentar de novo',
                onAcao: e.atualizar,
              ),
            )
          : RefreshIndicator(
              color: Cores.coral,
              onRefresh: e.atualizar,
              child: CustomScrollView(
                slivers: [
                  SliverToBoxAdapter(child: _Topo(nome: e.usuario?.nome)),
                  SliverToBoxAdapter(
                    child: TituloSecao('Próximos cursos', acao: 'Ver todos', onAcao: () => e.abrirCategoria(null)),
                  ),
                  SliverToBoxAdapter(
                    child: SizedBox(
                      height: 392,
                      child: carregando && e.proximos.isEmpty
                          ? ListView.separated(
                              scrollDirection: Axis.horizontal,
                              padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 4),
                              itemCount: 3,
                              separatorBuilder: (_, _) => const SizedBox(width: 14),
                              itemBuilder: (_, _) => const Esqueleto(largura: 236, altura: 370, raio: Raios.grande),
                            )
                          : e.proximos.isEmpty
                          ? const Center(
                              child: Text('Novas turmas em breve.', style: TextStyle(color: Cores.textoSuave)),
                            )
                          : ListView.separated(
                              scrollDirection: Axis.horizontal,
                              padding: const EdgeInsets.fromLTRB(20, 4, 20, 14),
                              itemCount: e.proximos.length,
                              separatorBuilder: (_, _) => const SizedBox(width: 14),
                              itemBuilder: (_, i) {
                                final c = e.proximos[i];
                                return Surgir(
                                  indice: i,
                                  child: CartaoCursoDestaque(
                                    curso: c,
                                    categoria: e.categoria(c.categoriaId),
                                    onTap: () => abrirCurso(context, c, heroTag: 'curso-${c.id}-destaque'),
                                  ),
                                );
                              },
                            ),
                    ),
                  ),
                  const SliverToBoxAdapter(child: TituloSecao('Modalidades')),
                  if (carregando && e.categorias.isEmpty)
                    SliverList.separated(
                      itemCount: 4,
                      separatorBuilder: (_, _) => const SizedBox(height: 14),
                      itemBuilder: (_, _) => const Padding(
                        padding: EdgeInsets.symmetric(horizontal: 20),
                        child: Esqueleto(altura: 108, raio: Raios.grande),
                      ),
                    )
                  else
                    SliverPadding(
                      padding: const EdgeInsets.symmetric(horizontal: 20),
                      sliver: SliverList.separated(
                        itemCount: e.categorias.length,
                        separatorBuilder: (_, _) => const SizedBox(height: 14),
                        itemBuilder: (_, i) {
                          final c = e.categorias[i];
                          return Surgir(
                            indice: i + 2,
                            child: BannerCategoria(categoria: c, onTap: () => e.abrirCategoria(c.id)),
                          );
                        },
                      ),
                    ),
                  const SliverToBoxAdapter(child: TituloSecao('Conheça')),
                  SliverPadding(
                    padding: const EdgeInsets.fromLTRB(20, 0, 20, 28),
                    sliver: SliverToBoxAdapter(
                      child: Row(
                        children: [
                          Expanded(
                            child: _Atalho(
                              icone: Icons.workspace_premium_rounded,
                              texto: 'Institucional',
                              onTap: () =>
                                  Navigator.push(context, MaterialPageRoute(builder: (_) => const TelaInstitucional())),
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: _Atalho(
                              icone: Icons.forum_rounded,
                              texto: 'Contato',
                              onTap: () =>
                                  Navigator.push(context, MaterialPageRoute(builder: (_) => const TelaContato())),
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: _Atalho(
                              icone: Icons.public_rounded,
                              texto: 'Aluno\nInternacional',
                              onTap: () =>
                                  Navigator.push(context, MaterialPageRoute(builder: (_) => const TelaInternacional())),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ),
    );
  }
}

class _Topo extends StatelessWidget {
  const _Topo({this.nome});
  final String? nome;

  @override
  Widget build(BuildContext context) {
    final e = context.read<AppEstado>();
    return Container(
      padding: const EdgeInsets.fromLTRB(20, 6, 20, 24),
      decoration: const BoxDecoration(
        color: Cores.coral,
        borderRadius: BorderRadius.vertical(bottom: Radius.circular(28)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            nome == null ? 'Olá!' : 'Olá, $nome!',
            style: TextStyle(color: Colors.white.withValues(alpha: .9), fontSize: 15, fontWeight: FontWeight.w500),
          ),
          const SizedBox(height: 2),
          const Text(
            'Cursos de ultrassonografia com o Prof. Dr. Monres Gomes',
            style: TextStyle(color: Colors.white, fontSize: 22, fontWeight: FontWeight.w700, height: 1.2),
          ),
          const SizedBox(height: 16),
          Pressionavel(
            onTap: () => e.buscarEIr(''),
            child: Container(
              height: 50,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(30),
                boxShadow: const [BoxShadow(color: Color(0x22000000), blurRadius: 14, offset: Offset(0, 5))],
              ),
              child: const Row(
                children: [
                  Icon(Icons.search_rounded, color: Cores.textoSuave),
                  SizedBox(width: 10),
                  Text('Buscar cursos, cidades...', style: TextStyle(color: Cores.textoSuave, fontSize: 15)),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _Atalho extends StatelessWidget {
  const _Atalho({required this.icone, required this.texto, required this.onTap});
  final IconData icone;
  final String texto;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Pressionavel(
      onTap: onTap,
      child: Container(
        height: 112,
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(Raios.grande),
          boxShadow: Sombras.cartao,
        ),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              width: 44,
              height: 44,
              decoration: BoxDecoration(
                color: Cores.marinho.withValues(alpha: .08),
                borderRadius: BorderRadius.circular(14),
              ),
              child: Icon(icone, color: Cores.marinho),
            ),
            const SizedBox(height: 8),
            Text(
              texto,
              textAlign: TextAlign.center,
              maxLines: 2,
              style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, height: 1.15),
            ),
          ],
        ),
      ),
    );
  }
}
