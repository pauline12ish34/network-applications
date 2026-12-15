# Web Security Lab 1 — Vulnerable File Upload (avatar)

COE4165 Network Applications. A tiny PHP/Apache web app with an intentionally
vulnerable avatar-upload endpoint, an exploit that steals a per-instance flag,
a fixed version, and scripts that prove both.

- **Student ID used in the flag:** `223012561`
- **Flag format:** `FLAG-223012561-<random>`
- **Stack:** PHP 8.2 + Apache, in Docker (matches the course PHP + Docker labs).
- **Ports:** vulnerable app = **8080**, fixed app = **8081**.

## Layout

```
web-security-lab/
├─ docker-compose.yml          two services: vuln (8080), fixed (8081)
├─ seed.php                    creates the unique flag in /flag (outside web root)
├─ exploit.py                  attacker script (Python stdlib only)
├─ verify_exploit.sh           proves the exploit works on the vulnerable app
├─ verify_fix.sh               proves it fails on the fixed app + real uploads work
├─ verify_crud.sh              proves the CRUD admin-takeover chain (Scenario B)
├─ attack-samples/             ready-to-upload payloads (xss.svg, steal-cookie.svg)
├─ vulnerable/
│  ├─ Dockerfile
│  └─ src/vulnerable_upload.php  (+ index.php, uploads/)
├─ fixed/
│  ├─ Dockerfile
│  └─ src/fixed_upload.php       (+ download.php, index.php)
├─ crud/                       Scenario B: victim app (login + admin dashboard)
│  ├─ Dockerfile
│  └─ src/  (index, profile, admin, auth, db .php + uploads/)
├─ attacker/                   mallory's own server (collector + loot dashboard)
│  ├─ Dockerfile
│  └─ src/  (index.php = loot view, steal.php = collector)
├─ storage/                    the flag lives here on the host (mounted to /flag)
└─ evidence/                   script output + your screenshots go here
```

## Prerequisites

- **Docker Desktop running** (the engine must be started).
- Python 3 and `curl` on your PATH (both already present on this machine).
- Run the shell scripts from **Git Bash** on Windows.

## Run it

### 1. Seed the flag and start the vulnerable app
```bash
cd web-security-lab
docker compose up -d --build vuln
docker compose exec -T vuln php /seed.php     # prints FLAG-223012561-xxxxxxxx
```

### 2. Exploit it (one command)
```bash
bash verify_exploit.sh
```
This builds/starts the app, seeds the flag, runs `exploit.py`, and saves the
terminal output to `evidence/exploit_output.txt`. Expect `[PASS]`.

You can also run the attack by hand:
```bash
python exploit.py http://127.0.0.1:8080
```

### 3. Prove the fix
```bash
bash verify_fix.sh
```
Builds/starts the fixed app on 8081 and runs three checks:
(a) the web-shell attack is blocked, (b) a genuine image still uploads,
(c) an upload with no CSRF token is rejected. Expect `[PASS]`.

### 4. Open the apps in a browser (optional)
- Vulnerable: http://127.0.0.1:8080/
- Fixed:      http://127.0.0.1:8081/

### 5. Stop everything
```bash
docker compose down
```

## Bonus exploit: SVG stored XSS (browser-only)

The web-shell above needs a forged header, so it is run from the command line.
A second, different vulnerability can be shown entirely in the browser: an SVG.
An SVG is XML and can contain `<script>`, and the browser labels it
`image/svg+xml`, which the vulnerable app accepts.

Steps (no command line):
1. Open http://127.0.0.1:8080 and upload `attack-samples/xss.svg`. It is accepted.
2. Click the `uploads/xss.svg` link. The script runs and an alert shows the
   site's origin plus the `demo_auth` cookie — proof of stored XSS and that the
   cookie is stealable because it was set **without** HttpOnly.
3. Open http://127.0.0.1:8081 and upload the same file → `REJECTED` (the fixed
   app disallows SVG and re-encodes images; its cookies are HttpOnly).

CLI evidence of the same thing:
```bash
python exploit.py http://127.0.0.1:8080 --svg   # RESULT: XSS_STORED
python exploit.py http://127.0.0.1:8081 --svg   # RESULT: XSS_BLOCKED
```

