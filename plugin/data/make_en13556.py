#!/usr/bin/env python3
"""
Erzeugt en13556.json aus der aktuellen Wikipedia-Tabelle "EN 13556".

Voraussetzungen:
    python3 -m pip install requests beautifulsoup4

Aufruf:
    python3 make_en13556.py

Ergebnis:
    en13556.json im selben Verzeichnis

Struktur:
    {
      "ABAL": ["Abies alba"],
      "BTXX": ["Betula pendula", "Betula pubescens"]
    }
"""

import json
import re
from pathlib import Path
from urllib.parse import unquote

import requests
from bs4 import BeautifulSoup

URL = "https://de.wikipedia.org/wiki/EN_13556"
OUTPUT = Path(__file__).with_name("en13556.json")


def clean_taxon_name(value: str) -> str:
    """Entfernt Fußnotenmarker und normalisiert Leerraum."""
    value = re.sub(r"\[[^\]]+\]", "", value)
    value = re.sub(r"\s+", " ", value)
    return value.strip(" ,;")


def main():
    response = requests.get(
        URL,
        headers={"User-Agent": "HolzartenKatalog/1.0 (EN13556 table extraction)"},
        timeout=30,
    )
    response.raise_for_status()

    soup = BeautifulSoup(response.text, "html.parser")
    table = soup.select_one("table.wikitable")
    if table is None:
        raise RuntimeError("Die EN-13556-Tabelle wurde auf Wikipedia nicht gefunden.")

    result = {}
    for row in table.select("tr"):
        cells = row.find_all("td", recursive=False)
        if len(cells) < 3:
            continue

        code = clean_taxon_name(cells[0].get_text(" ", strip=True)).upper()
        if not re.fullmatch(r"[A-Z]{4}(?:\s*,\s*[A-Z]{4})?", code):
            continue

        # In der Spalte "Gattung / Art" sind die botanischen Namen verlinkt.
        names = []
        for link in cells[2].find_all("a"):
            name = clean_taxon_name(link.get_text(" ", strip=True))
            if name and name not in names:
                names.append(name)

        # Bei Kurzzeichen-Kombinationen (z. B. "SLCO, SLXX")
        # wird derselbe Taxon-Eintrag beiden Schlüsseln zugeordnet.
        for single_code in re.split(r"\s*,\s*", code):
            result[single_code] = names

    if not result:
        raise RuntimeError("Es wurden keine Datensätze erkannt; Tabellenstruktur prüfen.")

    OUTPUT.write_text(
        json.dumps(result, ensure_ascii=False, indent=4) + "\n",
        encoding="utf-8",
    )
    print(f"{len(result)} Kurzzeichen nach {OUTPUT} geschrieben.")


if __name__ == "__main__":
    main()
