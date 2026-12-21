<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCSettings\Tests\Unit;

use OC\Authentication\Token\INamedToken;
use OC\Authentication\Token\IProvider;
use OCA\NMCSettings\Settings\Personal\Security\NmcAuthtokens;
use OCP\AppFramework\Services\IInitialState;
use OCP\Authentication\Exceptions\InvalidTokenException;
use OCP\Authentication\Token\IToken;
use OCP\IConfig;
use OCP\ISession;
use OCP\IUserSession;
use OCP\Session\Exceptions\SessionNotAvailableException;
use PHPUnit\Framework\TestCase;

class NmcAuthtokensTest extends TestCase {

	private function createToken(
		string $interface,
		int $id,
		int $type,
	): IToken {
		$token = $this->createMock($interface);

		$token->method('getId')->willReturn($id);
		$token->method('jsonSerialize')->willReturn([
			'id' => $id,
			'type' => $type,
		]);

		return $token;
	}

	public function testTokenPermissions(): void {
		$current = $this->createToken(
			INamedToken::class,
			1,
			IToken::TEMPORARY_TOKEN,
		);

		$named = $this->createToken(
			INamedToken::class,
			2,
			IToken::PERMANENT_TOKEN,
		);

		$wipe = $this->createToken(
			INamedToken::class,
			3,
			IToken::WIPE_TOKEN,
		);

		$unnamed = $this->createToken(
			IToken::class,
			4,
			IToken::PERMANENT_TOKEN,
		);

		$provider = $this->createMock(IProvider::class);
		$provider->expects(self::once())
			->method('getTokenByUser')
			->with('test-user')
			->willReturn([$current, $named, $wipe, $unnamed]);

		$provider->expects(self::once())
			->method('getToken')
			->with('session-id')
			->willReturn($current);

		$session = $this->createMock(ISession::class);
		$session->method('getId')->willReturn('session-id');

		$userSession = $this->createMock(IUserSession::class);
		$userSession->method('getImpersonatingUserID')
			->willReturn(null);

		$config = $this->createMock(IConfig::class);
		$config->method('getSystemValueBool')
			->with('auth_can_create_app_token', true)
			->willReturn(true);

		$state = [];

		$initialState = $this->createMock(IInitialState::class);
		$initialState->expects(self::exactly(2))
			->method('provideInitialState')
			->willReturnCallback(
				static function (string $key, mixed $value) use (&$state): void {
					$state[$key] = $value;
				},
			);

		$settings = new NmcAuthtokens(
			$provider,
			$session,
			$userSession,
			$initialState,
			$config,
			'test-user',
		);

		$settings->getForm();

		self::assertTrue($state['can_create_app_token']);

		self::assertSame([
			'id' => 1,
			'type' => IToken::TEMPORARY_TOKEN,
			'canDelete' => false,
			'canRename' => false,
			'current' => true,
		], $state['app_tokens'][0]);

		self::assertTrue($state['app_tokens'][1]['canDelete']);
		self::assertTrue($state['app_tokens'][1]['canRename']);

		self::assertTrue($state['app_tokens'][2]['canDelete']);
		self::assertFalse($state['app_tokens'][2]['canRename']);

		self::assertTrue($state['app_tokens'][3]['canDelete']);
		self::assertFalse($state['app_tokens'][3]['canRename']);
	}

	/**
	 * @dataProvider tokenCreationProvider
	 */
	public function testTokenCreationPermissions(
		?string $impersonatingUser,
		bool $configAllowsCreation,
		bool $expected,
	): void {
		$provider = $this->createMock(IProvider::class);
		$provider->method('getTokenByUser')->willReturn([]);

		$session = $this->createMock(ISession::class);
		$session->method('getId')->willReturn('session-id');

		$provider->method('getToken')->willReturn(
			$this->createToken(
				IToken::class,
				1,
				IToken::TEMPORARY_TOKEN,
			),
		);

		$userSession = $this->createMock(IUserSession::class);
		$userSession->method('getImpersonatingUserID')
			->willReturn($impersonatingUser);

		$config = $this->createMock(IConfig::class);
		$config->method('getSystemValueBool')
			->with('auth_can_create_app_token', true)
			->willReturn($configAllowsCreation);

		$state = [];

		$initialState = $this->createMock(IInitialState::class);
		$initialState->method('provideInitialState')
			->willReturnCallback(
				static function (string $key, mixed $value) use (&$state): void {
					$state[$key] = $value;
				},
			);

		$settings = new NmcAuthtokens(
			$provider,
			$session,
			$userSession,
			$initialState,
			$config,
			'test-user',
		);

		$settings->getForm();

		self::assertSame(
			$expected,
			$state['can_create_app_token'],
		);
	}

	public static function tokenCreationProvider(): array {
		return [
			'allowed' => [null, true, true],
			'disabled globally' => [null, false, false],
			'impersonation' => ['admin', true, false],
			'both restrictions' => ['admin', false, false],
		];
	}

	/**
	 * @dataProvider invalidSessionProvider
	 */
	public function testInvalidSession(
		bool $invalidToken,
	): void {
		$provider = $this->createMock(IProvider::class);
		$provider->method('getTokenByUser')->willReturn([]);

		$session = $this->createMock(ISession::class);

		if ($invalidToken) {
			$session->method('getId')->willReturn('session-id');

			$provider->method('getToken')->willThrowException(
				new InvalidTokenException(),
			);
		} else {
			$session->method('getId')->willThrowException(
				new SessionNotAvailableException(),
			);

			$provider->expects(self::never())->method('getToken');
		}

		$state = [];

		$initialState = $this->createMock(IInitialState::class);
		$initialState->method('provideInitialState')
			->willReturnCallback(
				static function (string $key, mixed $value) use (&$state): void {
					$state[$key] = $value;
				},
			);

		$settings = new NmcAuthtokens(
			$provider,
			$session,
			$this->createMock(IUserSession::class),
			$initialState,
			$this->createMock(IConfig::class),
			'test-user',
		);

		$settings->getForm();

		self::assertSame([], $state['app_tokens']);
	}

	public static function invalidSessionProvider(): array {
		return [
			'session missing' => [false],
			'token invalid' => [true],
		];
	}
}
