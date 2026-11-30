/*
 * Único JavaScript do sistema: botão "mostrar/ocultar senha".
 * Fica em arquivo próprio porque a Content-Security-Policy só aceita scripts do mesmo site (script-src 'self'):
 * scripts embutidos na página (inline) continuam bloqueados, então um XSS não consegue executar código.
 * Sem JavaScript o formulário funciona igual; só o botão do olho não aparece.
 */
(function () {
  document.documentElement.classList.add('js');
  var botoes = document.querySelectorAll('.ver-senha');
  Array.prototype.forEach.call(botoes, function (botao) {
    botao.addEventListener('click', function () {
      var campo = document.getElementById(botao.getAttribute('data-alvo'));
      if (!campo) { return; }
      var mostrar = campo.type === 'password';
      campo.type = mostrar ? 'text' : 'password';
      botao.setAttribute('aria-pressed', mostrar ? 'true' : 'false');
      botao.setAttribute('aria-label', mostrar ? 'Ocultar senha' : 'Mostrar senha');
      campo.focus();
    });
  });
})();
