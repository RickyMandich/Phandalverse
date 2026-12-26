#!/bin/bash
# Decide se dopo i test servono build e deploy: scrive deploy=true|false in $GITHUB_OUTPUT.
# Niente deploy se, rispetto all'ultimo commit davvero arrivato sul sito, sono cambiati solo file che non lo
# modificano: documenti (.md), script in bash/*.sh, .github/ e il numero di versione in .env-overrides.
# Nel dubbio fa il deploy. Per forzarlo: Actions → workflow di deploy → "Run workflow".
set -uo pipefail

decide() {
    echo "deploy=$1" >> "$GITHUB_OUTPUT"
    echo "$2"
    [[ "$1" == "false" ]] && bash "$(dirname "$0")/notify.sh" "⏭️ nessun deploy: $2"
    exit 0
}

[[ "$GITHUB_EVENT_NAME" == "workflow_dispatch" ]] && decide true "avvio manuale."
[[ "${GITHUB_RUN_ATTEMPT:-1}" != "1" ]] && decide true "workflow rilanciato."

workflow="${GITHUB_WORKFLOW_REF%@*}"
workflow="${workflow##*/}"

# Si confronta con l'ultimo run in cui il job "deploy" è riuscito, non con il push precedente:
# così le modifiche di un deploy fallito o annullato non vengono dimenticate.
base=""
while read -r run sha; do
    [[ -n "$run" ]] || continue
    deployed="$(gh api "repos/$GITHUB_REPOSITORY/actions/runs/$run/jobs" \
        --jq '[.jobs[] | select(.name == "deploy" and .conclusion == "success")] | length')"
    if [[ "$deployed" == "1" ]]; then
        base="$sha"
        break
    fi
done < <(gh api "repos/$GITHUB_REPOSITORY/actions/workflows/$workflow/runs?branch=$GITHUB_REF_NAME&status=success&per_page=30" \
    --jq '.workflow_runs[] | "\(.id) \(.head_sha)"')

[[ -n "$base" ]] && git cat-file -e "$base^{commit}" 2>/dev/null || decide true "ultimo deploy non trovato."

files="$(git -c core.quotePath=false diff --name-only --no-renames "$base" HEAD)" || decide true "confronto non riuscito."
while IFS= read -r file; do
    case "$file" in
        "" | *.md | bash/*.sh | .github/*) ;;
        .env-overrides)
            # solo il numero di versione (alzato da bash/all.sh) non basta per un deploy
            if git diff -U0 "$base" HEAD -- .env-overrides | grep -E '^[-+]' | grep -vE '^(\+\+\+|---)' |
                grep -qvE '^[-+]APP_VERSION'; then
                decide true "cambiato .env-overrides."
            fi
            ;;
        *) decide true "cambiato $file." ;;
    esac
done <<<"$files"

decide false "cambiati solo script, workflow o documenti."
