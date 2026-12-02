import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../config.dart';
import '../dados/api.dart';
import '../estado/app_estado.dart';
import '../tema.dart';
import '../ui/comuns.dart';
import 'contato.dart';
import 'entrar.dart';
import 'institucional.dart';
import 'internacional.dart';
import 'shell.dart';

class TelaConta extends StatelessWidget {
  const TelaConta({super.key, required this.abrirMenu});
  final VoidCallback abrirMenu;

  @override
  Widget build(BuildContext context) {
    final e = context.watch<AppEstado>();
    final u = e.usuario;
    void ir(Widget t) => Navigator.push(context, MaterialPageRoute(builder: (_) => t));

    return Scaffold(
      appBar: Cabecalho(abrirMenu: abrirMenu, titulo: 'Conta'),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 32),
        children: [
          Surgir(
            child: Cartao(
              child: u == null
                  ? Column(
                      children: [
                        const Icon(Icons.account_circle_rounded, size: 64, color: Cores.linha),
                        const SizedBox(height: 8),
                        const Text(
                          'Você não está conectado',
                          style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
                        ),
                        const SizedBox(height: 4),
                        const Text(
                          'Use a mesma conta do site monres.us.',
                          textAlign: TextAlign.center,
                          style: TextStyle(color: Cores.textoSuave),
                        ),
                        const SizedBox(height: 16),
                        FilledButton(onPressed: () => abrirEntrar(context), child: const Text('Entrar')),
                        const SizedBox(height: 10),
                        OutlinedButton(onPressed: () => abrirCadastro(context), child: const Text('Criar conta')),
                      ],
                    )
                  : Row(
                      children: [
                        CircleAvatar(
                          radius: 32,
                          backgroundColor: Cores.coralClaro,
                          backgroundImage: u.temFoto ? NetworkImage(u.foto) : null,
                          child: u.temFoto
                              ? null
                              : Text(
                                  u.iniciais,
                                  style: const TextStyle(color: Cores.coral, fontWeight: FontWeight.w800, fontSize: 22),
                                ),
                        ),
                        const SizedBox(width: 16),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(u.nomeCompleto, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
                              const SizedBox(height: 2),
                              Text(u.email, style: const TextStyle(color: Cores.textoSuave)),
                              if (u.especialidade.isNotEmpty) ...[
                                const SizedBox(height: 8),
                                Etiqueta(u.especialidade, cor: Cores.marinho),
                              ],
                            ],
                          ),
                        ),
                      ],
                    ),
            ),
          ),
          if (u != null && (u.cidade.isNotEmpty || u.celular.isNotEmpty)) ...[
            const SizedBox(height: 14),
            Surgir(
              indice: 1,
              child: Cartao(
                padding: const EdgeInsets.symmetric(vertical: 4),
                child: Column(
                  children: [
                    if (u.cidade.isNotEmpty)
                      _Linha(Icons.place_outlined, 'Cidade', '${u.cidade}${u.estado.isEmpty ? '' : ' - ${u.estado}'}'),
                    if (u.celular.isNotEmpty) _Linha(Icons.phone_iphone_rounded, 'Celular', u.celular),
                  ],
                ),
              ),
            ),
          ],
          const SizedBox(height: 14),
          Surgir(
            indice: 2,
            child: Cartao(
              padding: const EdgeInsets.symmetric(vertical: 4),
              child: Column(
                children: [
                  _Opcao(Icons.workspace_premium_outlined, 'Institucional', () => ir(const TelaInstitucional())),
                  _Opcao(Icons.forum_outlined, 'Contato', () => ir(const TelaContato())),
                  _Opcao(Icons.public_rounded, 'Aluno Internacional', () => ir(const TelaInternacional())),
                  _Opcao(
                    Icons.privacy_tip_outlined,
                    'Política de privacidade',
                    () => abrirLink(context, politicaPrivacidadeUrl, noApp: true),
                  ),
                  _Opcao(Icons.description_outlined, 'Termos de uso', () => abrirLink(context, termosUrl, noApp: true)),
                ],
              ),
            ),
          ),
          if (u != null) ...[
            const SizedBox(height: 14),
            Surgir(
              indice: 3,
              child: Cartao(
                padding: const EdgeInsets.symmetric(vertical: 4),
                child: Column(
                  children: [
                    _Opcao(Icons.logout_rounded, 'Sair', () => _sair(context, e)),
                    _Opcao(
                      Icons.delete_outline_rounded,
                      'Excluir minha conta',
                      () => _excluir(context, e),
                      perigo: true,
                    ),
                  ],
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Future<void> _sair(BuildContext context, AppEstado e) async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (_) => AlertDialog(
        title: const Text('Sair da conta?'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Cancelar')),
          TextButton(onPressed: () => Navigator.pop(context, true), child: const Text('Sair')),
        ],
      ),
    );
    if (ok == true) await e.sair();
  }

  Future<void> _excluir(BuildContext context, AppEstado e) async {
    final msg = await showDialog<String>(
      context: context,
      builder: (_) => _DialogoExcluir(e: e),
    );
    if (msg != null && context.mounted) avisar(context, msg);
  }
}

class _DialogoExcluir extends StatefulWidget {
  const _DialogoExcluir({required this.e});
  final AppEstado e;

  @override
  State<_DialogoExcluir> createState() => _DialogoExcluirState();
}

class _DialogoExcluirState extends State<_DialogoExcluir> {
  final _senha = TextEditingController();
  bool _enviando = false;
  String? _erro;

  @override
  void dispose() {
    _senha.dispose();
    super.dispose();
  }

  Future<void> _confirmar() async {
    if (_senha.text.isEmpty) {
      setState(() => _erro = 'Digite sua senha.');
      return;
    }
    setState(() {
      _enviando = true;
      _erro = null;
    });
    try {
      final msg = await widget.e.excluirConta(_senha.text);
      if (mounted) Navigator.pop(context, msg);
    } on ApiErro catch (er) {
      setState(() {
        _enviando = false;
        _erro = er.mensagem;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: const Text('Excluir conta'),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Seus dados pessoais serão apagados e você não poderá mais entrar com esta conta. '
            'Para confirmar, digite sua senha.',
            style: TextStyle(height: 1.4),
          ),
          const SizedBox(height: 16),
          TextField(
            controller: _senha,
            obscureText: true,
            autofocus: true,
            decoration: InputDecoration(labelText: 'Senha', errorText: _erro),
            onSubmitted: (_) => _confirmar(),
          ),
        ],
      ),
      actions: [
        TextButton(onPressed: _enviando ? null : () => Navigator.pop(context), child: const Text('Cancelar')),
        TextButton(
          style: TextButton.styleFrom(foregroundColor: Cores.coralEscuro),
          onPressed: _enviando ? null : _confirmar,
          child: _enviando
              ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2))
              : const Text('Excluir'),
        ),
      ],
    );
  }
}

class _Linha extends StatelessWidget {
  const _Linha(this.icone, this.rotulo, this.valor);
  final IconData icone;
  final String rotulo;
  final String valor;

  @override
  Widget build(BuildContext context) => ListTile(
    leading: Icon(icone, color: Cores.marinho),
    title: Text(rotulo, style: const TextStyle(fontSize: 13, color: Cores.textoSuave)),
    subtitle: Text(
      valor,
      style: const TextStyle(fontSize: 15.5, color: Cores.texto, fontWeight: FontWeight.w600),
    ),
  );
}

class _Opcao extends StatelessWidget {
  const _Opcao(this.icone, this.texto, this.onTap, {this.perigo = false});
  final IconData icone;
  final String texto;
  final VoidCallback onTap;
  final bool perigo;

  @override
  Widget build(BuildContext context) {
    final cor = perigo ? Cores.coralEscuro : Cores.texto;
    return ListTile(
      leading: Icon(icone, color: perigo ? Cores.coralEscuro : Cores.marinho),
      title: Text(
        texto,
        style: TextStyle(fontWeight: FontWeight.w600, color: cor),
      ),
      trailing: const Icon(Icons.chevron_right_rounded, color: Cores.textoSuave),
      onTap: onTap,
    );
  }
}
