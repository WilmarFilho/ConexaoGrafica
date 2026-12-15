import 'package:flutter/material.dart';

String _s(dynamic v) => v == null ? '' : v.toString();
int _i(dynamic v) => v is int ? v : int.tryParse(_s(v)) ?? 0;
double _d(dynamic v) => v is num ? v.toDouble() : double.tryParse(_s(v)) ?? 0;
List<String> _ls(dynamic v) => v is List ? v.map(_s).where((e) => e.isNotEmpty).toList() : const [];

Color corHex(String hex, [Color padrao = const Color(0xFF5A6B78)]) {
  final h = hex.replaceAll('#', '');
  if (h.length != 6) return padrao;
  final n = int.tryParse(h, radix: 16);
  return n == null ? padrao : Color(0xFF000000 | n);
}

class Categoria {
  final int id;
  final String nome;
  final String slug;
  final int ordem;
  final Color cor;
  final String foto;
  final String miniatura;
  final int total;

  const Categoria({
    required this.id,
    required this.nome,
    required this.slug,
    required this.ordem,
    required this.cor,
    required this.foto,
    required this.miniatura,
    required this.total,
  });

  factory Categoria.fromJson(Map<String, dynamic> j) => Categoria(
    id: _i(j['id']),
    nome: _s(j['nome']).trim(),
    slug: _s(j['slug']),
    ordem: _i(j['ordem']),
    cor: corHex(_s(j['cor'])),
    foto: _s(j['foto']),
    miniatura: _s(j['miniatura']),
    total: _i(j['total']),
  );

  String get totalTexto => total == 0 ? 'Novos cursos em breve' : '$total ${total == 1 ? 'curso' : 'cursos'}';
}

class Curso {
  final int id;
  final String titulo;
  final String resumo;
  final int categoriaId;
  final String imagem;
  final DateTime? inicio;
  final DateTime? termino;
  final String dataTexto;
  final String cargaHoraria;
  final String local;
  final double? latitude;
  final double? longitude;
  final bool gratuito;
  final double preco;
  final String precoTexto;
  final int avaliacao;
  final int avaliacoes;
  final String descricao;
  final String programacao;
  final List<String> objetivos;
  final List<String> requisitos;
  final String link;

  const Curso({
    required this.id,
    required this.titulo,
    required this.resumo,
    required this.categoriaId,
    required this.imagem,
    this.inicio,
    this.termino,
    required this.dataTexto,
    required this.cargaHoraria,
    required this.local,
    this.latitude,
    this.longitude,
    required this.gratuito,
    required this.preco,
    required this.precoTexto,
    required this.avaliacao,
    required this.avaliacoes,
    required this.descricao,
    required this.programacao,
    required this.objetivos,
    required this.requisitos,
    required this.link,
  });

  factory Curso.fromJson(Map<String, dynamic> j) {
    final lat = double.tryParse(_s(j['latitude']));
    final lng = double.tryParse(_s(j['longitude']));
    return Curso(
      id: _i(j['id']),
      titulo: _s(j['titulo']),
      resumo: _s(j['resumo']),
      categoriaId: _i(j['categoria_id']),
      imagem: _s(j['imagem']),
      inicio: DateTime.tryParse(_s(j['data_inicio'])),
      termino: DateTime.tryParse(_s(j['data_termino'])),
      dataTexto: _s(j['data_texto']),
      cargaHoraria: _s(j['carga_horaria']),
      local: _s(j['local']),
      latitude: (lat == null || lat == 0) ? null : lat,
      longitude: (lng == null || lng == 0) ? null : lng,
      gratuito: j['gratuito'] == true,
      preco: _d(j['preco']),
      precoTexto: _s(j['preco_texto']),
      avaliacao: _i(j['avaliacao']),
      avaliacoes: _i(j['avaliacoes']),
      descricao: _s(j['descricao']),
      programacao: _s(j['programacao']),
      objetivos: _ls(j['objetivos']),
      requisitos: _ls(j['requisitos']),
      link: _s(j['link']),
    );
  }

