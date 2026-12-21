<?php

namespace OCA\NMCSettings\Sections\Personal;

use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\Settings\IIconSection;

/** @psalm-api */
class Appearance implements IIconSection {

	/** @var IL10N */
	private $l;

	/** @var IURLGenerator */
	private $urlGenerator;

	/** @psalm-api */
	public function __construct(IL10N $l, IURLGenerator $urlGenerator) {
		$this->l = $l;
		$this->urlGenerator = $urlGenerator;
	}

	#[\Override]
	public function getIcon() {
		return $this->urlGenerator->imagePath('nmctheme', 'settings/appearance.svg');
	}

	#[\Override]
	public function getID(): string {
		return 'appearance';
	}

	#[\Override]
	public function getName(): string {
		return $this->l->t('Appearance');
	}

	#[\Override]
	public function getPriority(): int {
		return -5;
	}
}
