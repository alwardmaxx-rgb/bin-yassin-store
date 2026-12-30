#!/usr/bin/env bash
# يشغّل التطبيق على محاكي آيفون ويسجّل جولة فيه: فيديو وصور في المجلد tour/
set -euo pipefail
mkdir -p tour
DEV=$(xcrun simctl list devices available | grep -E "iPhone [0-9]+ Pro Max" | tail -1 | grep -oE "[0-9A-F]{8}(-[0-9A-F]{4}){3}-[0-9A-F]{12}")
xcrun simctl list devices | grep "$DEV"
xcrun simctl boot "$DEV" || true
xcrun simctl bootstatus "$DEV" -b
xcrun simctl status_bar "$DEV" override --time 9:41 --batteryState charged --batteryLevel 100 --cellularBars 4 --wifiBars 3
flutter test integration_test/tour_test.dart -d "$DEV" > tour/log.txt 2>&1 &
RUN=$!
until grep -q TOUR-START tour/log.txt; do
  if ! kill -0 $RUN 2>/dev/null; then cat tour/log.txt; xcrun simctl io "$DEV" screenshot tour/fail.png; exit 1; fi
  sleep 1
done
xcrun simctl io "$DEV" recordVideo --codec h264 --force tour/tour.mp4 & REC=$!
n=0
while kill -0 $RUN 2>/dev/null && ! grep -q TOUR-END tour/log.txt; do
  n=$((n + 1)); xcrun simctl io "$DEV" screenshot "tour/$(printf %03d $n).png" >/dev/null 2>&1 || true
  sleep 1
done
kill -INT $REC; wait $REC || true
wait $RUN || { tail -60 tour/log.txt; exit 1; }
tail -3 tour/log.txt
