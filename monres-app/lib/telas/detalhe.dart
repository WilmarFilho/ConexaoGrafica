import 'package:flutter/material.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';
import 'package:provider/provider.dart';
import 'package:share_plus/share_plus.dart';

import '../config.dart';
import '../dados/modelos.dart';
import '../estado/app_estado.dart';
import '../tema.dart';
import '../ui/agenda.dart';
import '../ui/comuns.dart';
import '../ui/inscricao.dart';
import 'reserva.dart';

void abrirCurso(BuildContext context, Curso curso, {String? heroTag}) {
  Navigator.push(
    context,
    MaterialPageRoute(
      builder: (_) => TelaDetalhe(curso: curso, heroTag: heroTag ?? 'curso-${curso.id}'),
    ),
  );
}

class TelaDetalhe extends StatefulWidget {
  const TelaDetalhe({super.key, required this.curso, required this.heroTag});
  final Curso curso;
  final String heroTag;

  @override
  State<TelaDetalhe> createState() => _TelaDetalheState();
}

class _TelaDetalheState extends State<TelaDetalhe> {
  final _rolagem = ScrollController();
  bool _compacto = false;

  @override
  void initState() {
    super.initState();
    _rolagem.addListener(() {
      final c = _rolagem.offset > 230;
      if (c != _compacto) setState(() => _compacto = c);
    });
  }

  @override
  void dispose() {
    _rolagem.dispose();
    super.dispose();
  }

  Curso get c => widget.curso;

  void _compartilhar() {
    final texto = StringBuffer(c.titulo);
    if (c.dataTexto.isNotEmpty) texto.write('\n${c.dataTexto}');
    if (c.local.isNotEmpty) texto.write(' • ${c.cidade}');
    if (c.link.isNotEmpty) texto.write('\n${c.link}');
    SharePlus.instance.share(ShareParams(text: texto.toString(), subject: c.titulo));
  }

  void _mapa() {
    final q = (c.latitude != null && c.longitude != null) ? '${c.latitude},${c.longitude}' : c.local;
    abrirLink(context, 'https://www.google.com/maps/search/?api=1&query=${Uri.encodeComponent(q)}');
  }

  void _consultor() {
    final e = context.read<AppEstado>();
    final link = e.inicio?.contato.vendas?.whatsapp ?? whatsappVendasPadrao;
    final msg = StringBuffer('Olá! Tenho interesse no curso "${c.titulo}"');
    if (c.dataTexto.isNotEmpty) msg.write(' (${c.dataTexto})');
    msg.write('. Pode me passar mais informações?');
    abrirLink(context, whatsComTexto(link, msg.toString()));
  }

