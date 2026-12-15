# Remediation Report — Vulnerable Avatar Upload

**Course:** COE4165 Network Applications — Web Security Lab 1
**Student ID:** 223012561
**Flag:** `FLAG-223012561-<random>` (generated per instance by `seed.php`)

---

## 1. Summary

A profile-picture (avatar) upload feature was built with two deliberate flaws.
A registered, non-admin user can upload a PHP file disguised as an image; the
server stores it inside the web root and Apache executes it on the next
request. That remote code execution lets the attacker read a secret flag held
outside the web root — data the user should never reach. After remediation the
same attack is blocked, while legitimate image uploads still work.

| | |
|---|---|
| Feature | Avatar (profile picture) upload |
| Attacker | Any ordinary authenticated user |
| Capability | Submit a multipart file-upload request |
| Goal | Execute code on the server and read `/flag/secret.flag` |
| Impact | Remote code execution → full server/data compromise |

OWASP Top 10 (2017, as covered in class) categories touched: **A1 Injection**,
**A6 Security Misconfiguration**, **A5 Broken Access Control**,
**A3 Sensitive Data Exposure**, **A7 Cross-Site Scripting**,
**A10 Insufficient Logging & Monitoring**.

A second, browser-only weakness is also demonstrated: an uploaded SVG carrying
`<script>` (stored XSS). Because the app accepts `image/svg+xml` and stores the
file in the web root, opening it runs attacker JavaScript in the site's origin,
which can read the `demo_auth` cookie — set without HttpOnly. XSS is a
browser-side attack, so it steals cookies/session rather than the server-side
flag; the web-shell is what reads the flag.

## 2. Exploit steps and evidence

1. Open the vulnerable app at `http://127.0.0.1:8080/`.
2. POST a file named `shell.php` with body
   `<?php echo @file_get_contents('/flag/secret.flag'); ?>` and header
   `Content-Type: image/png`.
3. The app accepts it (the MIME header says "image") and saves it as
   `uploads/shell.php` inside the web root.
4. GET `http://127.0.0.1:8080/uploads/shell.php`. Apache runs the PHP and
   returns the flag.

Reproduce: `bash verify_exploit.sh` (or `python exploit.py http://127.0.0.1:8080`).
Output is saved to `evidence/exploit_output.txt`; the captured flag appears on
the `FLAG CAPTURED:` line. An Apache access-log line for
`POST /` followed by `GET /uploads/shell.php 200` corroborates it.

## 3. Root cause

Two independent mistakes combine into code execution:

- **Trusting attacker-controlled input for a security decision.** The check
  `strpos($_FILES['avatar']['type'], 'image/') === 0` reads the Content-Type
  from the client's own request. The attacker sets it freely, so it is not
  evidence of anything. *(A1 Injection — the "image" is actually code.)*
- **Executable upload directory + attacker-chosen filename.** Files are written
  to `uploads/` under the web root using `basename($_FILES['avatar']['name'])`,
  so `shell.php` keeps its `.php` extension in a directory Apache will execute.
  *(A6 Security Misconfiguration.)*

Because the flag sits outside the web root, only code *running on the server*
can read it — which is exactly what the upload grants. A normal user thereby
reaches admin-only data *(A5 / A3)*.

## 4. The fix and why it works

All fixes are in `fixed/src/fixed_upload.php` and `download.php`, each commented
with a `FIX n` tag. Mapped to the lecture "prevention" slides:

| # | Fix | Why it defeats the attack | Note slide |
|---|-----|---------------------------|------------|
| 1 | CSRF token, session-bound, checked with `hash_equals` | A forged cross-site upload has no valid token | CSRF prevention |
| 2 | 2 MB size limit | Caps resource-exhaustion abuse | — |
| 3 | Extension **allowlist** (`png/jpg/jpeg/gif/webp`) | `.php`, `.phtml`, `.svg` are refused outright | Whitelist validation |
| 4 | Real MIME via `finfo` (magic bytes), not the header | The forged `image/png` label is ignored | Input validation |
| 5 | **Re-encode** the image through GD | Rebuilds pixels only; embedded PHP, EXIF and SVG script are discarded | XSS prevention (validation) |
| 6 | Random filename + server-set `.png` | Attacker never controls the stored name/extension | — |
| 7 | Store in `/var/uploads`, **outside** the web root | Nothing uploaded is directly requestable or executable | A6 Misconfiguration |
| 8 | Serve via `download.php` with `nosniff` + `Content-Disposition` + CSP | Browser treats the file as inert data, not code | XSS prevention (encoding) |
| 9 | Session cookie `HttpOnly` + `Secure` + `SameSite` | Script cannot steal the session if any XSS slips through | HttpOnly slides |
| 10 | SVG disallowed (allowlist) + re-encode to PNG | Removes the stored-XSS vector entirely; an SVG is never stored or served | XSS prevention |

Even if one layer failed, another stops the attack: the extension check, the
magic-byte check, and the re-encode each independently reject `shell.php`, and
storing outside the web root means an executable file could not run anyway.
This is defence in depth.

Proof: `bash verify_fix.sh` — the web-shell attack returns `NO_FLAG`, a genuine
PNG returns `LEGIT_OK`, and a token-less upload is `REJECTED`.

## 5. Three hardening recommendations

1. **Security headers and cookie flags everywhere.** Send
   `Content-Security-Policy`, `X-Content-Type-Options: nosniff`, and
   `X-Frame-Options: DENY`, and set every session cookie `HttpOnly; Secure;
   SameSite=Strict`. Serve the whole site over **HTTPS/TLS** (Chapter VI) so
   uploads and session cookies cannot be read or altered in transit.
2. **Strict storage policy.** Keep all user uploads outside the web root (or in
   object storage), always with random names and a server-decided extension,
   never executable, behind a controlled download endpoint. Disable script
   handlers for any upload path as a backstop (e.g. `php_admin_flag engine off`).
3. **Logging and monitoring (OWASP A10).** Log every upload with user, source
   IP, original name, detected MIME, stored name and the accept/reject decision,
   and alert on repeated rejections or requests for `.php` inside an upload path,
   so an attack in progress is visible.
