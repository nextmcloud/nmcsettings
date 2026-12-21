<?php

declare(strict_types=1);

namespace OCA\NMCSettings\Settings;

use OCP\AppFramework\Http\TemplateResponse;
use OCP\Settings\ISettings;

/** @psalm-api */
class SyncClients implements ISettings {

	/** @psalm-api */
	public function __construct() {

	}

	/**
	 * @return TemplateResponse
	 */
	#[\Override]
	public function getForm(): TemplateResponse {
		return new TemplateResponse('nmcsettings', 'settings-personal', []);
	}

	/** {@inheritDoc} */
	#[\Override]
	public function getSection(): string {
		return 'sync-clients';
	}

	/** {@inheritDoc} */
	#[\Override]
	public function getPriority(): int {
		return 0;
	}
}
