<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class SecurityTest extends WebTestCase
{
    public function testAnonymousUserIsRedirectedToLogin(): void
    {
        $client = self::createClient();
        $client->request('GET', '/entries');

        self::assertResponseRedirects('/login');
    }

    public function testUserCanLogIn(): void
    {
        $client = self::createClient();
        $client->request('GET', '/login');

        $client->submitForm('Sign in', ['_username' => 'demo', '_password' => 'demo']);

        self::assertResponseRedirects('/entries');
        $client->followRedirect();
        self::assertSelectorTextContains('h1', 'Entries');
    }

    public function testLoginFailsWithWrongPassword(): void
    {
        $client = self::createClient();
        $client->request('GET', '/login');

        $client->submitForm('Sign in', ['_username' => 'demo', '_password' => 'wrong']);

        self::assertResponseRedirects('/login');
        $client->followRedirect();
        self::assertSelectorExists('.alert-danger');
    }
}