import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';
import 'package:provider/provider.dart';

import '../estado/app_estado.dart';
import '../tema.dart';
import '../ui/comuns.dart';

class TelaContato extends StatelessWidget {
  const TelaContato({super.key});

  @override
  Widget build(BuildContext context) {
    final c = context.watch<AppEstado>().inicio?.contato;

    return Scaffold(
      appBar: AppBar(title: const Text('Contato')),
      body: c == null
          ? const Center(child: CircularProgressIndicator(color: Cores.coral))
          : ListView(
              padding: EdgeInsets.zero,
              children: [
                Container(
                  padding: const EdgeInsets.fromLTRB(22, 8, 22, 30),
                  decoration: const BoxDecoration(
                    color: Cores.coral,
                    borderRadius: BorderRadius.vertical(bottom: Radius.circular(28)),
                  ),
                  child: Surgir(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          c.titulo,
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 25,
                            fontWeight: FontWeight.w800,
                            height: 1.15,
                          ),
                        ),
                        const SizedBox(height: 10),
                        Text(
                          c.texto,
                          style: TextStyle(color: Colors.white.withValues(alpha: .92), fontSize: 15.5, height: 1.45),
                        ),
                      ],
                    ),
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 20, 16, 0),
                  child: Column(
                    children: [
                      for (var i = 0; i < c.telefones.length; i++)
                        Surgir(
                          indice: i + 1,
                          child: Padding(
                            padding: const EdgeInsets.only(bottom: 12),
                            child: BotaoWhats(
                              rotulo: c.telefones[i].numero,
                              legenda: c.telefones[i].legenda,
                              cor: i == c.telefones.length - 1 ? Cores.marinho : Cores.whatsapp,
                              onTap: () => abrirLink(context, c.telefones[i].whatsapp),
                            ),
                          ),
                        ),
                    ],
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 6, 16, 0),
                  child: Surgir(
                    indice: 4,
                    child: Cartao(
                      padding: const EdgeInsets.symmetric(vertical: 4),
                      child: Column(
                        children: [
                          if (c.email.isNotEmpty)
                            _Canal(
                              icone: Icons.mail_rounded,
                              rotulo: 'E-mail',
                              valor: c.email,
                              onTap: () => abrirLink(context, 'mailto:${c.email}'),
                              onLongPress: () {
                                Clipboard.setData(ClipboardData(text: c.email));
                                avisar(context, 'E-mail copiado.');
                              },
                            ),
                          if (c.site.isNotEmpty)
                            _Canal(
                              icone: Icons.language_rounded,
                              rotulo: 'Site',
                              valor: c.site.replaceFirst(RegExp(r'^https?://'), ''),
                              onTap: () => abrirLink(context, c.site),
                            ),
                          if (c.endereco.isNotEmpty)
                            _Canal(
                              icone: Icons.place_rounded,
                              rotulo: 'Endereço',
                              valor: c.endereco,
                              onTap: () => abrirLink(
                                context,
                                'https://www.google.com/maps/search/?api=1&query=${Uri.encodeComponent(c.endereco)}',
                              ),
                            ),
                        ],
                      ),
                    ),
                  ),
                ),
                if (c.redes.isNotEmpty) ...[
                  const TituloSecao('Redes sociais'),
                  Padding(
                    padding: const EdgeInsets.fromLTRB(16, 0, 16, 0),
                    child: GridView.count(
                      shrinkWrap: true,
                      physics: const NeverScrollableScrollPhysics(),
                      crossAxisCount: 2,
                      mainAxisSpacing: 12,
                      crossAxisSpacing: 12,
                      childAspectRatio: 2.3,
                      children: [
                        for (var i = 0; i < c.redes.length; i++)
                          Surgir(
                            indice: i + 5,
                            child: _Rede(
                              rede: c.redes[i].rede,
                              usuario: c.redes[i].usuario,
                              onTap: () => abrirLink(context, c.redes[i].url),
                            ),
                          ),
                      ],
                    ),
                  ),
                ],
                SizedBox(height: 28 + MediaQuery.paddingOf(context).bottom),
              ],
            ),
    );
  }
}

class _Canal extends StatelessWidget {
  const _Canal({required this.icone, required this.rotulo, required this.valor, required this.onTap, this.onLongPress});
  final IconData icone;
  final String rotulo;
  final String valor;
  final VoidCallback onTap;
  final VoidCallback? onLongPress;

  @override
  Widget build(BuildContext context) => ListTile(
    onTap: onTap,
    onLongPress: onLongPress,
    leading: Container(
      width: 40,
      height: 40,
      decoration: BoxDecoration(color: Cores.coralClaro, borderRadius: BorderRadius.circular(12)),
      child: Icon(icone, color: Cores.coral, size: 21),
    ),
    title: Text(
      rotulo,
      style: const TextStyle(fontSize: 12.5, color: Cores.textoSuave, fontWeight: FontWeight.w600),
    ),
    subtitle: Text(
      valor,
      style: const TextStyle(fontSize: 15.5, color: Cores.texto, fontWeight: FontWeight.w600),
    ),
    trailing: const Icon(Icons.chevron_right_rounded, color: Cores.textoSuave),
  );
}

class _Rede extends StatelessWidget {
  const _Rede({required this.rede, required this.usuario, required this.onTap});
  final String rede;
  final String usuario;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Pressionavel(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 14),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(Raios.medio),
          boxShadow: Sombras.cartao,
        ),
        child: Row(
          children: [
            Container(
              width: 38,
              height: 38,
              decoration: const BoxDecoration(color: Cores.marinho, shape: BoxShape.circle),
              alignment: Alignment.center,
              child: FaIcon(iconeRede(rede), color: Colors.white, size: 18),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(nomeRede(rede), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14.5)),
                  if (usuario.isNotEmpty)
                    Text(
                      usuario,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(color: Cores.textoSuave, fontSize: 12.5),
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
