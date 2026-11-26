<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/src/Database/Connection.php';

function prompt(string $label): string
{
    fwrite(STDOUT, $label);
    return trim((string) fgets(STDIN));
}

$name = prompt('Nome do administrador: ');
$email = strtolower(prompt('E-mail: '));
$password = prompt('Palavra-passe (mínimo 12 caracteres): ');

if ($name === '' || mb_strlen($name, 'UTF-8') > 120) {
    fwrite(STDERR, "Nome inválido.\n");
    exit(1);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
    fwrite(STDERR, "E-mail inválido.\n");
    exit(1);
}
if (strlen($password) < 12) {
    fwrite(STDERR, "A palavra-passe deve ter pelo menos 12 caracteres.\n");
    exit(1);
}

try {
    $pdo = \Aksanti\Database\Connection::make();
    $statement = $pdo->prepare('INSERT INTO admins (name, email, password_hash) VALUES (:name, :email, :password_hash)');
    $statement->execute([
        'name' => $name,
        'email' => $email,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    ]);
    fwrite(STDOUT, "Administrador criado com sucesso.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "Não foi possível criar o administrador: " . $exception->getMessage() . "\n");
    exit(1);
}
