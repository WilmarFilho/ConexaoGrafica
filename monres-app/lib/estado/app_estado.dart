import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../dados/api.dart';
import '../dados/modelos.dart';

enum Carga { nada, carregando, pronto, erro }

/// Estado único do app. Início e cursos ficam em cache local para abrir na hora
/// (e sem internet); o token fica no armazenamento seguro do aparelho.
class AppEstado extends ChangeNotifier {
  AppEstado({Api? api}) : api = api ?? Api();
  final Api api;
  static const _seguro = FlutterSecureStorage();
  static const _kInicio = 'cache_inicio_v1';
  static const _kCursos = 'cache_cursos_v1';
  static const _kUsuario = 'usuario_v1';
  static const _kToken = 'token_v1';

  Inicio? inicio;
  List<Curso> cursos = const [];
  Carga carga = Carga.nada;
  String? erro;

  String? _token;
  Usuario? usuario;
  List<Inscricao> inscricoes = const [];
  Carga cargaMeus = Carga.nada;

  int aba = 0;
  int? filtroCategoria;
  int filtroAvaliacao = 0; // 0 = Tudo
  String busca = '';

  bool get logado => _token != null && usuario != null;
  String? get token => _token;

  Future<void> iniciar() async {
    final prefs = await SharedPreferences.getInstance();
    try {
      final ci = prefs.getString(_kInicio);
      final cc = prefs.getString(_kCursos);
      if (ci != null) inicio = Inicio.fromJson(jsonDecode(ci));
      if (cc != null) cursos = _lerCursos(jsonDecode(cc));
      if (inicio != null && cursos.isNotEmpty) carga = Carga.pronto;
    } catch (_) {
      // cache corrompido: ignora e busca de novo
    }
    try {
      _token = await _seguro.read(key: _kToken);
      final u = prefs.getString(_kUsuario);
      if (_token != null && u != null) usuario = Usuario.fromJson(jsonDecode(u));
    } catch (_) {
      _token = null;
    }
    notifyListeners();
    atualizar();
    if (logado) carregarMeusCursos();
  }

  List<Curso> _lerCursos(dynamic l) => (l as List).map((e) => Curso.fromJson(Map<String, dynamic>.from(e))).toList();

  Future<void> atualizar() async {
    if (carga != Carga.pronto) {
      carga = Carga.carregando;
      notifyListeners();
    }
    try {
      final r = await Future.wait([api.inicioBruto(), api.cursosBrutos()]);
      inicio = Inicio.fromJson(r[0] as Map<String, dynamic>);
      cursos = _lerCursos(r[1]);
      carga = Carga.pronto;
      erro = null;
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(_kInicio, jsonEncode(r[0]));
      await prefs.setString(_kCursos, jsonEncode(r[1]));
    } on ApiErro catch (e) {
      erro = e.mensagem;
      if (inicio == null) carga = Carga.erro;
    } catch (e) {
      erro = 'Não foi possível carregar agora.';
      if (inicio == null) carga = Carga.erro;
    }
    notifyListeners();
  }

  // ---------- navegação e filtros ----------

  void irPara(int i) {
    if (aba == i) return;
    aba = i;
    notifyListeners();
  }

  void abrirCategoria(int? id) {
    filtroCategoria = id;
    aba = 1;
    notifyListeners();
  }

  void filtrarCategoria(int? id) {
    filtroCategoria = id;
    notifyListeners();
  }

  void filtrarAvaliacao(int n) {
    filtroAvaliacao = n;
    notifyListeners();
  }

  void buscar(String t) {
    busca = t;
    notifyListeners();
  }

  void buscarEIr(String t) {
    busca = t;
    filtroCategoria = null;
    aba = 1;
    notifyListeners();
  }

  List<Categoria> get categorias => inicio?.categorias ?? const [];

  Categoria? categoria(int id) {
    for (final c in categorias) {
      if (c.id == id) return c;
    }
    return null;
  }

  static String _sem(String s) {
    const de = 'áàâãäéèêëíìîïóòôõöúùûüçÁÀÂÃÄÉÈÊËÍÌÎÏÓÒÔÕÖÚÙÛÜÇ';
    const pa = 'aaaaaeeeeiiiiooooouuuucAAAAAEEEEIIIIOOOOOUUUUC';
    final b = StringBuffer();
    for (final r in s.runes) {
      final ch = String.fromCharCode(r);
      final i = de.indexOf(ch);
      b.write(i >= 0 ? pa[i] : ch);
    }
    return b.toString().toLowerCase();
  }

  List<Curso> get cursosFiltrados {
    final q = _sem(busca.trim());
    return cursos.where((c) {
      if (filtroCategoria != null && c.categoriaId != filtroCategoria) return false;
      if (filtroAvaliacao > 0 && c.avaliacao != filtroAvaliacao) return false;
      if (q.isNotEmpty && !_sem('${c.titulo} ${c.resumo} ${c.local}').contains(q)) return false;
      return true;
    }).toList();
  }

