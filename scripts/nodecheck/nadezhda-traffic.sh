#!/bin/sh
# Счётчик трафика сервера подписки → хаб (04.12.2026). Ставится на КАЖДЫЙ сервер из подписки:
#   /usr/local/bin/nadezhda-traffic.sh            (этот файл)
#   /etc/nadezhda-traffic.conf                    TOKEN=... и IP=<адрес сервера, как в ссылке подписки / выходной IP>
#   /etc/cron.d/nadezhda-traffic                  * * * * * root /usr/local/bin/nadezhda-traffic.sh >/dev/null 2>&1
# Раз в минуту шлёт байты сетевой карты (rx/tx из /proc/net/dev). Хаб считает из них «сейчас качают» и «за сутки»
# (App\Services\Nodes\NodeTrafficStats). Ничего, кроме двух чисел и своего IP, не отправляет.
. /etc/nadezhda-traffic.conf
IF=$(ip route show default 2>/dev/null | awk '{print $5; exit}')
[ -n "$IF" ] || exit 0
set -- $(awk -v i="$IF" '{ sub(/:/, " ") } $1 == i { print $2, $10 }' /proc/net/dev)
[ -n "${1:-}" ] || exit 0
curl -s -m 20 -o /dev/null -H "Authorization: Bearer $TOKEN" \
  --data-urlencode "ip=$IP" --data-urlencode "rx=$1" --data-urlencode "tx=$2" \
  https://nadezhda.space/api/internal/node-traffic
