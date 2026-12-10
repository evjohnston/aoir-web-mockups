"""Harvest every SPIR record from spir.aoir.org over OAI-PMH (Dublin Core).

Writes data/spir-raw.xml.d/page-NNN.xml (raw, so nothing is lost) and
data/spir.json (cleaned: one object per paper). Polite: one request at a time.
Usage: python3 tools/harvest_spir.py
"""
import json, os, re, sys, time, urllib.request, urllib.parse
import xml.etree.ElementTree as ET

BASE = "https://spir.aoir.org/ojs/index.php/spir/oai"
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
RAW = os.path.join(ROOT, "data", "spir-raw")
NS = {"oai": "http://www.openarchives.org/OAI/2.0/", "dc": "http://purl.org/dc/elements/1.1/",
      "oai_dc": "http://www.openarchives.org/OAI/2.0/oai_dc/"}
os.makedirs(RAW, exist_ok=True)

def get(params):
    url = BASE + "?" + urllib.parse.urlencode(params)
    for attempt in range(5):
        try:
            req = urllib.request.Request(url, headers={"User-Agent": "aoir-site-migration/0.1"})
            return urllib.request.urlopen(req, timeout=120).read()
        except Exception as e:
            print("retry", attempt, e, file=sys.stderr); time.sleep(5 * (attempt + 1))
    raise SystemExit("failed: " + url)

params = {"verb": "ListRecords", "metadataPrefix": "oai_dc"}
n = 0
while True:
    body = get(params); n += 1
    open(os.path.join(RAW, "page-%03d.xml" % n), "wb").write(body)
    tok = ET.fromstring(body).find(".//oai:resumptionToken", NS)
    print("page", n, "token", (tok.text or "")[:20] if tok is not None else None, flush=True)
    if tok is None or not (tok.text or "").strip():
        break
    params = {"verb": "ListRecords", "resumptionToken": tok.text.strip()}
    time.sleep(1)
print("pages", n)
