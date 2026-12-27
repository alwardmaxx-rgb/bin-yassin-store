#!/usr/bin/env bash
# يطبع DEPLOY_SERVER و DEPLOY_DIR. يتوقف إذا لم يجد المتجر، حتى لا تُرفع الملفات إلى مجلد خاطئ.
set -euo pipefail
server="${SERVER#ftp://}"; server="${server%/}"

try() { # المسار
  printf 'user = "%s:%s"\n' "$(esc "$FTP_USER")" "$(esc "$FTP_PASS")" |
    curl -sS -k --ssl-reqd --connect-timeout 20 --max-time 60 --retry 3 --retry-connrefused -K - -I "ftp://$server/${1#./}cron.php" >/dev/null
}
esc() { local v="${1//\\/\\\\}"; printf '%s' "${v//\"/\\\"}"; }

if [ -n "${FTP_DIR:-}" ]; then dirs=("${FTP_DIR%/}/"); else dirs=(./public_html/ ./domains/binyasinhome.com/public_html/ ./); fi
for d in "${dirs[@]}"; do
  rc=0; try "$d" || rc=$?
  case $rc in
    0) echo "DEPLOY_SERVER=$server"; echo "DEPLOY_DIR=$d"; exit 0 ;;
    67) echo "::error::اسم مستخدم FTP أو كلمة المرور غير صحيحة." >&2; exit 1 ;;
    9|19|78) ;; # المجلد أو الملف غير موجود، جرّب التالي
    *) echo "::error::تعذّر الاتصال بخادم FTP (curl $rc)." >&2; exit 1 ;;
  esac
done
echo "::error::لم أجد ملفات المتجر على الاستضافة. اضبط السر FTP_DIR على مجلد الموقع." >&2
exit 1
