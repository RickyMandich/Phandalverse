#!/bin/bash
# Notifica Telegram dai job di GitHub Actions. Uso: bash .github/notify.sh "testo"
# Servono i secret TELEGRAM_BOT_TOKEN e TELEGRAM_CHAT_ID: se mancano non fa nulla.
# Non fa mai fallire il job.
if [[ -z "${TELEGRAM_BOT_TOKEN:-}" || -z "${TELEGRAM_CHAT_ID:-}" ]]; then
    echo "Telegram non configurato: notifica saltata."
    exit 0
fi

text="$1
repo: ${GITHUB_REPOSITORY#*/} (${GITHUB_REF_NAME}, ${GITHUB_SHA:0:7})
${GITHUB_SERVER_URL}/${GITHUB_REPOSITORY}/actions/runs/${GITHUB_RUN_ID}"

curl -sS --max-time 10 -o /dev/null "https://api.telegram.org/bot${TELEGRAM_BOT_TOKEN}/sendMessage" \
    --data-urlencode "chat_id=${TELEGRAM_CHAT_ID}" \
    --data-urlencode "text=${text}" || echo "Notifica Telegram non riuscita."
exit 0
