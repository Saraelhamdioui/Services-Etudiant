"""Smoke test for the public portal. Uses the demo student; creates no request."""
from html.parser import HTMLParser
from urllib.request import build_opener, HTTPCookieProcessor
from urllib.parse import urlencode
from urllib.error import HTTPError
from http.cookiejar import CookieJar
import sys

class Page(HTMLParser):
    def __init__(self, markup):
        super().__init__()
        self.elements = []
        self.feed(markup)
    def handle_starttag(self, tag, attrs):
        self.elements.append((tag, dict(attrs)))
    def find(self, tag=None, **attrs):
        return [d for t, d in self.elements
                if (tag is None or t == tag) and all(d.get(k) == v for k, v in attrs.items())]

base = (sys.argv[1] if len(sys.argv)>1 else "http://127.0.0.1:8000").rstrip("/")
client = build_opener(HTTPCookieProcessor(CookieJar()))
def get(route="", form=None):
    data = urlencode(form).encode() if form is not None else None
    try:
        with client.open(base + "/" + route, data=data, timeout=15) as response:
            return response.status, response.read().decode(), response.url
    except HTTPError as response:
        return response.code, response.read().decode(), response.url

status, html, _ = get()
assert status == 200, status
page = Page(html)
assert page.find("section", **{"data-identified": "0"}), "Public form is absent"
for name in ("email", "apogee", "cin"):
    assert page.find("input", name=name), f"Missing {name}"
assert not any("data-action" in d for _, d in page.elements), "Actions accessible before identification"
assert page.find("link", href="/assets/student-space.css"), "Theme is not loaded"
assert page.find("a", href="/?page=login"), "Staff entry is absent"
assert "Espace étudiant</a>" not in html
csrf = page.find("input", name="csrf")[0]["value"]
status, html, _ = get("?page=verify", {
    "csrf": csrf, "email": "etudiant0@etu.uae.ac.ma", "apogee": "26000000", "cin": "DEMO000"
})
assert status == 200, status
page = Page(html)
assert page.find("section", **{"data-identified": "1"}), "Identification not accepted"
actions = {d["data-action"] for _, d in page.elements if "data-action" in d}
assert actions == {"student-depot", "student-reclamation", "student-followup"}, actions
assert len(page.find("input", type="radio", name="portal_action")) == 3
tracking = {d["data-tracking-action"] for _, d in page.elements if "data-tracking-action" in d}
assert tracking == {"student-demandes", "student-suivi"}, tracking
assert any("data-tracking-options" in d and "hidden" in d for _, d in page.elements)
assert not any(t == "button" and "data-action" in d for t,d in page.elements)

assert not page.find("a", href="/?page=login"), "Staff entry visible after identification"
csrf = page.find("input", name="csrf")[0]["value"]
status, _, _ = get("?page=student-logout", {"csrf": csrf})
assert status == 200
status, html, _ = get()
assert status == 200 and Page(html).find("section", **{"data-identified": "0"})
assert not any("data-action" in d for _, d in Page(html).elements)
print("PASS: public form, verified identity, action list, navigation and logout.")
