#!/bin/bash
# Ежедневная проверка узлов подписки → PNG-табличка в «Группу техсапа» через бота.
# Крон на хабе (oblik, время сервера UTC): 0 3 * * *  = 09:00 по Омску.
#   0 3 * * * bash /var/www/vpn-hub/scripts/nodecheck/daily.sh > /tmp/nodecheck-daily.log 2>&1
# Только чтение: подписку и .env не меняет. Проверка идёт из РФ (хаб в Яндекс-облаке) — путь клиента.
# Через каждый узел: выходной IP, скорость (10 МБ с Cloudflare), YouTube; до узла — TCP и пинг.
set -u
# одна проверка за раз (крон 09:00 и «/адай» из группы — scripts/nodecheck/on-request.sh)
exec 9>/tmp/nodecheck.lock
flock -n 9 || { echo "проверка уже идёт"; exit 0; }
HUB=/var/www/vpn-hub
S=$HUB/scripts/nodecheck
W=$(mktemp -d /tmp/nodedaily.XXXXXX)
chmod 777 "$W"
date +%s > "$W/start.txt"   # момент начала: «сейчас качают» берём до нашего теста скорости
cleanup() { [ -n "${XP:-}" ] && kill "$XP" 2>/dev/null; sudo rm -rf "$W"; }
trap cleanup EXIT

cd "$HUB" || exit 1
sudo -u www-data php "$S/nodecheck.php" "$W"
sudo chmod 644 "$W/xray.json" "$W/names.tsv" 2>/dev/null

/usr/local/bin/xray run -c "$W/xray.json" > "$W/xray.log" 2>&1 &
XP=$!
sleep 3

# результат: env-имя \t название \t адрес:порт \t tcp \t потери пинга % \t выходной IP \t Мбит/с \t код YouTube \t время YouTube
: > "$W/results.tsv"
while IFS=$'\t' read -r p name hp title; do
  [ -z "$name" ] && continue
  if [ "$p" = "0" ]; then
    printf '%s\t%s\t%s\tclosed\t?\t\t-\t-\t-\n' "$name" "$title" "$hp" >> "$W/results.tsv"; continue
  fi
  h=${hp%:*}; pt=${hp##*:}
  tcp=$(timeout 6 bash -c "echo > /dev/tcp/$h/$pt" 2>/dev/null && echo open || echo closed)
  pg=$(ping -c 2 -W 2 -q "$h" 2>/dev/null | grep -oE "[0-9]+% packet loss" | cut -d% -f1)
  ip=$(curl -s -m 12 --socks5-hostname 127.0.0.1:$p https://api.ipify.org)
  mbit=-; ytc=-; ytt=-
  if [ -n "$ip" ]; then
    sp=$(curl -s -m 25 -o /dev/null -w "%{speed_download}" --socks5-hostname 127.0.0.1:$p "https://speed.cloudflare.com/__down?bytes=10000000")
    mbit=$(echo "${sp:-0}" | awk '{ if ($1 > 0) printf "%.0f", $1*8/1000000; else print "-" }')
    read -r ytc ytt < <(curl -s -m 15 -o /dev/null -w "%{http_code} %{time_total}" --socks5-hostname 127.0.0.1:$p https://www.youtube.com/)
  fi
  printf '%s\t%s\t%s\t%s\t%s\t%s\t%s\t%s\t%s\n' "$name" "$title" "$hp" "$tcp" "${pg:-?}" "$ip" "$mbit" "${ytc:--}" "${ytt:--}" >> "$W/results.tsv"
done < "$W/names.tsv"
kill "$XP" 2>/dev/null; XP=

# состояние хаба: сервисы \t диск \t свободная память МБ \t код сайта
svc=$(systemctl is-active xray nginx php8.3-fpm | paste -sd" ")
disk=$(df -h / | tail -1 | awk '{print $5}')
mem=$(free -m | awk 'NR==2{print $7}')
site=$(curl -s -o /dev/null -m 15 -w '%{http_code}' https://nadezhda.space/)
printf '%s\t%s\t%s\t%s\n' "$svc" "$disk" "$mem" "$site" > "$W/hub.tsv"
sudo chmod -R a+r "$W"

sudo -u www-data php "$S/report.php" "$W" "${1:-}"
