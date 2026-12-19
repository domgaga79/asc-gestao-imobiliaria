"""Drive the Legaliza workflow through authenticated HTTP forms."""
import io
import os
import json
from pathlib import Path
import re
import tarfile
import urllib.error
import urllib.request

from smoke import BASE, client, get, post, save

FIXTURES = Path(__file__).resolve().parents[1] / "database" / "fixtures"
admin = client()
post(admin, "/entrar", "/entrar", email="admin@example.test", password="SmokeTestPass123")
assert "Núcleo Horizonte (fictício)" in get(admin, "/legaliza")
demo = json.loads(get(admin, "/legaliza/1/exportar/json"))
assert demo["case"]["phase"] == 9 and len(demo["records"]) == 21
assert "Perímetro e lotes" in get(admin, "/legaliza/1")
geojson = json.loads(get(admin, "/legaliza/1/exportar/geojson"))
assert len(geojson["features"]) == 3
assert "Documento de trabalho" in get(admin, "/legaliza/1/exportar/minuta-crf")
assert "Impugnação do confrontante fictício" in get(admin, "/legaliza/1/exportar/minutas-notificacao")
with admin.open(BASE + "/legaliza/1/exportar/tar") as response:
    assert "no-store" in response.headers["Cache-Control"] and "public" not in response.headers["Cache-Control"], response.headers["Cache-Control"]
    with tarfile.open(fileobj=io.BytesIO(response.read())) as archive:
        assert "dossie.json" in archive.getnames() and "mapa.geojson" in archive.getnames()
        assert len([name for name in archive.getnames() if name.startswith("documentos/")]) == len(demo["attachments"])

if os.getenv("CAPTURE_SCREENSHOTS") == "1":
    from capture_gallery import capture_gallery
    capture_gallery(admin)

url, _ = post(admin, "/legaliza", "/legaliza", code="LEGALIZA-HTTP-01", name="Núcleo teste HTTP",
              municipality="Salvador / BA", assignee_id=1)
case = "/" + url.rsplit("/", 1)[1]
root = "/legaliza" + case
_, body = post(admin, root + "/avancar", root, phase=0)
assert "Registre: Pré-diagnóstico." in body

references = {}
phase = 0
phases = {
    "diagnosis": 0, "request": 1, "classification": 2, "registry": 2, "notice": 2, "notice_review": 2,
    "lot": 3, "household": 3, "project": 3, "review": 4, "sanitation": 4, "approval": 5, "crf": 6,
    "filing": 7, "return_note": 7, "title": 7, "post": 8,
}


def advance(expected_phase):
    _, page = post(admin, root + "/avancar", root, phase=expected_phase)
    assert "Etapa concluída." in page, (expected_phase, re.findall(r"<li>(.*?)</li>", page))


def upload(record_id):
    token = re.search(r'name="_token" value="([^"]+)"', get(admin, root))[1]
    boundary = "asc-legaliza-boundary"
    content = (
        f'--{boundary}\r\nContent-Disposition: form-data; name="_token"\r\n\r\n{token}\r\n'
        f'--{boundary}\r\nContent-Disposition: form-data; name="file"; filename="comprovante-ficticio.pdf"\r\n'
        'Content-Type: application/pdf\r\n\r\n'
    ).encode() + (FIXTURES / "comprovante-ficticio.pdf").read_bytes() + f"\r\n--{boundary}--\r\n".encode()
    request = urllib.request.Request(BASE + root + f"/documentos/{record_id}", data=content, headers={
        "Content-Type": f"multipart/form-data; boundary={boundary}", "Referer": BASE + root,
    })
    with admin.open(request) as response:
        assert "Documento anexado." in response.read().decode()


for fixture in json.loads((FIXTURES / "legaliza-demo.json").read_text()):
    kind, data = fixture["type"], fixture["data"]
    if phases[kind] != phase:
        advance(phase)
        phase += 1
    for key in ("lot_id", "registry_id"):
        if key in data:
            data[key] = references[data[key]]
    if "geometry" in data:
        data["geometry"] = json.dumps(data["geometry"])
    form = root + "/registros/" + kind
    if kind == "diagnosis":
        _, page = post(admin, form, form, label=fixture["label"], **(data | {"geometry": "{}"}))
        assert "Polígono" in page or "Polygon GeoJSON" in page
    if kind in ("review", "return_note"):
        _, page = post(admin, form, form, label=fixture["label"], **(data | {"outcome": "Aberta"}))
        assert "Registro Legaliza salvo." in page
        stored = json.loads(get(admin, root + "/exportar/json"))["records"][-1]["id"]
        _, page = post(admin, root + "/avancar", root, phase=phase)
        assert ("exigências de saneamento" if kind == "review" else "notas devolutivas") in page
        form += f"/{stored}"
    _, page = post(admin, form, form, label=fixture["label"], **data)
    assert "Registro Legaliza salvo." in page, (kind, page[:400])
    stored = json.loads(get(admin, root + "/exportar/json"))["records"][-1]["id"]
    if kind == "registry":
        references["@origem"] = stored
    if kind == "lot":
        references["@" + data["code"]] = stored
    if kind == "request":
        _, page = post(admin, root + "/avancar", root, phase=phase)
        assert "Anexe o comprovante de: Requerimento." in page
        upload(stored)
    if fixture["evidence"]:
        upload(stored)

advance(phase)
result = json.loads(get(admin, root + "/exportar/json"))
assert result["case"]["phase"] == 9
request_records = [r for r in result["records"] if r["type"] == "request"]
versions = [f["version"] for f in result["attachments"] if f["record_id"] == request_records[0]["id"]]
assert sorted(versions) == [1, 2]

save(admin, "users", name="Operador isolado", email="isolado@example.test",
     role="atendimento", active=1, password="SmokeTestLegaliza123")
isolated = client()
post(isolated, "/entrar", "/entrar", email="isolado@example.test", password="SmokeTestLegaliza123")
for path in [root, root + "/exportar/json", root + f"/documentos/{result['attachments'][0]['id']}"]:
    try:
        get(isolated, path)
    except urllib.error.HTTPError as error:
        assert error.code == 404, (path, error.code)
    else:
        raise AssertionError(f"Acesso indevido ao Legaliza: {path}")
print("Legaliza verificado: nove etapas, bloqueios por falta de registro e comprovante, geometria, versões, dossiê e acesso privado.")
