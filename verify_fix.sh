#!/usr/bin/env bash
# verify_fix.sh -- proves the SAME exploit FAILS against the fixed app, while
# legitimate uploads still work, and the CSRF defence rejects token-less posts.
set -euo pipefail
cd "$(dirname "$0")"

PY=python
command -v python >/dev/null 2>&1 || PY=python3

echo "=== [1/4] Build & start the FIXED app (port 8081) ==="
docker compose up -d --build fixed

echo "=== [2/4] Make sure a flag exists (shared with the vuln app) ==="
# MSYS_NO_PATHCONV stops Git Bash rewriting the container path /seed.php.
MSYS_NO_PATHCONV=1 docker compose exec -T fixed php /seed.php

echo "=== [3/4] Wait for the app to answer on http://127.0.0.1:8081 ==="
for i in $(seq 1 60); do
  if curl -fs -o /dev/null "http://127.0.0.1:8081/"; then echo "    up."; break; fi
  sleep 1
done

echo "=== [4/4] Run the three checks ==="
echo "--- (a) the web-shell attack must FAIL ---"
"$PY" exploit.py http://127.0.0.1:8081            | tee evidence/fix_attack_output.txt
echo "--- (b) a genuine image upload must SUCCEED ---"
"$PY" exploit.py http://127.0.0.1:8081 --legit    | tee evidence/fix_legit_output.txt
echo "--- (c) an upload with no CSRF token must be REJECTED ---"
"$PY" exploit.py http://127.0.0.1:8081 --no-token | tee evidence/fix_csrf_output.txt

echo
ok=1
grep -q "RESULT: NO_FLAG"   evidence/fix_attack_output.txt || { echo "[FAIL] attack was not blocked"; ok=0; }
grep -q "RESULT: LEGIT_OK"  evidence/fix_legit_output.txt  || { echo "[FAIL] legit upload did not work"; ok=0; }
grep -q "REJECTED"          evidence/fix_csrf_output.txt   || { echo "[FAIL] CSRF defence did not trigger"; ok=0; }

if [ "$ok" -eq 1 ]; then
  echo "[PASS] Fixed app: exploit blocked, real uploads work, CSRF enforced."
  echo "       Evidence saved to evidence/fix_*.txt"
  exit 0
else
  echo "[FAIL] See evidence/fix_*.txt"
  exit 1
fi
