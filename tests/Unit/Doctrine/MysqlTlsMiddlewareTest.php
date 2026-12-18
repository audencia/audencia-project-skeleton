<?php

declare(strict_types=1);

namespace App\Tests\Unit\Doctrine;

use App\Doctrine\MysqlTlsMiddleware;
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Connection;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class MysqlTlsMiddlewareTest extends TestCase
{
    #[Test]
    public function leavesTheDriverAloneWithoutACertificate(): void
    {
        $driver = $this->createStub(Driver::class);

        self::assertSame($driver, (new MysqlTlsMiddleware(''))->wrap($driver));
    }

    #[Test]
    public function passesTheCertificateAsPdoSslOptionWhenConfigured(): void
    {
        $recus = null;
        $driver = $this->createStub(Driver::class);
        $driver->method('connect')->willReturnCallback(static function (array $params) use (&$recus): Connection {
            $recus = $params;

            return new class implements Connection {
                public function prepare(string $sql): never
                {
                    throw new \LogicException('non utilisé');
                }

                public function query(string $sql): never
                {
                    throw new \LogicException('non utilisé');
                }

                public function quote(string $value): string
                {
                    return $value;
                }

                public function exec(string $sql): int
                {
                    return 0;
                }

                public function lastInsertId(): string
                {
                    return '0';
                }

                public function beginTransaction(): void
                {
                }

                public function commit(): void
                {
                }

                public function rollBack(): void
                {
                }

                public function getServerVersion(): string
                {
                    return '8.0';
                }

                public function getNativeConnection(): object
                {
                    return new \stdClass();
                }
            };
        });

        (new MysqlTlsMiddleware('/etc/ssl/certs/ca-certificates.crt'))->wrap($driver)->connect(['host' => 'db', 'driverOptions' => [\PDO::ATTR_TIMEOUT => 5]]);

        self::assertIsArray($recus);
        self::assertSame('db', $recus['host']);
        self::assertSame([\PDO::ATTR_TIMEOUT => 5, \Pdo\Mysql::ATTR_SSL_CA => '/etc/ssl/certs/ca-certificates.crt'], $recus['driverOptions'], 'les options existantes sont conservées');
    }
}
