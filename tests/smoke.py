"""HTTP smoke against a fresh synthetic database. Run only in local/CI."""
import html
import http.cookiejar
import os
import re
import urllib.error
import urllib.parse
import urllib.request

BASE = os.getenv("ASC_TEST_URL", "http://127.0.0.1:8924")


def client():
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))


def get(opener, path):
    with opener.open(BASE + path) as response:
        return response.read().decode()


def post(opener, path, form, **fields):
    page = get(opener, form)
    token = html.unescape(re.search(r'name="_token" value="([^"]+)"', page)[1])
    with opener.open(BASE + path, urllib.parse.urlencode(fields | {"_token": token}).encode()) as response:
        return response.url, response.read().decode()


def save(opener, module, record=None, **fields):
    path = f"/painel/{module}"
    target = path + (f"/{record}" if record else "")
    url, body = post(opener, target, target if record else path + "/novo", **fields)
    assert "Registro salvo." in body or "Lead distribuído por rodízio" in body, (
        url, re.findall(r'<li>(.*?)</li>', body), body[:300]
    )
    return int(url.rsplit("/", 1)[1])


def selected_relation(page, name):
    # The field may include accessibility attributes (id) before its name.
    select = re.search(rf'<select\b[^>]*\sname="{re.escape(name)}"[^>]*>(.*?)</select>', page, re.S)
    assert select is not None, f"Missing relation field: {name}"
    option = re.search(r'<option\b[^>]*\svalue="(\d+)"[^>]*\sselected\b', select[1])
    assert option is not None, f"No numeric selection for relation: {name}"
    return int(option[1])


