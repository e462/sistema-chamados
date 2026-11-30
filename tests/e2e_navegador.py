#!/usr/bin/env python3
"""
Teste opcional em NAVEGADOR REAL (Chrome/Chromium via Playwright) dos fluxos principais.
Requisitos: pip install playwright  (e um Chrome/Chromium instalado)
Uso: sirva o sistema (php -S localhost:8080 -t public), rode `php scripts/seed.php --demo` num banco novo e:
     BASE=http://localhost:8080 CHROME=/caminho/do/chrome python3 tests/e2e_navegador.py
"""
import os, sys, uuid
from playwright.sync_api import sync_playwright

BASE = os.environ.get("BASE", "http://127.0.0.1:8081")
CHROME = os.environ.get("CHROME")  # vazio = Chromium do Playwright
falhas = 0
def check(desc, cond):
    global falhas
    print(("  ok   " if cond else "  FAIL ") + desc)
    if not cond: falhas += 1

with sync_playwright() as p:
    kw = {"executable_path": CHROME} if CHROME else {}
    br = p.chromium.launch(args=["--no-sandbox"], **kw)
    ctx = br.new_context(viewport={"width": 1360, "height": 860})
    pg = ctx.new_page()
    dialogos, erros_js, violacoes = [], [], []
    pg.on("dialog", lambda d: (dialogos.append(d.message), d.dismiss()))
    pg.on("pageerror", lambda e: erros_js.append(str(e)))
    pg.on("console", lambda m: violacoes.append(m.text) if "Content Security Policy" in m.text else None)

    def entrar(email):
        pg.goto(BASE + "/login.php")
        pg.fill("#email", email); pg.fill("#senha", "Demo@2026")
        pg.click("main form button[type=submit]"); pg.wait_for_url("**/index.php")

    print("Login e botão de mostrar senha")
    pg.goto(BASE + "/login.php"); pg.fill("#senha", "segredo123")
    check("senha começa oculta", pg.get_attribute("#senha", "type") == "password")
    pg.click(".ver-senha")
    check("clique no olho mostra a senha", pg.get_attribute("#senha", "type") == "text")
    pg.click(".ver-senha")
    check("novo clique oculta de novo", pg.get_attribute("#senha", "type") == "password")
    entrar("carlos@empresa.test")
    check("login leva ao painel", pg.url.endswith("/index.php"))

    print("Criar, editar e excluir pelos botões da lista")
    t1 = "E2E " + uuid.uuid4().hex[:6]
    pg.goto(BASE + "/chamado-novo.php")
    pg.fill("#titulo", t1); pg.fill("#descricao", "Descrição de teste com tamanho suficiente")
    pg.select_option("#categoria", "software"); pg.click("main form button[type=submit]")
    check("chamado criado como pendente", "Pendente" in pg.inner_text("main") and "chamado.php?id=" in pg.url)
    pg.goto(BASE + "/chamados.php")
    linha = pg.locator("tr", has_text=t1)
    check("linha do chamado novo tem Editar e Excluir", linha.locator("a:has-text('Editar')").count() == 1 and linha.locator("a:has-text('Excluir')").count() == 1)
    linha.locator("a:has-text('Editar')").click()
    pg.fill("#titulo", t1 + " (editado)"); pg.click("main form button[type=submit]")
    check("edição salva", t1 + " (editado)" in pg.inner_text("main"))
    pg.goto(BASE + "/chamados.php")
    pg.locator("tr", has_text=t1).locator("a:has-text('Excluir')").click()
    pg.click("button:has-text('Sim, excluir')")
    check("excluído: aviso e sumiu da lista", "Chamado excluído" in pg.inner_text("main") and t1 not in pg.inner_text("main"))
    pg.goto(BASE + "/chamados.php")
    check("chamados em atendimento/resolvido não têm Excluir", pg.locator("tr", has_text="Falha de conexão").locator("a:has-text('Excluir')").count() == 0)

    print("XSS no navegador (nenhum alert pode disparar)")
    for payload in ["<img src=x onerror=alert('xss1')>", "<script>alert('xss2')</script>", "\"><svg onload=alert('xss3')>"]:
        pg.goto(BASE + "/chamado-novo.php")
        pg.fill("#titulo", payload); pg.fill("#descricao", payload + " texto longo")
        pg.select_option("#categoria", "outros"); pg.click("main form button[type=submit]")
        pg.goto(BASE + "/chamados.php"); pg.goto(BASE + "/index.php")
    check("nenhum diálogo alert() abriu (carlos)", dialogos == [])
    pg.click(".sair button")
    entrar("roberto@empresa.test")
    pg.goto(BASE + "/admin/chamados.php"); pg.goto(BASE + "/index.php")
    check("nenhum diálogo alert() abriu (admin vendo os mesmos chamados)", dialogos == [])
    check("nenhum erro de JavaScript", erros_js == [])
    check("nenhuma violação de CSP no console", violacoes == [])

    print("Administrador: atender e fechar")
    pg.goto(BASE + "/admin/chamados.php?q=Impressora")
    pg.click("a.titulo:has-text('Impressora')")
    pg.select_option("#status", "em_atendimento"); pg.fill("#resposta", "Estamos indo aí.")
    pg.click("button:has-text('Salvar atendimento')")
    check("status atualizado", "Em atendimento" in pg.inner_text("main") and "Chamado atualizado" in pg.inner_text("main"))

    print("Logout e botão voltar")
    pg.click(".sair button"); check("logout leva ao login", pg.url.endswith("/login.php"))
    pg.go_back()
    check("botão voltar não mostra área privada (pede login)", "/login.php" in pg.url or "Entrar" in pg.inner_text("body"))
    br.close()
print("\nRESULTADO:", "tudo certo" if falhas == 0 else f"{falhas} falha(s)")
sys.exit(1 if falhas else 0)
