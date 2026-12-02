#!/usr/bin/env bash
#
# Uji FreeRADIUS dengan radclient (S3.4). Jalankan dari root proyek:
#
#   docker compose --profile radius up -d
#   docker compose exec app php artisan db:seed --class=DemoSeeder   # sekali, data demo S2.7
#   scripts/radius/smoke-test.sh
#
# Memeriksa: pengguna aktif diterima, password salah ditolak, pengguna isolir
# mendapat profil isolir, pengguna berhenti ditolak, Accounting Start dan Stop
# membuat satu baris radacct dengan tenant_id terisi trigger.
# Keluar dengan kode 1 bila ada pemeriksaan yang gagal.

set -euo pipefail

passed=0
failed=0

pass() { echo "  LULUS  $1"; passed=$((passed + 1)); }
fail() { echo "  GAGAL  $1"; failed=$((failed + 1)); }

sql() {
    docker compose exec -T postgres sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -tA -F "|" -c "$1"' sh "$1"
}

radius() {
    # $1 = auth|acct, stdin = attributes. Runs inside the freeradius container.
    local port=1812
    [ "$1" = acct ] && port=1813
    docker compose --profile radius exec -T freeradius sh -c "radclient -x -r 1 -t 3 127.0.0.1:$port $1 \"\$RADIUS_LOCAL_SECRET\"" 2>&1 || true
}

service_with_status() {
    sql "SELECT s.username, s.password, s.tenant_id FROM internet_services s WHERE s.status = '$1' ORDER BY s.id LIMIT 1"
}

echo "Sinkron tabel RADIUS"
docker compose exec -T app php artisan radius:sync | sed 's/^/  /'

IFS='|' read -r active_user active_pass active_tenant <<< "$(service_with_status active)"
IFS='|' read -r isolated_user isolated_pass _ <<< "$(service_with_status isolated)"
IFS='|' read -r terminated_user terminated_pass _ <<< "$(service_with_status terminated)"

if [ -z "${active_user:-}" ] || [ -z "${isolated_user:-}" ] || [ -z "${terminated_user:-}" ]; then
    echo "Data demo tidak lengkap. Jalankan: docker compose exec app php artisan db:seed --class=DemoSeeder"
    exit 1
fi

echo "Autentikasi"

reply=$(printf 'User-Name = "%s"\nUser-Password = "%s"\n' "$active_user" "$active_pass" | radius auth)
if grep -q "Received Access-Accept" <<< "$reply"; then pass "pengguna aktif $active_user diterima"; else fail "pengguna aktif $active_user diterima"; echo "$reply"; fi
if grep -q 'Mikrotik-Group = "HF-' <<< "$reply"; then pass "pengguna aktif mendapat profil paketnya"; else fail "pengguna aktif mendapat profil paketnya"; fi

reply=$(printf 'User-Name = "%s"\nUser-Password = "%s"\n' "$active_user" "salah-$active_pass" | radius auth)
if grep -q "Received Access-Reject" <<< "$reply"; then pass "password salah ditolak"; else fail "password salah ditolak"; echo "$reply"; fi

reply=$(printf 'User-Name = "%s"\nUser-Password = "%s"\n' "$isolated_user" "$isolated_pass" | radius auth)
if grep -q "Received Access-Accept" <<< "$reply" && grep -q 'Mikrotik-Group = "isolir"' <<< "$reply" && grep -q 'Mikrotik-Rate-Limit = "256k/256k"' <<< "$reply"; then
    pass "pengguna isolir $isolated_user mendapat profil isolir (isolir, 256k/256k)"
else
    fail "pengguna isolir $isolated_user mendapat profil isolir"; echo "$reply"
fi

reply=$(printf 'User-Name = "%s"\nUser-Password = "%s"\n' "$terminated_user" "$terminated_pass" | radius auth)
if grep -q "Received Access-Reject" <<< "$reply"; then pass "pengguna berhenti $terminated_user ditolak"; else fail "pengguna berhenti $terminated_user ditolak"; echo "$reply"; fi

echo "Accounting"

session="smoke-$(date +%s)-$$"
start=$(printf 'User-Name = "%s"\nAcct-Status-Type = Start\nAcct-Session-Id = "%s"\nNAS-IP-Address = 127.0.0.1\nNAS-Port-Type = Virtual\nFramed-IP-Address = 10.10.9.9\n' "$active_user" "$session" | radius acct)
stop=$(printf 'User-Name = "%s"\nAcct-Status-Type = Stop\nAcct-Session-Id = "%s"\nNAS-IP-Address = 127.0.0.1\nNAS-Port-Type = Virtual\nFramed-IP-Address = 10.10.9.9\nAcct-Session-Time = 120\nAcct-Input-Octets = 1048576\nAcct-Output-Octets = 4194304\nAcct-Terminate-Cause = User-Request\n' "$active_user" "$session" | radius acct)

if grep -q "Received Accounting-Response" <<< "$start" && grep -q "Received Accounting-Response" <<< "$stop"; then pass "Accounting Start dan Stop dijawab"; else fail "Accounting Start dan Stop dijawab"; echo "$start"; echo "$stop"; fi

row=$(sql "SELECT count(*), max(tenant_id), bool_and(acctstoptime IS NOT NULL), max(acctsessiontime) FROM radacct WHERE acctsessionid = '$session'")
IFS='|' read -r rows row_tenant stopped session_time <<< "$row"
if [ "$rows" = 1 ]; then pass "satu baris radacct untuk sesi $session"; else fail "satu baris radacct (ada $rows)"; fi
if [ "$row_tenant" = "$active_tenant" ]; then pass "tenant_id radacct = $row_tenant, diisi trigger"; else fail "tenant_id radacct = '$row_tenant', diharapkan $active_tenant"; fi
if [ "$stopped" = t ] && [ "$session_time" = 120 ]; then pass "sesi ditutup (acctstoptime terisi, 120 detik)"; else fail "sesi ditutup (stop=$stopped, waktu=$session_time)"; fi

echo
echo "Hasil: $passed lulus, $failed gagal"
[ "$failed" -eq 0 ]
