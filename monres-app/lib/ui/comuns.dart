import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';
import 'package:url_launcher/url_launcher.dart';

import '../tema.dart';

// ---------------------------------------------------------------------------
// Links externos
// ---------------------------------------------------------------------------

Future<void> abrirLink(BuildContext context, String url, {bool noApp = false}) async {
  if (url.isEmpty) return;
  final uri = Uri.tryParse(url);
  var ok = false;
  if (uri != null) {
    try {
      ok = await launchUrl(uri, mode: noApp ? LaunchMode.inAppBrowserView : LaunchMode.externalApplication);
    } catch (_) {
      ok = false;
    }
  }
  if (!ok && context.mounted) {
    avisar(context, 'Não foi possível abrir o link.');
  }
}

/// Link do WhatsApp com mensagem pronta.
String whatsComTexto(String link, String texto) {
  if (link.isEmpty) return link;
  final sep = link.contains('?') ? '&' : '?';
  return '$link${sep}text=${Uri.encodeComponent(texto)}';
}

void avisar(BuildContext context, String msg) {
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(content: Text(msg)));
}

// ---------------------------------------------------------------------------
// Animações
// ---------------------------------------------------------------------------

/// Entrada suave (sobe e aparece) com atraso escalonado pelo índice.
class Surgir extends StatefulWidget {
  const Surgir({super.key, required this.child, this.indice = 0, this.deslocamento = 18});
  final Widget child;
  final int indice;
  final double deslocamento;

  @override
  State<Surgir> createState() => _SurgirState();
}

class _SurgirState extends State<Surgir> with SingleTickerProviderStateMixin {
  late final AnimationController _c = AnimationController(vsync: this, duration: const Duration(milliseconds: 520));
  late final Animation<double> _a = CurvedAnimation(parent: _c, curve: Curves.easeOutCubic);

  @override
  void initState() {
    super.initState();
    final atraso = Duration(milliseconds: 55 * widget.indice.clamp(0, 10));
    Future.delayed(atraso, () {
      if (mounted) _c.forward();
    });
  }

  @override
  void dispose() {
    _c.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _a,
      builder: (context, child) => Opacity(
        opacity: _a.value,
        child: Transform.translate(offset: Offset(0, (1 - _a.value) * widget.deslocamento), child: child),
      ),
      child: widget.child,
    );
  }
}

/// Encolhe levemente ao tocar, com resposta tátil.
class Pressionavel extends StatefulWidget {
  const Pressionavel({super.key, required this.child, this.onTap, this.escala = 0.97});
  final Widget child;
  final VoidCallback? onTap;
  final double escala;

  @override
  State<Pressionavel> createState() => _PressionavelState();
}

class _PressionavelState extends State<Pressionavel> {
  bool _baixo = false;

  void _set(bool v) {
    if (_baixo != v) setState(() => _baixo = v);
  }

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      behavior: HitTestBehavior.opaque,
      onTapDown: widget.onTap == null ? null : (_) => _set(true),
      onTapUp: widget.onTap == null ? null : (_) => _set(false),
      onTapCancel: () => _set(false),
      onTap: widget.onTap == null
          ? null
          : () {
              HapticFeedback.selectionClick();
              widget.onTap!();
            },
      child: AnimatedScale(
        scale: _baixo ? widget.escala : 1,
        duration: const Duration(milliseconds: 140),
        curve: Curves.easeOut,
        child: widget.child,
      ),
    );
  }
}

/// Bloco cinza com brilho passando, para estados de carregamento.
class Esqueleto extends StatefulWidget {
  const Esqueleto({super.key, this.largura, this.altura = 16, this.raio = Raios.pequeno});
  final double? largura;
  final double altura;
  final double raio;

  @override
  State<Esqueleto> createState() => _EsqueletoState();
}

class _EsqueletoState extends State<Esqueleto> with SingleTickerProviderStateMixin {
  late final AnimationController _c = AnimationController(vsync: this, duration: const Duration(milliseconds: 1300))
    ..repeat();

