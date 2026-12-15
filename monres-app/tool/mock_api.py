"""Servidor local que imita a Appapi (monres.us/appapi) para testar o app antes do deploy.

Pré-inscrição: reservar/cancelar ficam só na memória. MOCK_SEM_ROTA_NOVA=1 faz minhas_inscricoes
responder 404, para ver o app caindo na rota antiga (meus_cursos).

Le os dados publicos de https://monres.us/api e devolve no formato da Appapi.
Login de teste (so existe aqui): teste@monres.local / 123456.

Uso:  python -I tool/mock_api.py   (porta 8787; no emulador Android o endereco e 10.0.2.2:8787)
"""
import html
import json
import os
import re
import sys
import time
import urllib.request
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import parse_qs

SITE = "https://monres.us"
CATS = {
    10: (1, "#E0702A", "cat-intervencao.jpg"),
    11: (2, "#C9961A", "cat-vip.jpg"),
    12: (3, "#0F5E66", "cat-internacional.jpg"),
    27: (4, "#2B68AE", "cat-usg-geral.jpg"),
    28: (5, "#A08260", "cat-usg-msk.jpg"),
    26: (6, "#7E62B0", "cat-eventos.jpg"),
}
CACHE = {}
LATENCIA = 0.6  # segundos, para ver os estados de carregamento


def get(path):
    if path not in CACHE or time.time() - CACHE[path][0] > 300:
        with urllib.request.urlopen(SITE + path, timeout=30) as r:
            CACHE[path] = (time.time(), json.loads(r.read().decode("utf-8", "replace")))
    return CACHE[path][1]


def corrigir(t):
    return re.sub("�([\u0080-¿])", lambda m: (b"\xc3" + bytes([ord(m.group(1))])).decode("utf-8"), t or "")


def limpar(t):
    t = html.unescape(re.sub(r"<[^>]+>", " ", corrigir(t))).replace("\xa0", " ")
    return re.sub(r"\s+", " ", t).strip()


def html_app(t):
    t = corrigir(t)
    t = re.sub(r"<o:?p>\s*</o:?p>|<o>\s*</o>", "", t, flags=re.I)
    t = re.sub(r"<(?!/?(p|br|b|strong|i|em|ul|ol|li)\b)[^>]+>", "", t, flags=re.I)
    t = re.sub(r"<(p|b|strong|i|em|ul|ol|li)\s[^>]*>", r"<\1>", t, flags=re.I)
    t = re.sub(r"<p>\s*(&nbsp;|\s)*</p>", "", t, flags=re.I)
    return re.sub(r"\s*\n\s*", " ", t).strip()


def telefone(numero, legenda):
    d = re.sub(r"\D", "", numero)
    if len(d) <= 11:
        d = "55" + d
    loc = d[2:]
    fmt = f"({loc[:2]}) {loc[2:7]}-{loc[7:]}" if len(loc) == 11 else numero
    return {"numero": "+55 " + fmt, "legenda": legenda, "whatsapp": "https://wa.me/" + d}


def usuario_rede(url):
    p = [x for x in re.sub(r"^https?://[^/]+", "", url).split("/") if x]
    return "@" + p[-1].lstrip("@") if p else ""


