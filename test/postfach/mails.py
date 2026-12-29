"""Füllt das Testpostfach mit erfundenen Mails, darunter bewusst schwierige und bösartige."""
import base64, imaplib, ssl, sys, time
from datetime import datetime, timedelta, timezone

tls = ssl.create_default_context(cafile=sys.argv[1])
im = imaplib.IMAP4_SSL("localhost", 11993, ssl_context=tls)
im.authenticate("PLAIN", lambda _: b"\0kontakt@example.org\0" + 'geheim "ä" \\ 1'.encode())
jetzt = datetime.now(timezone.utc)
nr = 0


def rein(roh, ordner="INBOX", marken="", alter=0):
    global nr
    nr += 1
    roh = roh.replace(b"\r\n", b"\n").replace(b"\n", b"\r\n")
    r = im.append(ordner, marken, imaplib.Time2Internaldate(jetzt - timedelta(minutes=alter)), roh)
    assert r[0] == "OK", r


def kopf(von="Anna Beispiel <anna@example.com>", betreff="Test", extra=""):
    return f"From: {von}\nTo: kontakt@example.org\nSubject: {betreff}\nMessage-ID: <test{nr}@example.com>\nDate: Tue, 29 Dec 2026 12:00:00 +0100\nMIME-Version: 1.0\n{extra}"


PNG = base64.encodebytes(base64.b64decode("iVBORw0KGgoAAAANSUhEUgAAAAoAAAAKCAYAAACNMs+9AAAAFUlEQVR42mNkYPhfz0AEYBxVSF+FAAhKDveksOjmAAAAAElFTkSuQmCC")).decode()

for name in ('"Entw&APw-rfe"', 'Papierkorb', 'Spam', '"Gesendete Objekte"'):
    im.select(name)  # legt den Ordner an
if im.select('"Leser &- Fans/2026"')[0] != "OK":
    im.create('"Leser &- Fans/2026"')

# Fülltext für das Blättern
for i in range(60):
    rein((kopf(f"Leser {i} <leser{i}@example.com>", f"Frage Nummer {i}") + f"Content-Type: text/plain; charset=utf-8\n\nHallo, hier kommt Frage {i}.\n").encode(), marken="(\\Seen)" if i > 2 else "", alter=2000 + i * 700)

# 1 Schlicht
rein((kopf("=?utf-8?Q?J=C3=B6rg_M=C3=BCller?= <joerg@example.com>", "=?utf-8?B?RnJhZ2UgenVtIERhdGVuY2hlY2s=?= =?utf-8?Q?_=C3=BCber_Zw=C3?= =?utf-8?Q?=B6lf_Punkte?=")
      + "Content-Type: text/plain; charset=utf-8\nContent-Transfer-Encoding: 8bit\n\nHallo,\n\nwoher kommt die Zahl „36“? Quelle: https://example.com/zahlen?a=1&b=2.\n\n> alter Text\n>> noch älter\n\nDas Zeichen &lt;b&gt; und <b>fett</b> bleiben Text.\n\nGrüße\nJörg\n").encode(), alter=5)

# 2 HTML mit allem, was nicht durchkommen darf
boese = """<html><head><title>x</title><style>p{color:#00713f}</style><script>window.top.gehackt=1</script><meta http-equiv="refresh" content="0;url=https://example.net/"><base href="https://example.net/"></head>
<body onload="window.top.gehackt=2" background="https://example.net/bg.png"><p>Schöne Grüße aus der <b>Nordkurve</b></p>
<img src="https://example.net/zaehlpixel.gif" alt="Zählpixel" onerror="window.top.gehackt=3"><img src="cid:bild1@example.com" alt="Raute" width="40">
<a href="javascript:window.top.gehackt=4">Falle</a> <a href="https://example.com/seite" onclick="gehackt=5">Guter Link</a>
<svg onload="window.top.gehackt=6"><script>window.top.gehackt=7</script></svg><iframe src="https://example.net/"></iframe><form action="https://example.net/"><input name="passwort"><button>Los</button></form>
<p>Maskiert: &lt;script&gt;window.top.gehackt=8&lt;/script&gt; &amp;lt;img src=x onerror=window.top.gehackt=9&amp;gt;</p>
<div style="background:url(https://example.net/css.png);position:fixed;top:0">Stil</div></body></html>"""
rein((kopf("Böser Absender <boese@example.net>", "HTML mit Bildern", "")
      + 'Content-Type: multipart/related; boundary="R"\n\n--R\nContent-Type: multipart/alternative; boundary="A"\n\n--A\nContent-Type: text/plain; charset=utf-8\n\nSchöne Grüße (Text)\n--A\nContent-Type: text/html; charset=utf-8\n\n'
      + boese + '\n--A--\n--R\nContent-Type: image/png; name="raute.png"\nContent-ID: <bild1@example.com>\nContent-Disposition: inline; filename="raute.png"\nContent-Transfer-Encoding: base64\n\n' + PNG + "\n--R--\n").encode(), alter=10)

