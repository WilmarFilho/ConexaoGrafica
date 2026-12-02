import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

/// Cores da identidade Monres: cabeçalho vermelho coral, fundo claro e
/// azul-marinho de apoio (rodapé do site e botões de WhatsApp).
class Cores {
  static const coral = Color(0xFFE8484F);
  static const coralEscuro = Color(0xFFC7363D);
  static const coralClaro = Color(0xFFFDECEC);
  static const marinho = Color(0xFF243C4D);
  static const marinhoClaro = Color(0xFF3A5568);
  static const laranjaLogo = Color(0xFFEF4E36);
  static const fundo = Color(0xFFF4F5F7);
  static const superficie = Colors.white;
  static const texto = Color(0xFF1E2A33);
  static const textoSuave = Color(0xFF66737D);
  static const linha = Color(0xFFE3E6EA);
  static const estrela = Color(0xFFF5B400);
  static const sucesso = Color(0xFF1E9E61);
  static const whatsapp = Color(0xFF25D366);
}

class Raios {
  static const pequeno = 10.0;
  static const medio = 16.0;
  static const grande = 22.0;
}

class Sombras {
  static const suave = [BoxShadow(color: Color(0x14243C4D), blurRadius: 18, offset: Offset(0, 6))];
  static const cartao = [BoxShadow(color: Color(0x0F243C4D), blurRadius: 12, offset: Offset(0, 4))];
}

ThemeData temaMonres() {
  final base = ThemeData(
    useMaterial3: true,
    colorScheme: ColorScheme.fromSeed(
      seedColor: Cores.coral,
      primary: Cores.coral,
      onPrimary: Colors.white,
      secondary: Cores.marinho,
      onSecondary: Colors.white,
      surface: Cores.superficie,
      onSurface: Cores.texto,
    ),
    scaffoldBackgroundColor: Cores.fundo,
  );
  final texto = GoogleFonts.outfitTextTheme(base.textTheme).apply(bodyColor: Cores.texto, displayColor: Cores.texto);
  return base.copyWith(
    textTheme: texto,
    pageTransitionsTheme: const PageTransitionsTheme(
      builders: {
        // Cupertino também no Android: permite voltar arrastando da borda esquerda.
        TargetPlatform.android: CupertinoPageTransitionsBuilder(),
        TargetPlatform.iOS: CupertinoPageTransitionsBuilder(),
      },
    ),
    appBarTheme: AppBarTheme(
      backgroundColor: Cores.coral,
      foregroundColor: Colors.white,
      elevation: 0,
      scrolledUnderElevation: 0,
      centerTitle: true,
      titleTextStyle: GoogleFonts.outfit(fontSize: 18, fontWeight: FontWeight.w600, color: Colors.white),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        backgroundColor: Cores.coral,
        foregroundColor: Colors.white,
        minimumSize: const Size.fromHeight(52),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(Raios.medio)),
        textStyle: GoogleFonts.outfit(fontSize: 16, fontWeight: FontWeight.w600),
      ),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        foregroundColor: Cores.marinho,
        minimumSize: const Size.fromHeight(52),
        side: const BorderSide(color: Cores.linha, width: 1.4),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(Raios.medio)),
        textStyle: GoogleFonts.outfit(fontSize: 16, fontWeight: FontWeight.w600),
      ),
    ),
    textButtonTheme: TextButtonThemeData(
      style: TextButton.styleFrom(
        foregroundColor: Cores.coral,
        textStyle: GoogleFonts.outfit(fontSize: 15, fontWeight: FontWeight.w600),
      ),
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: Colors.white,
      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
      labelStyle: const TextStyle(color: Cores.textoSuave),
      prefixIconColor: Cores.textoSuave,
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(Raios.medio),
        borderSide: const BorderSide(color: Cores.linha),
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(Raios.medio),
        borderSide: const BorderSide(color: Cores.linha),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(Raios.medio),
        borderSide: const BorderSide(color: Cores.coral, width: 1.6),
      ),
      errorBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(Raios.medio),
        borderSide: const BorderSide(color: Cores.coralEscuro),
      ),
    ),
    snackBarTheme: SnackBarThemeData(
      behavior: SnackBarBehavior.floating,
      backgroundColor: Cores.marinho,
      contentTextStyle: GoogleFonts.outfit(color: Colors.white, fontSize: 15),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(Raios.pequeno)),
    ),
    dividerTheme: const DividerThemeData(color: Cores.linha, space: 1, thickness: 1),
    bottomSheetTheme: const BottomSheetThemeData(
      backgroundColor: Colors.white,
      showDragHandle: true,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(Raios.grande))),
    ),
  );
}
