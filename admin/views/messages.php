<?php require __DIR__ . '/_top.php'; $kinds = ['otp' => 'رمز تحقق', 'abandoned' => 'سلة متروكة', 'restock' => 'رجوع التوفر', 'test' => 'تجربة']; $st = ['sent' => ['تم الإرسال', 'delivered'], 'failed' => ['فشل', 'cancelled'], 'test' => ['تجريبي', 'review']]; ?>
<p class="hint" style="margin-top:-8px">كل رسالة أُرسلت للعملاء أو حاول النظام إرسالها. طريقة الإرسال الحالية: <b><?= e(['off' => 'متوقف', 'log' => 'تجريبي', 'http' => 'مزود HTTP', 'wa_cloud' => 'واتساب الأعمال'][setting('sms_mode', 'off')] ?? '') ?></b>.</p>
<div class="card" style="padding:0"><div class="tbl"><table><thead><tr><th>الوقت</th><th>الرقم</th><th>النوع</th><th>الرسالة</th><th>الحالة</th></tr></thead><tbody>
<?php foreach ($items as $m): $k = $m['kind']; $lbl = $kinds[$k] ?? (str_starts_with($k, 'status_') ? 'حالة: ' . status_label(substr($k, 7)) : $k); ?>
<tr><td class="num"><?= e(substr($m['created_at'], 5, 11)) ?></td><td class="num"><?= e($m['phone']) ?></td><td><?= e($lbl) ?></td><td style="max-width:420px"><?= e($m['body']) ?><?php if ($m['status'] === 'failed'): ?><div class="hint" style="color:var(--err)"><?= e($m['response']) ?></div><?php endif; ?></td>
  <td><span class="pill <?= e($st[$m['status']][1] ?? '') ?>"><?= e($st[$m['status']][0] ?? $m['status']) ?></span></td></tr>
<?php endforeach; ?>
<?php if (!$items): ?><tr><td colspan="5" class="empty">لا توجد رسائل بعد.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?= pager_html($pg, fn($i) => aurl('messages', ['page' => $i])) ?>
<?php require __DIR__ . '/_bot.php'; ?>
