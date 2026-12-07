#!/usr/bin/env bash
# Fail closed until every required CI check for SHA has conclusion=success.
# Used by the Deploy workflow so images cannot ship without the quality pipeline.
set -euo pipefail

SHA="${SHA:-${GITHUB_SHA:-}}"
REPO="${GITHUB_REPOSITORY:-}"
TIMEOUT="${REQUIRE_CI_TIMEOUT_SECS:-2400}"
POLL="${REQUIRE_CI_POLL_SECS:-15}"

REQUIRED=(
  "PHP (pint, phpstan, pest)"
  "JS (lint, typecheck, build, test)"
  "E2E (Playwright)"
  "Docker compose config"
)

if [[ "${1:-}" == "--print-required" ]]; then
  printf '%s\n' "${REQUIRED[@]}"
  exit 0
fi

if [[ -z "${SHA}" || -z "${REPO}" ]]; then
  echo "require-ci: SHA and GITHUB_REPOSITORY are required" >&2
  exit 1
fi

if ! command -v gh >/dev/null 2>&1; then
  echo "require-ci: gh is required" >&2
  exit 1
fi

DEADLINE=$((SECONDS + TIMEOUT))
payload_file="$(mktemp)"
state_file="$(mktemp)"
trap 'rm -f "${payload_file}" "${state_file}"' EXIT

echo "require-ci: waiting for CI on ${REPO}@${SHA}"

while (( SECONDS < DEADLINE )); do

  gh api "repos/${REPO}/commits/${SHA}/check-runs?per_page=100" > "${payload_file}"

  python3 - "${payload_file}" "${state_file}" <<'PY'
import json
import re
import sys

required = [
    "PHP (pint, phpstan, pest)",
    "JS (lint, typecheck, build, test)",
    "E2E (Playwright)",
    "Docker compose config",
]
with open(sys.argv[1], encoding="utf-8") as handle:
    payload = json.load(handle)

latest = {}
for run in payload.get("check_runs", []):
    name = run.get("name") or ""
    if name not in required:
        continue
    previous = latest.get(name)
    started = run.get("started_at") or ""
    if previous is None or started >= (previous.get("started_at") or ""):
        latest[name] = run

failures = re.compile(
    r"^(failure|cancelled|canceled|timed_out|action_required|startup_failure|stale|skipped|neutral)$"
)

pending = []
failed = []
passed = []
for name in required:
    run = latest.get(name)
    if run is None:
        pending.append(f"{name}=missing")
        continue
    status = run.get("status") or "unknown"
    conclusion = run.get("conclusion") or ""
    if status != "completed":
        pending.append(f"{name}={status}")
        continue
    if conclusion == "success":
        passed.append(name)
        continue
    if failures.match(conclusion):
        failed.append(f"{name}={conclusion}")
        continue
    pending.append(f"{name}={conclusion or status}")

with open(sys.argv[2], "w", encoding="utf-8") as handle:
    json.dump(
        {
            "pending": pending,
            "failed": failed,
            "passed_count": len(passed),
            "required_count": len(required),
        },
        handle,
    )
PY

  pending="$(python3 -c 'import json,sys; print(" | ".join(json.load(open(sys.argv[1]))["pending"]))' "${state_file}")"
  failed="$(python3 -c 'import json,sys; print(" | ".join(json.load(open(sys.argv[1]))["failed"]))' "${state_file}")"
  passed_count="$(python3 -c 'import json,sys; print(json.load(open(sys.argv[1]))["passed_count"])' "${state_file}")"
  required_count="$(python3 -c 'import json,sys; print(json.load(open(sys.argv[1]))["required_count"])' "${state_file}")"

  if [[ -n "${failed}" ]]; then
    echo "require-ci: CI failed for this commit: ${failed}" >&2
    exit 1
  fi

  if [[ "${passed_count}" == "${required_count}" ]]; then
    echo "require-ci: all required CI checks succeeded"
    exit 0
  fi

  echo "require-ci: waiting (${pending})"
  sleep "${POLL}"
done

echo "require-ci: timed out waiting for CI on ${SHA}" >&2
exit 1
