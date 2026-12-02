import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../config.dart';
import '../estado/app_estado.dart';
import '../tema.dart';
import '../ui/comuns.dart';
import 'conta.dart';
import 'contato.dart';
import 'cursos.dart';
import 'home.dart';
import 'institucional.dart';
import 'internacional.dart';
import 'meus_cursos.dart';

/// Estrutura principal: 4 abas embaixo + menu lateral com as páginas institucionais.
class Shell extends StatefulWidget {
  const Shell({super.key});

  @override
  State<Shell> createState() => _ShellState();
}

class _ShellState extends State<Shell> {
  final _chave = GlobalKey<ScaffoldState>();
  late final PageController _paginas = PageController(initialPage: context.read<AppEstado>().aba);

  /// Enquanto a troca vem do menu/abas (e não do dedo), ignora as páginas intermediárias.
  bool _animando = false;

  static const _abas = [
    (Icons.home_outlined, Icons.home_rounded, 'Início'),
    (Icons.school_outlined, Icons.school_rounded, 'Cursos'),
    (Icons.bookmark_border_rounded, Icons.bookmark_rounded, 'Meus cursos'),
    (Icons.person_outline_rounded, Icons.person_rounded, 'Conta'),
  ];

  @override
  void dispose() {
    _paginas.dispose();
    super.dispose();
  }

  /// Leva o PageView até a aba do estado (toque na barra, banner da Início, menu lateral).
  void _sincronizar(int aba) {
    if (!_paginas.hasClients) return;
    final atual = _paginas.page?.round() ?? aba;
    if (atual == aba) return;
    WidgetsBinding.instance.addPostFrameCallback((_) async {
      if (!mounted || !_paginas.hasClients) return;
      _animando = true;
      if ((atual - aba).abs() > 1) {
        // Pula direto para a vizinha e desliza só o último trecho, para não "passar" pelas outras abas.
        _paginas.jumpToPage(aba + (atual > aba ? 1 : -1));
      }
      await _paginas.animateToPage(aba, duration: const Duration(milliseconds: 320), curve: Curves.easeOutCubic);
      _animando = false;
    });
  }

