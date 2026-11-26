<?php
$footerCompanyLinkedIn = 'https://www.linkedin.com/company/aksanti-angola/home/?viewAsMember=true';
$footerAuthorLinkedIn = 'https://www.linkedin.com/in/abeldengue/';
?>
<footer class="aksanti-site-footer" aria-label="Rodapé Aksanti" data-footer-reveal>
  <span class="aksanti-footer-reveal-sentinel" data-footer-reveal-sentinel aria-hidden="true"></span>
  <section class="aksanti-footer-newsletter" aria-label="Subscrever notícias">
    <div class="aksanti-footer-inner aksanti-newsletter-inner">
      <div class="aksanti-newsletter-intro">
        <svg class="aksanti-newsletter-icon" viewBox="0 0 72 72" aria-hidden="true" focusable="false">
          <path d="M8 11.5 35.8 19v45L8 56.5zM64 11.5 36.2 19v45L64 56.5zM16 24l13 3.5M16 35l13 3.5M16 46l13 3.5M56 24l-13 3.5M56 35l-13 3.5M56 46l-13 3.5"/>
        </svg>
        <p>Mantenha-se informado - acompanhe os tópicos mais recentes.</p>
      </div>
      <form class="aksanti-newsletter-form" data-footer-mailto data-mail-subject="Subscrição de notícias Aksanti">
        <label class="visuallyhidden" for="aksanti-footer-email">Endereço de e-mail</label>
        <input id="aksanti-footer-email" type="email" name="email" placeholder="Endereço de e-mail" autocomplete="email" required>
        <button type="submit">Subscrever !</button>
      </form>
    </div>
  </section>

  <div class="aksanti-footer-main">
    <div class="aksanti-footer-inner aksanti-footer-columns">
      <section class="aksanti-footer-brand" aria-label="Sobre a Aksanti">
        <a class="aksanti-footer-logo" href="<?= e(app_url('/')) ?>" aria-label="Aksanti — página inicial">
          <img src="<?= e(app_url('/assets/images/Aksanti_01-3.png')) ?>" width="315" height="69" alt="Aksanti">
        </a>
        <p>Promovemos a inovação através da cultura, educação, treinamento e experiência.</p>
        <a class="aksanti-footer-linkedin" href="<?= e($footerCompanyLinkedIn) ?>" target="_blank" rel="noopener noreferrer" aria-label="Aksanti no LinkedIn">
          <i class="fa-brands fa-linkedin-in" aria-hidden="true"></i>
        </a>
      </section>

      <section class="aksanti-footer-hours" aria-labelledby="aksanti-footer-hours-title">
        <h2 id="aksanti-footer-hours-title">Horário</h2>
        <p>Seg - Sex: 8:00 - 17:00</p>
        <p>Encerrado aos finais de semana</p>
        <hr>
      </section>

      <section class="aksanti-footer-contact" aria-labelledby="aksanti-footer-contact-title">
        <h2 id="aksanti-footer-contact-title">Solicite uma chamada</h2>
        <form data-footer-mailto data-mail-subject="Pedido de chamada pelo site da Aksanti">
          <label class="visuallyhidden" for="aksanti-footer-name">Nome</label>
          <input id="aksanti-footer-name" type="text" name="Nome" placeholder="Nome" autocomplete="name" required>
          <label class="visuallyhidden" for="aksanti-footer-phone">Telefone</label>
          <input id="aksanti-footer-phone" type="tel" name="Telefone" placeholder="Telefone" autocomplete="tel" required>
          <label class="visuallyhidden" for="aksanti-footer-unit">Unidade</label>
          <select id="aksanti-footer-unit" name="Unidade" required>
            <option value="Aksanti &amp; Consulting">Aksanti &amp; Consulting</option>
            <option value="Aksanti Tech">Aksanti Tech</option>
            <option value="Aksanti Education">Aksanti Education</option>
            <option value="Train Test">Train Test</option>
          </select>
          <button type="submit">Enviar</button>
        </form>
      </section>
    </div>
  </div>

  <div class="aksanti-footer-legal">
    <div class="aksanti-footer-inner aksanti-footer-legal-inner">
      <p>© Aksanti by <a href="<?= e($footerAuthorLinkedIn) ?>" target="_blank" rel="noopener noreferrer">AD</a></p>
      <a class="aksanti-back-to-top" href="#top" aria-label="Voltar ao topo">
        <svg viewBox="0 0 30 18" aria-hidden="true" focusable="false"><path d="m2 16 13-13 13 13"/></svg>
      </a>
    </div>
  </div>
</footer>
