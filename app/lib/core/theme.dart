import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

const navy = Color(0xFF001745);
const orange = Color(0xFFFC6901);

/// ألوان المتجر نفسها في الوضعين الفاتح والداكن.
class Brand extends ThemeExtension<Brand> {
  const Brand({required this.soft, required this.line, required this.muted, required this.ok, required this.accentText, required this.accentSoft});

  final Color soft;
  final Color line;
  final Color muted;
  final Color ok;

  /// البرتقالي المناسب للنصوص الصغيرة حتى تبقى مقروءة.
  final Color accentText;
  final Color accentSoft;

  static Brand of(BuildContext context) => Theme.of(context).extension<Brand>()!;

  static const light = Brand(soft: Color(0xFFF4F6FA), line: Color(0xFFE3E7EF), muted: Color(0xFF5B6683), ok: Color(0xFF0B7A41), accentText: Color(0xFFB84A00), accentSoft: Color(0xFFFFF0E5));
  static const dark = Brand(soft: Color(0xFF16224C), line: Color(0xFF26345F), muted: Color(0xFFA6B0CC), ok: Color(0xFF34C27A), accentText: Color(0xFFFF9A4D), accentSoft: Color(0xFF2B1C12));

  @override
  Brand copyWith() => this;

  @override
  Brand lerp(Brand? other, double t) => t < .5 || other == null ? this : other;
}

ThemeData buildTheme(Brightness b) {
  final dark = b == Brightness.dark;
  final brand = dark ? Brand.dark : Brand.light;
  final bg = dark ? const Color(0xFF0A1330) : Colors.white;
  final surface = dark ? const Color(0xFF0F1A3D) : Colors.white;
  final ink = dark ? const Color(0xFFEEF1F8) : const Color(0xFF0D1530);
  final primary = dark ? const Color(0xFFFF7A1A) : navy;
  final scheme = ColorScheme.fromSeed(seedColor: navy, brightness: b).copyWith(
    primary: primary,
    onPrimary: dark ? navy : Colors.white,
    secondary: orange,
    onSecondary: navy,
    surface: surface,
    onSurface: ink,
    onSurfaceVariant: brand.muted,
    outline: brand.muted,
    outlineVariant: brand.line,
    error: dark ? const Color(0xFFFF8A8A) : const Color(0xFFC62828),
  );
  const shape = RoundedRectangleBorder(borderRadius: BorderRadius.all(Radius.circular(14)));
  const btnText = TextStyle(fontFamily: 'Cairo', fontWeight: FontWeight.w700, fontSize: 16);
  OutlineInputBorder border(Color c, [double w = 1]) => OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: BorderSide(color: c, width: w));

  return ThemeData(
    colorScheme: scheme,
    fontFamily: 'Cairo',
    scaffoldBackgroundColor: bg,
    extensions: [brand],
    splashFactory: InkSparkle.splashFactory,
    appBarTheme: AppBarTheme(
      backgroundColor: bg,
      foregroundColor: ink,
      surfaceTintColor: Colors.transparent,
      scrolledUnderElevation: 0,
      centerTitle: true,
      titleTextStyle: TextStyle(fontFamily: 'Cairo', fontWeight: FontWeight.w700, fontSize: 18, color: ink),
      systemOverlayStyle: (dark ? SystemUiOverlayStyle.light : SystemUiOverlayStyle.dark).copyWith(statusBarColor: Colors.transparent),
    ),
    dividerTheme: DividerThemeData(color: brand.line, space: 1, thickness: 1),
    filledButtonTheme: FilledButtonThemeData(style: FilledButton.styleFrom(minimumSize: const Size(64, 52), shape: shape, textStyle: btnText)),
    outlinedButtonTheme: OutlinedButtonThemeData(style: OutlinedButton.styleFrom(minimumSize: const Size(64, 52), shape: shape, textStyle: btnText, foregroundColor: ink, side: BorderSide(color: brand.line))),
    textButtonTheme: TextButtonThemeData(style: TextButton.styleFrom(foregroundColor: brand.accentText, textStyle: btnText.copyWith(fontSize: 14))),
    inputDecorationTheme: InputDecorationThemeData(
      filled: true,
      fillColor: brand.soft,
      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      border: border(Colors.transparent),
      enabledBorder: border(Colors.transparent),
      focusedBorder: border(orange, 1.6),
      errorBorder: border(scheme.error),
      focusedErrorBorder: border(scheme.error, 1.6),
      hintStyle: TextStyle(color: brand.muted),
    ),
    navigationBarTheme: NavigationBarThemeData(
      backgroundColor: surface,
      surfaceTintColor: Colors.transparent,
      indicatorColor: brand.accentSoft,
      height: 68,
      labelTextStyle: WidgetStateProperty.resolveWith((s) => TextStyle(
            fontFamily: 'Cairo',
            fontSize: 12,
            fontWeight: s.contains(WidgetState.selected) ? FontWeight.w700 : FontWeight.w600,
            color: s.contains(WidgetState.selected) ? brand.accentText : brand.muted,
          )),
      iconTheme: WidgetStateProperty.resolveWith((s) => IconThemeData(color: s.contains(WidgetState.selected) ? brand.accentText : brand.muted)),
    ),
    snackBarTheme: SnackBarThemeData(
      behavior: SnackBarBehavior.floating,
      shape: shape,
      backgroundColor: dark ? const Color(0xFFEEF1F8) : navy,
      contentTextStyle: TextStyle(fontFamily: 'Cairo', fontWeight: FontWeight.w600, color: dark ? navy : Colors.white),
      actionTextColor: dark ? const Color(0xFFB84A00) : const Color(0xFFFF9A4D),
    ),
    bottomSheetTheme: BottomSheetThemeData(backgroundColor: surface, surfaceTintColor: Colors.transparent, showDragHandle: true),
    dialogTheme: DialogThemeData(backgroundColor: surface, surfaceTintColor: Colors.transparent),
  );
}

/// زر الشراء الرئيسي: كحلي على برتقالي، أوضح من الأبيض على البرتقالي.
final ctaStyle = FilledButton.styleFrom(backgroundColor: orange, foregroundColor: navy);
