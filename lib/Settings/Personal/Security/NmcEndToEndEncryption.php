<?php

declare(strict_types=1);

// SPDX-FileCopyrightText: 2022 Carl Schwan <carl@carlschwan.eu>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\NMCSettings\Settings\Personal\Security;

use OCA\EndToEndEncryption\Config as EConfig;
use OCA\EndToEndEncryption\IKeyStorage;
use OCP\App\IAppManager;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IInitialStateService;
use OCP\IUserSession;
use OCP\Settings\ISettings;
use OCP\Util;
use Psr\Container\ContainerInterface;

/** @psalm-api */
class NmcEndToEndEncryption implements ISettings {

	public function __construct(
		private IAppManager $appManager,
		private ContainerInterface $container,
		private IInitialStateService $initialState,
		private IUserSession $userSession,
	) {
	}

	#[\Override]
	public function getForm(): TemplateResponse {
		$user = $this->userSession->getUser();

		if ($user === null || !$this->appManager->isEnabledForUser(
			'end_to_end_encryption',
			$user,
		)) {
			return new TemplateResponse(
				'settings',
				'settings/empty',
				[],
				'',
			);
		}

		/** @var EConfig $config */
		$config = $this->container->get(EConfig::class);

		if ($config->isDisabledForUser($user)) {
			return new TemplateResponse(
				'settings',
				'settings/empty',
				[],
				'',
			);
		}

		/** @var IKeyStorage $keyStorage */
		$keyStorage = $this->container->get(IKeyStorage::class);

		$userId = $user->getUID();

		$hasKey = $keyStorage->publicKeyExists($userId)
			&& $keyStorage->privateKeyExists($userId);

		// The original E2EE frontend requires its own app namespace.
		$this->initialState->provideInitialState(
			'end_to_end_encryption',
			'hasKey',
			$hasKey,
		);

		$this->initialState->provideInitialState(
			'end_to_end_encryption',
			'userConfig',
			['e2eeInBrowserEnabled' => false],
		);

		Util::addStyle(
			'end_to_end_encryption',
			'end_to_end_encryption-settings-personal',
		);

		Util::addScript(
			'end_to_end_encryption',
			'end_to_end_encryption-settings-personal',
		);

		return new TemplateResponse(
			'end_to_end_encryption',
			'settings',
			['canUseApp' => true],
		);
	}

	#[\Override]
	public function getSection(): string {
		return 'sessions';
	}

	#[\Override]
	public function getPriority(): int {
		return 5;
	}
}
