#!/bin/sh
set -eu
cd "$(dirname "$0")"
case ${1:-3} in
    3) root=.sandbox/web ;;
    2) root=.sandbox/legacy ;;
    *) echo 'Use ./sandbox.sh 2 or ./sandbox.sh 3' >&2; exit 1 ;;
esac
test -f "$root/config.core.php"
php_bin=${PHP_BIN:-php83}
command -v "$php_bin" >/dev/null
if [ "$(docker inspect -f '{{.State.Running}}' pd-cms-modx)" = false ]; then
    docker start pd-cms-modx
    trap 'docker stop pd-cms-modx >/dev/null' EXIT
fi
for i in $(seq 1 30); do
    if docker exec pd-cms-modx healthcheck.sh --connect --innodb_initialized; then
        "$php_bin" -S 127.0.0.1:18692 -t "$root"
        exit
    fi
    sleep 1
done
exit 1
