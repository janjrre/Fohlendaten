"""Test-Ausgangsserver mit Verschlüsselung und Anmeldung. Legt jede Mail samt Empfängern in <ordner>/raus ab."""
import asyncio, json, ssl, sys, time
from pathlib import Path
from aiosmtpd.controller import Controller
from aiosmtpd.smtp import SMTP, AuthResult

ziel = Path(sys.argv[1])
raus = ziel / "raus"
raus.mkdir(exist_ok=True)
tls = ssl.create_default_context(ssl.Purpose.CLIENT_AUTH)
tls.load_cert_chain(ziel / "tls/server.pem", ziel / "tls/server.key")


class Annahme:
    async def handle_RCPT(self, server, session, envelope, address, rcpt_options):
        if address.startswith("gibtsnicht@"):
            return "550 Requested action not taken: mailbox unavailable"
        envelope.rcpt_tos.append(address)
        return "250 OK"

    async def handle_DATA(self, server, session, envelope):
        if "abbruch@example.com" in envelope.rcpt_tos:
            server.transport.abort()  # Mail ist übertragen, aber die Bestätigung kommt nie an.
            return "421 weg"
        if "langsam@example.com" in envelope.rcpt_tos:
            await asyncio.sleep(3)
        name = raus / f"{time.time_ns()}"
        name.with_suffix(".eml").write_bytes(envelope.original_content)
        name.with_suffix(".json").write_text(json.dumps({"von": envelope.mail_from, "an": envelope.rcpt_tos, "helo": session.host_name}))
        return "250 OK"


def anmelden(server, session, envelope, mechanism, daten):
    ok = daten.login == b"kontakt@example.org" and daten.password == 'geheim "ä" \\ 1'.encode()
    return AuthResult(success=ok)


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