  @override
  Widget build(BuildContext context) {
    final e = context.watch<AppEstado>();
    final cat = e.categoria(c.categoriaId);
    final topo = MediaQuery.paddingOf(context).top;
    final corCat = cat?.cor ?? Cores.coral;
    final fotoCat = cat == null ? '' : (cat.foto.isNotEmpty ? cat.foto : cat.miniatura);
    final insc = e.logado ? e.inscricaoDe(c.id) : null;

    return Scaffold(
      backgroundColor: Cores.fundo,
      body: CustomScrollView(
        controller: _rolagem,
        slivers: [
          SliverAppBar(
            expandedHeight: MediaQuery.sizeOf(context).width * .62 + topo,
            pinned: true,
            stretch: true,
            backgroundColor: cat?.cor ?? Cores.coral,
            leading: _BotaoRedondo(
              icone: Icons.arrow_back_rounded,
              compacto: _compacto,
              onTap: () => Navigator.pop(context),
            ),
            actions: [
              _BotaoRedondo(icone: Icons.ios_share_rounded, compacto: _compacto, onTap: _compartilhar),
              const SizedBox(width: 8),
            ],
            title: AnimatedOpacity(
              opacity: _compacto ? 1 : 0,
              duration: const Duration(milliseconds: 180),
              child: Text(c.titulo, maxLines: 1, overflow: TextOverflow.ellipsis),
            ),
            flexibleSpace: FlexibleSpaceBar(
              stretchModes: const [StretchMode.zoomBackground],
              // Foto da modalidade (a mesma dos banners), não a capa do curso: a capa repete
              // em texto o que já está no corpo da tela.
              background: Stack(
                fit: StackFit.expand,
                children: [
                  ColoredBox(color: corCat),
                  if (fotoCat.isNotEmpty) ImagemRede(fotoCat),
                  DecoratedBox(
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        begin: Alignment.bottomLeft,
                        end: Alignment.topRight,
                        colors: [corCat, corCat.withValues(alpha: .55), corCat.withValues(alpha: .05)],
                        stops: const [0, .45, 1],
                      ),
                    ),
                  ),
                  Positioned(
                    top: 0,
                    left: 0,
                    right: 0,
                    height: topo + 80,
                    child: const DecoratedBox(
                      decoration: BoxDecoration(
                        gradient: LinearGradient(
                          begin: Alignment.topCenter,
                          end: Alignment.bottomCenter,
                          colors: [Color(0x55000000), Color(0x00000000)],
                        ),
                      ),
                    ),
                  ),
                  Positioned(
                    left: 20,
                    right: 20,
                    bottom: 40,
                    child: Surgir(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          if (cat != null)
                            Text(
                              cat.nome.toUpperCase(),
                              style: TextStyle(
                                color: Colors.white.withValues(alpha: .9),
                                fontSize: 13,
                                fontWeight: FontWeight.w700,
                                letterSpacing: 1.2,
                              ),
                            ),
                          if (c.dataTexto.isNotEmpty) ...[
                            const SizedBox(height: 4),
                            Text(
                              c.dataTexto,
                              style: const TextStyle(
                                color: Colors.white,
                                fontSize: 20,
                                fontWeight: FontWeight.w800,
                                shadows: [Shadow(color: Color(0x40000000), blurRadius: 8)],
                              ),
                            ),
                          ],
                        ],
                      ),
                    ),
                  ),
                  // Borda arredondada do corpo, desenhada no próprio topo.
                  Positioned(
                    left: 0,
                    right: 0,
                    bottom: -1,
                    height: 24,
                    child: const DecoratedBox(
                      decoration: BoxDecoration(
                        color: Cores.fundo,
                        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
          SliverToBoxAdapter(
            child: Transform.translate(
              offset: Offset.zero,
              child: Container(
                decoration: const BoxDecoration(
                  color: Cores.fundo,
                  borderRadius: BorderRadius.vertical(top: Radius.circular(26)),
                ),
                padding: const EdgeInsets.fromLTRB(20, 4, 20, 0),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Surgir(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Wrap(
                            spacing: 8,
                            runSpacing: 8,
                            children: [
                              // Com endereço, a turma é presencial; a inscrição é fechada com a equipe.
                              if (c.local.isNotEmpty)
                                const Etiqueta('Curso presencial', cor: Cores.marinho, icone: Icons.groups_rounded),
                              if (c.jaPassou) const Etiqueta('Turma encerrada', cor: Cores.textoSuave),
                            ],
                          ),
                          const SizedBox(height: 12),
                          Text(
                            c.titulo,
                            style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w800, height: 1.2),
                          ),
                          if (c.avaliacoes > 0) ...[
                            const SizedBox(height: 10),
                            Row(
                              children: [
                                Estrelas(c.avaliacao, tamanho: 18),
                                const SizedBox(width: 6),
                                Text(
                                  '${c.avaliacao}.0 · ${c.avaliacoes} ${c.avaliacoes == 1 ? 'avaliação' : 'avaliações'}',
                                  style: const TextStyle(color: Cores.textoSuave, fontWeight: FontWeight.w600),
                                ),
                              ],
                            ),
                          ],
                          if (c.resumo.isNotEmpty && _norm(c.resumo) != _norm(c.titulo)) ...[
                            const SizedBox(height: 12),
                            Text(
                              c.resumo,
                              style: const TextStyle(fontSize: 15.5, color: Cores.textoSuave, height: 1.45),
                            ),
                          ],
                        ],
                      ),
                    ),
                    if (insc != null) ...[
                      const SizedBox(height: 18),
                      _Situacao(
                        insc: insc,
                        onMeusCursos: () {
                          Navigator.of(context).popUntil((r) => r.isFirst);
                          e.irPara(2);
                        },
                      ),
                    ],
                    const SizedBox(height: 20),
                    Surgir(
                      indice: 1,
                      child: Cartao(
                        padding: const EdgeInsets.symmetric(vertical: 6),
                        child: Column(
                          children: [
                            if (c.dataTexto.isNotEmpty)
                              _Info(icone: Icons.event_rounded, rotulo: 'Data', valor: c.dataTexto),
                            if (c.cargaHoraria.isNotEmpty && c.cargaHoraria != '0')
                              _Info(
                                icone: Icons.schedule_rounded,
                                rotulo: 'Carga horária',
                                valor: _horas(c.cargaHoraria),
                              ),
                            if (c.local.isNotEmpty)
                              _Info(
                                icone: Icons.place_rounded,
                                rotulo: 'Local',
                                valor: c.local,
                                acao: 'Ver no mapa',
                                onTap: _mapa,
                              ),
                            _Info(icone: Icons.sell_rounded, rotulo: 'Investimento', valor: c.precoTexto, ultimo: true),
                          ],
                        ),
                      ),
                    ),
                    if (c.descricao.isNotEmpty && _norm(c.descricao) != _norm(c.titulo))
                      _Secao(indice: 2, titulo: 'Sobre o curso', child: HtmlSimples(c.descricao)),
                    if (c.programacao.isNotEmpty)
                      _Secao(
                        indice: 3,
                        titulo: 'Programação',
                        child: c.programacao.length > 900
                            ? _Expansivel(child: HtmlSimples(c.programacao))
                            : HtmlSimples(c.programacao),
                      ),
                    if (c.objetivos.isNotEmpty)
                      _Secao(
                        indice: 4,
                        titulo: 'O que você vai aprender',
                        child: _Lista(c.objetivos, Icons.check_circle_rounded),
                      ),
                    if (c.requisitos.isNotEmpty)
                      _Secao(indice: 5, titulo: 'Requisitos', child: _Lista(c.requisitos, Icons.arrow_right_rounded)),
                    const SizedBox(height: 16),
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
      bottomNavigationBar: Container(
        padding: EdgeInsets.fromLTRB(16, 12, 16, 12 + MediaQuery.paddingOf(context).bottom),
        decoration: const BoxDecoration(
          color: Colors.white,
          boxShadow: [BoxShadow(color: Color(0x14000000), blurRadius: 18, offset: Offset(0, -4))],
        ),
        child: Row(children: _acoes(insc)),
      ),
    );
  }

  /// Barra de baixo. Turma aberta: "Reservar vaga" (pré-inscrição pelo app) e o WhatsApp do
  /// consultor ao lado. Com vaga pedida ou confirmada: agenda. Turma encerrada: só contato.
  List<Widget> _acoes(Inscricao? insc) {
    final whats = SizedBox(
      width: 52,
      height: 52,
      child: OutlinedButton(
        style: OutlinedButton.styleFrom(padding: EdgeInsets.zero, minimumSize: const Size(52, 52)),
        onPressed: _consultor,
        child: const FaIcon(FontAwesomeIcons.whatsapp, size: 22, semanticLabel: 'Falar com consultor'),
      ),
    );
    if (insc != null && insc.ativa) {
      return [
        Expanded(
          child: c.inicio != null
              ? FilledButton.icon(
                  style: FilledButton.styleFrom(backgroundColor: Cores.marinho),
                  onPressed: () => adicionarNaAgenda(context, c),
                  icon: const Icon(Icons.event_available_rounded, size: 22),
                  label: const Text('Adicionar à agenda'),
                )
              : FilledButton.icon(
                  style: FilledButton.styleFrom(backgroundColor: Cores.marinho),
                  onPressed: _consultor,
                  icon: const FaIcon(FontAwesomeIcons.whatsapp, size: 20),
                  label: const Text('Falar com consultor'),
                ),
        ),
        if (c.inicio != null) ...[const SizedBox(width: 10), whats],
      ];
    }
    if (c.jaPassou) {
      return [
        Expanded(
          flex: 3,
          child: FilledButton.icon(
            style: FilledButton.styleFrom(backgroundColor: Cores.marinho),
            onPressed: _consultor,
            icon: const FaIcon(FontAwesomeIcons.whatsapp, size: 20),
            label: const Text('Falar com consultor'),
          ),
        ),
        if (c.link.isNotEmpty) ...[
          const SizedBox(width: 10),
          Expanded(
            flex: 2,
            child: OutlinedButton(onPressed: () => abrirLink(context, c.link), child: const Text('Ver no site')),
          ),
        ],
      ];
    }
    return [
      Expanded(
        child: FilledButton.icon(
          onPressed: () => abrirReserva(context, c),
          icon: const Icon(Icons.how_to_reg_rounded, size: 22),
          label: const Text('Reservar vaga'),
        ),
      ),
      const SizedBox(width: 10),
      whats,
    ];
  }

  static String _norm(String s) =>
      s.replaceAll(RegExp(r'<[^>]+>'), ' ').replaceAll(RegExp(r'[^A-Za-zÀ-ÿ0-9]+'), '').toLowerCase();

  static String _horas(String h) => RegExp(r'^\d+$').hasMatch(h) ? '$h horas' : h;
}

/// Situação do aluno neste curso (pré-inscrição ou matrícula), logo abaixo do título.
class _Situacao extends StatelessWidget {
  const _Situacao({required this.insc, required this.onMeusCursos});
  final Inscricao insc;
  final VoidCallback onMeusCursos;

  @override
  Widget build(BuildContext context) {
    final cor = corStatus(insc.status);
    return Container(
      padding: const EdgeInsets.fromLTRB(16, 14, 8, 6),
      decoration: BoxDecoration(
        color: cor.withValues(alpha: .08),
        borderRadius: BorderRadius.circular(Raios.medio),
        border: Border.all(color: cor.withValues(alpha: .28)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(iconeStatus(insc.status), color: cor, size: 24),
              const SizedBox(width: 12),
              Expanded(
                child: Padding(
                  padding: const EdgeInsets.only(right: 8),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        insc.statusTexto,
                        style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: cor),
                      ),
                      if (insc.descricao.isNotEmpty) ...[
                        const SizedBox(height: 3),
                        Text(insc.descricao, style: const TextStyle(fontSize: 14, height: 1.4)),
                      ],
                    ],
                  ),
                ),
              ),
            ],
          ),
          Wrap(
            children: [
              TextButton(onPressed: onMeusCursos, child: const Text('Ver em Meus cursos')),
              if (insc.podeCancelar)
                TextButton(
                  style: TextButton.styleFrom(foregroundColor: Cores.textoSuave),
                  onPressed: () => cancelarPreInscricao(context, insc),
                  child: const Text('Cancelar pré-inscrição'),
                ),
            ],
          ),
        ],
      ),
    );
  }
}

