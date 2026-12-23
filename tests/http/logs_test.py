import re, sqlite3, sys
sys.path.insert(0, '.')
from client import Client, has_field, mail_server

fails = []
def check(label, ok, detail=''):
    print(('ok   ' if ok else 'FAIL ') + label + ('' if ok else '  ' + ' '.join(str(detail).split())[:200]))
    if not ok: fails.append(label)

def token(c): return re.search(r'name="_csrf" value="([0-9a-f]+)"', c.get('/admin')[2]).group(1)
root = Client(); root.login()
root.submit('/admin/users-edit', has_field('username'), {'username': 'ed1', 'email': 'ed1@example.test', 'display_name': 'ed1', 'role': 'editor', 'status': 'active', 'password': 'Sturdy-pass-99', 'password_confirm': 'Sturdy-pass-99'})
ed = Client(); ed.login('ed1', 'Sturdy-pass-99')

def sidebar(html):
    m = re.search(r'<aside.*?</aside>', html, re.S) or re.search(r'<nav.*?</nav>', html, re.S)
    return m.group(0) if m else html

st, _, html = root.get('/admin')
side = sidebar(html)
check('the sidebar has one Logs entry', side.count('>\n            Logs') + side.count('Logs\n') >= 1 and re.search(r'href="[^"]*admin/activity-logs"[^>]*>\s*<svg.*?</svg>\s*Logs', side, re.S) is not None, st)
check('and no separate Activity or Email logs entries', not re.search(r'</svg>\s*Activity\s*</a>', side) and not re.search(r'</svg>\s*Email logs\s*</a>', side))

for path, current in (('/admin/activity-logs', 'Activity'), ('/admin/email-logs', 'Email')):
    st, _, html = root.get(path)
    tabs = re.search(r'<nav class="[^"]*" aria-label="Logs">(.*?)</nav>', html, re.S)
    check(path + ' shows the Logs tabs', st == 200 and tabs is not None, st)
    body = tabs.group(1) if tabs else ''
    check('with Activity and Email as tabs', 'admin/activity-logs' in body and 'admin/email-logs' in body and '>Activity<' in body and '>Email<' in body)
    check('the one you are on is marked', re.search(r'class="[^"]*\bactive\b[^"]*" aria-current="page">' + current + '<', body) is not None and body.count('aria-current="page"') == 1, body)
    check('the page is titled Logs and the sidebar entry is the current one', re.search(r'<h1[^>]*>\s*Logs\s*</h1>', html) is not None and 'aria-current="page"' in sidebar(html), re.findall(r'<h1[^>]*>[^<]*', html)[:2])
    check('the old screen is still there, with its filters and list', 'Level' in html or 'Status' in html)

st, _, html = root.get('/admin/activity-logs?level=warning')
check('filters keep working inside the tab', st == 200 and 'aria-label="Logs"' in html)
st, hdr, _ = root.request('/admin/email-logs', data=[('_csrf', token(root)), ('email_log_action', 'clear')])
check('clearing the email log still works and returns to its tab', st == 302 and 'admin/email-logs' in (hdr.get('Location') or ''), st)

st, _, html = root.get('/admin/activity-logs')
check('the activity log has a Clear logs button', 'name="activity_log_action" value="clear"' in html and 'Clear logs' in html)
st, hdr, _ = root.request('/admin/activity-logs', data=[('_csrf', token(root)), ('activity_log_action', 'clear')])
m = re.search(r'cleared=(\d+)', hdr.get('Location') or '')
check('clearing it returns to its tab and says how many went', st == 302 and m is not None and int(m.group(1)) > 0, (st, hdr.get('Location')))
st, _, html = root.get('/admin/activity-logs?cleared=' + (m.group(1) if m else '0'))
check('what is left is the entry saying who cleared it', 'Cleared ' in html and 'activity_logs.clear' in html and 'Activity logs cleared.' in html, st)
st, _, _ = ed.request('/admin/activity-logs', data=[('_csrf', token(ed)), ('activity_log_action', 'clear')])
check('an editor cannot clear it', st in (302, 403) and root.get('/admin/activity-logs')[2].count('Activity logs cleared.') >= 1, st)

# ---- one email: sent through a small SMTP server here, then opened from the log
port, mailbox = mail_server()
def db(query, args=()):
    c = sqlite3.connect('app/storage/db/app.sqlite', timeout=10)
    c.row_factory = sqlite3.Row
    rows = [dict(r) for r in c.execute(query, args)]
    c.commit(); c.close()
    return rows
