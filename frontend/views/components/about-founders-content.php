<?php $founderData = require __DIR__ . '/about-founder-data.php'; ?>
<div class="aksanti-about-founders-content">
  <?php foreach ($founderData['founders'] as $founder): ?>
    <?php require __DIR__ . '/about-founder-profile.php'; ?>
  <?php endforeach; ?>

  <section class="aksanti-founder-credentials" aria-labelledby="aksanti-leadership-accreditations">
    <h3 id="aksanti-leadership-accreditations">Acreditações e registos oficiais</h3>
    <ul>
      <?php foreach ($founderData['accreditations'] as $accreditation): ?>
        <li><?= e($accreditation) ?></li>
      <?php endforeach; ?>
    </ul>
  </section>

  <section class="aksanti-founder-credentials" aria-labelledby="aksanti-leadership-qualifications">
    <h3 id="aksanti-leadership-qualifications">Qualificações e selos da equipa</h3>
    <ul>
      <?php foreach ($founderData['qualifications'] as $qualification): ?>
        <li><?= e($qualification) ?></li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>
