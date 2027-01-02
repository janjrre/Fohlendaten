"""Test-Ausgangsserver mit Verschlüsselung und Anmeldung. Legt jede Mail samt Empfängern in <ordner>/raus ab.

In <ordner>/regel steht, wie er sich anstellt: leer heißt normal, „grenze 3“ nimmt noch drei Mails an und sagt dann wie IONOS
„Mail send limit exceeded“, „zu“ lehnt jede Adresse ab, „nein“ jede Mail, „spaeter“ will gerade keine.
"""
import asyncio, json, ssl, sys, time
from pathlib import Path
from aiosmtpd.controller import Controller
from aiosmtpd.smtp import SMTP, AuthResult

ziel = Path(sys.argv[1])
raus = ziel / "raus"
raus.mkdir(exist_ok=True)
tls = ssl.create_default_context(ssl.Purpose.CLIENT_AUTH)
tls.load_cert_chain(ziel / "tls/server.pem", ziel / "tls/server.key")


def regel():
    datei = ziel / "regel"
    return (datei.read_text().split() if datei.exists() else []) or [""]


class Annahme:
    async def handle_MAIL(self, server, session, envelope, address, mail_options):
        if regel()[0] == "spaeter":
            return "451 Requested action aborted: local error in processing"
        envelope.mail_from = address
        return "250 OK"

    async def handle_RCPT(self, server, session, envelope, address, rcpt_options):
        was = regel()
        if was[0] == "zu":
            return "550 5.7.1 Sender address not allowed"
        if was == ["grenze", "0"]:
            return "450 Mail send limit exceeded."
        if address.startswith("spaeter@"):
            return "450 4.1.2 Domain not found"
        if address.startswith("gibtsnicht@"):
            return "550 Requested action not taken: mailbox unavailable"
        envelope.rcpt_tos.append(address)
        return "250 OK"

    async def handle_DATA(self, server, session, envelope):
        if "abbruch@example.com" in envelope.rcpt_tos:
            server.transport.abort()  # Mail ist übertragen, aber die Bestätigung kommt nie an.
            return "421 weg"
        was = regel()
        if was[0] == "nein":
            return "554 Transaction failed"
        if was[0] == "grenze":
            (ziel / "regel").write_text(f"grenze {int(was[1]) - 1}")
        if "langsam@example.com" in envelope.rcpt_tos:
            await asyncio.sleep(3)
        name = raus / f"{time.time_ns()}"
        name.with_suffix(".eml").write_bytes(envelope.original_content)
        name.with_suffix(".json").write_text(json.dumps({"von": envelope.mail_from, "an": envelope.rcpt_tos, "helo": session.host_name}))
        return "250 OK"


def anmelden(server, session, envelope, mechanism, daten):
    ok = daten.login == b"kontakt@example.org" and daten.password == 'geheim "ä" \\ 1'.encode()
    return AuthResult(success=ok, handled=False)  # sonst antwortet der Server bei „nein“ gar nicht


class MitSSL(Controller):
    def factory(self):
        return SMTP(self.handler, authenticator=anmelden, auth_required=True, auth_require_tls=False, hostname="localhost", data_size_limit=60_000_000)


class MitStartTLS(Controller):
    def factory(self):
        return SMTP(self.handler, authenticator=anmelden, auth_required=True, tls_context=tls, require_starttls=True, hostname="localhost")


MitSSL(Annahme(), hostname="127.0.0.1", port=11465, ssl_context=tls, server_hostname="localhost").start()
if "--starttls" in sys.argv:
    MitStartTLS(Annahme(), hostname="127.0.0.1", port=11587).start()
print("SMTP bereit", flush=True)
while True:
    time.sleep(3600)
