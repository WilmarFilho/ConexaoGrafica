import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../dados/api.dart';
import '../dados/modelos.dart';
import '../estado/app_estado.dart';
import '../tema.dart';
import '../ui/agenda.dart';
import 'entrar.dart';

/// Pré-inscrição do curso pelo app. Sem login, abre o "Entrar" primeiro; se a pessoa
/// sair de lá sem entrar (ou for criar a conta), é só tocar em "Reservar vaga" de novo.
Future<void> abrirReserva(BuildContext context, Curso curso) async {
  final e = context.read<AppEstado>();
  if (!e.logado) {
    await abrirEntrar(context);
    if (!context.mounted || !e.logado) return;
  }
  await showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    builder: (_) => _FolhaReserva(curso: curso),
  );
}

class _FolhaReserva extends StatefulWidget {
  const _FolhaReserva({required this.curso});
  final Curso curso;

  @override
  State<_FolhaReserva> createState() => _FolhaReservaState();
}

class _FolhaReservaState extends State<_FolhaReserva> {
  final _crm = TextEditingController();
  final _obs = TextEditingController();
  bool _enviando = false;
  String? _erro;
  String? _feita; // mensagem do servidor depois de registrar

  Curso get c => widget.curso;

  @override
  void dispose() {
    _crm.dispose();
    _obs.dispose();
    super.dispose();
  }

  Future<void> _confirmar() async {
    FocusScope.of(context).unfocus();
    setState(() {
      _enviando = true;
      _erro = null;
    });
    try {
      final (msg, _) = await context.read<AppEstado>().reservar(c, crm: _crm.text, mensagem: _obs.text);
      HapticFeedback.mediumImpact();
      if (mounted) setState(() => _feita = msg);
    } on ApiErro catch (e) {
      if (!mounted) return;
      if (e.sessaoExpirada) {
        Navigator.pop(context);
        return;
      }
      setState(() {
        _enviando = false;
        _erro = e.mensagem;
      });
    }
  }

