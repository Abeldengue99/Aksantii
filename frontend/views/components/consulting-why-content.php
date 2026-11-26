<div class="fl-accordion fl-accordion-medium fl-accordion-collapse aksanti-why-accordion">
  <div class="fl-accordion-item" style="border-color:var(--vamtam-accent-color-4)">
    <div class="fl-accordion-button">
      <span class="fl-accordion-button-label">Expertise Multidisciplinar</span>
      <i class="fl-accordion-button-icon vamtam-theme-plus"></i>
    </div>
    <div class="fl-accordion-content fl-clearfix">
      <p><?= e($pageData['value_proposition'] ?? '') ?></p>
      <ul>
        <?php foreach (($pageData['features'] ?? []) as $feature): ?>
          <li><?= e($feature) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

  <div class="fl-accordion-item" style="border-color:var(--vamtam-accent-color-4)">
    <div class="fl-accordion-button">
      <span class="fl-accordion-button-label">Foco em Resultados</span>
      <i class="fl-accordion-button-icon vamtam-theme-plus"></i>
    </div>
    <div class="fl-accordion-content fl-clearfix">
      <p>Diferenciais que posicionam a Aksanti como parceira estratégica.</p>
      <ul>
        <?php foreach (($pageData['differentials'] ?? []) as $differential): ?>
          <li><?= e($differential) ?></li>
        <?php endforeach; ?>
      </ul>
      <p>Indicadores da Aksanti Consulting:</p>
      <ul>
        <?php foreach (($pageData['why_metrics'] ?? []) as [$metricKey, $value, $label]): ?>
          <li class="aksanti-why-metric-item">
            <strong data-metric-key="<?= e($metricKey) ?>"><?= e($value) ?></strong>
            <span class="aksanti-why-metric-label"><?= e($label) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

  <div class="fl-accordion-item" style="border-color:var(--vamtam-accent-color-4)">
    <div class="fl-accordion-button">
      <span class="fl-accordion-button-label">Abordagem Personalizada</span>
      <i class="fl-accordion-button-icon vamtam-theme-plus"></i>
    </div>
    <div class="fl-accordion-content fl-clearfix">
      <p><?= e($pageData['methodology_lead'] ?? '') ?></p>
      <ol>
        <?php foreach (($pageData['methodology'] ?? []) as [$title, $description]): ?>
          <li><strong><?= e($title) ?>:</strong> <?= e($description) ?></li>
        <?php endforeach; ?>
      </ol>
    </div>
  </div>

  <div class="fl-accordion-item" style="border-color:var(--vamtam-accent-color-4)">
    <div class="fl-accordion-button">
      <span class="fl-accordion-button-label">Transformação Digital</span>
      <i class="fl-accordion-button-icon vamtam-theme-plus"></i>
    </div>
    <div class="fl-accordion-content fl-clearfix">
      <ul>
        <?php foreach (($pageData['value_cards'] ?? []) as [$title, $description]): ?>
          <li><strong><?= e($title) ?>:</strong> <?= e($description) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>