  @override
  Widget build(BuildContext context) {
    final aba = context.select<AppEstado, int>((e) => e.aba);
    _sincronizar(aba);
    return PopScope(
      canPop: aba == 0,
      onPopInvokedWithResult: (pop, _) {
        if (!pop) context.read<AppEstado>().irPara(0);
      },
      child: Scaffold(
        key: _chave,
        drawer: const MenuLateral(),
        // Deslizar para os lados troca de aba. Carrosséis e chips continuam rolando por dentro.
        body: PageView(
          controller: _paginas,
          onPageChanged: (i) {
            if (!_animando) context.read<AppEstado>().irPara(i);
          },
          children: [for (var i = 0; i < 4; i++) _MantemViva(child: _tela(i))],
        ),
        bottomNavigationBar: NavigationBarTheme(
          data: NavigationBarThemeData(
            backgroundColor: Colors.white,
            indicatorColor: Cores.coralClaro,
            elevation: 0,
            height: 68,
            labelTextStyle: WidgetStateProperty.resolveWith(
              (s) => TextStyle(
                fontSize: 12,
                fontWeight: s.contains(WidgetState.selected) ? FontWeight.w700 : FontWeight.w500,
                color: s.contains(WidgetState.selected) ? Cores.coral : Cores.textoSuave,
              ),
            ),
          ),
          child: DecoratedBox(
            decoration: const BoxDecoration(
              boxShadow: [BoxShadow(color: Color(0x12000000), blurRadius: 16, offset: Offset(0, -4))],
            ),
            child: NavigationBar(
              selectedIndex: aba,
              onDestinationSelected: context.read<AppEstado>().irPara,
              destinations: [
                for (final a in _abas)
                  NavigationDestination(
                    icon: Icon(a.$1, color: Cores.textoSuave),
                    selectedIcon: Icon(a.$2, color: Cores.coral),
                    label: a.$3,
                  ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _tela(int i) {
    void menu() => _chave.currentState?.openDrawer();
    switch (i) {
      case 0:
        return TelaHome(abrirMenu: menu);
      case 1:
        return TelaCursos(abrirMenu: menu);
      case 2:
        return TelaMeusCursos(abrirMenu: menu);
      default:
        return TelaConta(abrirMenu: menu);
    }
  }
}

/// Mantém a aba montada ao sair dela (posição de rolagem, filtros, busca).
class _MantemViva extends StatefulWidget {
  const _MantemViva({required this.child});
  final Widget child;

  @override
  State<_MantemViva> createState() => _MantemVivaState();
}

class _MantemVivaState extends State<_MantemViva> with AutomaticKeepAliveClientMixin {
  @override
  bool get wantKeepAlive => true;

  @override
  Widget build(BuildContext context) {
    super.build(context);
    return widget.child;
  }
}

/// Cabeçalho coral com o logo branco no centro (como no app atual).
class Cabecalho extends StatelessWidget implements PreferredSizeWidget {
  const Cabecalho({super.key, required this.abrirMenu, this.acoes, this.titulo});
  final VoidCallback abrirMenu;
  final List<Widget>? acoes;
  final String? titulo;

  @override
  Size get preferredSize => const Size.fromHeight(kToolbarHeight);

  @override
  Widget build(BuildContext context) {
    return AppBar(
      leading: IconButton(icon: const Icon(Icons.menu_rounded), tooltip: 'Menu', onPressed: abrirMenu),
      title: titulo == null ? const LogoMonres(altura: 34) : Text(titulo!),
      actions: acoes ?? const [SizedBox(width: 48)],
    );
  }
}

class MenuLateral extends StatelessWidget {
  const MenuLateral({super.key});

  @override
  Widget build(BuildContext context) {
    final e = context.watch<AppEstado>();
    final u = e.usuario;
    void ir(Widget tela) {
      Navigator.pop(context);
      Navigator.push(context, MaterialPageRoute(builder: (_) => tela));
    }

    void aba(int i) {
      Navigator.pop(context);
      e.irPara(i);
    }

    return Drawer(
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.horizontal(right: Radius.circular(Raios.grande))),
      child: Column(
        children: [
          Container(
            width: double.infinity,
            padding: EdgeInsets.fromLTRB(24, MediaQuery.paddingOf(context).top + 24, 24, 22),
            decoration: const BoxDecoration(
              gradient: LinearGradient(
                colors: [Cores.coral, Cores.coralEscuro],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: BorderRadius.only(topRight: Radius.circular(Raios.grande)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const LogoMonres(altura: 34),
                const SizedBox(height: 18),
                Text(
                  u == null ? 'Bem-vindo!' : 'Olá, ${u.nome}',
                  style: const TextStyle(color: Colors.white, fontSize: 20, fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 2),
                Text(
                  u == null ? 'Entre para ver seus cursos' : u.email,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(color: Colors.white.withValues(alpha: .88)),
                ),
              ],
            ),
          ),
          Expanded(
            child: ListView(
              padding: const EdgeInsets.symmetric(vertical: 10),
              children: [
                _item(Icons.home_rounded, 'Início', () => aba(0)),
                _item(Icons.school_rounded, 'Cursos', () => aba(1)),
                _item(Icons.bookmark_rounded, 'Meus cursos', () => aba(2)),
                const Padding(padding: EdgeInsets.symmetric(horizontal: 24, vertical: 8), child: Divider()),
                _item(Icons.workspace_premium_rounded, 'Institucional', () => ir(const TelaInstitucional())),
                _item(Icons.forum_rounded, 'Contato', () => ir(const TelaContato())),
                _item(Icons.public_rounded, 'Aluno Internacional', () => ir(const TelaInternacional())),
                const Padding(padding: EdgeInsets.symmetric(horizontal: 24, vertical: 8), child: Divider()),
                _item(Icons.language_rounded, 'Site monres.us', () {
                  Navigator.pop(context);
                  abrirLink(context, siteUrl);
                }),
                _item(Icons.person_rounded, u == null ? 'Entrar' : 'Minha conta', () => aba(3)),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _item(IconData i, String t, VoidCallback onTap) => ListTile(
    contentPadding: const EdgeInsets.symmetric(horizontal: 24),
    leading: Icon(i, color: Cores.marinho),
    title: Text(t, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600)),
    onTap: onTap,
  );
}
