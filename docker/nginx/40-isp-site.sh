#!/bin/sh
# Memilih konfigurasi situs saat container nginx mulai: HTTP saja, atau HTTPS bila NGINX_HTTPS=true.
set -eu

target=/etc/nginx/conf.d/default.conf

if [ "${NGINX_HTTPS:-false}" = "true" ]; then
    for file in fullchain.pem privkey.pem; do
        if [ ! -f "/etc/nginx/certs/$file" ]; then
            echo "NGINX_HTTPS=true, tetapi docker/nginx/certs/$file tidak ada. Taruh sertifikat di sana atau set NGINX_HTTPS=false." >&2
            exit 1
        fi
    done

    https_port="${WEB_HTTPS_PORT:-443}"
    if [ "$https_port" = "443" ]; then
        sed 's/:__HTTPS_PORT__//' /etc/nginx/isp/https.conf > "$target"
    else
        sed "s/__HTTPS_PORT__/$https_port/" /etc/nginx/isp/https.conf > "$target"
    fi
    echo "isp: HTTPS aktif (port host $https_port)"
else
    cp /etc/nginx/isp/http.conf "$target"
    echo "isp: HTTP saja"
fi