  @override
  void dispose() {
    _c.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _c,
      builder: (context, _) {
        final t = _c.value * 3 - 1;
        return Container(
          width: widget.largura,
          height: widget.altura,
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(widget.raio),
            gradient: LinearGradient(
              begin: Alignment(t - 1, 0),
              end: Alignment(t + 1, 0),
              colors: const [Color(0xFFE9ECEF), Color(0xFFF6F7F9), Color(0xFFE9ECEF)],
            ),
          ),
        );
      },
    );
  }
}

// ---------------------------------------------------------------------------
// Peças visuais
// ---------------------------------------------------------------------------

class ImagemRede extends StatelessWidget {
  const ImagemRede(this.url, {super.key, this.fit = BoxFit.cover, this.largura, this.altura});
  final String url;
  final BoxFit fit;
  final double? largura;
  final double? altura;

  @override
  Widget build(BuildContext context) {
    final vazio = Container(
      width: largura,
      height: altura,
      color: const Color(0xFFE9ECEF),
      alignment: Alignment.center,
      child: const Icon(Icons.image_outlined, color: Color(0xFFB7BEC5)),
    );
    if (url.isEmpty) return vazio;
    return CachedNetworkImage(
      imageUrl: url,
      fit: fit,
      width: largura,
      height: altura,
      fadeInDuration: const Duration(milliseconds: 260),
      placeholder: (_, _) => Esqueleto(largura: largura, altura: altura ?? 200, raio: 0),
      errorWidget: (_, _, _) => vazio,
    );
  }
}

class Estrelas extends StatelessWidget {
  const Estrelas(this.nota, {super.key, this.tamanho = 15, this.corVazia = const Color(0xFFD5DADF)});
  final int nota;
  final double tamanho;
  final Color corVazia;

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: List.generate(
        5,
        (i) => Icon(
          i < nota ? Icons.star_rounded : Icons.star_outline_rounded,
          size: tamanho,
          color: i < nota ? Cores.estrela : corVazia,
        ),
      ),
    );
  }
}

class LogoMonres extends StatelessWidget {
  const LogoMonres({super.key, this.altura = 30, this.branco = true});
  final double altura;
  final bool branco;

  @override
  Widget build(BuildContext context) {
    return SvgPicture.asset(
      branco ? 'assets/img/logo-branco.svg' : 'assets/img/logo.svg',
      height: altura,
      semanticsLabel: 'Monres',
    );
  }
}

class Etiqueta extends StatelessWidget {
  const Etiqueta(this.texto, {super.key, this.cor = Cores.coral, this.fundo, this.icone});
  final String texto;
  final Color cor;
  final Color? fundo;
  final IconData? icone;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(color: fundo ?? cor.withValues(alpha: .12), borderRadius: BorderRadius.circular(30)),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (icone != null) ...[Icon(icone, size: 13, color: cor), const SizedBox(width: 4)],
          Flexible(
            child: Text(
              texto,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(color: cor, fontSize: 12, fontWeight: FontWeight.w600, letterSpacing: .2),
            ),
          ),
        ],
      ),
    );
  }
}

class TituloSecao extends StatelessWidget {
  const TituloSecao(this.texto, {super.key, this.acao, this.onAcao});
  final String texto;
  final String? acao;
  final VoidCallback? onAcao;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(20, 26, 12, 12),
      child: Row(
        children: [
          Container(
            width: 4,
            height: 20,
            decoration: BoxDecoration(color: Cores.coral, borderRadius: BorderRadius.circular(4)),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              texto,
              style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w700, color: Cores.texto),
            ),
          ),
          if (acao != null) TextButton(onPressed: onAcao, child: Text(acao!)),
        ],
      ),
    );
  }
}