This proves **XSS** (OWASP A7), which is a browser-side attack: it steals
cookies/session, not the server-side flag. The web-shell is what reads the flag.

## Scenario B: CRUD app — normal user takes over the admin (Path 2)

A fuller, browser-friendly version of the privilege-escalation story, on its own
app at **http://127.0.0.1:8082** (`crud/`). It has login, a normal-user profile
with avatar upload, and an **admin-only dashboard** (CRUD over users) that
previews each user's avatar.

Seeded accounts: `admin / admin123` (admin) and `mallory / mallory123` (a normal
user — the attacker).

Two machines are modelled: the **victim app** at http://127.0.0.1:8082 and
**mallory's own server** at http://127.0.0.1:8090 (separate container). The
cookie is stolen *across* origins, exactly like a real attack. (To use a real
second computer, change the address in `attack-samples/steal-cookie.svg` to that
machine's IP/domain — nothing else changes.)

**The attack (all in the browser):**
1. **As the attacker** — log in as `mallory`, go to the profile, and upload
   `attack-samples/steal-cookie.svg` as your avatar. (It's an SVG that carries a
   script; the app accepts it because it's labelled `image/svg+xml`.) The script
   is set to send cookies to mallory's server, `http://127.0.0.1:8090`.
2. **As the attacker** — open mallory's loot dashboard at http://127.0.0.1:8090
   and leave it open (it auto-refreshes). Empty for now.
3. **As the admin** — in a separate browser/incognito window, log in as `admin`
   and open the dashboard. It previews mallory's avatar in an `<iframe>`, so the
   SVG's script runs **in the admin's session** and sends the admin's cookie to
   mallory's server.
4. **As the attacker** — watch the admin's `PHPSESSID` appear on the loot
   dashboard. Copy it, set it as your cookie (DevTools ▸ Application ▸ Cookies on
   127.0.0.1:8082), and open `admin.php` — you are now in the **admin dashboard**
   as a normal user. Account takeover.

**Why it works:** the session cookie is set without `HttpOnly` (so JavaScript
can read it), the app stores and serves an SVG from the web root, and the
dashboard renders untrusted avatars inline. OWASP **A7 XSS** → **A5 Broken
Access Control**; this is the session-hijacking chain from the slides.

**Check it without a browser:**
```bash
bash verify_crud.sh    # normal user 403, admin 200, cookie not HttpOnly,
                       # stolen session -> admin access -> [PASS]
```

**The fixes** (same ideas as `fixed_upload.php`): set the session cookie
`HttpOnly`; reject/`re-encode` SVG so it can never carry script; never render
untrusted uploads inline (serve as a download with `nosniff`); and output-encode
everything shown on the dashboard.

## Note on image re-encoding (GD)

The fixed image installs PHP's GD extension so FIX 5 re-encodes every upload
(throwing away embedded scripts, EXIF and polyglot tricks). `fixed_upload.php`
detects GD automatically; even without it, the extension allowlist, magic-byte
(`fileinfo`) check, and storage outside the web root still block the exploit.

## Evidence to submit

- A terminal screenshot showing the captured `FLAG-223012561-...` (from step 2).
- `evidence/exploit_output.txt` (exploit request/response).
- `evidence/fix_attack_output.txt`, `fix_legit_output.txt`, `fix_csrf_output.txt`.
- Browser screenshot of the SVG XSS alert (bonus), showing the `demo_auth` cookie.
- Apache log snippet, e.g.:
  ```bash
  docker compose logs vuln | grep -Ei "uploads/shell.php|POST / "
  ```

## What is wrong, and what was fixed

See `REMEDIATION_REPORT.md`. In short, the vulnerable app (1) trusts the
client-supplied Content-Type and (2) saves the upload into the web root under
its original name, so a `.php` file is executed by Apache. The fixed app uses
an extension allowlist, magic-byte checking, image re-encoding, random names,
storage outside the web root, a controlled download endpoint, a CSRF token, and
an HttpOnly session cookie.
