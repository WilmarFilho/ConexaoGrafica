import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../estado/app_estado.dart';
import '../tema.dart';
import '../ui/cartoes.dart';
import '../ui/comuns.dart';
import 'detalhe.dart';
import 'shell.dart';

class TelaCursos extends StatefulWidget {
  const TelaCursos({super.key, required this.abrirMenu});
  final VoidCallback abrirMenu;

  @override
  State<TelaCursos> createState() => _TelaCursosState();
}

class _TelaCursosState extends State<TelaCursos> {
  late final TextEditingController _busca = TextEditingController(text: context.read<AppEstado>().busca);
  final _foco = FocusNode();
  final _chavesChip = <int?, GlobalKey>{};
  int? _ultimoChip = -1;
  final _rolagemChips = ScrollController();
  final _chaveFila = GlobalKey();

  GlobalKey _chave(int? id) => _chavesChip.putIfAbsent(id, GlobalKey.new);

  /// Quando a categoria vem de um banner da Início, rola a fileira até o chip ativo.
  void _mostrarChip(int? id) {
    if (id == _ultimoChip) return;
    _ultimoChip = id;
    // Espera a troca de aba terminar e rola só a fileira de chips (não o PageView das abas).
    Future.delayed(const Duration(milliseconds: 380), () {
      if (!mounted || !_rolagemChips.hasClients) return;
      final chip = _chave(id).currentContext?.findRenderObject() as RenderBox?;
      final fila = _chaveFila.currentContext?.findRenderObject() as RenderBox?;
      if (chip == null || fila == null) return;
      final x = chip.localToGlobal(Offset.zero, ancestor: fila).dx;
      final pos = _rolagemChips.position;
      final alvo = (x + chip.size.width / 2 - pos.viewportDimension / 2).clamp(0.0, pos.maxScrollExtent);
      _rolagemChips.animateTo(alvo, duration: const Duration(milliseconds: 380), curve: Curves.easeOutCubic);
    });
  }

