"""Controleer een draaiende leesomgeving tegen de meegeleverde eerste druk."""
import json
import sys
import xml.etree.ElementTree as ET
from html.parser import HTMLParser
from pathlib import Path
from urllib.error import HTTPError
from urllib.parse import urlsplit
from urllib.request import build_opener, ProxyHandler

ROOT = Path(__file__).resolve().parents[1]
SOURCE = ROOT / "database/data/gedichten.json"
BASE = sys.argv[1].rstrip("/") if len(sys.argv) == 2 else "http://127.0.0.1:8765"
client = build_opener(ProxyHandler({}))


class TextNodes(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.nodes = []
        self.links = []

    def handle_data(self, data):
        self.nodes.append(data)

    def handle_starttag(self, tag, attrs):
        href = dict(attrs).get("href")
        if tag == "a" and href:
            self.links.append(urlsplit(href).path)


def fetch(path):
    with client.open(BASE + path, timeout=15) as response:
        return response.read().decode("utf-8"), response.url


def page(path):
    parsed = TextNodes()
    body, _ = fetch(path)
    parsed.feed(body)
    return parsed


def main():
    raw = SOURCE.read_bytes()
    poems = json.loads(raw)
    for path in ["/", "/bundels", "/over-de-auteur", "/privacy", "/contact", "/up"]:
        fetch(path)
    index = page("/bundels/stadslicht")
    links = list(dict.fromkeys(path for path in index.links if path.startswith("/gedichten/")))
    if len(links) != len(poems):
        raise ValueError("Aantal gedichten in de inhoudsopgave wijkt af.")
    sitemap = ET.fromstring(fetch("/sitemap.xml")[0])
    paths = {urlsplit(node.text).path for node in sitemap.iter() if node.tag.endswith("}loc")}
    for index, (path, poem) in enumerate(zip(links, poems)):
        doc = page(path)
        text = " ".join(doc.nodes)
        if path not in paths or poem["body"] not in doc.nodes or any(poem[key] not in text for key in ["title", "verse"]):
            raise ValueError(f"Bronvergelijking of sitemap mislukt voor {path}")
        for adjacent in links[max(0, index - 1):index] + links[index + 1:index + 2]:
            if adjacent not in doc.links:
                raise ValueError(f"Leesnavigatie ontbreekt op {path}")
    _, location = fetch("/admin")
    if urlsplit(location).path != "/admin/inloggen":
        raise ValueError("Aanmelding voor beheer ontbreekt.")
    for path in ["/onbekend-gedicht", "/.env", "/vendor/autoload.php", "/storage/logs/laravel.log", "/database/data/gedichten.json"]:
        try:
            fetch(path)
        except HTTPError as exc:
            if exc.code in (403, 404):
                continue
            raise
        raise ValueError(f"Onverwacht toegankelijke URL: {path}")
    print("Geslaagd: 10 integrale teksten, volgorde, inspiratiebronnen, leesnavigatie, sitemap, publieke routes, beheerlogin en afgeschermde bestanden.")


if __name__ == "__main__":
    main()
