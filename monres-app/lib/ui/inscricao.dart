import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../dados/api.dart';
import '../dados/modelos.dart';
import '../estado/app_estado.dart';
import '../tema.dart';
import 'comuns.dart';

/// Cor e ícone de cada situação, iguais em "Meus cursos" e na tela do curso.
Color corStatus(String status) {
  switch (status) {
    case 'pre_inscricao':
      return const Color(0xFFB7791F);
    case 'aguardando_pagamento':
      return const Color(0xFFD9622B);
    case 'confirmada':
      return Cores.sucesso;
    case 'concluida':
      return Cores.marinho;
    default:
      return Cores.textoSuave;
  }
}

IconData iconeStatus(String status) {
  switch (status) {
    case 'pre_inscricao':
      return Icons.how_to_reg_rounded;
    case 'aguardando_pagamento':
      return Icons.hourglass_top_rounded;
    case 'confirmada':
      return Icons.verified_rounded;
    case 'concluida':
      return Icons.school_rounded;
    default:
      return Icons.cancel_outlined;
  }
}

/// Linha de três passos: pré-inscrição, pagamento, confirmada.
class EtapasInscricao extends StatelessWidget {
  const EtapasInscricao(this.etapa, {super.key});

  /// Passo atual, de 0 a 2.
  final int etapa;

  static const _rotulos = ['Pré-inscrição', 'Pagamento', 'Confirmada'];

  @override
  Widget build(BuildContext context) {
    Widget traco(bool feito, bool visivel) => Expanded(
      child: Container(height: 2, color: !visivel ? Colors.transparent : (feito ? Cores.sucesso : Cores.linha)),
    );
    return Semantics(
      label: 'Etapa ${etapa + 1} de 3: ${_rotulos[etapa.clamp(0, 2)]}',
      child: ExcludeSemantics(
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            for (var i = 0; i < 3; i++)
              Expanded(
                child: Column(
                  children: [
                    Row(
                      children: [
                        traco(i <= etapa, i > 0),
                        Container(
                          width: 20,
                          height: 20,
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            color: i <= etapa ? Cores.sucesso : Colors.white,
                            border: Border.all(color: i <= etapa ? Cores.sucesso : Cores.linha, width: 2),
                          ),
                          child: i <= etapa ? const Icon(Icons.check_rounded, size: 13, color: Colors.white) : null,
                        ),
                        traco(i < etapa, i < 2),
                      ],
                    ),
                    const SizedBox(height: 5),
                    Text(
                      _rotulos[i],
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        fontSize: 11.5,
                        fontWeight: i == etapa ? FontWeight.w700 : FontWeight.w500,
                        color: i <= etapa ? Cores.texto : Cores.textoSuave,
                      ),
                    ),
                  ],
                ),
              ),
          ],
        ),
      ),
    );
  }
}

/// Pede confirmação e cancela a pré-inscrição do aluno neste curso.
Future<void> cancelarPreInscricao(BuildContext context, Inscricao i) async {
  final sim = await showDialog<bool>(
    context: context,
    builder: (d) => AlertDialog(
      backgroundColor: Colors.white,
      surfaceTintColor: Colors.transparent,
      title: const Text('Cancelar pré-inscrição?'),
      content: Text('Você deixa de reservar a vaga em "${i.curso.titulo}". Dá para reservar de novo depois.'),
      actions: [
        TextButton(onPressed: () => Navigator.pop(d, false), child: const Text('Manter')),
        TextButton(
          onPressed: () => Navigator.pop(d, true),
          style: TextButton.styleFrom(foregroundColor: Cores.coralEscuro),
          child: const Text('Cancelar pré-inscrição'),
        ),
      ],
    ),
  );
  if (sim != true || !context.mounted) return;
  try {
    final msg = await context.read<AppEstado>().cancelarReserva(i.curso);
    if (context.mounted) avisar(context, msg);
  } on ApiErro catch (e) {
    if (context.mounted) avisar(context, e.mensagem);
  }
}
