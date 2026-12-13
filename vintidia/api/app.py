"""Small service behind vintidia.com: sign-up checks, one-time codes (codes.py) and accounts (accounts.py).

Server:  python app.py
Add:     docker exec vintidia_api python /app/app.py add nile-garden "Nile Garden"
List:    docker exec vintidia_api python /app/app.py list
Customer with an active project (asks for a password):
         docker exec -it vintidia_api python /app/app.py customer EMAIL FIRST LAST nile-garden "Nile Garden"
Accounts: docker exec vintidia_api python /app/app.py accounts
New password: docker exec -it vintidia_api python /app/app.py password EMAIL
"""
import accounts, codes
import json, os, re, sqlite3, sys, unicodedata
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

DB = os.environ.get('DB', '/data/projects.sqlite')
SLUG = re.compile(r'[a-z0-9][a-z0-9-]{1,28}[a-z0-9]')
RESERVED = set('''www web admin administrator root api app apps mail email smtp imap pop ftp ns ns1 ns2 mx support help contact info sales
login signin signup register account accounts billing pay payment payments status blog docs dev test demo staging beta cdn static assets media
files download shop store marketplace academy developers about legal privacy terms security dashboard center core os my me system official'''.split())


def norm(s):
    """One form for names that read the same: case, accents, Arabic letter variants, spaces and punctuation."""
    s = ''.join(c for c in unicodedata.normalize('NFKD', s).casefold() if not unicodedata.combining(c))
    return ''.join(c for c in s.translate(str.maketrans('ىةٱ', 'يها')) if c.isalnum() and c != 'ـ')


def reserved(slug): return slug in RESERVED or 'vintidia' in slug.replace('-', '')
def reserved_name(n): return 'vintidia' in n or 'فينتيديا' in n


def connect():
    c = sqlite3.connect(DB, timeout=3)
    c.execute('CREATE TABLE IF NOT EXISTS projects (slug TEXT PRIMARY KEY, name TEXT NOT NULL, norm TEXT NOT NULL, added TEXT DEFAULT CURRENT_TIMESTAMP)')
    c.execute('CREATE INDEX IF NOT EXISTS projects_norm ON projects (norm)')
    codes.tables(c)
    accounts.tables(c)
    return c


def check(slug, name):
    out, c = {}, connect()
    try:
        used = lambda s: reserved(s) or c.execute('SELECT 1 FROM projects WHERE slug = ?', (s,)).fetchone() is not None
        if slug:
            if not SLUG.fullmatch(slug): out['slug'] = {'state': 'invalid'}
            elif not used(slug): out['slug'] = {'state': 'free'}
            else:
                tries = [] if 'vintidia' in slug.replace('-', '') else [f'{slug[:30 - len(x)].rstrip("-")}{x}' for x in ('-online', '-team', '-hq', '-1', '-2', '-3')]
                out['slug'] = {'state': 'reserved' if reserved(slug) else 'taken', 'free': [t for t in tries if not used(t)][:3]}
        if n := norm(name):
            taken = c.execute('SELECT 1 FROM projects WHERE norm = ? LIMIT 1', (n,)).fetchone()
            out['name'] = {'state': 'reserved' if reserved_name(n) else 'taken' if taken else 'free'}
    finally:
        c.close()
    return out