def inicio():
    conf = get("/api/contato")[0]
    tels = [telefone(conf["telefone"], "Número oficial do Prof. Dr. Monres Gomes"),
            telefone(conf["telefone_2"], "Secretaria de Cursos – Meire Gomes"),
            telefone("(62) 99907-3640", "Consultores de Vendas")]
    redes = [{"rede": "instagram", "url": conf["instagram"], "usuario": usuario_rede(conf["instagram"])},
             {"rede": "tiktok", "url": "https://www.tiktok.com/@drmonres", "usuario": "@drmonres"},
             {"rede": "x", "url": conf["twitter"], "usuario": usuario_rede(conf["twitter"])},
             {"rede": "facebook", "url": conf["facebook"], "usuario": usuario_rede(conf["facebook"])}]
    cats = []
    for c in get("/api/categories"):
        i = int(c["id"])
        o, cor, foto = CATS.get(i, (100 + i, "#5A6B78", ""))
        cats.append({"id": i, "nome": c["name"].strip(), "slug": c["slug"], "ordem": o, "cor": cor,
                     "foto": f"{SITE}/assets/frontend/default/img/categorias/{foto}" if foto else "",
                     "miniatura": c["thumbnail"], "total": int(c["number_of_courses"])})
    cats.sort(key=lambda x: x["ordem"])
    inst = get("/api/institucional")[0]
    itens = [limpar(x) for x in re.findall(r"<li[^>]*>(.*?)</li>", corrigir(inst["conteudo"]), re.S)]
    est = corrigir(get("/api/estrangeiro")[0]["mensagem"])
    msgs = []
    for cod, rot in (("pt", "Português"), ("es", "Español"), ("en", "English")):
        m = re.search(re.escape(rot) + r"\s*:?\s*</b>\s*:?\s*(.*?)</p>", est, re.S)
        msgs.append({"idioma": cod, "rotulo": rot, "texto": limpar(m.group(1)) if m else ""})
    site = conf.get("site") or "https://www.monres.us"
    if not site.startswith("http"):
        site = "https://" + site
    return {
        "categorias": cats,
        "contato": {"titulo": "Fale com a nossa equipe!",
                    "texto": "Informações sobre cursos, pós-graduações, eventos e inscrições. Conte com nossos canais oficiais para um atendimento personalizado e de excelência.",
                    "telefones": tels, "email": conf["email_contato"], "site": site, "redes": redes,
                    "endereco": limpar(conf.get("endereco")), "latitude": conf.get("latitude"), "longitude": conf.get("longitude")},
        "institucional": {"nome": "Prof. Dr. Monres José Gomes",
                          "foto": f"{SITE}/uploads/pages/{inst['foto']}.jpg" if inst.get("foto") else "",
                          "itens": itens, "lattes": inst.get("link", "")},
        "internacional": {"titulo": "Aluno Internacional", "mensagens": msgs, "contatos": tels},
        "atualizado_em": time.strftime("%Y-%m-%dT%H:%M:%S"),
    }


def cursos(lista=None):
    out = []
    for c in lista if lista is not None else get("/api/courses"):
        preco = float(c["discounted_price"] if c.get("discount_flag") == "1" else (c.get("price_raw") or re.sub(r"[^\d.]", "", c["price"]) or 0))
        gratis = c.get("is_free_course") == "1"
        out.append({
            "id": int(c["id"]), "titulo": limpar(c["title"]), "resumo": limpar(c["short_description"]),
            "categoria_id": int(c["category_id"]), "imagem": c["thumbnail"],
            "data_inicio": c["data_inicio"], "data_termino": c["data_termino"], "data_texto": limpar(c["data_personalizada"]),
            "carga_horaria": str(c["carga_horaria"] or "").strip(), "local": limpar(c["location"]),
            "latitude": c.get("lat"), "longitude": c.get("lon"), "gratuito": gratis, "preco": preco,
            "preco_texto": "Gratuito" if gratis else (("R$ " + f"{preco:,.2f}".replace(",", "X").replace(".", ",").replace("X", ".")) if preco > 0 else "Sob consulta"),
            "avaliacao": int(c["rating"]), "avaliacoes": int(c["number_of_ratings"]),
            "descricao": html_app(c["description"]), "programacao": html_app(c["programacao"]),
            "objetivos": [limpar(x) for x in (c["outcomes"] or []) if limpar(x)],
            "requisitos": [limpar(x) for x in (c["requirements"] or []) if limpar(x)],
            "link": c["shareable_link"],
        })
    return out


STATUS = {
    "pre_inscricao": ("Pré-inscrição realizada", "Recebemos seu pedido. Nossa equipe entrará em contato para confirmar a vaga."),
    "aguardando_pagamento": ("Aguardando pagamento", "Sua vaga está reservada. Combine o pagamento com a equipe para confirmar a inscrição."),
    "confirmada": ("Inscrição confirmada", "Sua vaga está garantida. Nos vemos no curso!"),
    "concluida": ("Curso concluído", "Você participou deste curso."),
    "cancelada": ("Cancelada", "Esta pré-inscrição foi cancelada."),
}
RESERVAS = {}  # course_id -> (status, quando); some ao reiniciar o mock


def encerrado(c):
    fim = c.get("data_termino") or c.get("data_inicio") or ""
    return bool(fim) and fim[:10] < time.strftime("%Y-%m-%d")


