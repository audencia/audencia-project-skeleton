<?php

declare(strict_types=1);

namespace App\Tests\Functional\Security;

use League\OAuth2\Client\Provider\AbstractProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * Garde-fou : l'adresse de retour envoyée à Microsoft vient de DEFAULT_URI, jamais de l'hôte de la requête.
 * En worker FrankenPHP, elle est calculée une seule fois : un robot visitant l'adresse interne de la
 * Container App en premier la figeait pour tout le monde (« Connexion impossible » jusqu'au redémarrage).
 */
final class SsoRedirectUriTest extends KernelTestCase
{
    private const array AZURE = [
        'AZURE_CLIENT_ID' => 'client-fictif',
        'AZURE_CLIENT_SECRET' => 'secret-fictif',
        'AZURE_TENANT_ID' => '7a879e87-03b2-441a-a2e3-3bbdc5b62f1f',
    ];

    /** @var array<string, mixed> */
    private array $saved = [];

    protected function setUp(): void
    {
        foreach (self::AZURE as $name => $value) {
            $this->saved[$name] = $_SERVER[$name] ?? null;
            $_SERVER[$name] = $_ENV[$name] = $value;
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->saved as $name => $value) {
            $_SERVER[$name] = $_ENV[$name] = $value;
        }
        parent::tearDown();
    }

    #[Test]
    public function theRedirectUriDoesNotDependOnTheFirstRequestHost(): void
    {
        $kernel = self::bootKernel(['environment' => 'prod', 'debug' => false]);
        $container = $kernel->getContainer();
        $defaultUri = $_SERVER['DEFAULT_URI'] ?? null;
        self::assertIsString($defaultUri);

        // Première requête du processus : un robot sur l'adresse interne de la Container App.
        $container->get('router')->getContext()->fromRequest(Request::create('https://interne.azurecontainerapps.io/connect/azure'));

        $provider = $container->get('knpu.oauth2.registry')->getClient('azure')->getOAuth2Provider();

        self::assertSame($defaultUri.'/connect/azure/check', new \ReflectionProperty(AbstractProvider::class, 'redirectUri')->getValue($provider));
    }
}
