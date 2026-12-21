<?php

declare(strict_types=1);

namespace OCA\NMCSettings\Settings\Personal\Security;

use OCA\NMCSettings\AppInfo\Application;
use OCP\App\IAppManager;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\Settings\ISettings;

/** @psalm-api */
class NmcDevices implements ISettings {

	/** @psalm-api */
	public function __construct(
		private IAppManager $appManager,
	) {
	}

	#[\Override]
	public function getForm(): TemplateResponse {
		return new TemplateResponse(
			Application::APP_ID,
			'settings/personal/devices',
			[
				'appWebPath' => $this->appManager->getAppWebPath(
					Application::APP_ID,
				),
			],
		);
	}

	#[\Override]
	public function getSection(): string {
		return 'sessions';
	}

	#[\Override]
	public function getPriority(): int {
		return 1;
	}
}
