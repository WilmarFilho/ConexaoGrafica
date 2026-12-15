import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;

import '../config.dart';
import 'modelos.dart';

class ApiErro implements Exception {
  final String mensagem;
  final int status;
  const ApiErro(this.mensagem, [this.status = 0]);
  bool get sessaoExpirada => status == 401;
  bool get rotaInexistente => status == 404;
  @override
  String toString() => mensagem;
}

/// Cliente da Appapi (monres.us/appapi). Login e cadastro só por POST em HTTPS;
/// o token vai no cabeçalho, nunca na URL.
class Api {
  Api({http.Client? cliente}) : _http = cliente ?? http.Client();
  final http.Client _http;
  static const _tempo = Duration(seconds: 20);

  Uri _uri(String rota) => Uri.parse('$apiBase/appapi/$rota');

  Map<String, String> _cab([String? token]) => {
    'Accept': 'application/json',
    if (token != null && token.isNotEmpty) 'X-Monres-Token': token,
  };

  Future<dynamic> _get(String rota, [String? token]) async {
    try {
      final r = await _http.get(_uri(rota), headers: _cab(token)).timeout(_tempo);
      return _tratar(r);
    } on SocketException catch (e) {
      if (kDebugMode) debugPrint('API $rota: $e');
      throw const ApiErro('Sem conexão com a internet.');
    } on TimeoutException {
      throw const ApiErro('O servidor demorou a responder. Tente de novo.');
    } on http.ClientException catch (e) {
      if (kDebugMode) debugPrint('API $rota: $e');
      throw const ApiErro('Sem conexão com a internet.');
    }
  }

  Future<dynamic> _post(String rota, Map<String, String> corpo, [String? token]) async {
    try {
      final r = await _http.post(_uri(rota), headers: _cab(token), body: corpo).timeout(_tempo);
      return _tratar(r);
    } on SocketException catch (e) {
      if (kDebugMode) debugPrint('API $rota: $e');
      throw const ApiErro('Sem conexão com a internet.');
    } on TimeoutException {
      throw const ApiErro('O servidor demorou a responder. Tente de novo.');
    } on http.ClientException catch (e) {
      if (kDebugMode) debugPrint('API $rota: $e');
      throw const ApiErro('Sem conexão com a internet.');
    }
  }

  dynamic _tratar(http.Response r) {
    dynamic corpo;
    try {
      corpo = jsonDecode(utf8.decode(r.bodyBytes, allowMalformed: true));
    } catch (_) {
      throw ApiErro('Resposta inesperada do servidor (${r.statusCode}).', r.statusCode);
    }
    if (r.statusCode >= 200 && r.statusCode < 300) {
      if (corpo is Map && corpo['ok'] == false) {
        throw ApiErro(corpo['mensagem']?.toString() ?? 'Não foi possível concluir.', r.statusCode);
      }
      return corpo;
    }
    final msg = corpo is Map ? corpo['mensagem']?.toString() : null;
    throw ApiErro(msg ?? 'Erro ${r.statusCode} no servidor.', r.statusCode);
  }

  Future<Map<String, dynamic>> inicioBruto() async => Map<String, dynamic>.from(await _get('inicio'));
  Future<List<dynamic>> cursosBrutos() async => List<dynamic>.from(await _get('cursos'));

  Future<(String, Usuario)> entrar(String email, String senha) async {
    final j = await _post('entrar', {'email': email.trim(), 'password': senha});
    return (j['token'].toString(), Usuario.fromJson(Map<String, dynamic>.from(j['usuario'])));
  }

  /// Devolve token e usuário quando a conta já fica ativa; null + mensagem quando
  /// o site pede confirmação por e-mail.
  Future<(String?, Usuario?, String)> cadastrar(Map<String, String> dados) async {
    final j = await _post('cadastro', dados);
    final msg = j['mensagem']?.toString() ?? 'Cadastro feito.';
    if (j['token'] == null) return (null, null, msg);
    return (j['token'].toString(), Usuario.fromJson(Map<String, dynamic>.from(j['usuario'])), msg);
  }

  Future<String> recuperarSenha(String email) async {
    final j = await _post('senha', {'email': email.trim()});
    return j['mensagem']?.toString() ?? 'Verifique seu e-mail.';
  }

  Future<List<Curso>> meusCursos(String token) async {
    final l = await _get('meus_cursos', token);
    return (l as List).map((e) => Curso.fromJson(Map<String, dynamic>.from(e))).toList();
  }

  /// Pré-inscrições e matrículas do aluno, cada uma com o status.
  Future<List<Inscricao>> minhasInscricoes(String token) async {
    final l = await _get('minhas_inscricoes', token);
    return (l as List).map((e) => Inscricao.fromJson(Map<String, dynamic>.from(e))).toList();
  }

  /// Pré-inscrição num curso. Devolve a mensagem do servidor e a inscrição criada.
  Future<(String, Inscricao)> reservar(String token, int cursoId, {String crm = '', String mensagem = ''}) async {
    final j = await _post('reservar', {'course_id': '$cursoId', 'crm': crm.trim(), 'mensagem': mensagem.trim()}, token);
    return (
      j['mensagem']?.toString() ?? 'Pré-inscrição registrada.',
      Inscricao.fromJson(Map<String, dynamic>.from(j['inscricao'])),
    );
  }

  Future<String> cancelarReserva(String token, int cursoId) async {
    final j = await _post('cancelar_reserva', {'course_id': '$cursoId'}, token);
    return j['mensagem']?.toString() ?? 'Pré-inscrição cancelada.';
  }

  Future<Usuario> perfil(String token) async {
    final j = await _get('perfil', token);
    return Usuario.fromJson(Map<String, dynamic>.from(j['usuario']));
  }

  Future<String> excluirConta(String token, String senha) async {
    final j = await _post('excluir_conta', {'password': senha}, token);
    return j['mensagem']?.toString() ?? 'Conta excluída.';
  }
}