# 3 Anhänge mit schwierigen Namen
rein((kopf(betreff="Tabelle und Fotos im Anhang") + 'Content-Type: multipart/mixed; boundary="M"\n\n--M\nContent-Type: text/plain; charset=utf-8\n\nIm Anhang.\n'
      + "--M\nContent-Type: application/pdf\nContent-Disposition: attachment;\n filename*0*=utf-8''Gr%C3%BC%C3%9Fe%20aus;\n filename*1*=%20M%C3%B6nchengladbach.pdf\nContent-Transfer-Encoding: base64\n\n" + base64.b64encode(b"%PDF-1.4 Testinhalt").decode()
      + '\n--M\nContent-Type: text/html; name="=?utf-8?Q?seite_=C3=A4.html?="\nContent-Disposition: attachment; filename="=?utf-8?Q?seite_=C3=A4.html?="\n\n<script>alert(1)</script>'
      + '\n--M\nContent-Type: application/octet-stream\nContent-Disposition: attachment; filename="../../wp-config.php"\n\nnur Text\n--M--\n').encode(), alter=15)

# 4 Alter Zeichensatz
rein(kopf("=?iso-8859-1?Q?K=E4the_Gro=DF?= <kaethe@example.com>", "=?iso-8859-1?Q?=DCber_die_Sechziger?=").encode() + b"Content-Type: text/plain; charset=iso-8859-1\nContent-Transfer-Encoding: quoted-printable\n\n=84Fr=FCher=93 kostete die Karte 5 =80.\n", alter=20)

# 5 Kaputte Mail ohne Absender und Betreff, mit rohen Bytes
rein(b"To: kontakt@example.org\nX-Unsinn: \xff\xfe\nContent-Type: text/plain; charset=gibtsnicht\n\nRohe Bytes \xe4\xf6\xfc hier\n", alter=25)

# 6 Weitergeleitete Mail als Anhang
rein((kopf(betreff="Fwd: Mail in der Mail") + 'Content-Type: multipart/mixed; boundary="W"\n\n--W\nContent-Type: text/plain\n\nSiehe unten.\n--W\nContent-Type: message/rfc822\n\nFrom: Innen <innen@example.com>\nSubject: Die innere Mail\nContent-Type: text/plain\n\nInnen drin\n--W--\n').encode(), alter=30)

# 7 Text, Bild, Text wie von Apple Mail
rein((kopf(betreff="Text Bild Text") + 'Content-Type: multipart/mixed; boundary="T"\n\n--T\nContent-Type: text/plain; charset=utf-8\n\nErster Teil\n--T\nContent-Type: image/png; name="foto.png"\nContent-Disposition: inline; filename="foto.png"\nContent-Transfer-Encoding: base64\n\n' + PNG + "\n--T\nContent-Type: text/plain; charset=utf-8\n\nZweiter Teil\n--T--\n").encode(), alter=35)

# 8 Viele Beteiligte, Komma im Namen, andere Antwortadresse
rein(('From: "Huber, Eva" <eva@example.com>\nReply-To: Redaktion <antwort@example.com>\nTo: Fohlendaten <kontakt@example.org>, "Maier, Uwe" <uwe@example.com>\nCc: Lisa <lisa@example.com>\nSubject: AW: Re: Runde "Datencheck" \\ Teil 2\n'
      + "Message-ID: <runde@example.com>\nReferences: " + " ".join(f"<eltern-{'x' * 60}-{i}@example.com>" for i in range(20)) + "\nContent-Type: text/plain; charset=utf-8\n\nAn alle.\n> schon zitiert\n").encode(), alter=40)

# 9 Ganz leer
rein((kopf(betreff="Leere Mail") + "\n").encode(), alter=45)

