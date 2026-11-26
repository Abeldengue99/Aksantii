<section class="aksanti-founder-profile" aria-label="<?= e($founder['title']) ?>">
  <header class="aksanti-founder-profile__header">
    <h3><?= e($founder['title']) ?></h3>
    <p class="aksanti-founder-profile__role"><?= e($founder['role']) ?></p>
    <p class="aksanti-founder-profile__experience"><?= e($founder['experience']) ?></p>
  </header>
  <ul class="aksanti-founder-profile__points">
    <?php foreach ($founder['points'] as [$label, $description]): ?>
      <li><strong><?= e($label) ?>:</strong> <?= e($description) ?></li>
    <?php endforeach; ?>
  </ul>
</section>