class _BotaoRedondo extends StatelessWidget {
  const _BotaoRedondo({required this.icone, required this.onTap, required this.compacto});
  final IconData icone;
  final VoidCallback onTap;
  final bool compacto;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        width: 40,
        height: 40,
        decoration: BoxDecoration(
          color: compacto ? Colors.transparent : Colors.white.withValues(alpha: .92),
          shape: BoxShape.circle,
        ),
        child: IconButton(
          padding: EdgeInsets.zero,
          icon: Icon(icone, color: compacto ? Colors.white : Cores.texto, size: 22),
          onPressed: onTap,
        ),
      ),
    );
  }
}

class _Info extends StatelessWidget {
  const _Info({
    required this.icone,
    required this.rotulo,
    required this.valor,
    this.acao,
    this.onTap,
    this.ultimo = false,
  });
  final IconData icone;
  final String rotulo;
  final String valor;
  final String? acao;
  final VoidCallback? onTap;
  final bool ultimo;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        decoration: BoxDecoration(
          border: ultimo ? null : const Border(bottom: BorderSide(color: Cores.linha)),
        ),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              width: 38,
              height: 38,
              decoration: BoxDecoration(color: Cores.coralClaro, borderRadius: BorderRadius.circular(12)),
              child: Icon(icone, color: Cores.coral, size: 20),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    rotulo,
                    style: const TextStyle(fontSize: 12.5, color: Cores.textoSuave, fontWeight: FontWeight.w600),
                  ),
                  const SizedBox(height: 2),
                  Text(valor, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w600, height: 1.3)),
                  if (acao != null)
                    Padding(
                      padding: const EdgeInsets.only(top: 4),
                      child: Text(
                        acao!,
                        style: const TextStyle(color: Cores.coral, fontWeight: FontWeight.w700, fontSize: 13.5),
                      ),
                    ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _Secao extends StatelessWidget {
  const _Secao({required this.titulo, required this.child, this.indice = 0});
  final String titulo;
  final Widget child;
  final int indice;

  @override
  Widget build(BuildContext context) {
    return Surgir(
      indice: indice,
      child: Padding(
        padding: const EdgeInsets.only(top: 26),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  width: 4,
                  height: 20,
                  decoration: BoxDecoration(color: Cores.coral, borderRadius: BorderRadius.circular(4)),
                ),
                const SizedBox(width: 10),
                Text(titulo, style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w700)),
              ],
            ),
            const SizedBox(height: 12),
            child,
          ],
        ),
      ),
    );
  }
}

