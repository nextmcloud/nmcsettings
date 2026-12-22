<?php

declare(strict_types=1);

namespace OCA\NMCSettings\Settings\Personal;

use OCA\NMCSettings\AppInfo\Application;
use OCA\Theming\ITheme;
use OCA\Theming\Service\ThemesService;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\IConfig;
use OCP\Settings\ISettings;
use OCP\Util;

/** @psalm-api */
class NmcPersonalThemes implements ISettings {

	public function __construct(
		private IConfig $config,
		private ThemesService $themesService,
		private IInitialState $initialState,
	) {
	}

	#[\Override]
	public function getForm(): TemplateResponse {
		$enforcedTheme = $this->config->getSystemValueString(
			'enforce_theme',
			'',
		);

		$themes = array_map(
			function (ITheme $theme): array {
				return [
					'id' => $theme->getId(),
					'type' => $theme->getType(),
					'title' => $theme->getTitle(),
					'enableLabel' => $theme->getEnableLabel(),
					'description' => $theme->getDescription(),
					'enabled' => $this->themesService->isEnabled($theme),
				];
			},
			$this->themesService->getThemes(),
		);

		if ($enforcedTheme !== '') {
			$themes = array_filter(
				$themes,
				static function (array $theme) use ($enforcedTheme): bool {
					return $theme['type'] !== ITheme::TYPE_THEME
						|| $theme['id'] === $enforcedTheme;
				},
			);
		}

		$this->initialState->provideInitialState(
			'themes',
			array_values($themes),
		);

		$this->initialState->provideInitialState(
			'enforceTheme',
			$enforcedTheme,
		);

		$this->initialState->provideInitialState(
			'isUserThemingDisabled',
			true,
		);

		Util::addStyle('nmcsettings', 'nmcsettings-themes');
		Util::addScript(
			Application::APP_ID,
			'nmcsettings-themes',
		);

		return new TemplateResponse(
			Application::APP_ID,
			'settings/personal/themes',
		);
	}

	#[\Override]
	public function getSection(): string {
		return 'appearance';
	}

	#[\Override]
	public function getPriority(): int {
		return 50;
	}
}
