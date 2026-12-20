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
assert "Iniciar sesión" in get(anonymous, "/index.php?view=topology")[1]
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
status, _ = post(admin, "/index.php?view=networks", {"csrf": csrf, "action": "save", "name": "HTTP Test Map", "cidr": "203.0.113.0/24", "vlan_id": ""})
assert status == 200
network_id = next(row["id"] for row in json.loads(get(admin, "/api.php?resource=networks")[1])["data"] if row["name"] == "HTTP Test Map")
status, _ = post(admin, "/index.php?view=devices", {"csrf": csrf, "action": "save", "name": "Map Device", "ip": "203.0.113.7", "network_id": str(network_id), "notes": ""})
assert status == 200
map_url = "/index.php?view=map&network=" + str(network_id)
_, page, _ = get(admin, map_url)
assert "Mapa de subredes" in page and "Map Device" in page and 'data-state="occupied"' in page and 'data-state="reserved"' in page
assert page.count('data-state=') == 64
_, page, _ = get(admin, map_url + "&jump=203.0.113.255")
assert "203.0.113.192" in page and "203.0.113.255" in page and "Broadcast" in page
assert "Anterior" in page and "Siguiente" not in page
_, page, _ = get(admin, "/index.php?view=devices&network_id=" + str(network_id) + "&ip=203.0.113.8")
assert 'value="203.0.113.8"' in page
status, _ = post(admin, "/index.php?view=devices", {"csrf": csrf, "action": "save", "name": "Protocol Conflict", "ip": "203.0.113.0", "network_id": str(network_id), "notes": ""})
assert status == 200
_, page, _ = get(admin, "/index.php?view=dashboard")
assert 'data-dashboard="conflicts">1<' in page
assert 'data-dashboard="networks">1<' in page
assert 'data-dashboard="devices">2<' in page
assert "HTTP Test Map" in page and "Ocupación por subred" in page
assert "Distribución por protocolo" in page and "Dispositivos por VLAN" in page
assert "data-theme-toggle" in page and "theme.js" in page and "Saltar al contenido" in page
_, theme_script, _ = get(admin, "/theme.js")
assert "proyecto-ips-theme" in theme_script
viewer, vcsrf = login("test-viewer", "test-viewer-only-password")
_, page, headers = get(viewer, "/index.php?view=topology")
assert "Topología" in page and "topology.js" in page and "HTTP Test Map" in page and "Map Device" in page
assert "HTTP Test VLAN" in page and "Content-Security-Policy" in headers
assert "Importar CSV" not in page and 'name="action" value="save"' not in page
_, script, _ = get(viewer, "/topology.js")
assert "NetworkTopology" in script
_, page, _ = get(viewer, map_url)
assert "Map Device" in page and 'data-state="occupied"' in page and "Selecciona una dirección" not in page
assert "view=devices&amp;edit=" not in page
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
