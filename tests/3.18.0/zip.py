"""Validate the independently readable ZIP emitted by site.cjs."""
from zipfile import ZipFile
from html.parser import HTMLParser
from urllib.parse import urlparse, unquote
import json, posixpath, re, sys
class Links(HTMLParser):
    def __init__(self):
        super().__init__(); self.links=[]
    def handle_starttag(self, tag, attrs):
        for key,value in attrs:
            if key in ['src','href','poster','xlink:href'] and value:
                self.links.append(value)
with ZipFile(sys.argv[1]) as archive:
    assert archive.testzip() is None
    files=set(archive.namelist())
    assert len(files)==len(archive.namelist())
    assert {'index.html','à-propos/index.html','blog/bonjour/index.html','category/amis/index.html','page/2/index.html','LIRE-MOI.txt','export-report.json'} <= files
    report=json.loads(archive.read('export-report.json'))
    assert len(report['pages'])==5
    assert any('page/3' in s for s in report['warnings'])
    for name in files:
        links=[]
        if name.endswith('.html'):
            text=archive.read(name).decode()
            assert 'SOURCE-SECRET' not in text and 'REST-SECRET' not in text
            parser=Links(); parser.feed(text); links=parser.links
            links += re.findall(r'url\("([^"]+)"\)', text)
        elif name.endswith('.css'):
            links=re.findall(r'url\("([^"]+)"\)', archive.read(name).decode())
        for link in links:
            parsed=urlparse(link)
            if parsed.scheme or not parsed.path: continue
            target=posixpath.normpath(posixpath.join(posixpath.dirname(name),unquote(parsed.path)))
            assert target in files, (name,link,target)
    assert any(n.endswith('.woff2') for n in files)
    assert sum(n.endswith('.png') for n in files)==1
print('PASS: independent ZIP reader, CRCs, Unicode filenames, all local HTML/CSS links, shared fonts/image and report')
