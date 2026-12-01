#!/bin/bash
# Проверка узлов по запросу «/адай» из группы техсапа. Крон хаба (oblik) раз в минуту:
#   * * * * * bash /var/www/vpn-hub/scripts/nodecheck/on-request.sh >> /tmp/nodecheck-request.log 2>&1
# Метку storage/app/nodecheck.request ставит Laravel (TelegramBotNodecheckController) по запросу бота.
F=/var/www/vpn-hub/storage/app/nodecheck.request
[ -f "$F" ] || exit 0
# проверка уже идёт — её картинка и будет ответом, повторно не запускаем
if ! flock -n /tmp/nodecheck.lock true; then sudo rm -f "$F"; exit 0; fi
echo "$(date -u '+%F %T') запуск по запросу: $(cat "$F" 2>/dev/null)"
sudo rm -f "$F"
exec bash /var/www/vpn-hub/scripts/nodecheck/daily.sh