  /// Próximos cursos (ainda não terminaram), do mais próximo ao mais distante.
  List<Curso> get proximos {
    final l = cursos.where((c) => !c.jaPassou && c.inicio != null).toList()
      ..sort((a, b) => a.inicio!.compareTo(b.inicio!));
    return l.take(8).toList();
  }

  // ---------- conta ----------

  Future<void> _salvarSessao(String token, Usuario u) async {
    _token = token;
    usuario = u;
    await _seguro.write(key: _kToken, value: token);
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_kUsuario, jsonEncode(u.toJson()));
    notifyListeners();
    carregarMeusCursos();
  }

  Future<void> entrar(String email, String senha) async {
    final (t, u) = await api.entrar(email, senha);
    await _salvarSessao(t, u);
  }

  /// Devolve a mensagem do servidor. Se a conta já ficou ativa, entra direto.
  Future<String> cadastrar(Map<String, String> dados) async {
    final (t, u, msg) = await api.cadastrar(dados);
    if (t != null && u != null) await _salvarSessao(t, u);
    return msg;
  }

  Future<String> recuperarSenha(String email) => api.recuperarSenha(email);

  /// A situação do aluno neste curso, se houver (pré-inscrição ou matrícula).
  Inscricao? inscricaoDe(int cursoId) {
    for (final i in inscricoes) {
      if (i.curso.id == cursoId) return i;
    }
    return null;
  }

  /// Em andamento primeiro (pela data do curso); histórico (concluídas e canceladas) depois.
  List<Inscricao> get inscricoesAtivas => inscricoes.where((i) => i.ativa).toList();
  List<Inscricao> get inscricoesHistorico => inscricoes.where((i) => !i.ativa).toList();

  Future<List<Inscricao>> _buscarInscricoes(String t) async {
    try {
      return await api.minhasInscricoes(t);
    } on ApiErro catch (e) {
      // Servidor ainda sem a rota nova: mostra só as matrículas, como antes.
      if (!e.rotaInexistente) rethrow;
      return (await api.meusCursos(t)).map(Inscricao.matricula).toList();
    }
  }

  Future<void> carregarMeusCursos() async {
    final t = _token;
    if (t == null) return;
    cargaMeus = inscricoes.isEmpty ? Carga.carregando : cargaMeus;
    notifyListeners();
    try {
      inscricoes = await _buscarInscricoes(t);
      cargaMeus = Carga.pronto;
      try {
        usuario = await api.perfil(t);
        final prefs = await SharedPreferences.getInstance();
        await prefs.setString(_kUsuario, jsonEncode(usuario!.toJson()));
      } catch (_) {}
    } on ApiErro catch (e) {
      if (e.sessaoExpirada) {
        await sair();
        return;
      }
      cargaMeus = inscricoes.isEmpty ? Carga.erro : Carga.pronto;
    } catch (_) {
      cargaMeus = inscricoes.isEmpty ? Carga.erro : Carga.pronto;
    }
    notifyListeners();
  }

  /// Faz a pré-inscrição e já deixa a lista de "Meus cursos" atualizada.
  Future<(String, Inscricao)> reservar(Curso curso, {String crm = '', String mensagem = ''}) async {
    final t = _token;
    if (t == null) throw const ApiErro('Faça login para continuar.', 401);
    try {
      final (msg, nova) = await api.reservar(t, curso.id, crm: crm, mensagem: mensagem);
      inscricoes = [nova, ...inscricoes.where((i) => i.curso.id != curso.id)];
      cargaMeus = Carga.pronto;
      notifyListeners();
      carregarMeusCursos();
      return (msg, nova);
    } on ApiErro catch (e) {
      if (e.sessaoExpirada) await sair();
      rethrow;
    }
  }

  Future<String> cancelarReserva(Curso curso) async {
    final t = _token;
    if (t == null) throw const ApiErro('Faça login para continuar.', 401);
    try {
      final msg = await api.cancelarReserva(t, curso.id);
      await carregarMeusCursos();
      return msg;
    } on ApiErro catch (e) {
      if (e.sessaoExpirada) await sair();
      rethrow;
    }
  }

  Future<void> sair() async {
    _token = null;
    usuario = null;
    inscricoes = const [];
    cargaMeus = Carga.nada;
    await _seguro.delete(key: _kToken);
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_kUsuario);
    notifyListeners();
  }

  Future<String> excluirConta(String senha) async {
    final t = _token;
    if (t == null) throw const ApiErro('Faça login para continuar.');
    final msg = await api.excluirConta(t, senha);
    await sair();
    return msg;
  }
}
