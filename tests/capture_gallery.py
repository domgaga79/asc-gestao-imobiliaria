"""Browser screenshots from the disposable CI smoke-test database only."""
import os
import base64
from pathlib import Path
from http.cookiejar import CookieJar
from urllib.parse import urlsplit

from smoke import BASE, save

def capture_gallery(admin):
    assert os.getenv("GITHUB_ACTIONS") == "true"
    assert os.getenv("APP_ENV") == "testing"
    assert urlsplit(BASE).hostname == "127.0.0.1"
    assert os.getenv("DB_DATABASE") in {"asc_test", "sac_test"}
    from playwright.sync_api import sync_playwright

    # Additional synthetic portfolio examples, created through the actual HTTP forms.
    for index, (title, district, price, status) in enumerate([
        ("Casa Demo Jardim", "Jardim", 380000, "contacted"),
        ("Apartamento Demo Parque", "Parque", 620000, "visit"),
        ("Terreno Demo Vista", "Vista", 210000, "proposal"),
        ("Casa Demo Horizonte", "Horizonte", 450000, "negotiation"),
    ], 1):
        person = save(admin, "people", name=f"Cliente Fictício {index}", email=f"galeria{index}@example.test")
        prop = save(admin, "properties", title=title, reference=f"DEMO-GAL-{index:02d}", person_id=person,
                    city="Salvador", district=district, purpose="venda", price=str(price),
                    status="available", published=1)
        save(admin, "opportunities", person_id=person, property_id=prop, source="Indicação",
             status=status, next_action="Acompanhar demonstração")
    jar = next(h.cookiejar for h in admin.handlers if hasattr(h, "cookiejar"))
    assert isinstance(jar, CookieJar) and len(jar)
    out = Path("gallery-output")
    out.mkdir(exist_ok=True)
    screens = [
        ("dashboard", "/", "Funil comercial"),
        ("imoveis", "/painel/properties", "Casa Demo Jardim"),
        ("crm", "/painel/opportunities", "Indicação"),
        ("captacoes", "/painel/prospects", "Captação Centro"),
        ("regulariza", "/painel/cases", "Regularização Centro"),
        ("legaliza", "/legaliza", "Núcleo Horizonte (fictício)"),
        ("legaliza-etapas", "/legaliza/1", "Etapas do processo"),
    ]
    with sync_playwright() as p:
        browser = p.chromium.launch()
        context = browser.new_context(viewport={"width": 1440, "height": 1000}, device_scale_factor=1,
                                      locale="pt-BR", reduced_motion="reduce", service_workers="block")
        context.route("**/*", lambda route: route.continue_()
                      if urlsplit(route.request.url).hostname == "127.0.0.1" else route.abort())
        context.add_cookies([{"name": c.name, "value": c.value, "url": BASE} for c in jar])
        page = context.new_page()
        for name, path, marker in screens:
            response = page.goto(BASE + path, wait_until="load")
            assert response and response.status == 200, (name, response.status if response else None)
            assert urlsplit(page.url).path == path, (name, page.url)
            assert marker in page.locator("body").inner_text(), name
            assert page.locator("aside").is_visible(), name
            assert page.evaluate("Array.from(document.styleSheets).some(s => s.href && s.href.includes('asc.css') && s.cssRules.length > 0)"), "CSS not loaded"
            page.evaluate("document.fonts.ready")
            assert page.locator("aside .brand img").first.evaluate("(img) => img.complete && img.naturalWidth > 0"), "Brand image not loaded"
            page.screenshot(path=str(out / (name + ".jpg")), type="jpeg", quality=76,
                            animations="disabled", full_page=False)
        browser.close()
    # Temporary transport for publishing the reviewed screenshots via GitHub.
    for file in sorted(out.glob("*.jpg")):
        encoded = base64.b64encode(file.read_bytes()).decode("ascii")
        for i in range(0, len(encoded), 3000):
            print(f"SCREENSHOT {file.name} {i//3000}: {encoded[i:i+3000]}")
        print(f"SCREENSHOT_END {file.name} {len(encoded)}")
