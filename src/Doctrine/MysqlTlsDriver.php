<?php

declare(strict_types=1);

namespace App\Doctrine;

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;
use Doctrine\DBAL\DriverManager;

/**
 * Pilote MySQL qui ajoute le certificat racine TLS à chaque connexion (voir MysqlTlsMiddleware).
 *
 * @phpstan-import-type Params from DriverManager
 */
final class MysqlTlsDriver extends AbstractDriverMiddleware
{
    public function __construct(Driver $driver, private readonly string $certificatRacine)
    {
        parent::__construct($driver);
    }

    /**
     * @param Params $params
     */
    public function connect(array $params): Driver\Connection
    {
        $options = $params['driverOptions'] ?? [];
        $options[\Pdo\Mysql::ATTR_SSL_CA] = $this->certificatRacine;
        $params['driverOptions'] = $options;

        return parent::connect($params);
    }
}
