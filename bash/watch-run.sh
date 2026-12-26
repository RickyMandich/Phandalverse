#!/bin/bash
# Segue i workflow di GitHub Actions lanciati dall'ultimo commit: mostra l'avanzamento di job e step
# e, appena un job finisce, stampa il suo log. Ctrl+C interrompe solo la visualizzazione, non il deploy.
# Uso: bash bash/watch-run.sh   (lo lancia da solo bash/all.sh dopo il push). Serve gh con "gh auth login".

cd "$(dirname "$(readlink -f "$0")")/.." || exit 1

command -v gh >/dev/null 2>&1 || { echo "gh non è installato: non posso seguire il workflow."; exit 0; }
gh api "repos/{owner}/{repo}" >/dev/null 2>&1 || { echo "gh non riesce a leggere la repo (gh auth login?): non posso seguire il workflow."; exit 0; }

sha="$(git rev-parse HEAD)"
if [[ "$(git rev-parse '@{upstream}' 2>/dev/null)" != "$sha" ]]; then
    echo "L'ultimo commit non risulta pushato: nessun workflow da seguire." >&2
    exit 1
fi

runs() {
    gh api "repos/{owner}/{repo}/actions/runs?head_sha=$sha" --jq '.workflow_runs[] | [.id, .status, .conclusion // "-", .name, .html_url] | @tsv'
}

echo "Attendo il workflow del commit ${sha:0:7}..."
list=""
for _ in $(seq 10); do
    list="$(runs)"
    [[ -n "$list" ]] && break
    sleep 3
done
if [[ -z "$list" ]]; then
    echo "Nessun workflow per questo commit (branch senza deploy, o modificati solo file .md)."
    exit 0
fi
cut -f4,5 <<<"$list"

declare -A seen done_jobs
failed=0
while true; do
    list="$(runs)"
    pending=0
    while IFS=$'\t' read -r run status _; do
        [[ -n "$run" ]] || continue
        [[ "$status" == "completed" ]] || pending=1

        while IFS=$'\t' read -r job name jstatus conclusion step; do
            [[ -n "$job" && -z "${done_jobs[$job]}" ]] || continue
            if [[ "$jstatus" == "completed" ]]; then
                done_jobs[$job]=1
                [[ "$conclusion" == "success" || "$conclusion" == "skipped" ]] || failed=1
                printf '\n========== log del job %s (%s) ==========\n' "$name" "$conclusion"
                if [[ "$conclusion" != "skipped" ]]; then
                    # il log può comparire qualche secondo dopo la fine del job
                    for _ in 1 2 3 4 5; do
                        log="$(gh api "repos/{owner}/{repo}/actions/jobs/$job/logs" 2>/dev/null)" && break
                        log="(log non ancora disponibile: apri il link qui sopra)"
                        sleep 3
                    done
                    sed -E 's/^\xEF\xBB\xBF//; s/^[0-9-]+T[0-9:.]+Z //' <<<"$log"
                fi
                printf '========== fine %s ==========\n\n' "$name"
            elif [[ "$jstatus $step" != "${seen[$job]}" ]]; then
                seen[$job]="$jstatus $step"
                echo "$(date +%H:%M:%S)  $name: ${step:-in attesa}"
            fi
        done < <(gh api "repos/{owner}/{repo}/actions/runs/$run/jobs" \
            --jq '.jobs[] | [.id, .name, .status, .conclusion // "-", ([.steps[]? | select(.status == "in_progress") | .name] | first // "")] | @tsv')
    done <<<"$list"

    [[ $pending -eq 0 ]] && break
    sleep 5
done

runs | cut -f3,4 | while IFS=$'\t' read -r conclusion name; do echo "$name: $conclusion"; done
# l'esito finale si legge dai run
runs | cut -f3 | grep -qvE '^(success|skipped)$' && failed=1
exit $failed
