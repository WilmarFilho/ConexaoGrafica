import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../dados/modelos.dart';
import '../tema.dart';
import 'comuns.dart';

final _dia = DateFormat('dd', 'pt_BR');
final _mes = DateFormat('MMM', 'pt_BR');

/// Banner de modalidade igual ao do site: cor sólida à esquerda, foto à direita
/// com degradê da mesma cor, nome, total de cursos e seta.
class BannerCategoria extends StatelessWidget {
  const BannerCategoria({super.key, required this.categoria, required this.onTap});
  final Categoria categoria;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final cor = categoria.cor;
    return Pressionavel(
      onTap: onTap,
      child: Container(
        height: 108,
        decoration: BoxDecoration(
          color: cor,
          borderRadius: BorderRadius.circular(Raios.grande),
          boxShadow: [BoxShadow(color: cor.withValues(alpha: .30), blurRadius: 16, offset: const Offset(0, 6))],
        ),
        clipBehavior: Clip.antiAlias,
        child: Stack(
          children: [
            if (categoria.foto.isNotEmpty)
              Positioned(
                top: 0,
                bottom: 0,
                right: 0,
                width: MediaQuery.sizeOf(context).width * .46,
                child: Stack(
                  fit: StackFit.expand,
                  children: [
                    ImagemRede(categoria.foto),
                    DecoratedBox(
                      decoration: BoxDecoration(
                        gradient: LinearGradient(
                          colors: [
                            cor,
                            cor.withValues(alpha: .78),
                            cor.withValues(alpha: .18),
                            cor.withValues(alpha: .05),
                          ],
                          stops: const [0, .30, .75, 1],
                        ),
                      ),
                    ),
                  ],
                ),
              )
            else ...[
              Positioned(right: -30, top: -30, child: _circulo(120)),
              Positioned(right: 50, bottom: -50, child: _circulo(100)),
            ],
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 16, 16, 16),
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          categoria.nome,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 18.5,
                            fontWeight: FontWeight.w700,
                            height: 1.15,
                            shadows: [Shadow(color: Color(0x33000000), blurRadius: 6)],
                          ),
                        ),
                        const SizedBox(height: 6),
                        Text(
                          categoria.totalTexto,
                          style: TextStyle(
                            color: Colors.white.withValues(alpha: .92),
                            fontSize: 13.5,
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                      ],
                    ),
                  ),
                  Container(
                    width: 36,
                    height: 36,
                    decoration: BoxDecoration(color: Colors.black.withValues(alpha: .30), shape: BoxShape.circle),
                    child: const Icon(Icons.arrow_forward_rounded, color: Colors.white, size: 20),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _circulo(double t) => Container(
    width: t,
    height: t,
    decoration: BoxDecoration(shape: BoxShape.circle, color: Colors.white.withValues(alpha: .10)),
  );
}

/// Selo com dia e mês, sobre a imagem do curso.
class SeloData extends StatelessWidget {
  const SeloData(this.data, {super.key});
  final DateTime data;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 48,
      padding: const EdgeInsets.symmetric(vertical: 6),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        boxShadow: Sombras.cartao,
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(
            _dia.format(data),
            style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: Cores.coral, height: 1),
          ),
          const SizedBox(height: 2),
          Text(
            _mes.format(data).replaceAll('.', '').toUpperCase(),
            style: const TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w700,
              color: Cores.textoSuave,
              letterSpacing: .6,
            ),
          ),
        ],
      ),
    );
  }
}

