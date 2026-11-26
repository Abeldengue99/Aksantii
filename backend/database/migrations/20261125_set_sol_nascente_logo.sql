UPDATE clients
SET logo_path = 'assets/images/logo-32.png',
    updated_at = NOW()
WHERE LOWER(name) = LOWER('Instituto Superior Politécnico Sol Nascente')
  AND COALESCE(logo_path, '') = '';
