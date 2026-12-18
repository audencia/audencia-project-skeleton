<?php

declare(strict_types=1);

namespace App\Doctrine;

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Middleware;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Connexion MySQL en TLS quand DATABASE_SSL_CA désigne un certificat racine (Azure Database for MySQL
 * l'exige). Variable vide : connexion inchangée (MySQL du docker-stack, de la CI, de la qualif).
 * Les options PDO ne peuvent pas venir d'une variable d'environnement dans doctrine.yaml, d'où ce middleware.
 */
final readonly class MysqlTlsMiddleware implements Middleware
{
    public function __construct(
        #[Autowire(env: 'DATABASE_SSL_CA')]
        private string $certificatRacine,
    ) {
    }

    public function wrap(Driver $driver): Driver
    {
        if ('' === $this->certificatRacine) {
            return $driver;
        }

        return new MysqlTlsDriver($driver, $this->certificatRacine);
    }
}
