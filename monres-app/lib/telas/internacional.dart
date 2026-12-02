import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:provider/provider.dart';

import '../estado/app_estado.dart';
import '../tema.dart';
import '../ui/comuns.dart';

const _bandeira = {'pt': 'br', 'es': 'es', 'en': 'gb'};

/// Mensagem pronta do WhatsApp no idioma escolhido.
const _saudacao = {
  'pt': 'Olá! Sou aluno internacional e gostaria de informações sobre os cursos.',
  'es': '¡Hola! Soy estudiante internacional y me gustaría recibir información sobre los cursos.',
  'en': 'Hello! I am an international student and would like information about the courses.',
};

class TelaInternacional extends StatefulWidget {
  const TelaInternacional({super.key});

  @override
  State<TelaInternacional> createState() => _TelaInternacionalState();
}

class _TelaInternacionalState extends State<TelaInternacional> {
  String _idioma = 'pt';

  @override
  Widget build(BuildContext context) {
    final inter = context.watch<AppEstado>().inicio?.internacional;
    final msgs = inter?.mensagens ?? const [];
    final atual = msgs.where((m) => m.idioma == _idioma).firstOrNull ?? (msgs.isEmpty ? null : msgs.first);

    return Scaffold(
      appBar: AppBar(),
      body: inter == null
          ? const Center(child: CircularProgressIndicator(color: Cores.coral))
          : ListView(
              padding: const EdgeInsets.fromLTRB(16, 18, 16, 28),
              children: [
                // Título com o logo, como na página do site
                Surgir(
                  child: Column(
                    children: [
                      const LogoMonres(altura: 64, branco: false),
                      const SizedBox(height: 10),
                      Text(
                        inter.titulo.isNotEmpty ? inter.titulo : 'Aluno Internacional',
                        textAlign: TextAlign.center,
                        style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w800, color: Cores.marinho),
                      ),
                      const SizedBox(height: 2),
                      const Text(
                        'International Student · Estudiante Internacional',
                        textAlign: TextAlign.center,
                        style: TextStyle(color: Cores.textoSuave, fontSize: 13.5),
                      ),
                      const SizedBox(height: 20),
                    ],
                  ),
                ),
                // Seletor de idioma com bandeiras
                Container(
                  padding: const EdgeInsets.all(5),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(40),
                    boxShadow: Sombras.cartao,
                  ),
                  child: Row(
                    children: [
                      for (final m in msgs)
                        Expanded(
                          child: Pressionavel(
                            onTap: () => setState(() => _idioma = m.idioma),
                            child: AnimatedContainer(
                              duration: const Duration(milliseconds: 240),
                              curve: Curves.easeOut,
                              padding: const EdgeInsets.symmetric(vertical: 10),
                              decoration: BoxDecoration(
                                color: _idioma == m.idioma ? Cores.marinho : Colors.transparent,
                                borderRadius: BorderRadius.circular(40),
                              ),
                              child: Row(
                                mainAxisAlignment: MainAxisAlignment.center,
                                children: [
                                  _Bandeira(m.idioma),
                                  const SizedBox(width: 7),
                                  Text(
                                    m.rotulo,
                                    style: TextStyle(
                                      fontWeight: FontWeight.w700,
                                      fontSize: 13.5,
                                      color: _idioma == m.idioma ? Colors.white : Cores.texto,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
                    ],
                  ),
                ),
                const SizedBox(height: 16),
                if (atual != null)
                  AnimatedSwitcher(
                    duration: const Duration(milliseconds: 300),
                    transitionBuilder: (child, a) => FadeTransition(
                      opacity: a,
                      child: SlideTransition(
                        position: Tween(begin: const Offset(.04, 0), end: Offset.zero).animate(a),
                        child: child,
                      ),
                    ),
                    child: Cartao(
                      key: ValueKey(atual.idioma),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              _Bandeira(atual.idioma, tamanho: 30),
                              const SizedBox(width: 10),
                              Text(atual.rotulo, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
                            ],
                          ),
                          const SizedBox(height: 12),
                          Text(atual.texto, style: const TextStyle(fontSize: 15.5, height: 1.5)),
                        ],
                      ),
                    ),
                  ),
                const SizedBox(height: 22),
                Text(
                  _idioma == 'es'
                      ? 'Hable con nuestro equipo'
                      : _idioma == 'en'
                      ? 'Talk to our team'
                      : 'Fale com a nossa equipe',
                  style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 12),
                for (var i = 0; i < inter.contatos.length; i++)
                  Surgir(
                    indice: i,
                    child: Padding(
                      padding: const EdgeInsets.only(bottom: 12),
                      child: BotaoWhats(
                        rotulo: inter.contatos[i].numero,
                        legenda: inter.contatos[i].legenda,
                        onTap: () =>
                            abrirLink(context, whatsComTexto(inter.contatos[i].whatsapp, _saudacao[_idioma] ?? '')),
                      ),
                    ),
                  ),
              ],
            ),
    );
  }
}

class _Bandeira extends StatelessWidget {
  const _Bandeira(this.idioma, {this.tamanho = 22});
  final String idioma;
  final double tamanho;

  @override
  Widget build(BuildContext context) {
    final b = _bandeira[idioma];
    if (b == null) return const SizedBox.shrink();
    return Container(
      width: tamanho,
      height: tamanho,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        border: Border.all(color: const Color(0x22000000)),
      ),
      child: ClipOval(
        child: FittedBox(
          fit: BoxFit.cover,
          child: SvgPicture.asset('assets/bandeiras/$b.svg', height: tamanho),
        ),
      ),
    );
  }
}
