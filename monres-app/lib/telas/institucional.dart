import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../estado/app_estado.dart';
import '../tema.dart';
import '../ui/comuns.dart';

class TelaInstitucional extends StatelessWidget {
  const TelaInstitucional({super.key});

  @override
  Widget build(BuildContext context) {
    final inst = context.watch<AppEstado>().inicio?.institucional;
    final largura = MediaQuery.sizeOf(context).width;

    return Scaffold(
      body: CustomScrollView(
        slivers: [
          SliverAppBar(
            pinned: true,
            expandedHeight: largura * .95,
            backgroundColor: Cores.marinho,
            title: const Text('Institucional'),
            flexibleSpace: FlexibleSpaceBar(
              background: Stack(
                fit: StackFit.expand,
                children: [
                  if (inst != null && inst.foto.isNotEmpty)
                    ImagemRede(inst.foto, fit: BoxFit.cover)
                  else
                    const ColoredBox(color: Cores.marinho),
                  const DecoratedBox(
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        begin: Alignment.topCenter,
                        end: Alignment.bottomCenter,
                        colors: [Color(0x55000000), Color(0x00000000), Color(0x00000000), Color(0xCC243C4D)],
                        stops: [0, .25, .55, 1],
                      ),
                    ),
                  ),
                  Positioned(
                    left: 20,
                    right: 20,
                    bottom: 22,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          inst?.nome ?? 'Prof. Dr. Monres José Gomes',
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 25,
                            fontWeight: FontWeight.w800,
                            height: 1.15,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Text('Currículo', style: TextStyle(color: Colors.white.withValues(alpha: .85), fontSize: 15)),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
          if (inst == null)
            const SliverFillRemaining(
              hasScrollBody: false,
              child: Center(child: CircularProgressIndicator(color: Cores.coral)),
            )
          else
            SliverPadding(
              padding: const EdgeInsets.fromLTRB(16, 18, 16, 24),
              sliver: SliverList.list(
                children: [
                  Cartao(
                    padding: const EdgeInsets.fromLTRB(18, 16, 18, 8),
                    child: Column(
                      children: [
                        for (var i = 0; i < inst.itens.length; i++)
                          Surgir(
                            indice: i,
                            deslocamento: 10,
                            child: Padding(
                              padding: const EdgeInsets.only(bottom: 12),
                              child: Row(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Container(
                                    margin: const EdgeInsets.only(top: 3),
                                    width: 22,
                                    height: 22,
                                    decoration: const BoxDecoration(color: Cores.coralClaro, shape: BoxShape.circle),
                                    child: const Icon(Icons.check_rounded, size: 15, color: Cores.coral),
                                  ),
                                  const SizedBox(width: 12),
                                  Expanded(
                                    child: Text(inst.itens[i], style: const TextStyle(fontSize: 15.5, height: 1.45)),
                                  ),
                                ],
                              ),
                            ),
                          ),
                      ],
                    ),
                  ),
                  if (inst.lattes.isNotEmpty) ...[
                    const SizedBox(height: 18),
                    FilledButton.icon(
                      onPressed: () => abrirLink(context, inst.lattes),
                      icon: const Icon(Icons.open_in_new_rounded, size: 20),
                      label: const Text('Ver currículo Lattes'),
                    ),
                  ],
                  SizedBox(height: MediaQuery.paddingOf(context).bottom),
                ],
              ),
            ),
        ],
      ),
    );
  }
}