# 10 Großer Anhang (12 MB)
gross = base64.encodebytes(bytes(range(256)) * 46875).decode()
rein((kopf(betreff="Großer Anhang") + 'Content-Type: multipart/mixed; boundary="G"\n\n--G\nContent-Type: text/plain\n\nGross\n--G\nContent-Type: application/zip; name="gross.zip"\nContent-Disposition: attachment; filename="gross.zip"\nContent-Transfer-Encoding: base64\n\n' + gross + "\n--G--\n").encode(), alter=50)

# 11 Nur HTML in tiefer Verschachtelung mit Fußzeile einer Mailingliste
rein((kopf(betreff="Nur HTML") + 'Content-Type: multipart/mixed; boundary="L"\n\n--L\nContent-Type: text/html; charset=utf-8\nContent-Transfer-Encoding: base64\n\n' + base64.b64encode("<div>Zeile eins<br>Zeile zwei</div><p>Absatz &amp; mehr</p>".encode()).decode() + "\n--L\nContent-Type: text/plain\n\n_____ Fusszeile der Liste\n--L--\n").encode(), alter=55)

# 12 Absichtlich 90-fach verschachtelt: darf die Liste nicht lahmlegen
tief = "Content-Type: text/plain\n\nGanz innen\n"
for i in range(90):
    tief = f'Content-Type: multipart/mixed; boundary="t{i}"\n\n--t{i}\n{tief}\n--t{i}--\n'
rein((kopf(betreff="Matroschka") + tief).encode(), marken="(\\Seen)", alter=57)

# 13 HTML, das PHP und Browser verschieden lesen. In den Unterschieden stecken Ladebefehle. Dazu ein falscher Zeichensatz.
list_ = '<link rel="prerender" href="https://example.net/list{0}"><link rel="preconnect" href="https://example.net:44{0}"><img src="https://example.net/list{0}.png">'
tricks = """<html><head><meta charset="iso-8859-1"></head><body><p>Übergröße für 5 €</p>
<style><!--</style>""" + list_.format(1) + """--></style><xmp><p title="</xmp>""" + list_.format(2) + """">x</p></xmp>
<noscript><p title="</noscript>""" + list_.format(3) + """">y</p></noscript><!-->""" + list_.format(4) + """--><textarea><p title="</textarea>""" + list_.format(5) + """"></textarea>
<svg><style><a title="</style>""" + list_.format(6) + """"></a></style></svg><math><mtext><table><mglyph><style><!--</style><i title="-->""" + list_.format(7) + """"></i></style></mglyph></table></mtext></math>
<![CDATA[>""" + list_.format(8) + """]]><p>Ende der Tricks</p></body></html>"""
rein((kopf("Trick <trick@example.net>", "Zaubertrick") + "Content-Type: text/html; charset=utf-8\n\n" + tricks).encode(), marken="(\\Seen)", alter=51)

# 14 Kontaktformular: schreibt im Namen des Blogs, der Leser steht nur als Antwortadresse darin
rein(("From: Fohlendaten <kontakt@example.org>\nReply-To: Besucherin <besuch@example.com>\nTo: kontakt@example.org\nSubject: Kontaktformular\nMessage-ID: <formular@example.org>\nContent-Type: text/plain; charset=utf-8\n\nNachricht aus dem Formular\n").encode(), marken="(\\Seen)", alter=52)

# 15 Der einzige Text hat einen Dateinamen
rein((kopf(betreff="Text mit Namen") + 'Content-Type: text/plain; charset=utf-8; name="nachricht.txt"\nContent-Disposition: inline; filename="nachricht.txt"\n\nIch bin der Text.\n').encode(), marken="(\\Seen)", alter=53)

# 16 Tabelle und Link nur in HTML
rein((kopf(betreff="Bestellung") + 'Content-Type: text/html; charset=utf-8\n\n<table><tr><td>Trikot</td><td>90 €</td></tr></table><p>Mehr <a href="https://example.com/mehr?a=1&amp;b=2">steht hier</a>.</p>').encode(), marken="(\\Seen)", alter=54)

rein((kopf("Gewinnspiel <gewinn@example.net>", "Sie haben gewonnen") + "Content-Type: text/plain\n\nKlicken Sie hier.\n").encode(), ordner="Spam", alter=60)
im.logout()
print("Mails sind drin:", nr)
