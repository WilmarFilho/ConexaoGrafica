import 'dart:convert';

import 'package:flutter/gestures.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../config.dart';
import '../dados/api.dart';
import '../dados/especialidades.dart';
import '../estado/app_estado.dart';
import '../tema.dart';
import '../ui/comuns.dart';

/// O futuro termina quando a tela fecha; quem chamou confere depois se o usuário entrou.
Future<void> abrirEntrar(BuildContext context) =>
    Navigator.push<void>(context, MaterialPageRoute(fullscreenDialog: true, builder: (_) => const TelaEntrar()));

void abrirCadastro(BuildContext context) =>
    Navigator.push(context, MaterialPageRoute(fullscreenDialog: true, builder: (_) => const TelaCadastro()));

final _emailOk = RegExp(r'^[^\s@]+@[^\s@]+\.[^\s@]{2,}$');

/// Fundo comum das telas de acesso: faixa coral com o logo e o formulário num cartão.
class _Moldura extends StatelessWidget {
  const _Moldura({required this.titulo, required this.subtitulo, required this.child});
  final String titulo;
  final String subtitulo;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Cores.fundo,
      body: Stack(
        children: [
          Container(
            height: 260 + MediaQuery.paddingOf(context).top,
            decoration: const BoxDecoration(
              gradient: LinearGradient(
                colors: [Cores.coral, Cores.coralEscuro],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
            ),
          ),
          SafeArea(
            child: Column(
              children: [
                Align(
                  alignment: Alignment.centerLeft,
                  child: IconButton(
                    icon: const Icon(Icons.close_rounded, color: Colors.white),
                    tooltip: 'Fechar',
                    onPressed: () => Navigator.pop(context),
                  ),
                ),
                Expanded(
                  child: SingleChildScrollView(
                    padding: const EdgeInsets.fromLTRB(18, 0, 18, 24),
                    child: Column(
                      children: [
                        const Surgir(child: LogoMonres(altura: 56)),
                        const SizedBox(height: 18),
                        Surgir(
                          indice: 1,
                          child: Cartao(
                            padding: const EdgeInsets.fromLTRB(20, 24, 20, 20),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.stretch,
                              children: [
                                Text(titulo, style: const TextStyle(fontSize: 23, fontWeight: FontWeight.w800)),
                                const SizedBox(height: 4),
                                Text(subtitulo, style: const TextStyle(color: Cores.textoSuave, height: 1.4)),
                                const SizedBox(height: 20),
                                child,
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _Erro extends StatelessWidget {
  const _Erro(this.msg);
  final String? msg;

  @override
  Widget build(BuildContext context) {
    return AnimatedSize(
      duration: const Duration(milliseconds: 220),
      child: msg == null
          ? const SizedBox(width: double.infinity)
          : Container(
              margin: const EdgeInsets.only(bottom: 14),
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(color: Cores.coralClaro, borderRadius: BorderRadius.circular(Raios.pequeno)),
              child: Row(
                children: [
                  const Icon(Icons.error_outline_rounded, color: Cores.coralEscuro, size: 20),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      msg!,
                      style: const TextStyle(color: Cores.coralEscuro, fontWeight: FontWeight.w600),
                    ),
                  ),
                ],
              ),
            ),
    );
  }
}

class _BotaoEnviar extends StatelessWidget {
  const _BotaoEnviar({required this.texto, required this.enviando, required this.onPressed});
  final String texto;
  final bool enviando;
  final VoidCallback onPressed;

  @override
  Widget build(BuildContext context) {
    return FilledButton(
      onPressed: enviando ? null : onPressed,
      child: AnimatedSwitcher(
        duration: const Duration(milliseconds: 200),
        child: enviando
            ? const SizedBox(
                key: ValueKey('c'),
                width: 22,
                height: 22,
                child: CircularProgressIndicator(strokeWidth: 2.4, color: Colors.white),
              )
            : Text(texto, key: const ValueKey('t')),
      ),
    );
  }
}

// ---------------------------------------------------------------------------
// Entrar
// ---------------------------------------------------------------------------

class TelaEntrar extends StatefulWidget {
  const TelaEntrar({super.key});

  @override
  State<TelaEntrar> createState() => _TelaEntrarState();
}

class _TelaEntrarState extends State<TelaEntrar> {
  final _form = GlobalKey<FormState>();
  final _email = TextEditingController();
  final _senha = TextEditingController();
  bool _ver = false;
  bool _enviando = false;
  String? _erro;

  @override
  void dispose() {
    _email.dispose();
    _senha.dispose();
    super.dispose();
  }

  Future<void> _entrar() async {
    if (!_form.currentState!.validate()) return;
    FocusScope.of(context).unfocus();
    setState(() {
      _enviando = true;
      _erro = null;
    });
    try {
      await context.read<AppEstado>().entrar(_email.text.trim(), _senha.text);
      if (!mounted) return;
      TextInput.finishAutofillContext();
      Navigator.pop(context);
      avisar(context, 'Bem-vindo de volta!');
    } on ApiErro catch (e) {
      setState(() {
        _enviando = false;
        _erro = e.mensagem;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return _Moldura(
      titulo: 'Entrar',
      subtitulo: 'Use o mesmo e-mail e senha do site monres.us.',
      child: Form(
        key: _form,
        child: AutofillGroup(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              _Erro(_erro),
              TextFormField(
                controller: _email,
                keyboardType: TextInputType.emailAddress,
                autofillHints: const [AutofillHints.email, AutofillHints.username],
                textInputAction: TextInputAction.next,
                decoration: const InputDecoration(labelText: 'E-mail', prefixIcon: Icon(Icons.mail_outline_rounded)),
                validator: (v) => _emailOk.hasMatch(v?.trim() ?? '') ? null : 'Digite um e-mail válido.',
              ),
              const SizedBox(height: 14),
              TextFormField(
                controller: _senha,
                obscureText: !_ver,
                // Mesmo com a senha visível, o teclado não corrige, não sugere e não põe maiúscula.
                autocorrect: false,
                enableSuggestions: false,
                textCapitalization: TextCapitalization.none,
                autofillHints: const [AutofillHints.password],
                textInputAction: TextInputAction.done,
                onFieldSubmitted: (_) => _entrar(),
                decoration: InputDecoration(
                  labelText: 'Senha',
                  prefixIcon: const Icon(Icons.lock_outline_rounded),
                  suffixIcon: IconButton(
                    icon: Icon(_ver ? Icons.visibility_off_outlined : Icons.visibility_outlined),
                    onPressed: () => setState(() => _ver = !_ver),
                  ),
                ),
                validator: (v) => (v ?? '').isEmpty ? 'Digite sua senha.' : null,
              ),
              Align(
                alignment: Alignment.centerRight,
                child: TextButton(
                  onPressed: () => Navigator.push(
                    context,
                    MaterialPageRoute(builder: (_) => TelaSenha(emailInicial: _email.text.trim())),
                  ),
                  child: const Text('Esqueci minha senha'),
                ),
              ),
              const SizedBox(height: 4),
              _BotaoEnviar(texto: 'Entrar', enviando: _enviando, onPressed: _entrar),
              const SizedBox(height: 18),
              Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  const Text('Ainda não tem conta?', style: TextStyle(color: Cores.textoSuave)),
                  TextButton(
                    onPressed: () => Navigator.pushReplacement(
                      context,
                      MaterialPageRoute(fullscreenDialog: true, builder: (_) => const TelaCadastro()),
                    ),
                    child: const Text('Criar conta'),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

// ---------------------------------------------------------------------------
// Recuperar senha
// ---------------------------------------------------------------------------

class TelaSenha extends StatefulWidget {
  const TelaSenha({super.key, this.emailInicial = ''});
  final String emailInicial;

  @override
  State<TelaSenha> createState() => _TelaSenhaState();
}

class _TelaSenhaState extends State<TelaSenha> {
  final _form = GlobalKey<FormState>();
  late final _email = TextEditingController(text: widget.emailInicial);
  bool _enviando = false;
  String? _erro;
  String? _feito;

  @override
  void dispose() {
    _email.dispose();
    super.dispose();
  }

  Future<void> _enviar() async {
    if (!_form.currentState!.validate()) return;
    FocusScope.of(context).unfocus();
    setState(() {
      _enviando = true;
      _erro = null;
    });
    try {
      final msg = await context.read<AppEstado>().recuperarSenha(_email.text.trim());
      setState(() {
        _enviando = false;
        _feito = msg;
      });
    } on ApiErro catch (e) {
      setState(() {
        _enviando = false;
        _erro = e.mensagem;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return _Moldura(
      titulo: 'Recuperar senha',
      subtitulo: 'Enviaremos uma nova senha para o seu e-mail.',
      child: AnimatedSwitcher(
        duration: const Duration(milliseconds: 300),
        child: _feito != null
            ? Column(
                key: const ValueKey('ok'),
                children: [
                  Container(
                    width: 72,
                    height: 72,
                    decoration: BoxDecoration(color: Cores.sucesso.withValues(alpha: .12), shape: BoxShape.circle),
                    child: const Icon(Icons.mark_email_read_rounded, color: Cores.sucesso, size: 36),
                  ),
                  const SizedBox(height: 14),
                  Text(_feito!, textAlign: TextAlign.center, style: const TextStyle(fontSize: 15.5, height: 1.45)),
                  const SizedBox(height: 6),
                  const Text('Confira também a caixa de spam.', style: TextStyle(color: Cores.textoSuave)),
                  const SizedBox(height: 18),
                  FilledButton(onPressed: () => Navigator.pop(context), child: const Text('Voltar para entrar')),
                ],
              )
            : Form(
                key: _form,
                child: Column(
                  key: const ValueKey('form'),
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    _Erro(_erro),
                    TextFormField(
                      controller: _email,
                      keyboardType: TextInputType.emailAddress,
                      autofillHints: const [AutofillHints.email],
                      onFieldSubmitted: (_) => _enviar(),
                      decoration: const InputDecoration(
                        labelText: 'E-mail',
                        prefixIcon: Icon(Icons.mail_outline_rounded),
                      ),
                      validator: (v) => _emailOk.hasMatch(v?.trim() ?? '') ? null : 'Digite um e-mail válido.',
                    ),
                    const SizedBox(height: 18),
                    _BotaoEnviar(texto: 'Enviar nova senha', enviando: _enviando, onPressed: _enviar),
                  ],
                ),
              ),
      ),
    );
  }
}

// ---------------------------------------------------------------------------
// Cadastro (mesmos campos do site, sem CPF/RG)
// ---------------------------------------------------------------------------

class TelaCadastro extends StatefulWidget {
  const TelaCadastro({super.key});

  @override
  State<TelaCadastro> createState() => _TelaCadastroState();
}

class _TelaCadastroState extends State<TelaCadastro> {
  final _form = GlobalKey<FormState>();
  final _nome = TextEditingController();
  final _sobrenome = TextEditingController();
  final _email = TextEditingController();
  final _senha = TextEditingController();
  final _ddd = TextEditingController();
  final _celular = TextEditingController();
  String? _especialidade;
  String? _uf;
  String? _cidade;
  bool _ver = false;
  bool _enviando = false;
  String? _erro;
  Map<String, dynamic>? _cidades;

  @override
  void initState() {
    super.initState();
    rootBundle.loadString('assets/dados/cidades.json').then((s) {
      if (mounted) setState(() => _cidades = jsonDecode(s));
    });
  }

  @override
  void dispose() {
    for (final c in [_nome, _sobrenome, _email, _senha, _ddd, _celular]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _enviar() async {
    final ok = _form.currentState!.validate();
    if (!ok) return;
    FocusScope.of(context).unfocus();
    setState(() {
      _enviando = true;
      _erro = null;
    });
    try {
      final msg = await context.read<AppEstado>().cadastrar({
        'first_name': _nome.text.trim(),
        'last_name': _sobrenome.text.trim(),
        'email': _email.text.trim(),
        'password': _senha.text,
        'especialidade': _especialidade ?? '',
        'estado': _uf ?? '',
        'cidade': _cidade ?? '',
        'ddd': _ddd.text.trim(),
        'celular': _celular.text.trim(),
      });
      if (!mounted) return;
      TextInput.finishAutofillContext();
      Navigator.pop(context);
      avisar(context, msg);
    } on ApiErro catch (e) {
      setState(() {
        _enviando = false;
        _erro = e.mensagem;
      });
    }
  }

  Future<void> _escolher({
    required String titulo,
    required List<String> opcoes,
    required ValueChanged<String> onEscolha,
  }) async {
    FocusScope.of(context).unfocus();
    final r = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      builder: (_) => _ListaBusca(titulo: titulo, opcoes: opcoes),
    );
    if (r != null) onEscolha(r);
  }

  @override
  Widget build(BuildContext context) {
    final ufs = _cidades?.keys.toList() ?? const <String>[];
    final cidades = (_uf != null && _cidades != null) ? List<String>.from(_cidades![_uf]['cidades']) : const <String>[];

    return _Moldura(
      titulo: 'Criar conta',
      subtitulo: 'Com ela você entra no app e no site monres.us.',
      child: Form(
        key: _form,
        child: AutofillGroup(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              _Erro(_erro),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: TextFormField(
                      controller: _nome,
                      textCapitalization: TextCapitalization.words,
                      autofillHints: const [AutofillHints.givenName],
                      textInputAction: TextInputAction.next,
                      decoration: const InputDecoration(labelText: 'Nome'),
                      validator: (v) => (v ?? '').trim().isEmpty ? 'Obrigatório' : null,
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: TextFormField(
                      controller: _sobrenome,
                      textCapitalization: TextCapitalization.words,
                      autofillHints: const [AutofillHints.familyName],
                      textInputAction: TextInputAction.next,
                      decoration: const InputDecoration(labelText: 'Sobrenome'),
                      validator: (v) => (v ?? '').trim().isEmpty ? 'Obrigatório' : null,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 14),
              TextFormField(
                controller: _email,
                keyboardType: TextInputType.emailAddress,
                autofillHints: const [AutofillHints.email],
                textInputAction: TextInputAction.next,
                decoration: const InputDecoration(labelText: 'E-mail', prefixIcon: Icon(Icons.mail_outline_rounded)),
                validator: (v) => _emailOk.hasMatch(v?.trim() ?? '') ? null : 'Digite um e-mail válido.',
              ),
              const SizedBox(height: 14),
              TextFormField(
                controller: _senha,
                obscureText: !_ver,
                // Mesmo com a senha visível, o teclado não corrige, não sugere e não põe maiúscula.
                autocorrect: false,
                enableSuggestions: false,
                textCapitalization: TextCapitalization.none,
                autofillHints: const [AutofillHints.newPassword],
                textInputAction: TextInputAction.next,
                decoration: InputDecoration(
                  labelText: 'Senha',
                  helperText: 'Mínimo de 6 caracteres',
                  prefixIcon: const Icon(Icons.lock_outline_rounded),
                  suffixIcon: IconButton(
                    icon: Icon(_ver ? Icons.visibility_off_outlined : Icons.visibility_outlined),
                    onPressed: () => setState(() => _ver = !_ver),
                  ),
                ),
                validator: (v) => (v ?? '').length < 6 ? 'Use pelo menos 6 caracteres.' : null,
              ),
              const SizedBox(height: 14),
              _CampoEscolha(
                rotulo: 'Especialidade',
                valor: _especialidade,
                icone: Icons.medical_services_outlined,
                onTap: () => _escolher(
                  titulo: 'Especialidade',
                  opcoes: especialidades,
                  onEscolha: (v) => setState(() => _especialidade = v),
                ),
              ),
              const SizedBox(height: 14),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  SizedBox(
                    width: 110,
                    child: _CampoEscolha(
                      rotulo: 'UF',
                      valor: _uf,
                      onTap: ufs.isEmpty
                          ? null
                          : () => _escolher(
                              titulo: 'Estado',
                              opcoes: ufs.map((u) => '$u · ${_cidades![u]['nome']}').toList(),
                              onEscolha: (v) => setState(() {
                                final novo = v.split(' · ').first;
                                if (novo != _uf) _cidade = null;
                                _uf = novo;
                              }),
                            ),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: _CampoEscolha(
                      rotulo: 'Cidade',
                      valor: _cidade,
                      onTap: _uf == null
                          ? () => avisar(context, 'Escolha o estado primeiro.')
                          : () => _escolher(
                              titulo: 'Cidade',
                              opcoes: cidades,
                              onEscolha: (v) => setState(() => _cidade = v),
                            ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 14),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  SizedBox(
                    width: 90,
                    child: TextFormField(
                      controller: _ddd,
                      keyboardType: TextInputType.number,
                      inputFormatters: [FilteringTextInputFormatter.digitsOnly, LengthLimitingTextInputFormatter(2)],
                      textInputAction: TextInputAction.next,
                      decoration: const InputDecoration(labelText: 'DDD'),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: TextFormField(
                      controller: _celular,
                      keyboardType: TextInputType.phone,
                      autofillHints: const [AutofillHints.telephoneNumberLocal],
                      inputFormatters: [FilteringTextInputFormatter.digitsOnly, LengthLimitingTextInputFormatter(9)],
                      textInputAction: TextInputAction.done,
                      decoration: const InputDecoration(
                        labelText: 'Celular',
                        prefixIcon: Icon(Icons.phone_iphone_rounded),
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 18),
              Text.rich(
                TextSpan(
                  style: const TextStyle(color: Cores.textoSuave, fontSize: 13, height: 1.4),
                  children: [
                    const TextSpan(text: 'Ao criar a conta você concorda com os '),
                    TextSpan(
                      text: 'Termos de uso',
                      style: const TextStyle(color: Cores.coral, fontWeight: FontWeight.w700),
                      recognizer: TapGestureRecognizer()..onTap = () => abrirLink(context, termosUrl, noApp: true),
                    ),
                    const TextSpan(text: ' e a '),
                    TextSpan(
                      text: 'Política de privacidade',
                      style: const TextStyle(color: Cores.coral, fontWeight: FontWeight.w700),
                      recognizer: TapGestureRecognizer()
                        ..onTap = () => abrirLink(context, politicaPrivacidadeUrl, noApp: true),
                    ),
                    const TextSpan(text: '.'),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              _BotaoEnviar(texto: 'Criar conta', enviando: _enviando, onPressed: _enviar),
              const SizedBox(height: 12),
              Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  const Text('Já tem conta?', style: TextStyle(color: Cores.textoSuave)),
                  TextButton(
                    onPressed: () => Navigator.pushReplacement(
                      context,
                      MaterialPageRoute(fullscreenDialog: true, builder: (_) => const TelaEntrar()),
                    ),
                    child: const Text('Entrar'),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _CampoEscolha extends StatelessWidget {
  const _CampoEscolha({required this.rotulo, required this.valor, required this.onTap, this.icone});
  final String rotulo;
  final String? valor;
  final VoidCallback? onTap;
  final IconData? icone;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(Raios.medio),
      child: InputDecorator(
        isEmpty: valor == null,
        decoration: InputDecoration(
          labelText: rotulo,
          prefixIcon: icone == null ? null : Icon(icone),
          suffixIcon: const Icon(Icons.expand_more_rounded),
        ),
        child: Text(valor ?? '', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 16)),
      ),
    );
  }
}

/// Lista com busca (sem acento) para especialidade, estado e cidade.
class _ListaBusca extends StatefulWidget {
  const _ListaBusca({required this.titulo, required this.opcoes});
  final String titulo;
  final List<String> opcoes;

  @override
  State<_ListaBusca> createState() => _ListaBuscaState();
}

class _ListaBuscaState extends State<_ListaBusca> {
  String _q = '';

  static String _sem(String s) {
    const de = 'áàâãäéèêëíìîïóòôõöúùûüç';
    const pa = 'aaaaaeeeeiiiiooooouuuuc';
    final l = s.toLowerCase();
    final b = StringBuffer();
    for (final r in l.runes) {
      final ch = String.fromCharCode(r);
      final i = de.indexOf(ch);
      b.write(i >= 0 ? pa[i] : ch);
    }
    return b.toString();
  }

  @override
  Widget build(BuildContext context) {
    final q = _sem(_q.trim());
    final lista = q.isEmpty ? widget.opcoes : widget.opcoes.where((o) => _sem(o).contains(q)).toList();
    return DraggableScrollableSheet(
      expand: false,
      initialChildSize: .85,
      maxChildSize: .95,
      builder: (context, rolagem) => Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 0, 20, 10),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(widget.titulo, style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w700)),
                const SizedBox(height: 12),
                TextField(
                  autofocus: false,
                  onChanged: (v) => setState(() => _q = v),
                  decoration: const InputDecoration(hintText: 'Buscar', prefixIcon: Icon(Icons.search_rounded)),
                ),
              ],
            ),
          ),
          Expanded(
            child: ListView.builder(
              controller: rolagem,
              itemCount: lista.length,
              itemBuilder: (_, i) => ListTile(
                contentPadding: const EdgeInsets.symmetric(horizontal: 24),
                title: Text(lista[i]),
                onTap: () => Navigator.pop(context, lista[i]),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
