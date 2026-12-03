#!/usr/bin/env bash
# FoundIt E2E test — runs against http://127.0.0.1:8080
# Tests: signup -> login -> post found item (photo) -> wrong claim ->
# right claim -> owner approve (auto-reject) -> admin hand-over -> CSV.
set -u
BASE="${FOUNDIT_URL:-http://127.0.0.1:8080}"
T=/tmp/foundit_e2e
rm -rf "$T"; mkdir -p "$T"
step() { echo; echo "=== $1 ==="; }
pass() { echo "PASS: $1"; }
fail() { echo "FAIL: $1"; FAILED=1; }
FAILED=0

get_csrf() { # $1 = cookie jar
   curl -s -c "$1" -b "$1" "$BASE/index.php" | grep -oE 'name="csrf-token" content="[a-f0-9]{64}"' | grep -oE '[a-f0-9]{64}'
}

post_form() { # jar, url, fields...  (returns body; http code in $T/code)
  local jar="$1" url="$2"; shift 2
  curl -s -c "$jar" -b "$jar" -o "$T/out.html" -w "%{http_code}" "$url" "$@"
}

step "1. signup new user (QA Tester)"
CSRF=$(get_csrf "$T/qa.jar")
code=$(post_form "$T/qa.jar" "$BASE/signup.php" \
  --data-urlencode "csrf_token=$CSRF" \
  --data-urlencode "name=QA Tester" \
  --data-urlencode "email=qa@campus.edu" \
  --data-urlencode "password=QaPass@123" \
  --data-urlencode "password_confirm=QaPass@123")
[ "$code" = "302" ] && pass "signup redirect (302)" || { fail "signup got $code"; grep -oE 'invalid-feedback d-block">[^<]+' "$T/out.html" | head -3; }
# account may already exist from a previous run — make sure we have a session
CSRF=$(get_csrf "$T/qa.jar")
curl -s -c "$T/qa.jar" -b "$T/qa.jar" -o /dev/null "$BASE/login.php"   --data-urlencode "csrf_token=$CSRF"   --data-urlencode "email=qa@campus.edu"   --data-urlencode "password=QaPass@123"

step "2. login as seeded student"
CSRF=$(get_csrf "$T/stu.jar")
code=$(post_form "$T/stu.jar" "$BASE/login.php" \
  --data-urlencode "csrf_token=$CSRF" \
  --data-urlencode "email=student@campus.edu" \
  --data-urlencode "password=Student@123")
[ "$code" = "302" ] && pass "login redirect (302)" || fail "login got $code"
# confirm session works
curl -s -c "$T/stu.jar" -b "$T/stu.jar" "$BASE/my-items.php" | grep -q "My items" && pass "my-items accessible" || fail "my-items blocked"

step "3. student posts a FOUND item with photo"
printf 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==' | base64 -d > "$T/photo.png" 2>/dev/null || /c/Users/sahaa/.zcode-tools/php-8.4/php.exe -r "file_put_contents('$T/photo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));"
CSRF=$(curl -s -c "$T/stu.jar" -b "$T/stu.jar" "$BASE/post-item.php" | grep -oE 'name="csrf-token" content="[a-f0-9]{64}"' | grep -oE '[a-f0-9]{64}')
code=$(curl -s -c "$T/stu.jar" -b "$T/stu.jar" -o "$T/out.html" -w "%{http_code}" \
  -F "csrf_token=$CSRF" \
  -F "type=found" \
  -F "title=Silver wristwatch with leather band" \
  -F "category_id=8" \
  -F "description=A silver wristwatch with a brown leather band, found near the fountain." \
  -F "location=Main fountain" \
  -F "item_date=2026-11-18" \
  -F "photo=@$(cygpath -m "$T/photo.png");type=image/png" \
  -F "proof_question=What shape is the watch face?" \
  -F "proof_answer=round" \
  "$BASE/post-item.php")
