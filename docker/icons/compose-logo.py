#!/usr/bin/env python3
"""Inserisce il simbolo di un progetto nella cornice personale.

Uso: compose-logo.py <cornice.svg> <simbolo.svg> <output.svg>
Esce con errore se la cornice non è un SVG con l'elemento id="mx-slot".
"""
import re
import sys
import xml.etree.ElementTree as ET

SVG = "http://www.w3.org/2000/svg"
ET.register_namespace("", SVG)
ET.register_namespace("xlink", "http://www.w3.org/1999/xlink")


def main(frame_path, symbol_path, out_path):
    frame = ET.parse(frame_path)
    slot = frame.getroot().find(f".//{{{SVG}}}svg[@id='mx-slot']")
    if slot is None:
        sys.exit(f'{frame_path}: manca l\'elemento id="mx-slot"')

    symbol = ET.parse(symbol_path).getroot()
    if "viewBox" not in symbol.attrib:
        size = [re.sub(r"px$", "", symbol.get(k, "")) for k in ("width", "height")]
        if not all(size):
            sys.exit(f"{symbol_path}: serve un viewBox (o width e height)")
        symbol.set("viewBox", f"0 0 {size[0]} {size[1]}")

    for key in ("x", "y", "width", "height"):
        symbol.set(key, slot.get(key))
    symbol.set("preserveAspectRatio", "xMidYMid meet")

    # il simbolo prende il posto dello slot, mantenendo l'ordine di disegno
    parent = next(p for p in frame.getroot().iter() if slot in list(p))
    index = list(parent).index(slot)
    parent.remove(slot)
    parent.insert(index, symbol)
    frame.write(out_path, encoding="utf-8", xml_declaration=True)


if __name__ == "__main__":
    if len(sys.argv) != 4:
        sys.exit(__doc__)
    main(*sys.argv[1:])
