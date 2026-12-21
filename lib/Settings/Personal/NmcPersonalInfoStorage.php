<?php

declare(strict_types=1);

namespace OCA\NMCSettings\Settings\Personal;

use OCA\NMCSettings\AppInfo\Application;
use OCA\NMCSettings\Service\StorageUsageService;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IUserSession;
use OCP\Settings\ISettings;

/** @psalm-api */
class NmcPersonalInfoStorage implements ISettings {

	public function __construct(
		private IUserSession $userSession,
		private StorageUsageService $storageUsageService,
	) {
	}

	#[\Override]
	public function getForm(): TemplateResponse {
		$user = $this->userSession->getUser();

		if ($user === null) {
			return new TemplateResponse(
				'settings',
				'settings/empty',
				[],
				'',
			);
		}

		return new TemplateResponse(
			Application::APP_ID,
			'settings/personal/storage',
			$this->storageUsageService->getUsage($user),
			'',
		);
	}

	#[\Override]
	public function getSection(): string {
		return 'account';
	}

	#[\Override]
	public function getPriority(): int {
		return 99;
	}
}
