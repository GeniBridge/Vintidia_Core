"""One-time codes for sign-up, by email (SMTP) and by SMS (Twilio). Settings: /srv/vintidia/api.env

A channel without settings answers {"state": "off"}: nothing is sent and the page says so.
Codes: 6 digits, 10 minutes, 5 tries, stored only as a keyed hash. Everything is deleted after one day.
"""
import base64, hashlib, hmac, json, os, re, secrets, smtplib, ssl, sys, time, urllib.parse, urllib.request
from email.message import EmailMessage

E = lambda k, d='': os.environ.get(k, '').strip() or d
LIFE, AGAIN, TRIES, HOUR, DAY = 600, 60, 5, 3600, 86400
PER_PERSON, PER_VISITOR = 5, 20                       # codes an hour
PER_DAY = {'email': int(E('EMAIL_PER_DAY', '500')), 'mobile': int(E('SMS_PER_DAY', '100'))}  # limits the bill if somebody abuses the form
VALID = {'email': re.compile(r'[^\s@<>,;:"()\[\]\\]{1,64}@[a-z0-9.-]{1,180}\.[a-z0-9-]{2,24}'), 'mobile': re.compile(r'\+[1-9]\d{7,14}')}
TEXT = {
    'en': ('Your Vintidia code: {c}', 'Your Vintidia code is {c}\n\nIt works for 10 minutes. Do not share it with anyone.\nIf you did not ask for it, ignore this email.', '{c} is your Vintidia code. Do not share it.'),
    'ar': ('رمز فينتيديا: {c}', 'رمز التحقق من فينتيديا هو {c}\n\nالرمز صالح لمدة 10 دقائق. لا تشاركه مع أحد.\nإذا لم تطلبه فتجاهل هذه الرسالة.', '{c} هو رمزك في فينتيديا. لا تشاركه مع أحد.'),
}


def ready(channel): return all(map(E, ('SMTP_HOST', 'SMTP_USER', 'SMTP_PASSWORD', 'MAIL_FROM') if channel == 'email' else ('TWILIO_ACCOUNT_SID', 'TWILIO_AUTH_TOKEN', 'TWILIO_FROM')))


def send_email(to, code, lang):
    m = EmailMessage()
    m['Subject'], m['From'], m['To'] = TEXT[lang][0].format(c=code), E('MAIL_FROM'), to
    m.set_content(TEXT[lang][1].format(c=code))
    port, tls = int(E('SMTP_PORT', '465')), ssl.create_default_context()
    with smtplib.SMTP_SSL(E('SMTP_HOST'), port, timeout=10, context=tls) if port == 465 else smtplib.SMTP(E('SMTP_HOST'), port, timeout=10) as s:
        if port != 465: s.starttls(context=tls)
        s.login(E('SMTP_USER'), E('SMTP_PASSWORD'))
        s.send_message(m)


def send_mobile(to, code, lang):
    sid, sender = E('TWILIO_ACCOUNT_SID'), E('TWILIO_FROM')
    data = {'To': to, 'Body': TEXT[lang][2].format(c=code), 'MessagingServiceSid' if sender.startswith('MG') else 'From': sender}
    r = urllib.request.Request(f'https://api.twilio.com/2010-04-01/Accounts/{sid}/Messages.json', urllib.parse.urlencode(data).encode(),
                               {'Authorization': 'Basic ' + base64.b64encode(f'{sid}:{E("TWILIO_AUTH_TOKEN")}'.encode()).decode()})
    with urllib.request.urlopen(r, timeout=10) as a: json.load(a)


SEND = {'email': send_email, 'mobile': send_mobile}


def key():
    path = os.path.join(os.path.dirname(os.environ.get('DB', '/data/projects.sqlite')), 'codes.key')
    try: fd = os.open(path, os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600)
    except FileExistsError: return open(path, 'rb').read()
    with os.fdopen(fd, 'wb') as f: f.write(secrets.token_bytes(32))
    return open(path, 'rb').read()


def seal(*parts): return hmac.new(key(), '|'.join(parts).encode(), hashlib.sha256).hexdigest()


def tables(c):
    c.execute('CREATE TABLE IF NOT EXISTS codes (id TEXT PRIMARY KEY, channel TEXT, dest TEXT, visitor TEXT, hash TEXT, at REAL, tries INTEGER DEFAULT 0, state TEXT)')
    c.execute('CREATE INDEX IF NOT EXISTS codes_dest ON codes (dest, at)')


def start(c, d, visitor):
    channel, to, lang = d.get('channel'), d.get('to'), 'ar' if d.get('lang') == 'ar' else 'en'
    if channel not in SEND or not isinstance(to, str): return {'state': 'invalid'}
    to = to.strip().lower()
    if not VALID[channel].fullmatch(to): return {'state': 'invalid'}
    if not ready(channel): return {'state': 'off'}
    now, who, one = time.time(), seal('visitor', visitor), lambda q, *a: c.execute(q, a).fetchone()[0]
    id, code = secrets.token_urlsafe(24), f'{secrets.randbelow(10 ** 6):06d}'
    c.execute('BEGIN IMMEDIATE')  # limits are counted and the new code stored in one go
    try:
        c.execute('DELETE FROM codes WHERE at < ?', (now - DAY,))
        last = one("SELECT MAX(at) FROM codes WHERE dest = ? AND state != 'failed'", to)
        if last and now - last < AGAIN: return {'state': 'wait', 'wait': int(AGAIN - (now - last)) + 1}
        if one('SELECT COUNT(*) FROM codes WHERE dest = ? AND at > ?', to, now - HOUR) >= PER_PERSON or one('SELECT COUNT(*) FROM codes WHERE visitor = ? AND at > ?', who, now - HOUR) >= PER_VISITOR \
                or one('SELECT COUNT(*) FROM codes WHERE channel = ?', channel) >= PER_DAY[channel]: return {'state': 'limit'}
        c.execute("UPDATE codes SET state = 'old' WHERE dest = ? AND state = 'sent'", (to,))
        c.execute("INSERT INTO codes (id, channel, dest, visitor, hash, at, state) VALUES (?, ?, ?, ?, ?, ?, 'sent')", (id, channel, to, who, seal(id, code), now))
    finally:
        c.commit()
    try:
        SEND[channel](to, code, lang)
    except Exception as e:  # the reason goes to the container log, without the address or the code
        print(f'{channel} code not sent: {type(e).__name__} {getattr(e, "code", "") or getattr(e, "smtp_code", "")}', file=sys.stderr, flush=True)
        c.execute("UPDATE codes SET state = 'failed' WHERE id = ?", (id,)); c.commit()
        return {'state': 'failed'}
    return {'state': 'sent', 'id': id, 'wait': AGAIN}


def verify(c, d):
    id, code = d.get('id'), d.get('code')
    if not (isinstance(id, str) and isinstance(code, str) and re.fullmatch(r'[0-9]{6}', code)): return {'state': 'wrong'}
    row = c.execute('SELECT hash, at, state FROM codes WHERE id = ?', (id,)).fetchone()
    if not row or row[2] not in ('sent', 'ok') or time.time() - row[1] > LIFE: return {'state': 'expired'}
    used = c.execute("UPDATE codes SET tries = tries + 1 WHERE id = ? AND tries < ?", (id, TRIES)).rowcount; c.commit()  # counted before comparing
    if not used: return {'state': 'locked'}
    if not hmac.compare_digest(row[0], seal(id, code)): return {'state': 'wrong'}
    c.execute("UPDATE codes SET state = 'ok' WHERE id = ?", (id,)); c.commit()
    return {'state': 'ok'}