[ "$code" = "302" ] && pass "post item redirect (302)" || { fail "post item got $code"; grep -oE 'invalid-feedback d-block">[^<]+' "$T/out.html" | head -3; }
LOC=$(curl -s -D - -o /dev/null -c "$T/stu.jar" -b "$T/stu.jar" "$BASE/my-items.php" | grep -i '^location' )
ITEM_URL=$(curl -s -c "$T/stu.jar" -b "$T/stu.jar" "$BASE/my-items.php" | grep -oE 'item\.php\?id=[0-9]+' | head -1)
ITEM_ID=${ITEM_URL##*id=}
echo "new item id: $ITEM_ID"
[ -n "$ITEM_ID" ] && pass "item visible in my-items" || fail "item not in my-items"

step "4. QA user claims with WRONG answer"
CSRF=$(get_csrf "$T/qa.jar")
curl -s -c "$T/qa.jar" -b "$T/qa.jar" -o "$T/claim1.json" -w "" \
  -X POST "$BASE/api/claims.php" \
  -H "Content-Type: application/json" -H "X-CSRF-Token: $CSRF" \
  -d "{\"item_id\": $ITEM_ID, \"proof_answer\": \"square\", \"message\": \"I think this is mine.\"}"
grep -q '"status":"pending"' "$T/claim1.json" && pass "wrong answer -> pending" || { fail "wrong answer status"; cat "$T/claim1.json"; }

step "5. QA user claims again with RIGHT answer (different item instance? same user blocked)"
grep -q '"You already claimed this item' "$T/claim1.json" >/dev/null 2>&1
# duplicate-claim check: same user must be rejected on same item
CSRF=$(get_csrf "$T/qa.jar")
curl -s -c "$T/qa.jar" -b "$T/qa.jar" -o "$T/claim_dup.json" \
  -X POST "$BASE/api/claims.php" \
  -H "Content-Type: application/json" -H "X-CSRF-Token: $CSRF" \
  -d "{\"item_id\": $ITEM_ID, \"proof_answer\": \"round\", \"message\": \"retry\"}"
grep -q 'already claimed' "$T/claim_dup.json" && pass "duplicate claim blocked" || { fail "duplicate claim not blocked"; cat "$T/claim_dup.json"; }

step "5b. second seeded user claims with RIGHT answer -> verified"
curl -s -c "$T/rafi.jar" -b "$T/rafi.jar" -o /dev/null "$BASE/login.php" \
  --data-urlencode "csrf_token=$(get_csrf "$T/rafi.jar")" \
  --data-urlencode "email=rafi@campus.edu" \
  --data-urlencode "password=Demo@123"
CSRF=$(get_csrf "$T/rafi.jar")
curl -s -c "$T/rafi.jar" -b "$T/rafi.jar" -o "$T/claim2.json" \
  -X POST "$BASE/api/claims.php" \
  -H "Content-Type: application/json" -H "X-CSRF-Token: $CSRF" \
  -d "{\"item_id\": $ITEM_ID, \"proof_answer\": \"  Round  \", \"message\": \"It is round with a scratch.\"}"
grep -q '"status":"verified"' "$T/claim2.json" && pass "normalized right answer -> verified" || { fail "right answer status"; cat "$T/claim2.json"; }

step "6. owner approves the verified claim"
CSRF=$(curl -s -c "$T/stu.jar" -b "$T/stu.jar" "$BASE/item.php?id=$ITEM_ID" | grep -oE 'name="csrf-token" content="[a-f0-9]{64}"' | grep -oE '[a-f0-9]{64}')
CLAIM_ID=$(curl -s -c "$T/stu.jar" -b "$T/stu.jar" "$BASE/item.php?id=$ITEM_ID" | grep -oE 'data-claim-id="[0-9]+"' | grep -oE '[0-9]+' | head -1)
echo "claim id: $CLAIM_ID"
curl -s -c "$T/stu.jar" -b "$T/stu.jar" -o "$T/decide.json" \
  -X POST "$BASE/api/claim-decision.php" \
  -H "Content-Type: application/json" -H "X-CSRF-Token: $CSRF" \
  -d "{\"claim_id\": $CLAIM_ID, \"decision\": \"approve\"}"
grep -q '"ok":true' "$T/decide.json" && pass "approve ok" || { fail "approve failed"; cat "$T/decide.json"; }
curl -s -c "$T/stu.jar" -b "$T/stu.jar" "$BASE/item.php?id=$ITEM_ID" | grep -q 'badge-status-claimed' && pass "item now CLAIMED" || fail "item not claimed"
curl -s -c "$T/stu.jar" -b "$T/stu.jar" "$BASE/item.php?id=$ITEM_ID" | grep -q 'REJECTED' && pass "other claim auto-rejected" || fail "other claim not rejected"

step "7. non-admin cannot hand over; admin can"
CSRF=$(get_csrf "$T/qa.jar")
curl -s -c "$T/qa.jar" -b "$T/qa.jar" -o "$T/hv1.json" \
  -X POST "$BASE/api/handover.php" -H "Content-Type: application/json" -H "X-CSRF-Token: $CSRF" \
  -d "{\"item_id\": $ITEM_ID}"
grep -q 'Admins only' "$T/hv1.json" && pass "handover blocked for student" || { fail "handover not blocked"; cat "$T/hv1.json"; }

step "8. admin login + hand-over"
CSRF=$(get_csrf "$T/adm.jar")
code=$(post_form "$T/adm.jar" "$BASE/login.php" \
  --data-urlencode "csrf_token=$CSRF" \
  --data-urlencode "email=admin@campus.edu" \
  --data-urlencode "password=Admin@123")
[ "$code" = "302" ] && pass "admin login" || fail "admin login got $code"
curl -s -c "$T/adm.jar" -b "$T/adm.jar" "$BASE/admin/index.php" | grep -q "Admin dashboard" && pass "dashboard accessible" || fail "dashboard blocked"
ASSET_HREF=$(curl -s -c "$T/adm.jar" -b "$T/adm.jar" "$BASE/admin/index.php" | grep -oE 'href="[^"]*assets/css/style.css"' | head -1)
echo "$ASSET_HREF" | grep -q 'href="/assets/css/style.css"' && pass "admin asset URLs root-relative (no backslash bug)" || { fail "admin asset URLs malformed: $ASSET_HREF"; }
CSRF=$(curl -s -c "$T/adm.jar" -b "$T/adm.jar" "$BASE/admin/index.php" | grep -oE 'name="csrf-token" content="[a-f0-9]{64}"' | grep -oE '[a-f0-9]{64}')
curl -s -c "$T/adm.jar" -b "$T/adm.jar" -o "$T/hv2.json" \
  -X POST "$BASE/api/handover.php" -H "Content-Type: application/json" -H "X-CSRF-Token: $CSRF" \
  -d "{\"item_id\": $ITEM_ID}"
grep -q '"ok":true' "$T/hv2.json" && pass "handover ok" || { fail "handover failed"; cat "$T/hv2.json"; }
curl -s -c "$T/adm.jar" -b "$T/adm.jar" "$BASE/item.php?id=$ITEM_ID" | grep -q 'badge-status-handed' && pass "item HANDED OVER" || fail "not handed over"

step "9. admin CSV export"
curl -s -c "$T/adm.jar" -b "$T/adm.jar" -o "$T/export.csv" -D "$T/hdrs.txt" "$BASE/api/export-csv.php"
grep -q 'id,type,title,category,location,date,status,owner' "$T/export.csv" && pass "CSV header correct" || fail "CSV header wrong"
[ "$(wc -l < "$T/export.csv")" -ge 14 ] && pass "CSV has all items" || fail "CSV rows missing"
grep -qi 'attachment' "$T/hdrs.txt" && pass "download header present" || fail "no attachment header"

step "10. theme API saves dark mode"
CSRF=$(get_csrf "$T/stu.jar")
curl -s -c "$T/stu.jar" -b "$T/stu.jar" -o "$T/theme.json" \
  -X POST "$BASE/api/theme.php" -H "Content-Type: application/json" -H "X-CSRF-Token: $CSRF" \
  -d '{"theme":"dark"}'
grep -q '"ok":true' "$T/theme.json" && pass "theme saved" || { fail "theme failed"; cat "$T/theme.json"; }
curl -s -c "$T/stu.jar" -b "$T/stu.jar" "$BASE/index.php" | grep -q 'data-bs-theme="dark"' && pass "theme applied server-side" || fail "theme not applied"

step "11. login lockout: 5 bad attempts then block"
rm -f "$T/lock.jar"
for i in 1 2 3 4 5; do
  CSRF=$(get_csrf "$T/lock.jar")
  curl -s -c "$T/lock.jar" -b "$T/lock.jar" -o /dev/null "$BASE/login.php" \
    --data-urlencode "csrf_token=$CSRF" \
    --data-urlencode "email=qa@campus.edu" \
    --data-urlencode "password=wrongpass$i" -L > /dev/null
done
CSRF=$(get_csrf "$T/lock.jar")
curl -s -c "$T/lock.jar" -b "$T/lock.jar" -o "$T/locked.html" "$BASE/login.php" \
  --data-urlencode "csrf_token=$CSRF" \
  --data-urlencode "email=qa@campus.edu" \
  --data-urlencode "password=QaPass@123" -L
grep -q 'Too many failed logins' "$T/locked.html" && pass "lockout after 5 attempts" || fail "no lockout"

step "12. CSRF rejection"
curl -s -o "$T/csrf.json" -b "$T/stu.jar" -X POST "$BASE/api/claims.php" \
  -H "Content-Type: application/json" -d '{"item_id":1,"proof_answer":"x"}'
grep -q 'CSRF' "$T/csrf.json" && pass "missing CSRF rejected" || fail "CSRF not enforced"

step "13. XSS escaping"
curl -s -o "$T/xss.html" "$BASE/browse.php?q=%3Cscript%3Ealert(1)%3C/script%3E"
grep -q '<script>alert(1)' "$T/xss.html" && fail "XSS not escaped!" || pass "search term escaped"

echo
[ "$FAILED" = "0" ] && echo "ALL E2E TESTS PASSED ✔" || echo "SOME TESTS FAILED ✘"
exit $FAILED