class Handler(BaseHTTPRequestHandler):
    timeout = 10

    def reply(self, code, body, cookie=None):
        data = json.dumps(body).encode() if code != 204 else b''
        self.send_response(code)
        for k, v in (('Content-Type', 'application/json'), ('Content-Length', str(len(data))), ('Cache-Control', 'no-store')): self.send_header(k, v)
        if cookie: self.send_header('Set-Cookie', cookie)
        self.end_headers()
        self.wfile.write(data)

    def do_GET(self):
        if self.path == '/health': return self.reply(200, {})
        if self.path not in ('/api/account/me', '/allow/use', '/allow/build'): return self.reply(404, {})
        c = connect()
        try:
            if self.path == '/api/account/me': return self.reply(200, accounts.me(c, self.headers.get('Cookie')))
            row = accounts.who(c, self.headers.get('Cookie'))  # asked by nginx before it serves a lesson
            self.reply(401 if not row else 204 if accounts.may(c, row, self.path[7:]) else 403, {})
        finally: c.close()

    def do_POST(self):
        if self.path not in ('/api/signup/check', '/api/signup/code', '/api/signup/verify', '/api/account/register', '/api/account/login', '/api/account/logout'): return self.reply(404, {})
        try:
            size = int(self.headers.get('Content-Length', 0))
            if not 0 < size <= 2000: return self.reply(400, {})
            d = json.loads(self.rfile.read(size))
            if not isinstance(d, dict): return self.reply(400, {})
            if self.path.startswith('/api/account/'):
                if self.headers.get_content_type() != 'application/json': return self.reply(400, {})  # other sites cannot send this without permission
                c, ip, cookies = connect(), self.headers.get('X-Real-IP', ''), self.headers.get('Cookie')
                try: return self.reply(200, *{'register': lambda: accounts.register(c, d, ip), 'login': lambda: accounts.login(c, d, ip), 'logout': lambda: accounts.logout(c, cookies)}[self.path[13:]]())
                finally: c.close()
            if self.path != '/api/signup/check':
                c = connect()
                try: return self.reply(200, codes.start(c, d, self.headers.get('X-Real-IP', '')) if self.path.endswith('code') else codes.verify(c, d))
                finally: c.close()
            slug, name = d.get('slug', ''), d.get('name', '')
            if not (isinstance(slug, str) and isinstance(name, str)) or len(name) > 120: return self.reply(400, {})
        except (ValueError, AttributeError):
            return self.reply(400, {})
        self.reply(200, check(slug, name))

    def log_message(self, *a): pass  # names people type are not logged


if __name__ == '__main__':
    if sys.argv[1:2] == ['add']:
        slug, name = sys.argv[2:4]
        if not SLUG.fullmatch(slug) or reserved(slug) or not norm(name): sys.exit('This address or name cannot be used.')
        with connect() as c: c.execute('INSERT INTO projects (slug, name, norm) VALUES (?, ?, ?)', (slug, name, norm(name)))
        print('Added', slug)
    elif sys.argv[1:2] == ['customer']:
        import getpass
        email, first, last, slug, name = sys.argv[2:7]; email = email.strip().lower(); c = connect()
        old = c.execute('SELECT id FROM accounts WHERE email = ?', (email,)).fetchone()
        if not accounts.EMAIL.fullmatch(email) or not SLUG.fullmatch(slug) or reserved(slug) or not norm(name): sys.exit('Check the email, the address and the name.')
        if c.execute('SELECT 1 FROM projects WHERE slug = ?', (slug,)).fetchone(): sys.exit('This address is taken.')
        if not old:
            pw = getpass.getpass('Password (10 or more, letters and numbers): ')
            if not accounts.strong(pw): sys.exit('The password is too weak.')
            old = [c.execute('INSERT INTO accounts (email, first, last, password) VALUES (?, ?, ?, ?)', (email, first, last, accounts.seal(pw))).lastrowid]
        c.execute("INSERT INTO projects (slug, name, norm, owner, status) VALUES (?, ?, ?, ?, 'active')", (slug, name, norm(name), old[0])); c.commit(); print('Customer', email, 'has the active project', slug)
    elif sys.argv[1:2] == ['password']:
        import getpass
        c = connect(); row = c.execute('SELECT id FROM accounts WHERE email = ?', (sys.argv[2].strip().lower(),)).fetchone()
        if not row: sys.exit('No account with this email.')
        pw = getpass.getpass('New password (10 or more, letters and numbers): ')
        if not accounts.strong(pw): sys.exit('The password is too weak.')
        c.execute('UPDATE accounts SET password = ? WHERE id = ?', (accounts.seal(pw), row[0])); c.execute('DELETE FROM sessions WHERE account = ?', row); c.commit(); print('Password changed; signed out everywhere.')
    elif sys.argv[1:2] == ['accounts']:
        for row in connect().execute("SELECT a.email, a.first || ' ' || a.last, a.country, a.city, CASE a.developer WHEN 1 THEN 'developer' ELSE '' END, COALESCE(group_concat(p.slug || ':' || p.status), '') FROM accounts a LEFT JOIN projects p ON p.owner = a.id GROUP BY a.id ORDER BY a.id"): print(*row, sep='\t')
    elif sys.argv[1:2] == ['list']:
        for row in connect().execute('SELECT slug, name, added FROM projects ORDER BY added'): print(*row, sep='\t')
    else:
        connect().close()
        ThreadingHTTPServer((os.environ.get('HOST', '0.0.0.0'), int(os.environ.get('PORT', 8000))), Handler).serve_forever()
