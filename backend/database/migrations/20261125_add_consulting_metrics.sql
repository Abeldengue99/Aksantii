INSERT INTO metrics (metric_key, value, label, sort_order) VALUES
  ('compliance', '100%', 'Conformidade legal e INEFOP', 5),
  ('business_units', '4', 'Unidades de negócio especializadas', 6),
  ('coverage', '360°', 'Cobertura: finanças, AI e gestão', 7),
  ('local_impact', '∞', 'Impacto no crescimento local', 8)
ON CONFLICT (metric_key) DO NOTHING;
