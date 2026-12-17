<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DatabaseTest extends KernelTestCase
{
    #[Test]
    public function databaseIsMysql(): void
    {
        $connection = self::getContainer()->get(Connection::class);

        self::assertInstanceOf(AbstractMySQLPlatform::class, $connection->getDatabasePlatform());
        self::assertEquals(1, $connection->fetchOne('SELECT 1'));
    }
}
