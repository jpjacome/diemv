"""Builds world/data/world.json for the DIEM V globe.

Input: Natural Earth 1:50m (public domain)
  ne_50m_admin_0_countries.geojson
  ne_50m_populated_places.geojson (the full file: it has NAME_ES)
  https://github.com/nvkelso/natural-earth-vector/tree/master/geojson

Output: countries (Spanish names, focus point), land dots (lat, lng, country) on an
even Fibonacci sphere, and the biggest cities per country.

  python build_world_data.py <countries.geojson> <places.geojson> <out.json> [N]
"""
import json
import math
import sys

import numpy as np

CONTINENT_ES = {
    "Africa": "África", "Antarctica": "Antártida", "Asia": "Asia", "Europe": "Europa",
    "North America": "Norteamérica", "Oceania": "Oceanía", "South America": "Sudamérica",
    "Seven seas (open ocean)": "Océano",
}


def fibonacci_sphere(n):
    i = np.arange(n) + 0.5
    lat = np.degrees(np.arcsin(1 - 2 * i / n))
    lng = (np.degrees(np.pi * (1 + 5 ** 0.5) * i) + 180) % 360 - 180
    return lat, lng


def rings_of(geom):
    if geom["type"] == "Polygon":
        return [geom["coordinates"]]
    return geom["coordinates"]


def inside(px, py, polygon):
    """Even-odd ray casting over all rings of one polygon (holes included)."""
    result = np.zeros(px.shape, dtype=bool)
    for ring in polygon:
        r = np.asarray(ring, dtype=float)
        x1, y1 = r[:-1, 0], r[:-1, 1]
        x2, y2 = r[1:, 0], r[1:, 1]
        for a, b, c, d in zip(x1, y1, x2, y2):
            cond = (b > py) != (d > py)
            if not cond.any():
                continue
            xint = (c - a) * (py - b) / ((d - b) or 1e-12) + a
            result ^= cond & (px < xint)
    return result


def main(countries_path, places_path, out_path, n=45000):
    countries_src = json.load(open(countries_path, encoding="utf-8"))["features"]
    places_src = json.load(open(places_path, encoding="utf-8"))["features"]

    lat, lng = fibonacci_sphere(n)
    owner = np.full(n, -1)

    countries = []
    for f in countries_src:
        p = f["properties"]
        iso2 = p.get("ISO_A2_EH") or p.get("ISO_A2")
        countries.append({
            "iso2": iso2 if iso2 and iso2 != "-99" else "",
            "iso3": p.get("ADM0_A3") or "",
            "name": p.get("NAME_ES") or p.get("NAME"),
            "continent": CONTINENT_ES.get(p.get("CONTINENT"), p.get("CONTINENT")),
            "pop": int(p.get("POP_EST") or 0),
            "lat": round(float(p.get("LABEL_Y") or 0), 2),
            "lng": round(float(p.get("LABEL_X") or 0), 2),
        })

    for ci, f in enumerate(countries_src):
        for polygon in rings_of(f["geometry"]):
            outer = np.asarray(polygon[0])
            minx, miny = outer.min(axis=0)
            maxx, maxy = outer.max(axis=0)
            m = (owner < 0) & (lng >= minx) & (lng <= maxx) & (lat >= miny) & (lat <= maxy)
            idx = np.nonzero(m)[0]
            if idx.size == 0:
                continue
            hit = inside(lng[idx], lat[idx], polygon)
            owner[idx[hit]] = ci

    dots = [(round(float(lat[i]), 2), round(float(lng[i]), 2), int(owner[i])) for i in np.nonzero(owner >= 0)[0]]
    counts = np.bincount(owner[owner >= 0], minlength=len(countries))
    for ci, c in enumerate(countries):  # tiny countries: at least one dot, at their label point
        if counts[ci] == 0:
            dots.append((c["lat"], c["lng"], ci))
        c["dots"] = int(max(counts[ci], 1))

    by_a3 = {c["iso3"]: i for i, c in enumerate(countries)}
    cities = {}
    for f in places_src:
        p = {k.lower(): v for k, v in f["properties"].items()}
        ci = by_a3.get(p.get("adm0_a3"))
        if ci is None:
            continue
        name = p.get("name_es") or p.get("name")
        cities.setdefault(ci, []).append((int(p.get("pop_max") or 0), name, round(p["latitude"], 2), round(p["longitude"], 2)))
    city_list = []
    for ci, lst in cities.items():
        for pop, name, la, ln in sorted(lst, reverse=True)[:8]:
            city_list.append([name, ci, la, ln, pop])

    out = {
        "source": "Natural Earth 1:50m (public domain)",
        "countries": countries,
        "dots": [v for d in dots for v in d],
        "cities": city_list,
    }
    json.dump(out, open(out_path, "w", encoding="utf-8"), ensure_ascii=False, separators=(",", ":"))
    print(f"countries {len(countries)} · dots {len(dots)} · cities {len(city_list)}")


if __name__ == "__main__":
    main(*sys.argv[1:4], *(int(a) for a in sys.argv[4:5]))