  /// "Goiânia - GO" a partir do endereço completo, para os cartões.
  String get cidade {
    final m = RegExp(r'([A-Za-zÀ-ÿ\s]+)\s*-\s*([A-Z]{2})\b').allMatches(local).toList();
    if (m.isEmpty) return local;
    final ultimo = m.last;
    return '${ultimo.group(1)!.trim()} - ${ultimo.group(2)}';
  }

  bool get jaPassou {
    final fim = termino ?? inicio;
    if (fim == null) return false;
    final hoje = DateTime.now();
    return fim.isBefore(DateTime(hoje.year, hoje.month, hoje.day));
  }
}

/// Situação do aluno num curso: pré-inscrição feita pelo app ou matrícula confirmada pela equipe.
/// Os textos vêm do servidor; os daqui são reserva para quando ele não mandar.
class Inscricao {
  final Curso curso;

  /// pre_inscricao | aguardando_pagamento | confirmada | concluida | cancelada
  final String status;
  final String statusTexto;
  final String descricao;
  final DateTime? data;
  final bool podeCancelar;

  const Inscricao({
    required this.curso,
    required this.status,
    required this.statusTexto,
    required this.descricao,
    this.data,
    required this.podeCancelar,
  });

  static const _textos = {
    'pre_inscricao': 'Pré-inscrição realizada',
    'aguardando_pagamento': 'Aguardando pagamento',
    'confirmada': 'Inscrição confirmada',
    'concluida': 'Curso concluído',
    'cancelada': 'Cancelada',
  };

  factory Inscricao.fromJson(Map<String, dynamic> j) {
    final st = _s(j['status']).isEmpty ? 'confirmada' : _s(j['status']);
    return Inscricao(
      curso: Curso.fromJson(Map<String, dynamic>.from(j['curso'] ?? const {})),
      status: st,
      statusTexto: _s(j['status_texto']).isNotEmpty ? _s(j['status_texto']) : (_textos[st] ?? st),
      descricao: _s(j['descricao']),
      data: DateTime.tryParse(_s(j['data'])),
      podeCancelar: j['pode_cancelar'] == true,
    );
  }

  /// Matrícula vinda da rota antiga (só a lista de cursos), para servidor sem a rota nova.
  factory Inscricao.matricula(Curso c) => Inscricao(
    curso: c,
    status: c.jaPassou ? 'concluida' : 'confirmada',
    statusTexto: _textos[c.jaPassou ? 'concluida' : 'confirmada']!,
    descricao: '',
    podeCancelar: false,
  );

  /// Ainda conta como vaga pedida ou garantida (não cancelada nem concluída).
  bool get ativa => status == 'pre_inscricao' || status == 'aguardando_pagamento' || status == 'confirmada';
  bool get confirmada => status == 'confirmada' || status == 'concluida';

  /// Passo atual na linha pré-inscrição → pagamento → confirmada (0 a 2); -1 quando cancelada.
  int get etapa {
    switch (status) {
      case 'pre_inscricao':
        return 0;
      case 'aguardando_pagamento':
        return 1;
      case 'confirmada':
      case 'concluida':
        return 2;
      default:
        return -1;
    }
  }
}

class Telefone {
  final String numero;
  final String legenda;
  final String whatsapp;
  const Telefone(this.numero, this.legenda, this.whatsapp);
  factory Telefone.fromJson(Map<String, dynamic> j) => Telefone(_s(j['numero']), _s(j['legenda']), _s(j['whatsapp']));
}

class Rede {
  final String rede;
  final String url;
  final String usuario;
  const Rede(this.rede, this.url, this.usuario);
  factory Rede.fromJson(Map<String, dynamic> j) => Rede(_s(j['rede']), _s(j['url']), _s(j['usuario']));
}

class Contato {
  final String titulo;
  final String texto;
  final List<Telefone> telefones;
  final String email;
  final String site;
  final List<Rede> redes;
  final String endereco;

  const Contato({
    required this.titulo,
    required this.texto,
    required this.telefones,
    required this.email,
    required this.site,
    required this.redes,
    required this.endereco,
  });