def inscricoes():
    """Uma matrícula futura, uma concluída e as pré-inscrições feitas nesta execução.
    MOCK_STATUS=aguardando_pagamento (variável de ambiente) muda o status das reservas, para ver a tela."""
    todos = cursos()
    futuros = [c for c in todos if not encerrado(c) and c["data_inicio"]]
    passados = [c for c in todos if encerrado(c)]
    itens = {}
    if futuros:
        itens[futuros[-1]["id"]] = ("confirmada", "2026-11-20T10:00:00")
    if passados:
        itens[passados[0]["id"]] = ("confirmada", "2026-03-02T10:00:00")
    for cid, (st, quando) in RESERVAS.items():
        itens.setdefault(cid, (st, quando))
    out = []
    por_id = {c["id"]: c for c in todos}
    for cid, (st, quando) in itens.items():
        c = por_id.get(cid)
        if not c:
            continue
        fim = encerrado(c)
        if st == "confirmada" and fim:
            st = "concluida"
        out.append({"curso": c, "status": st, "status_texto": STATUS[st][0], "descricao": STATUS[st][1], "data": quando,
                    "pode_cancelar": (not fim) and st in ("pre_inscricao", "aguardando_pagamento")})
    out.sort(key=lambda i: (i["status"] in ("concluida", "cancelada"), i["curso"]["data_inicio"]))
    return out


def ics(cid):
    c = next((x for x in cursos() if x["id"] == cid), None)
    if not c or not c["data_inicio"]:
        return None
    ini = c["data_inicio"][:10].replace("-", "")
    fim = time.strftime("%Y%m%d", time.localtime(time.mktime(time.strptime((c["data_termino"] or c["data_inicio"])[:10], "%Y-%m-%d")) + 86400 + 3600))
    esc = lambda t: t.replace("\\", "\\\\").replace(";", "\\;").replace(",", "\\,").replace("\n", "\\n")  # noqa: E731
    linhas = ["BEGIN:VCALENDAR", "VERSION:2.0", "PRODID:-//Monres//Cursos//PT", "CALSCALE:GREGORIAN", "METHOD:PUBLISH", "BEGIN:VEVENT",
              f"UID:curso-{cid}@monres.us", "DTSTAMP:" + time.strftime("%Y%m%dT%H%M%SZ", time.gmtime()),
              f"DTSTART;VALUE=DATE:{ini}", f"DTEND;VALUE=DATE:{fim}", "SUMMARY:" + esc(c["titulo"]),
              "LOCATION:" + esc(c["local"]), "DESCRIPTION:" + esc(c["data_texto"]), "END:VEVENT", "END:VCALENDAR"]
    return "\r\n".join(linhas) + "\r\n"


USUARIO = {"id": 1, "nome": "Teste", "sobrenome": "Monres", "email": "teste@monres.local", "especialidade": "ORTOPEDIA E TRAUMATOLOGIA",
           "cidade": "Goiânia", "estado": "GO", "celular": "62 999999999", "foto": ""}
TOKEN = "token-de-teste"
# Para as capturas da loja: MOCK_NOME="Nome Sobrenome" e MOCK_EMAIL trocam o que o app mostra
# (o login continua sendo teste@monres.local).
LOGIN = USUARIO["email"]
if os.environ.get("MOCK_NOME"):
    USUARIO["nome"], _, USUARIO["sobrenome"] = os.environ["MOCK_NOME"].partition(" ")
if os.environ.get("MOCK_EMAIL"):
    USUARIO["email"] = os.environ["MOCK_EMAIL"]