  void _verMeusCursos() {
    final e = context.read<AppEstado>();
    Navigator.of(context).popUntil((r) => r.isFirst);
    e.irPara(2);
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.viewInsetsOf(context).bottom),
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(20, 0, 20, 24),
        child: AnimatedSize(
          duration: const Duration(milliseconds: 260),
          curve: Curves.easeOutCubic,
          alignment: Alignment.topCenter,
          child: _feita != null ? _sucesso() : _formulario(),
        ),
      ),
    );
  }

  Widget _formulario() {
    final u = context.watch<AppEstado>().usuario;
    final lugar = [u?.cidade ?? '', u?.estado ?? ''].where((s) => s.isNotEmpty).join(' - ');
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      mainAxisSize: MainAxisSize.min,
      children: [
        const Text('Reservar vaga', style: TextStyle(fontSize: 22, fontWeight: FontWeight.w800)),
        const SizedBox(height: 6),
        Text(c.titulo, style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w600, height: 1.3)),
        if (c.dataTexto.isNotEmpty || c.local.isNotEmpty) ...[
          const SizedBox(height: 4),
          Text(
            [if (c.dataTexto.isNotEmpty) c.dataTexto, if (c.local.isNotEmpty) c.cidade].join(' · '),
            style: const TextStyle(color: Cores.textoSuave, fontSize: 14),
          ),
        ],
        const SizedBox(height: 18),
        Container(
          padding: const EdgeInsets.fromLTRB(16, 14, 16, 14),
          decoration: BoxDecoration(color: Cores.fundo, borderRadius: BorderRadius.circular(Raios.medio)),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'SEUS DADOS',
                style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Cores.textoSuave, letterSpacing: .8),
              ),
              const SizedBox(height: 8),
              if (u != null) ...[
                _dado(Icons.person_outline_rounded, u.nomeCompleto),
                _dado(Icons.mail_outline_rounded, u.email),
                if (u.celular.isNotEmpty) _dado(Icons.phone_outlined, u.celular),
                if (lugar.isNotEmpty) _dado(Icons.place_outlined, lugar),
              ],
              const SizedBox(height: 4),
              const Text(
                'São os dados da sua conta. A equipe usa estes contatos para confirmar a vaga.',
                style: TextStyle(fontSize: 12.5, color: Cores.textoSuave, height: 1.35),
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        TextField(
          controller: _crm,
          maxLength: 10,
          textCapitalization: TextCapitalization.characters,
          textInputAction: TextInputAction.next,
          decoration: const InputDecoration(
            labelText: 'CRM (opcional)',
            hintText: '0000/GO',
            counterText: '',
            prefixIcon: Icon(Icons.badge_outlined),
          ),
        ),
        const SizedBox(height: 12),
        TextField(
          controller: _obs,
          maxLength: 500,
          minLines: 2,
          maxLines: 4,
          textCapitalization: TextCapitalization.sentences,
          decoration: const InputDecoration(
            labelText: 'Observações (opcional)',
            hintText: 'Dúvidas ou algo que a equipe precise saber',
            alignLabelWithHint: true,
          ),
        ),
        const SizedBox(height: 6),
        const Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Padding(
              padding: EdgeInsets.only(top: 1),
              child: Icon(Icons.info_outline_rounded, size: 17, color: Cores.textoSuave),
            ),
            SizedBox(width: 8),
            Expanded(
              child: Text(
                'A pré-inscrição não gera cobrança. O curso é presencial: a equipe entra em contato para '
                'confirmar a vaga e combinar o pagamento. Você acompanha cada etapa em Meus cursos.',
                style: TextStyle(fontSize: 13, color: Cores.textoSuave, height: 1.4),
              ),
            ),
          ],
        ),
        if (_erro != null) ...[
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(color: Cores.coralClaro, borderRadius: BorderRadius.circular(Raios.pequeno)),
            child: Text(_erro!, style: const TextStyle(color: Cores.coralEscuro, fontWeight: FontWeight.w600)),
          ),
        ],
        const SizedBox(height: 16),
        FilledButton(
          onPressed: _enviando ? null : _confirmar,
          child: _enviando
              ? const SizedBox(
                  width: 22,
                  height: 22,
                  child: CircularProgressIndicator(strokeWidth: 2.4, color: Colors.white),
                )
              : const Text('Confirmar pré-inscrição'),
        ),
      ],
    );
  }

  Widget _dado(IconData icone, String texto) => Padding(
    padding: const EdgeInsets.only(bottom: 6),
    child: Row(
      children: [
        Icon(icone, size: 18, color: Cores.marinho),
        const SizedBox(width: 10),
        Expanded(
          child: Text(texto, style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w600)),
        ),
      ],
    ),
  );

  Widget _sucesso() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      mainAxisSize: MainAxisSize.min,
      children: [
        const SizedBox(height: 8),
        Center(
          child: Container(
            width: 76,
            height: 76,
            decoration: BoxDecoration(color: Cores.sucesso.withValues(alpha: .12), shape: BoxShape.circle),
            child: const Icon(Icons.check_rounded, color: Cores.sucesso, size: 42),
          ),
        ),
        const SizedBox(height: 16),
        const Text(
          'Pré-inscrição realizada!',
          textAlign: TextAlign.center,
          style: TextStyle(fontSize: 21, fontWeight: FontWeight.w800),
        ),
        const SizedBox(height: 8),
        Text(
          _feita ?? '',
          textAlign: TextAlign.center,
          style: const TextStyle(color: Cores.textoSuave, fontSize: 15, height: 1.4),
        ),
        const SizedBox(height: 22),
        if (c.inicio != null) ...[
          FilledButton.icon(
            onPressed: () => adicionarNaAgenda(context, c),
            icon: const Icon(Icons.event_available_rounded),
            label: const Text('Adicionar à agenda'),
          ),
          const SizedBox(height: 10),
        ],
        OutlinedButton(onPressed: _verMeusCursos, child: const Text('Acompanhar em Meus cursos')),
        const SizedBox(height: 4),
        TextButton(onPressed: () => Navigator.pop(context), child: const Text('Fechar')),
      ],
    );
  }
}