  factory Contato.fromJson(Map<String, dynamic> j) => Contato(
    titulo: _s(j['titulo']),
    texto: _s(j['texto']),
    telefones: (j['telefones'] as List? ?? []).map((e) => Telefone.fromJson(Map<String, dynamic>.from(e))).toList(),
    email: _s(j['email']),
    site: _s(j['site']),
    redes: (j['redes'] as List? ?? []).map((e) => Rede.fromJson(Map<String, dynamic>.from(e))).toList(),
    endereco: _s(j['endereco']),
  );

  /// O número de vendas é o que tem "Vendas" na legenda; se não houver, o último.
  Telefone? get vendas {
    if (telefones.isEmpty) return null;
    return telefones.firstWhere((t) => t.legenda.toLowerCase().contains('vendas'), orElse: () => telefones.last);
  }
}

class Institucional {
  final String nome;
  final String foto;
  final List<String> itens;
  final String lattes;
  const Institucional(this.nome, this.foto, this.itens, this.lattes);
  factory Institucional.fromJson(Map<String, dynamic> j) =>
      Institucional(_s(j['nome']), _s(j['foto']), _ls(j['itens']), _s(j['lattes']));
}

class MensagemIdioma {
  final String idioma;
  final String rotulo;
  final String texto;
  const MensagemIdioma(this.idioma, this.rotulo, this.texto);
}

class Internacional {
  final String titulo;
  final List<MensagemIdioma> mensagens;
  final List<Telefone> contatos;
  const Internacional(this.titulo, this.mensagens, this.contatos);
  factory Internacional.fromJson(Map<String, dynamic> j) => Internacional(
    _s(j['titulo']),
    (j['mensagens'] as List? ?? [])
        .map((e) => MensagemIdioma(_s(e['idioma']), _s(e['rotulo']), _s(e['texto'])))
        .where((m) => m.texto.isNotEmpty)
        .toList(),
    (j['contatos'] as List? ?? []).map((e) => Telefone.fromJson(Map<String, dynamic>.from(e))).toList(),
  );
}

class Inicio {
  final List<Categoria> categorias;
  final Contato contato;
  final Institucional? institucional;
  final Internacional internacional;

  const Inicio(this.categorias, this.contato, this.institucional, this.internacional);

  factory Inicio.fromJson(Map<String, dynamic> j) => Inicio(
    (j['categorias'] as List? ?? []).map((e) => Categoria.fromJson(Map<String, dynamic>.from(e))).toList()
      ..sort((a, b) => a.ordem.compareTo(b.ordem)),
    Contato.fromJson(Map<String, dynamic>.from(j['contato'] ?? {})),
    j['institucional'] is Map ? Institucional.fromJson(Map<String, dynamic>.from(j['institucional'])) : null,
    Internacional.fromJson(Map<String, dynamic>.from(j['internacional'] ?? {})),
  );
}

class Usuario {
  final int id;
  final String nome;
  final String sobrenome;
  final String email;
  final String especialidade;
  final String cidade;
  final String estado;
  final String celular;
  final String foto;

  const Usuario({
    required this.id,
    required this.nome,
    required this.sobrenome,
    required this.email,
    required this.especialidade,
    required this.cidade,
    required this.estado,
    required this.celular,
    required this.foto,
  });

  factory Usuario.fromJson(Map<String, dynamic> j) => Usuario(
    id: _i(j['id']),
    nome: _s(j['nome']),
    sobrenome: _s(j['sobrenome']),
    email: _s(j['email']),
    especialidade: _s(j['especialidade']),
    cidade: _s(j['cidade']),
    estado: _s(j['estado']),
    celular: _s(j['celular']),
    foto: _s(j['foto']),
  );

  Map<String, dynamic> toJson() => {
    'id': id,
    'nome': nome,
    'sobrenome': sobrenome,
    'email': email,
    'especialidade': especialidade,
    'cidade': cidade,
    'estado': estado,
    'celular': celular,
    'foto': foto,
  };

  String get nomeCompleto => '$nome $sobrenome'.trim();
  String get iniciais {
    final a = nome.isNotEmpty ? nome[0] : '';
    final b = sobrenome.isNotEmpty ? sobrenome[0] : '';
    return (a + b).toUpperCase();
  }

  /// A foto padrão do site é um placeholder; nesse caso mostramos as iniciais.
  bool get temFoto => foto.isNotEmpty && !foto.contains('placeholder');
}