  @override
  void dispose() {
    _busca.dispose();
    _foco.dispose();
    _rolagemChips.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final e = context.watch<AppEstado>();
    if (_busca.text != e.busca) _busca.text = e.busca;
    _mostrarChip(e.filtroCategoria);
    final lista = e.cursosFiltrados;
    final carregando = e.cursos.isEmpty && (e.carga == Carga.carregando || e.carga == Carga.nada);

    return Scaffold(
      appBar: Cabecalho(abrirMenu: widget.abrirMenu, titulo: 'Cursos'),
      body: Column(
        children: [
          Container(
            color: Cores.coral,
            padding: const EdgeInsets.fromLTRB(16, 4, 16, 16),
            child: Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: _busca,
                    focusNode: _foco,
                    onChanged: e.buscar,
                    textInputAction: TextInputAction.search,
                    decoration: InputDecoration(
                      hintText: 'Buscar cursos, cidades...',
                      prefixIcon: const Icon(Icons.search_rounded),
                      suffixIcon: e.busca.isEmpty
                          ? null
                          : IconButton(
                              icon: const Icon(Icons.close_rounded),
                              onPressed: () {
                                _busca.clear();
                                e.buscar('');
                              },
                            ),
                      contentPadding: const EdgeInsets.symmetric(vertical: 12),
                      border: OutlineInputBorder(borderRadius: BorderRadius.circular(30), borderSide: BorderSide.none),
                      enabledBorder: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(30),
                        borderSide: BorderSide.none,
                      ),
                      focusedBorder: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(30),
                        borderSide: BorderSide.none,
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                _BotaoAvaliacao(valor: e.filtroAvaliacao, onTap: () => _escolherAvaliacao(context, e)),
              ],
            ),
          ),
          SizedBox(
            height: 58,
            child: SingleChildScrollView(
              controller: _rolagemChips,
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 6),
              child: Row(
                key: _chaveFila,
                children: [
                  _Chip(
                    key: _chave(null),
                    texto: 'Todas',
                    cor: Cores.marinho,
                    ativo: e.filtroCategoria == null,
                    onTap: () => e.filtrarCategoria(null),
                  ),
                  for (final c in e.categorias)
                    _Chip(
                      key: _chave(c.id),
                      texto: c.nome,
                      cor: c.cor,
                      ativo: e.filtroCategoria == c.id,
                      onTap: () => e.filtrarCategoria(c.id),
                    ),
                ],
              ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 6, 20, 4),
            child: Row(
              children: [
                AnimatedSwitcher(
                  duration: const Duration(milliseconds: 200),
                  child: Text(
                    carregando ? 'Carregando...' : '${lista.length} ${lista.length == 1 ? 'curso' : 'cursos'}',
                    key: ValueKey('${lista.length}$carregando'),
                    style: const TextStyle(color: Cores.textoSuave, fontWeight: FontWeight.w600),
                  ),
                ),
                const Spacer(),
                if (e.filtroCategoria != null || e.filtroAvaliacao > 0 || e.busca.isNotEmpty)
                  TextButton.icon(
                    onPressed: () {
                      _busca.clear();
                      e.buscar('');
                      e.filtrarCategoria(null);
                      e.filtrarAvaliacao(0);
                    },
                    icon: const Icon(Icons.filter_alt_off_rounded, size: 18),
                    label: const Text('Limpar filtros'),
                  ),
              ],
            ),
          ),
          Expanded(
            child: carregando
                ? ListView.separated(
                    padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
                    itemCount: 5,
                    separatorBuilder: (_, _) => const SizedBox(height: 14),
                    itemBuilder: (_, _) => const EsqueletoCartao(),
                  )
                : RefreshIndicator(
                    color: Cores.coral,
                    onRefresh: e.atualizar,
                    child: AnimatedSwitcher(
                      duration: const Duration(milliseconds: 260),
                      switchInCurve: Curves.easeOut,
                      child: lista.isEmpty
                          ? ListView(
                              key: const ValueKey('vazio'),
                              children: const [
                                Aviso(
                                  icone: Icons.search_off_rounded,
                                  titulo: 'Nenhum curso encontrado',
                                  texto: 'Tente outra busca ou limpe os filtros.',
                                ),
                              ],
                            )
                          : ListView.separated(
                              key: ValueKey('${e.filtroCategoria}-${e.filtroAvaliacao}-${e.busca}'),
                              padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
                              itemCount: lista.length,
                              separatorBuilder: (_, _) => const SizedBox(height: 14),
                              itemBuilder: (_, i) {
                                final c = lista[i];
                                return Surgir(
                                  indice: i,
                                  child: CartaoCurso(
                                    curso: c,
                                    categoria: e.categoria(c.categoriaId),
                                    onTap: () => abrirCurso(context, c),
                                  ),
                                );
                              },
                            ),
                    ),
                  ),
          ),
        ],
      ),
    );
  }

  Future<void> _escolherAvaliacao(BuildContext context, AppEstado e) async {
    _foco.unfocus();
    final escolha = await showModalBottomSheet<int>(
      context: context,
      builder: (_) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(8, 0, 8, 12),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Padding(
                padding: EdgeInsets.fromLTRB(16, 0, 16, 8),
                child: Text('Filtrar por avaliação', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
              ),
              for (final n in [0, 5, 4, 3, 2, 1])
                ListTile(
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(Raios.medio)),
                  selected: e.filtroAvaliacao == n,
                  selectedTileColor: Cores.coralClaro,
                  leading: n == 0
                      ? const Icon(Icons.all_inclusive_rounded, color: Cores.marinho)
                      : Estrelas(n, tamanho: 20),
                  title: Text(
                    n == 0 ? 'Tudo' : '$n ${n == 1 ? 'estrela' : 'estrelas'}',
                    style: const TextStyle(fontWeight: FontWeight.w600),
                  ),
                  trailing: e.filtroAvaliacao == n ? const Icon(Icons.check_rounded, color: Cores.coral) : null,
                  onTap: () => Navigator.pop(context, n),
                ),
            ],
          ),
        ),
      ),
    );
    if (escolha != null) e.filtrarAvaliacao(escolha);
  }
}

class _BotaoAvaliacao extends StatelessWidget {
  const _BotaoAvaliacao({required this.valor, required this.onTap});
  final int valor;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Pressionavel(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        height: 48,
        padding: const EdgeInsets.symmetric(horizontal: 14),
        decoration: BoxDecoration(
          color: valor > 0 ? Cores.marinho : Colors.white,
          borderRadius: BorderRadius.circular(30),
        ),
        child: Row(
          children: [
            Icon(Icons.star_rounded, color: valor > 0 ? Cores.estrela : Cores.marinho, size: 20),
            const SizedBox(width: 4),
            Text(
              valor > 0 ? '$valor' : 'Avaliação',
              style: TextStyle(color: valor > 0 ? Colors.white : Cores.marinho, fontWeight: FontWeight.w700),
            ),
          ],
        ),
      ),
    );
  }
}

class _Chip extends StatelessWidget {
  const _Chip({super.key, required this.texto, required this.cor, required this.ativo, required this.onTap});
  final String texto;
  final Color cor;
  final bool ativo;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: Pressionavel(
        onTap: onTap,
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 220),
          curve: Curves.easeOut,
          padding: const EdgeInsets.symmetric(horizontal: 14),
          alignment: Alignment.center,
          decoration: BoxDecoration(
            color: ativo ? cor : Colors.white,
            borderRadius: BorderRadius.circular(30),
            border: Border.all(color: ativo ? cor : Cores.linha),
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              if (!ativo) ...[
                Container(
                  width: 8,
                  height: 8,
                  decoration: BoxDecoration(color: cor, shape: BoxShape.circle),
                ),
                const SizedBox(width: 7),
              ],
              Text(
                texto,
                style: TextStyle(
                  color: ativo ? Colors.white : Cores.texto,
                  fontWeight: FontWeight.w600,
                  fontSize: 13.5,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
