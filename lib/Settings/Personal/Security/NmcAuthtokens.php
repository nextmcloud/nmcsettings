<?php

declare(strict_types=1);

namespace OCA\NMCSettings\Settings\Personal\Security;

use OC\Authentication\Token\INamedToken;
use OC\Authentication\Token\IProvider as IAuthTokenProvider;
use OCA\NMCSettings\AppInfo\Application;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\Authentication\Exceptions\InvalidTokenException;
use OCP\Authentication\Token\IToken;
use OCP\IConfig;
use OCP\ISession;
use OCP\IUserSession;
use OCP\Session\Exceptions\SessionNotAvailableException;
use OCP\Settings\ISettings;

/** @psalm-api */
class NmcAuthtokens implements ISettings {

	/** @psalm-api */
	public function __construct(
		private IAuthTokenProvider $tokenProvider,
		private ISession $session,
		private IUserSession $userSession,
		private IInitialState $initialState,
		private IConfig $serverConfig,
		private ?string $userId,
	) {
	}

	#[\Override]
	public function getForm(): TemplateResponse {
		$this->initialState->provideInitialState(
			'app_tokens',
			$this->getAppTokens(),
		);

		$this->initialState->provideInitialState(
			'can_create_app_token',
			$this->userSession->getImpersonatingUserID() === null
				&& $this->serverConfig->getSystemValueBool(
					'auth_can_create_app_token',
					true,
				),
		);

		return new TemplateResponse(
			Application::APP_ID,
			'settings/personal/sessions',
		);
	}

	#[\Override]
	public function getSection(): string {
		return 'sessions';
	}

	#[\Override]
	public function getPriority(): int {
		return 10;
	}

	private function getAppTokens(): array {
		if ($this->userId === null || $this->userId === '') {
			return [];
		}

		$tokens = $this->tokenProvider->getTokenByUser(
			$this->userId,
		);

		try {
			$sessionId = $this->session->getId();
			$sessionToken = $this->tokenProvider->getToken(
				$sessionId,
			);
		} catch (SessionNotAvailableException|InvalidTokenException) {
			return [];
		}

		return array_map(
			static function (IToken $token) use ($sessionToken): array {
				$data = $token->jsonSerialize();

				$data['canDelete'] = true;
				$data['canRename'] = $token instanceof INamedToken
					&& $data['type'] !== IToken::WIPE_TOKEN;

				if ($sessionToken->getId() === $token->getId()) {
					$data['canDelete'] = false;
					$data['canRename'] = false;
					$data['current'] = true;
				}

				return $data;
			},
			$tokens,
		);
	}
}
