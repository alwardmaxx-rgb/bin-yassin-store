import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

import '../core/api.dart';
import '../core/app_state.dart';
import '../core/models.dart';
import '../core/theme.dart';
import '../widgets/common.dart';
import 'shell.dart';

const _flow = [('new', 'استلمنا طلبك'), ('confirmed', 'تم التأكيد'), ('preparing', 'قيد التجهيز'), ('shipping', 'مع المندوب'), ('delivered', 'تم التسليم')];

/// تفاصيل الطلب. صاحب الحساب يفتحه برقمه، والزائر برقم الطلب ورقم الجوال.
class OrderScreen extends StatelessWidget {
  const OrderScreen(this.number, {super.key, this.phone}) : placed = null;
  OrderScreen.placed(OrderDetail o, {super.key})
      : number = o.number,
        phone = o.phone,
        placed = o;

  final String number;
  final String? phone;
  final OrderDetail? placed;

  static Future<OrderDetail> fetch(AppState app, String number, String? phone) async {
    final j = phone == null ? await app.authed(() => app.api.get('order_view', {'n': number})) : await app.api.post('track', {'number': number, 'phone': phone});
    return OrderDetail.fromJson(j['order'] as Json);
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: Text(placed != null ? 'تم استلام طلبك' : 'تفاصيل الطلب')),
        body: Loader<OrderDetail>(initial: placed, load: () => fetch(AppScope.read(context), number, phone), builder: (_, o) => _OrderView(o, isNew: placed != null)),
      );
}

class _OrderView extends StatelessWidget {
  const _OrderView(this.o, {required this.isNew});
  final OrderDetail o;
  final bool isNew;

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final brand = Brand.of(context);
    String m(int v) => app.money(v, currency: o.currency, rate: o.rate);
    return ListView(physics: const AlwaysScrollableScrollPhysics(), padding: const EdgeInsets.fromLTRB(16, 4, 16, 28), children: [
      if (isNew) ...[
        const SizedBox(height: 12),
        CircleAvatar(radius: 38, backgroundColor: brand.ok, child: const Icon(Icons.check_rounded, size: 44, color: Colors.white)),
        const SizedBox(height: 14),
        const Text('شكراً لك!', textAlign: TextAlign.center, style: TextStyle(fontSize: 24, fontWeight: FontWeight.w900)),
        Text(
          switch (o.payment) {
            'whatsapp' => 'بقيت خطوة: أرسل تفاصيل الطلب على الواتساب لتأكيده.',
            'transfer' => 'استلمنا إيصال التحويل، وسنؤكد طلبك بعد مراجعته.',
            _ => 'سنتواصل معك على ${o.phone} لتأكيد الطلب.',
          },
          textAlign: TextAlign.center,
          style: TextStyle(color: brand.muted, height: 1.7),
        ),
        if (o.whatsappUrl != null)
          Padding(
            padding: const EdgeInsets.only(top: 14),
            child: FilledButton.icon(style: ctaStyle, onPressed: () => openUrl(context, o.whatsappUrl!), icon: const Icon(Icons.chat_outlined), label: const Text('أرسل الطلب على الواتساب')),
          ),
        const SizedBox(height: 20),
      ],
      Panel(
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Row(children: [
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text('رقم الطلب', style: TextStyle(color: brand.muted, fontSize: 13)),
                Text(o.number, textDirection: TextDirection.ltr, style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 17)),
              ]),
            ),
            IconButton(
              tooltip: 'نسخ رقم الطلب',
              onPressed: () {
                Clipboard.setData(ClipboardData(text: o.number));
                snack(context, 'نُسخ رقم الطلب');
              },
              icon: const Icon(Icons.copy_rounded, size: 20),
            ),
          ]),
          const Divider(height: 22),
          if (o.status == 'cancelled')
            Row(children: [
              Icon(Icons.cancel_rounded, color: Theme.of(context).colorScheme.error),
              const SizedBox(width: 10),
              const Text('تم إلغاء الطلب', style: TextStyle(fontWeight: FontWeight.w700)),
            ])
          else
            _Steps(o.status),
        ]),
      ),
      const SizedBox(height: 12),
      Panel(
        title: 'المنتجات',
        child: Column(children: [
          for (final i in o.items) SumRow('${i.name}${i.options.isEmpty ? '' : ' (${i.options})'} × ${i.qty}', m(i.total)),
          const Divider(height: 20),
          SumRow('المجموع', m(o.subtotal)),
          if (o.discount > 0) SumRow('الخصم', '− ${m(o.discount)}', color: brand.ok),
          if (o.pointsDiscount > 0) SumRow('خصم النقاط', '− ${m(o.pointsDiscount)}', color: brand.ok),
          SumRow('التوصيل', o.fee == 0 ? 'مجاني' : m(o.fee)),
          SumRow('الإجمالي', m(o.total), strong: true),
        ]),
      ),
      const SizedBox(height: 12),
      Panel(
        title: 'التفاصيل',
        child: Text('الدفع: ${o.paymentLabel} (${o.paymentStatus})\nالاسم: ${o.name}\nالجوال: ${o.phone}\nالعنوان: ${o.zone}، ${o.address}\nالتاريخ: ${o.createdAt}', style: const TextStyle(height: 2)),
      ),
      const SizedBox(height: 16),
      OutlinedButton.icon(onPressed: () => openWhatsApp(context, 'استفسار عن الطلب ${o.number}'), icon: const Icon(Icons.chat_outlined), label: const Text('استفسر عن الطلب')),
      if (isNew) TextButton(onPressed: () => Shell.open(context, Shell.home), child: const Text('متابعة التسوق')),
    ]);
  }
}

class _Steps extends StatelessWidget {
  const _Steps(this.status);
  final String status;

  @override
  Widget build(BuildContext context) {
    final brand = Brand.of(context);
    final at = _flow.indexWhere((s) => s.$1 == status);
    return Column(children: [
      for (var i = 0; i < _flow.length; i++)
        IntrinsicHeight(
          child: Row(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            Column(children: [
              Icon(i <= at ? Icons.check_circle_rounded : Icons.radio_button_unchecked_rounded, size: 22, color: i <= at ? brand.ok : brand.line),
              if (i < _flow.length - 1) Expanded(child: Container(width: 2, constraints: const BoxConstraints(minHeight: 14), color: i < at ? brand.ok : brand.line)),
            ]),
            const SizedBox(width: 12),
            Text(_flow[i].$2, semanticsLabel: '${_flow[i].$2}${i == at ? '، الحالة الحالية' : ''}', style: TextStyle(fontWeight: i == at ? FontWeight.w900 : FontWeight.w400, color: i <= at ? null : brand.muted)),
          ]),
        ),
    ]);
  }
}
