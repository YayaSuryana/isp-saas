#!/bin/sh
# Menjalankan tiga layanan GenieACS dalam satu kontainer: CWMP (7547, dihubungi
# perangkat), NBI (7557, dipakai aplikasi), FS (7567, berkas firmware).
# UI GenieACS tidak dijalankan; tampilan ada di aplikasi ini.
# Kontainer berhenti bila salah satu layanan berhenti, supaya restart policy bekerja.
set -eu

genieacs-cwmp &
genieacs-nbi &
genieacs-fs &

wait -n 2>/dev/null || wait
exit 1
