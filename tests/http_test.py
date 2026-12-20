import http.cookiejar
import json
import re
import urllib.error
import urllib.parse
import urllib.request

BASE = "http://127.0.0.1:8080"

def client():
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))

def get(opener, path):
    with opener.open(BASE + path) as res:
        return res.status, res.read().decode(), res.headers

def post(opener, path, data):
    try:
        with opener.open(BASE + path, urllib.parse.urlencode(data).encode()) as res:
            return res.status, res.read().decode()
    except urllib.error.HTTPError as error:
        return error.code, error.read().decode()

def token(page):
    return re.search(r'name="csrf" value="([^"]+)"', page).group(1)

def login(username, password):
    op = client()
    _, page, _ = get(op, "/login.php")
    status, page = post(op, "/login.php", {"csrf": token(page), "username": username, "password": password})
    assert status == 200 and "Cerrar sesión" in page
    return op, token(page)

anonymous = client()
try:
    get(anonymous, "/api.php?resource=networks")
    raise AssertionError("Anonymous API access allowed")
except urllib.error.HTTPError as error:
    assert error.code == 401
assert "Iniciar sesión" in get(anonymous, "/index.php")[1]
admin, csrf = login("test-admin", "test-admin-only-password")
status, _ = post(admin, "/index.php?view=vlans", {"csrf": "wrong", "action": "save", "name": "Denied", "tag": "372"})
assert status == 403
status, page = post(admin, "/index.php?view=vlans", {"csrf": csrf, "action": "save", "name": "HTTP Test VLAN", "tag": "372"})
assert status == 200 and "HTTP Test VLAN" in page
_, csv, hdrs = get(admin, "/index.php?view=vlans&export=1")
assert "HTTP Test VLAN" in csv and "text/csv" in hdrs["Content-Type"]
_, page, hdrs = get(admin, "/index.php?view=calculator&cidr=192.0.2.1%2F24")
assert "192.0.2.0/24" in page and "Content-Security-Policy" in hdrs
status, payload, _ = get(admin, "/api.php?resource=vlans")
assert any(row["name"] == "HTTP Test VLAN" for row in json.loads(payload)["data"])
viewer, vcsrf = login("test-viewer", "test-viewer-only-password")
_, page, _ = get(viewer, "/index.php?view=vlans")
assert "HTTP Test VLAN" in page and "Importar CSV" not in page
status, _ = post(viewer, "/index.php?view=vlans", {"csrf": vcsrf, "action": "save", "name": "Denied", "tag": "373"})
assert status == 403
assert all(row["name"] != "Denied" for row in json.loads(get(admin, "/api.php?resource=vlans")[1])["data"])
status, _ = post(admin, "/login.php", {"csrf": csrf, "action": "logout"})
assert status == 200
try:
    get(admin, "/api.php?resource=vlans")
    raise AssertionError("Logged-out API access allowed")
except urllib.error.HTTPError as error:
    assert error.code == 401
print("HTTP authentication, roles, CSRF, export and calculator tests passed")