root.submit('/admin/settings', has_field('mail_driver'), {'mail_driver': 'smtp', 'mail_from': 'site@example.test', 'smtp_host': '127.0.0.1', 'smtp_port': str(port), 'smtp_encryption': '', 'smtp_user': '', 'test_email_to': 'ada@example.test'}, button=('send_test', '1'))
rows = db("select * from email_logs where recipient = 'ada@example.test'")
check('an email is logged with what it said', len(rows) == 1 and rows[0]['status'] == 'sent' and rows[0]['body_text'] == 'This is a test email from GnozioCMS.', rows)
one = rows[0]['id'] if rows else 0
st, _, html = root.get('/admin/email-logs?status=sent')
check('its row opens it, and keeps the filters', f'email-logs?id={one}&amp;status=sent' in html, st)
st, _, html = root.get(f'/admin/email-logs?id={one}&status=sent')
check('its page: the text, the provider\'s answer, the message ID, the way back', st == 200 and 'This is a test email from GnozioCMS.' in html and 'queued as TEST42' in html and re.search(r'data-copy="[0-9a-f]{24}@example\.test"', html) is not None and 'email-logs?status=sent"' in html, st)
check('text only: no frame', '<iframe' not in html and 'data-tab="preview"' not in html)
again = lambda client, id: client.request('/admin/email-logs', data=[('_csrf', token(client)), ('email_log_action', 'send_again'), ('id', str(id))])
check('it can be sent again', 'value="send_again"' in html)
st, hdr, _ = again(root, one)
new = re.search(r'id=(\d+)&again=ok', hdr.get('Location') or '')
check('sent again, as an email of its own', st == 302 and new is not None and int(new.group(1)) != one and len(mailbox) == 2 and 'To: ada@example.test' in mailbox[1] and 'This is a test email from GnozioCMS.' in mailbox[1], (st, hdr.get('Location'), mailbox))
st, _, html = root.get('/admin/email-logs?id=' + (new.group(1) if new else '0'))
check('its page says where it came from, and the first lists it', f'admin/email-logs?id={one}"' in html and f'admin/email-logs?id={new.group(1)}"' in root.get(f'/admin/email-logs?id={one}')[2], st)
st, hdr, _ = again(root, one)
check('pressed twice, it goes once', 'again=just' in (hdr.get('Location') or '') and len(mailbox) == 2, hdr.get('Location'))
check('not by an editor', again(ed, one)[0] in (302, 403) and len(mailbox) == 2)
db("update email_logs set body_html = '<html><head></head><body><p>Hello</p><script>alert(1)</script></body></html>' where id = ?", (one,))
st, _, html = root.get(f'/admin/email-logs?id={one}')
check('with HTML: a preview in a frame that may run nothing, and its source', '<iframe' in html and 'data-tab="source"' in html and 'allow-scripts' not in html and '&lt;script&gt;alert(1)' in html, st)
st, hdr, page = root.get(f'/admin/email-logs?id={one}&part=html')
csp = hdr.get('Content-Security-Policy') or ''
check('the frame gets the email alone, with scripts refused', st == 200 and '<p>Hello</p>' in page and "default-src 'none'" in csp and 'sandbox' in csp and 'allow-scripts' not in csp and hdr.get('X-Frame-Options') == 'SAMEORIGIN', (st, csp))
check('an unknown email goes back to the list', root.get('/admin/email-logs?id=99999')[0] in (302, 303))
for path in (f'/admin/email-logs?id={one}', f'/admin/email-logs?id={one}&part=html'):
    check('not for an editor, nor a visitor', ed.get(path)[0] in (302, 403) and Client().get(path)[0] in (302, 303, 403))
db('update email_logs set body_text = null, body_html = null where id = ?', (one,))
st, _, html = root.get(f'/admin/email-logs?id={one}')
check('when its copy is gone the page says so', st == 200 and 'No copy of this email' in html and '<iframe' not in html and 'value="send_again"' not in html, st)

# people without the permissions see neither the entry nor the tabs
st, _, html = ed.get('/admin')
check('an editor has no Logs entry', not re.search(r'</svg>\s*Logs\s*</a>', html), st)
st, _, _ = ed.get('/admin/activity-logs'); check('and cannot open the activity log', st in (302, 403), st)
st, _, _ = ed.get('/admin/email-logs'); check('or the email log', st in (302, 403), st)

print('\nALL PASSED' if not fails else '\n%d FAILED: %s' % (len(fails), fails))
sys.exit(1 if fails else 0)
