<?php if (($layout ?? 'simples') === 'app'): ?>
    </main>
    <footer class="rodape">Sistema de chamados — projeto acadêmico (Full Stack 2026-2) · dados fictícios</footer>
  </div>
</div>
<?php elseif ($layout === 'auth'): ?>
      <p class="auth-aviso">Projeto acadêmico (Full Stack 2026-2) · dados fictícios</p>
    </div>
  </main>
</div>
<?php else: ?>
  </main>
  <footer class="rodape">Sistema de chamados — projeto acadêmico (Full Stack 2026-2)</footer>
</div>
<?php endif; ?>
</body>
</html>
