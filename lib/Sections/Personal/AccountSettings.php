<?php

namespace OCA\NMCSettings\Sections\Personal;

use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\Settings\IIconSection;

/** @psalm-api */
class AccountSettings implements IIconSection {
	private IL10N $l;
	private IURLGenerator $urlGenerator;

	/** @psalm-api */
	public function __construct(IL10N $l, IURLGenerator $urlGenerator) {
		$this->l = $l;
		$this->urlGenerator = $urlGenerator;
	}

	#[\Override]
	public function getIcon(): string {
		return $this->urlGenerator->imagePath('nmctheme', 'actions/user.svg');
	}

	#[\Override]
	public function getID(): string {
		return 'account';
	}

	#[\Override]
	public function getName(): string {
		return $this->l->t('Account settings');
	}

	#[\Override]
	public function getPriority(): int {
		return -20;
	}
}
