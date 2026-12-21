<?php

namespace OCA\NMCSettings\Sections\Personal;

use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\Settings\IIconSection;

/** @psalm-api */
class DevicesSessions implements IIconSection {
	private IL10N $l;
	private IURLGenerator $urlGenerator;

	/** @psalm-api */
	public function __construct(IL10N $l, IURLGenerator $urlGenerator) {
		$this->l = $l;
		$this->urlGenerator = $urlGenerator;
	}

	#[\Override]
	public function getIcon(): string {
		return $this->urlGenerator->imagePath('nmctheme', 'settings/replacement.svg');
	}

	#[\Override]
	public function getID(): string {
		return 'sessions';
	}

	#[\Override]
	public function getName(): string {
		return $this->l->t('Devices & sessions');
	}

	#[\Override]
	public function getPriority(): int {
		return -10;
	}
}
