<?php
function database(): PDO {
    static $connection;
    return $connection ??= timed('db', static fn () => require __DIR__ . '/../../config/db.php');
}

function insert_and_get_id(PDO $pdo, string $sql, array $parameters): int {
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql') {
        $statement = $pdo->prepare($sql . ' RETURNING id');
        $statement->execute($parameters);
        return (int) $statement->fetchColumn();
    }

    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);
    return (int) $pdo->lastInsertId();
}
