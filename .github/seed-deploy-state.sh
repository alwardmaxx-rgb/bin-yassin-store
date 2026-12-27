#!/usr/bin/env bash
# أداة الرفع تسجّل ما رفعته في هذا الملف. إن لم يكن موجوداً نضع سجلاً فارغاً،
# لأن طلب ملف غير موجود يجعل خادم الاستضافة يقطع الاتصال فيفشل النشر.
set -euo pipefail
url="ftp://$DEPLOY_SERVER/${DEPLOY_DIR#./}.ftp-deploy-sync-state.json"
esc() { local v="${1//\\/\\\\}"; printf '%s' "${v//\"/\\\"}"; }
ftp() {
  printf 'user = "%s:%s"\n' "$(esc "$FTP_USER")" "$(esc "$FTP_PASS")" |
    curl -sS -k --ssl-reqd --connect-timeout 20 --max-time 60 --retry 3 --retry-connrefused -K - "$@" "$url"
}

rc=0; ftp -I >/dev/null || rc=$?
case $rc in
  0) echo "سجل النشر موجود." ;;
  19|78)
    empty="$(mktemp)"
    printf '{"description":"FTP-Deploy-Action sync state","version":"1.0.0","generatedTime":%s000,"data":[]}' "$(date +%s)" > "$empty"
    ftp -T "$empty" >/dev/null
    echo "أُنشئ سجل نشر فارغ." ;;
  *) echo "::error::تعذّرت قراءة سجل النشر (curl $rc)." >&2; exit 1 ;;
esac