/// Cartão alto do carrossel "Próximos cursos".
class CartaoCursoDestaque extends StatelessWidget {
  const CartaoCursoDestaque({super.key, required this.curso, required this.categoria, required this.onTap});
  final Curso curso;
  final Categoria? categoria;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Pressionavel(
      onTap: onTap,
      child: Container(
        width: 236,
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(Raios.grande),
          boxShadow: Sombras.suave,
        ),
        clipBehavior: Clip.antiAlias,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            AspectRatio(
              aspectRatio: 1,
              child: Stack(
                fit: StackFit.expand,
                children: [
                  Hero(tag: 'curso-${curso.id}-destaque', child: ImagemRede(curso.imagem)),
                  if (curso.inicio != null) Positioned(left: 12, top: 12, child: SeloData(curso.inicio!)),
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(14, 12, 14, 14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (categoria != null) Etiqueta(categoria!.nome, cor: categoria!.cor),
                  const SizedBox(height: 8),
                  Text(
                    curso.titulo,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w700, height: 1.25),
                  ),
                  const SizedBox(height: 8),
                  _linha(Icons.place_outlined, curso.cidade),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

Widget _linha(IconData i, String t) => Row(
  children: [
    Icon(i, size: 15, color: Cores.textoSuave),
    const SizedBox(width: 5),
    Expanded(
      child: Text(
        t,
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: const TextStyle(fontSize: 13, color: Cores.textoSuave),
      ),
    ),
  ],
);

/// Cartão de lista (tela Cursos e Meus cursos).
class CartaoCurso extends StatelessWidget {
  const CartaoCurso({
    super.key,
    required this.curso,
    required this.categoria,
    required this.onTap,
    this.rodape,
    this.heroTag,
  });
  final Curso curso;
  final Categoria? categoria;
  final VoidCallback onTap;
  final Widget? rodape;
  final String? heroTag;

  @override
  Widget build(BuildContext context) {
    return Pressionavel(
      onTap: onTap,
      escala: .98,
      child: Container(
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(Raios.grande),
          boxShadow: Sombras.cartao,
        ),
        clipBehavior: Clip.antiAlias,
        child: Column(
          children: [
            IntrinsicHeight(
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  SizedBox(
                    width: 116,
                    child: Hero(tag: heroTag ?? 'curso-${curso.id}', child: ImagemRede(curso.imagem)),
                  ),
                  Expanded(
                    child: Padding(
                      padding: const EdgeInsets.fromLTRB(14, 12, 12, 12),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          if (categoria != null) ...[
                            Text(
                              categoria!.nome.toUpperCase(),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(
                                fontSize: 11,
                                fontWeight: FontWeight.w700,
                                color: categoria!.cor,
                                letterSpacing: .7,
                              ),
                            ),
                            const SizedBox(height: 4),
                          ],
                          Text(
                            curso.titulo,
                            maxLines: 3,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700, height: 1.25),
                          ),
                          const SizedBox(height: 8),
                          if (curso.dataTexto.isNotEmpty) ...[
                            _linha(Icons.event_outlined, curso.dataTexto),
                            const SizedBox(height: 3),
                          ],
                          if (curso.local.isNotEmpty) _linha(Icons.place_outlined, curso.cidade),
                          if (curso.avaliacoes > 0) ...[
                            const SizedBox(height: 6),
                            Row(
                              children: [
                                Estrelas(curso.avaliacao, tamanho: 14),
                                const SizedBox(width: 4),
                                Text(
                                  '(${curso.avaliacoes})',
                                  style: const TextStyle(fontSize: 12, color: Cores.textoSuave),
                                ),
                              ],
                            ),
                          ],
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ),
            if (rodape != null) ...[const Divider(), rodape!],
          ],
        ),
      ),
    );
  }
}

class EsqueletoCartao extends StatelessWidget {
  const EsqueletoCartao({super.key});

  @override
  Widget build(BuildContext context) {
    return Container(
      height: 128,
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(Raios.grande)),
      clipBehavior: Clip.antiAlias,
      child: const Row(
        children: [
          Esqueleto(largura: 116, altura: 128, raio: 0),
          SizedBox(width: 14),
          Expanded(
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Esqueleto(largura: 90, altura: 10),
                SizedBox(height: 10),
                Esqueleto(altura: 14),
                SizedBox(height: 6),
                Esqueleto(largura: 140, altura: 14),
                SizedBox(height: 12),
                Esqueleto(largura: 110, altura: 10),
              ],
            ),
          ),
          SizedBox(width: 14),
        ],
      ),
    );
  }
}
