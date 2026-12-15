import 'dart:io' show Platform;

import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../config.dart';
import '../dados/modelos.dart';
import 'comuns.dart';

/// Leva o curso para a agenda do aparelho, como evento de dia inteiro do início ao término.
/// No iPhone abre o evento (.ics) servido pela API, que o sistema mostra com "Adicionar ao
/// Calendário"; no Android abre a tela de novo evento da agenda já preenchida.
Future<void> adicionarNaAgenda(BuildContext context, Curso c) async {
  final inicio = c.inicio;
  if (inicio == null) {
    avisar(context, 'Este curso ainda não tem data definida.');
    return;
  }
  if (!kIsWeb && Platform.isIOS) {
    return abrirLink(context, '$apiBase/appapi/agenda/${c.id}');
  }
  final termino = (c.termino != null && !c.termino!.isBefore(inicio)) ? c.termino! : inicio;
  // O fim de um evento de dia inteiro é exclusivo: o dia seguinte ao último.
  final fim = DateTime(termino.year, termino.month, termino.day + 1);
  final f = DateFormat('yyyyMMdd');
  final detalhes = [
    if (c.dataTexto.isNotEmpty) c.dataTexto,
    'Curso presencial com o Prof. Dr. Monres Gomes.',
    if (c.link.isNotEmpty) c.link,
  ].join('\n');
  final uri = Uri.https('calendar.google.com', '/calendar/render', {
    'action': 'TEMPLATE',
    'text': c.titulo,
    'dates': '${f.format(inicio)}/${f.format(fim)}',
    if (c.local.isNotEmpty) 'location': c.local,
    'details': detalhes,
  });
  return abrirLink(context, uri.toString());
}
