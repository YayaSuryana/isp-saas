# GenieACS 1.2 dari paket npm resmi (keputusan ACS-A). Tidak ada image resmi
# dari proyek GenieACS; versi dikunci agar perilaku NBI tidak berubah diam-diam.
FROM node:22-bookworm-slim

ARG GENIEACS_VERSION=1.2.16

RUN npm install --global --omit=dev "genieacs@${GENIEACS_VERSION}" \
    && npm cache clean --force \
    && mkdir -p /opt/genieacs/ext \
    && chown -R node:node /opt/genieacs

COPY start.sh /usr/local/bin/genieacs-start
RUN chmod 0755 /usr/local/bin/genieacs-start

USER node
ENV GENIEACS_EXT_DIR=/opt/genieacs/ext \
    NODE_OPTIONS=--max-old-space-size=160

EXPOSE 7547 7557 7567
CMD ["genieacs-start"]