/// Botão verde de WhatsApp com legenda opcional embaixo do número.
class BotaoWhats extends StatelessWidget {
  const BotaoWhats({super.key, required this.rotulo, required this.onTap, this.legenda, this.cor = Cores.whatsapp});
  final String rotulo;
  final String? legenda;
  final VoidCallback onTap;
  final Color cor;

  @override
  Widget build(BuildContext context) {
    return Pressionavel(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 13),
        decoration: BoxDecoration(
          color: cor,
          borderRadius: BorderRadius.circular(Raios.medio),
          boxShadow: [BoxShadow(color: cor.withValues(alpha: .28), blurRadius: 14, offset: const Offset(0, 5))],
        ),
        child: Row(
          children: [
            const FaIcon(FontAwesomeIcons.whatsapp, color: Colors.white, size: 24),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    rotulo,
                    style: const TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.w700),
                  ),
                  if (legenda != null && legenda!.isNotEmpty)
                    Padding(
                      padding: const EdgeInsets.only(top: 2),
                      child: Text(legenda!, style: TextStyle(color: Colors.white.withValues(alpha: .9), fontSize: 13)),
                    ),
                ],
              ),
            ),
            Icon(Icons.arrow_forward_rounded, color: Colors.white.withValues(alpha: .85), size: 20),
          ],
        ),
      ),
    );
  }
}

/// Ícone de rede social. Twitter aparece como X, como o João pediu.
FaIconData iconeRede(String rede) {
  switch (rede.toLowerCase()) {
    case 'instagram':
      return FontAwesomeIcons.instagram;
    case 'tiktok':
      return FontAwesomeIcons.tiktok;
    case 'x':
    case 'twitter':
      return FontAwesomeIcons.xTwitter;
    case 'facebook':
      return FontAwesomeIcons.facebookF;
    case 'youtube':
      return FontAwesomeIcons.youtube;
    case 'linkedin':
      return FontAwesomeIcons.linkedinIn;
    default:
      return FontAwesomeIcons.link;
  }
}

String nomeRede(String rede) {
  switch (rede.toLowerCase()) {
    case 'instagram':
      return 'Instagram';
    case 'tiktok':
      return 'TikTok';
    case 'x':
    case 'twitter':
      return 'X';
    case 'facebook':
      return 'Facebook';
    case 'youtube':
      return 'YouTube';
    default:
      return rede;
  }
}

class Cartao extends StatelessWidget {
  const Cartao({super.key, required this.child, this.padding = const EdgeInsets.all(18), this.margin});
  final Widget child;
  final EdgeInsetsGeometry padding;
  final EdgeInsetsGeometry? margin;

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: margin,
      padding: padding,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(Raios.grande),
        boxShadow: Sombras.cartao,
      ),
      child: child,
    );
  }
}

/// Mensagem de vazio/erro com ícone e ação opcional.
class Aviso extends StatelessWidget {
  const Aviso({super.key, required this.icone, required this.titulo, this.texto, this.acao, this.onAcao});
  final IconData icone;
  final String titulo;
  final String? texto;
  final String? acao;
  final VoidCallback? onAcao;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 40),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 76,
            height: 76,
            decoration: const BoxDecoration(color: Cores.coralClaro, shape: BoxShape.circle),
            child: Icon(icone, color: Cores.coral, size: 36),
          ),
          const SizedBox(height: 18),
          Text(
            titulo,
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
          ),
          if (texto != null) ...[
            const SizedBox(height: 8),
            Text(
              texto!,
              textAlign: TextAlign.center,
              style: const TextStyle(color: Cores.textoSuave, fontSize: 15, height: 1.4),
            ),
          ],
          if (acao != null) ...[
            const SizedBox(height: 20),
            SizedBox(
              width: 220,
              child: FilledButton(onPressed: onAcao, child: Text(acao!)),
            ),
          ],
        ],
      ),
    );
  }
}

// ---------------------------------------------------------------------------
// HTML simples (p, br, b/strong, i/em, ul/ol/li) vindo da API
// ---------------------------------------------------------------------------

