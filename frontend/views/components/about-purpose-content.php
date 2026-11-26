<div class="aksanti-about-purpose-content">
  <section>
    <h3>Missão</h3>
    <p><?= e($pageData['mission'] ?? '') ?></p>
  </section>

  <section>
    <h3>Valores</h3>
    <ul class="aksanti-about-values">
      <?php foreach (($pageData['values'] ?? []) as $value): ?>
        <li><?= e($value) ?></li>
      <?php endforeach; ?>
    </ul>
  </section>

  <section>
    <h3>Objectivos estratégicos</h3>
    <ol class="aksanti-about-objectives">
      <?php foreach (($pageData['objectives'] ?? []) as [$label, $description]): ?>
        <li><strong><?= e($label) ?>:</strong> <?= e($description) ?></li>
      <?php endforeach; ?>
    </ol>
  </section>
</div>