if __name__ == "__main__":
    admin = client()
    assert "Acesse seu painel" in get(admin, "/")
    _, body = post(admin, "/entrar", "/entrar", email="admin@example.test", password="SmokeTestPass123")
    assert "Funil comercial" in body, body[:300]
    person = save(admin, "people", name="Pessoa de Teste", email="pessoa@example.test")
    property_id = save(admin, "properties", title="Apartamento Centro", reference="TEST-1", person_id=person,
                       city="Salvador", district="Centro", area_m2="92.500",
                       municipal_registration="01.03.005.2252.001", address="Endereço interno",
                       purpose="venda", price="500000", status="available", published=1)
    assert "TEST-1" in get(admin, "/catalogo") and "Endereço interno" not in get(admin, "/catalogo")
    guest = client()
    forgot = get(guest, "/senha/esqueci")
    assert "Informe seu e-mail cadastrado" in forgot
    _, forgot_result = post(guest, "/senha/esqueci", "/senha/esqueci", email="nao-existe@example.test")
    assert "Se o e-mail estiver cadastrado" in forgot_result
    no_broker_path = "/painel/opportunities"
    provisional_url, body = post(admin, no_broker_path, no_broker_path + "/novo", person_id=person,
                                 property_id=property_id, source="Teste sem corretor", status="new")
    assert "Nenhum corretor ativo. Lead atribuído provisoriamente a você." in body, body[:500]
    provisional_id = int(provisional_url.rsplit("/", 1)[1])
    assert selected_relation(get(admin, f"/painel/opportunities/{provisional_id}"), "assignee_id") == 1
    broker = save(admin, "users", name="Corretor Teste", email="corretor@example.test",
                  role="corretor", active=1, password="SmokeTestBroker123")
    broker2 = save(admin, "users", name="Corretora Dois", email="corretora2@example.test",
                   role="corretor", active=1, password="SmokeTestBroker456")
    opportunity = save(admin, "opportunities", person_id=person, property_id=property_id,
                       source="Telefone", status="new", next_action="Ligar", due_on="2026-01-01")
    assert selected_relation(get(admin, f"/painel/opportunities/{opportunity}"), "assignee_id") == broker
    opportunity2 = save(admin, "opportunities", person_id=person, property_id=property_id,
                        source="Site", status="new")
    assert selected_relation(get(admin, f"/painel/opportunities/{opportunity2}"), "assignee_id") == broker2
    save(admin, "opportunities", opportunity, person_id=person, property_id=property_id,
         source="Telefone", status="contacted", next_action="Retornar", due_on="2026-01-02")
    assert selected_relation(get(admin, f"/painel/opportunities/{opportunity}"), "assignee_id") == broker
    save(admin, "visits", opportunity_id=opportunity, starts_at="2026-12-12T10:00", status="scheduled")
    proposal = save(admin, "proposals", opportunity_id=opportunity, amount="480000", terms="À vista", status="open")
    save(admin, "proposals", proposal, opportunity_id=opportunity, amount="480000", terms="À vista", status="accepted")
    _, body = post(admin, "/radar", "/painel/prospects", name="Centro no radar", city="Salvador")
    assert "Centro no radar" in body
    capture = save(admin, "prospects", title="Captação Centro", city="Salvador", district="Centro",
                   purpose="venda", source="Indicação", status="approved")
    assert selected_relation(get(admin, f"/painel/prospects/{capture}"), "assignee_id") == broker
    capture2 = save(admin, "prospects", title="Captação Dois", city="Salvador", district="Barra",
                    purpose="locacao", source="Telefone", status="new")
    assert selected_relation(get(admin, f"/painel/prospects/{capture2}"), "assignee_id") == broker2
    _, body = post(admin, f"/captacoes/{capture}/converter", f"/painel/prospects/{capture}", property_id=property_id)
    assert "Captação convertida." in body
    assert "2 desde a criação" in get(admin, "/")
    case = save(admin, "cases", title="Regularização Centro", person_id=person, property_id=property_id,
                procedure="regularizacao", assignee_id=1, status="working")
    form = f"/painel/cases/{case}"
    token = re.search(r'name="_token" value="([^"]+)"', get(admin, form))[1]
    boundary = "asc-smoke-boundary"
    file_contents = b"%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF"
    upload = (
        f'--{boundary}\r\nContent-Disposition: form-data; name="_token"\r\n\r\n{token}\r\n'
        f'--{boundary}\r\nContent-Disposition: form-data; name="file"; filename="protocolo.pdf"\r\n'
        'Content-Type: application/pdf\r\n\r\n'
    ).encode() + file_contents + f"\r\n--{boundary}--\r\n".encode()
    upload_request = urllib.request.Request(BASE + f"/arquivos/cases/{case}", data=upload, headers={
        "Content-Type": f"multipart/form-data; boundary={boundary}", "Referer": BASE + form,
    })
    with admin.open(upload_request) as response:
        assert "Arquivo anexado." in response.read().decode()
    with admin.open(BASE + "/arquivos/1") as response:
        assert response.read() == file_contents
    property_form = f"/painel/properties/{property_id}"
    property_token = re.search(r'name="_token" value="([^"]+)"', get(admin, property_form))[1]
    property_upload = (
        f'--{boundary}\r\nContent-Disposition: form-data; name="_token"\r\n\r\n{property_token}\r\n'
        f'--{boundary}\r\nContent-Disposition: form-data; name="file"; filename="contrato-teste.pdf"\r\n'
        'Content-Type: application/pdf\r\n\r\n'
    ).encode() + file_contents + f"\r\n--{boundary}--\r\n".encode()
    property_request = urllib.request.Request(BASE + f"/arquivos/properties/{property_id}", data=property_upload, headers={
        "Content-Type": f"multipart/form-data; boundary={boundary}", "Referer": BASE + property_form,
    })
    with admin.open(property_request) as response:
        assert "Arquivo anexado." in response.read().decode()
    with admin.open(BASE + "/arquivos/2") as response:
        assert response.read() == file_contents
    for pillar in ("city", "registry"):
        save(admin, "tasks", title="Conferir protocolo", case_id=case, pillar=pillar, assignee_id=1, status="done")
    save(admin, "cases", case, title="Regularização Centro", person_id=person, property_id=property_id,
         procedure="regularizacao", assignee_id=1, status="done")
    client_user = save(admin, "users", name="Cliente de Teste", email="cliente@example.test",
                       role="cliente", person_id=person, active=1, password="Cli3nte!")
    client_account = client()
    post(client_account, "/entrar", "/entrar", email="cliente@example.test", password="Cli3nte!")
    client_page = get(client_account, "/cliente/procedimento")
    assert "Regularização Centro" in client_page and "Endereço interno" not in client_page
    try:
        get(client_account, "/painel/people")
    except urllib.error.HTTPError as error:
        assert error.code == 403
    else:
        raise AssertionError("Conta do cliente abriu módulo interno")
    save(admin, "opportunities", opportunity, person_id=person, property_id=property_id,
         assignee_id=broker, source="Telefone", status="closed")
    assert "TEST-1" not in get(admin, "/catalogo")
    broker_client = client()
    post(broker_client, "/entrar", "/entrar", email="corretor@example.test", password="SmokeTestBroker123")
    assert "Telefone" in get(broker_client, f"/painel/opportunities/{opportunity}")
    for path, expected in [(f"/painel/opportunities/{opportunity2}", 404), ("/painel/users", 403), ("/arquivos/1", 404)]:
        try:
            get(broker_client, path)
        except urllib.error.HTTPError as error:
            assert error.code == expected, (path, error.code)
        else:
            raise AssertionError(f"Acesso indevido: {path}")
    print("Fluxos HTTP verificados: login, recuperação de senha, cliente, PDF privado, catálogo, CRM, rodízio de leads, visita, proposta, fechamento, captação, Regulariza e permissões.")