class _Lista extends StatelessWidget {
  const _Lista(this.itens, this.icone);
  final List<String> itens;
  final IconData icone;

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        for (final t in itens)
          Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Icon(icone, color: Cores.coral, size: 20),
                const SizedBox(width: 10),
                Expanded(child: Text(t, style: const TextStyle(fontSize: 15.5, height: 1.45))),
              ],
            ),
          ),
      ],
    );
  }
}

/// Programação longa começa recolhida, com "Ver tudo".
class _Expansivel extends StatefulWidget {
  const _Expansivel({required this.child});
  final Widget child;

  @override
  State<_Expansivel> createState() => _ExpansivelState();
}

class _ExpansivelState extends State<_Expansivel> {
  bool _aberto = false;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        AnimatedSize(
          duration: const Duration(milliseconds: 320),
          curve: Curves.easeOutCubic,
          alignment: Alignment.topCenter,
          child: ConstrainedBox(
            constraints: BoxConstraints(maxHeight: _aberto ? double.infinity : 260),
            child: ShaderMask(
              shaderCallback: (r) => LinearGradient(
                begin: Alignment.topCenter,
                end: Alignment.bottomCenter,
                colors: _aberto
                    ? const [Colors.black, Colors.black]
                    : const [Colors.black, Colors.black, Colors.transparent],
                stops: _aberto ? const [0, 1] : const [0, .7, 1],
              ).createShader(r),
              blendMode: BlendMode.dstIn,
              child: SingleChildScrollView(physics: const NeverScrollableScrollPhysics(), child: widget.child),
            ),
          ),
        ),
        TextButton.icon(
          onPressed: () => setState(() => _aberto = !_aberto),
          icon: AnimatedRotation(
            turns: _aberto ? .5 : 0,
            duration: const Duration(milliseconds: 250),
            child: const Icon(Icons.expand_more_rounded),
          ),
          label: Text(_aberto ? 'Ver menos' : 'Ver programação completa'),
        ),
      ],
    );
  }
}