class H(BaseHTTPRequestHandler):
    def _send(self, code, obj):
        body = json.dumps(obj, ensure_ascii=False).encode("utf-8")
        self.send_response(code)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Access-Control-Allow-Origin", "*")
        self.send_header("Access-Control-Allow-Headers", "*")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def do_OPTIONS(self):
        self._send(200, {})

    def _token_ok(self):
        return self.headers.get("X-Monres-Token") == TOKEN

    def do_GET(self):
        time.sleep(LATENCIA)
        p = self.path.split("?")[0].rstrip("/")
        try:
            if p == "/appapi/inicio":
                return self._send(200, inicio())
            if p == "/appapi/cursos":
                return self._send(200, cursos())
            if p.startswith("/appapi/agenda/"):
                corpo = ics(int(p.rsplit("/", 1)[1]))
                if corpo is None:
                    return self._send(404, {"ok": False, "mensagem": "Curso sem data definida."})
                dados = corpo.encode("utf-8")
                self.send_response(200)
                self.send_header("Content-Type", "text/calendar; charset=utf-8")
                self.send_header("Content-Length", str(len(dados)))
                self.end_headers()
                self.wfile.write(dados)
                return None
            if p == "/appapi/minhas_inscricoes":
                if os.environ.get("MOCK_SEM_ROTA_NOVA") == "1":
                    return self._send(404, {"status": False, "error": "Unknown method"})
                if not self._token_ok():
                    return self._send(401, {"ok": False, "mensagem": "Sua sessão expirou. Entre de novo."})
                return self._send(200, inscricoes())
            if p in ("/appapi/meus_cursos", "/appapi/perfil"):
                if not self._token_ok():
                    return self._send(401, {"ok": False, "mensagem": "Sua sessão expirou. Entre de novo."})
                if p.endswith("perfil"):
                    return self._send(200, {"ok": True, "usuario": USUARIO})
                return self._send(200, cursos()[2:4])
        except Exception as e:  # noqa: BLE001
            return self._send(500, {"ok": False, "mensagem": str(e)})
        self._send(404, {"ok": False, "mensagem": "rota desconhecida"})

    def do_POST(self):
        time.sleep(LATENCIA)
        p = self.path.split("?")[0].rstrip("/")
        n = int(self.headers.get("Content-Length") or 0)
        dados = {k: v[0] for k, v in parse_qs(self.rfile.read(n).decode("utf-8")).items()}
        if p == "/appapi/entrar":
            if dados.get("email") == LOGIN and dados.get("password") == "123456":
                return self._send(200, {"ok": True, "token": TOKEN, "usuario": USUARIO})
            return self._send(401, {"ok": False, "mensagem": "E-mail ou senha incorretos."})
        if p == "/appapi/cadastro":
            if not dados.get("email") or not dados.get("password"):
                return self._send(400, {"ok": False, "mensagem": "Preencha nome, sobrenome, e-mail e senha."})
            u = dict(USUARIO, nome=dados.get("first_name", ""), sobrenome=dados.get("last_name", ""), email=dados["email"])
            return self._send(200, {"ok": True, "mensagem": "Cadastro feito. Bem-vindo!", "token": TOKEN, "usuario": u})
        if p == "/appapi/senha":
            return self._send(200, {"ok": True, "mensagem": "Se houver uma conta com este e-mail, você receberá uma nova senha em instantes."})
        if p in ("/appapi/reservar", "/appapi/cancelar_reserva"):
            if not self._token_ok():
                return self._send(401, {"ok": False, "mensagem": "Faça login para continuar."})
            cid = int(dados.get("course_id") or 0)
            curso = next((c for c in cursos() if c["id"] == cid), None)
            if not curso:
                return self._send(400, {"ok": False, "mensagem": "Curso não encontrado."})
            if p.endswith("cancelar_reserva"):
                if cid not in RESERVAS:
                    return self._send(400, {"ok": False, "mensagem": "Pré-inscrição não encontrada."})
                RESERVAS[cid] = ("cancelada", time.strftime("%Y-%m-%dT%H:%M:%S"))
                return self._send(200, {"ok": True, "mensagem": "Pré-inscrição cancelada."})
            if encerrado(curso):
                return self._send(409, {"ok": False, "mensagem": "Esta turma já foi encerrada."})
            if any(i["curso"]["id"] == cid and i["status"] in ("confirmada", "concluida") for i in inscricoes()):
                return self._send(409, {"ok": False, "mensagem": "Você já está inscrito neste curso."})
            print("reserva:", {k: dados.get(k, "") for k in ("course_id", "crm", "mensagem")}, file=sys.stderr)
            RESERVAS[cid] = (os.environ.get("MOCK_STATUS") or "pre_inscricao", time.strftime("%Y-%m-%dT%H:%M:%S"))
            item = next(i for i in inscricoes() if i["curso"]["id"] == cid)
            return self._send(200, {"ok": True, "inscricao": item,
                                    "mensagem": "Pré-inscrição registrada. Nossa equipe entrará em contato para confirmar sua vaga."})
        if p == "/appapi/excluir_conta":
            if not self._token_ok():
                return self._send(401, {"ok": False, "mensagem": "Faça login para continuar."})
            if dados.get("password") != "123456":
                return self._send(401, {"ok": False, "mensagem": "Senha incorreta."})
            return self._send(200, {"ok": True, "mensagem": "Sua conta foi excluída."})
        self._send(404, {"ok": False, "mensagem": "rota desconhecida"})

    def log_message(self, fmt, *args):
        sys.stderr.write("%s %s\n" % (self.command, self.path))


if __name__ == "__main__":
    porta = int(sys.argv[1]) if len(sys.argv) > 1 else 8787
    print(f"mock da Appapi em http://127.0.0.1:{porta}")
    ThreadingHTTPServer(("0.0.0.0", porta), H).serve_forever()
