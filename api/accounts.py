"""Vintidia accounts: developers register for the academy; customers have an account with a project.

One person is one account (by email). Who opens what:  build = developer account,  use = owner of an active project.
Passwords are kept as scrypt hashes, sessions as hashes of a random cookie.
"""
import hashlib, hmac, json, os, re, secrets, threading, time
from http.cookies import CookieError, SimpleCookie

import codes

COOKIE, DAYS = 'vintidia_session', 30
QUARTER, HOUR = 900, 3600
EMAIL = codes.VALID['email']
COUNTRY = re.compile(r'[A-Z]{2}')
BUSY = threading.BoundedSemaphore(2)  # scrypt needs 16 MB each time


def tables(c):
    c.execute('''CREATE TABLE IF NOT EXISTS accounts (id INTEGER PRIMARY KEY, email TEXT UNIQUE NOT NULL, first TEXT NOT NULL, last TEXT NOT NULL, country TEXT NOT NULL DEFAULT '',
        city TEXT NOT NULL DEFAULT '', password TEXT NOT NULL, developer INTEGER NOT NULL DEFAULT 0, active INTEGER NOT NULL DEFAULT 1, lang TEXT NOT NULL DEFAULT 'en', added TEXT DEFAULT CURRENT_TIMESTAMP)''')
    c.execute('CREATE TABLE IF NOT EXISTS sessions (hash TEXT PRIMARY KEY, account INTEGER NOT NULL, until REAL NOT NULL)')
    c.execute('CREATE TABLE IF NOT EXISTS attempts (what TEXT NOT NULL, at REAL NOT NULL)')
    have = {r[1] for r in c.execute('PRAGMA table_info(projects)')}
    if 'owner' not in have: c.execute('ALTER TABLE projects ADD COLUMN owner INTEGER')
    if 'status' not in have: c.execute("ALTER TABLE projects ADD COLUMN status TEXT NOT NULL DEFAULT 'active'")


def seal(pw, salt=None):
    salt = salt or secrets.token_bytes(16)
    with BUSY: h = hashlib.scrypt(pw.encode(), salt=salt, n=2 ** 14, r=8, p=1, dklen=32)
    return f'{salt.hex()}${h.hex()}'


def matches(pw, stored): return hmac.compare_digest(seal(pw, bytes.fromhex(stored.split('$')[0])), stored)


NOBODY = seal(secrets.token_hex(8))  # an unknown email takes as long to refuse as a wrong password
digest = lambda token: hashlib.sha256(token.encode()).hexdigest()


def strong(pw): return isinstance(pw, str) and 10 <= len(pw) <= 200 and any(x.isalpha() for x in pw) and any(x.isdigit() for x in pw)


def too_many(c, what, most, span):
    """Counts this try; true when there were already too many in the last `span` seconds."""
    now = time.time()
    c.execute('BEGIN IMMEDIATE')
    try:
        c.execute('DELETE FROM attempts WHERE at < ?', (now - HOUR,))
        if c.execute('SELECT COUNT(*) FROM attempts WHERE what = ? AND at > ?', (what, now - span)).fetchone()[0] >= most: return True
        c.execute('INSERT INTO attempts (what, at) VALUES (?, ?)', (what, now))
        return False
    finally:
        c.commit()


def may(c, row, course):
    if course == 'build': return bool(row[3])
    return course == 'use' and c.execute("SELECT 1 FROM projects WHERE owner = ? AND status = 'active' LIMIT 1", (row[0],)).fetchone() is not None


def who(c, cookies):
    """The signed-in account: (id, first, last, developer, email), or None."""
    try: token = SimpleCookie(cookies or '').get(COOKIE)
    except CookieError: return None
    if not token: return None
    return c.execute('SELECT a.id, a.first, a.last, a.developer, a.email FROM sessions s JOIN accounts a ON a.id = s.account WHERE s.hash = ? AND s.until > ? AND a.active = 1', (digest(token.value), time.time())).fetchone()


def jar(token, age): return f'{COOKIE}={token}; Path=/; Max-Age={age}; HttpOnly; Secure; SameSite=Lax'


def enter(c, account):
    token = secrets.token_urlsafe(32)
    c.execute('DELETE FROM sessions WHERE until < ?', (time.time(),))
    c.execute('INSERT INTO sessions (hash, account, until) VALUES (?, ?, ?)', (digest(token), account, time.time() + DAYS * 86400))
    c.commit()
    return jar(token, DAYS * 86400)


def me(c, cookies):
    row = who(c, cookies)
    return {'name': f'{row[1]} {row[2]}', 'email': row[4], 'use': may(c, row, 'use'), 'build': may(c, row, 'build')} if row else {}


def register(c, d, visitor):
    """A developer account. Answers (body, cookie)."""
    v = {k: ' '.join(str(d.get(k) or '').split()) for k in ('first', 'last', 'country', 'city', 'email')}; v['email'] = v['email'].lower(); pw = d.get('password')
    bad = [k for k in ('first', 'last', 'city') if not 0 < len(v[k]) <= 80] + [k for k, ok in (('country', COUNTRY.fullmatch(v['country'])), ('email', EMAIL.fullmatch(v['email'])), ('password', strong(pw))) if not ok]
    if bad: return {'state': 'invalid', 'fields': bad}, None
    if too_many(c, 'register ' + codes.seal('visitor', visitor), 10, HOUR): return {'state': 'limit'}, None
    old = c.execute('SELECT id, password, active FROM accounts WHERE email = ?', (v['email'],)).fetchone()
    if old:  # one person, one account: a customer who knows the password becomes a developer too
        if not (matches(pw, old[1]) and old[2]): return {'state': 'exists'}, None
        c.execute('UPDATE accounts SET developer = 1 WHERE id = ?', (old[0],)); id = old[0]
    else:
        hashed = seal(pw)
        cur = c.execute('INSERT OR IGNORE INTO accounts (email, first, last, country, city, password, developer, lang) VALUES (?, ?, ?, ?, ?, ?, 1, ?)', (v['email'], v['first'], v['last'], v['country'], v['city'], hashed, 'ar' if d.get('lang') == 'ar' else 'en'))
        if not cur.rowcount: c.commit(); return {'state': 'exists'}, None
        id = cur.lastrowid
    return {'state': 'ok'}, enter(c, id)


def login(c, d, visitor):
    email, pw, course = str(d.get('email') or '').strip().lower(), d.get('password'), d.get('for')
    if not isinstance(pw, str) or not 0 < len(pw) <= 200 or not EMAIL.fullmatch(email): return {'state': 'wrong'}, None
    v = codes.seal('visitor', visitor)
    if too_many(c, f'login {v}', 30, QUARTER) or too_many(c, f'login {v} {codes.seal("email", email)}', 8, QUARTER): return {'state': 'limit'}, None
    row = c.execute('SELECT id, first, last, developer, password, active FROM accounts WHERE email = ?', (email,)).fetchone()
    if not matches(pw, row[4] if row else NOBODY) or not row or not row[5]: return {'state': 'wrong'}, None
    return {'state': 'ok' if course not in ('use', 'build') or may(c, row, course) else 'closed'}, enter(c, row[0])


def logout(c, cookies):
    try: token = SimpleCookie(cookies or '').get(COOKIE)
    except CookieError: token = None
    if token: c.execute('DELETE FROM sessions WHERE hash = ?', (digest(token.value),)); c.commit()
    return {'state': 'ok'}, jar('', 0)