class HtmlSimples extends StatelessWidget {
  const HtmlSimples(this.html, {super.key, this.estilo});
  final String html;
  final TextStyle? estilo;

  static String _ent(String s) => s
      .replaceAll('&nbsp;', ' ')
      .replaceAll('&amp;', '&')
      .replaceAll('&lt;', '<')
      .replaceAll('&gt;', '>')
      .replaceAll('&quot;', '"')
      .replaceAll('&#39;', "'")
      .replaceAllMapped(RegExp(r'&#(\d+);'), (m) => String.fromCharCode(int.parse(m[1]!)));

  List<InlineSpan> _inline(String s, TextStyle base) {
    final spans = <InlineSpan>[];
    var negrito = 0, italico = 0;
    final re = RegExp(r'<(/?)(b|strong|i|em|br)\s*/?>', caseSensitive: false);
    var pos = 0;
    void texto(String t) {
      if (t.isEmpty) return;
      spans.add(
        TextSpan(
          text: _ent(t),
          style: base.copyWith(
            fontWeight: negrito > 0 ? FontWeight.w700 : base.fontWeight,
            fontStyle: italico > 0 ? FontStyle.italic : FontStyle.normal,
          ),
        ),
      );
    }

    for (final m in re.allMatches(s)) {
      texto(s.substring(pos, m.start));
      pos = m.end;
      final fecha = m[1] == '/';
      final tag = m[2]!.toLowerCase();
      if (tag == 'br') {
        spans.add(const TextSpan(text: '\n'));
      } else if (tag == 'b' || tag == 'strong') {
        negrito += fecha ? -1 : 1;
        if (negrito < 0) negrito = 0;
      } else {
        italico += fecha ? -1 : 1;
        if (italico < 0) italico = 0;
      }
    }
    texto(s.substring(pos));
    return spans;
  }

  @override
  Widget build(BuildContext context) {
    final base = estilo ?? const TextStyle(fontSize: 15.5, height: 1.55, color: Cores.texto);
    final blocos = <Widget>[];
    final limpo = html.replaceAll(RegExp(r'</?(ol)>', caseSensitive: false), '').trim();
    final re = RegExp(r'<ul>(.*?)</ul>|<p>(.*?)</p>|<li>(.*?)</li>', caseSensitive: false, dotAll: true);
    var pos = 0;
    void paragrafo(String t) {
      final s = t.trim();
      if (s.replaceAll(RegExp(r'<[^>]+>'), '').trim().isEmpty) return;
      blocos.add(
        Padding(
          padding: const EdgeInsets.only(bottom: 10),
          child: Text.rich(TextSpan(children: _inline(s, base))),
        ),
      );
    }

    void item(String t) {
      final s = t.trim();
      if (s.replaceAll(RegExp(r'<[^>]+>'), '').trim().isEmpty) return;
      blocos.add(
        Padding(
          padding: const EdgeInsets.only(bottom: 8, left: 2),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Padding(
                padding: EdgeInsets.only(top: (base.fontSize ?? 15) * .55, right: 10),
                child: Container(
                  width: 6,
                  height: 6,
                  decoration: const BoxDecoration(color: Cores.coral, shape: BoxShape.circle),
                ),
              ),
              Expanded(child: Text.rich(TextSpan(children: _inline(s.replaceAll(RegExp(r'</?p>'), ''), base)))),
            ],
          ),
        ),
      );
    }

    for (final m in re.allMatches(limpo)) {
      paragrafo(limpo.substring(pos, m.start));
      pos = m.end;
      if (m[1] != null) {
        for (final li in RegExp(r'<li>(.*?)</li>', caseSensitive: false, dotAll: true).allMatches(m[1]!)) {
          item(li[1]!);
        }
      } else if (m[2] != null) {
        paragrafo(m[2]!);
      } else if (m[3] != null) {
        item(m[3]!);
      }
    }
    paragrafo(limpo.substring(pos));
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: blocos);
  }
}
