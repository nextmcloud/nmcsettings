<?php

declare(strict_types=1);

namespace OCA\NMCSettings\Settings\Personal;

use OCA\FederatedFileSharing\FederatedShareProvider;
use OCA\NMCSettings\AppInfo\Application;
use OCP\Accounts\IAccount;
use OCP\Accounts\IAccountManager;
use OCP\Accounts\IAccountProperty;
use OCP\App\IAppManager;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\Config\IUserConfig;
use OCP\IConfig;
use OCP\IUser;
use OCP\IUserSession;
use OCP\L10N\IFactory;
use OCP\Server;
use OCP\Settings\ISettings;

/** @psalm-api */
class NmcPersonalInfo implements ISettings {

	public function __construct(
		private IConfig $config,
		private IUserConfig $userConfig,
		private IUserSession $userSession,
		private IAccountManager $accountManager,
		private IAppManager $appManager,
		private IFactory $l10nFactory,
		private IInitialState $initialState,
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

		$account = $this->accountManager->getAccount($user);

		$lookupServerUploadEnabled = false;

		if ($this->appManager->isEnabledForUser(
			'federatedfilesharing',
			$user,
		)) {
			$lookupServerUploadEnabled = Server::get(
				FederatedShareProvider::class,
			)->isLookupServerUploadEnabled();
		}

		$displayName = $this->getProperty(
			$account,
			IAccountManager::PROPERTY_DISPLAYNAME,
		);

		$this->initialState->provideInitialState(
			'personalInfoParameters',
			[
				'userId' => $user->getUID(),
				'displayName' => $displayName,
				'emailMap' => $this->getEmailMap($account),
				'languageMap' => $this->getLanguageMap($user),
			],
		);

		$this->initialState->provideInitialState(
			'accountParameters',
			[
				'displayNameChangeSupported'
					=> $user->canChangeDisplayName(),
				'lookupServerUploadEnabled'
					=> $lookupServerUploadEnabled,
			],
		);

		return new TemplateResponse(
			Application::APP_ID,
			'settings/personal/account',
			[
				'displayName' => $displayName,
				'lookupServerUploadEnabled'
					=> $lookupServerUploadEnabled,
			],
			'',
		);
	}

	#[\Override]
	public function getSection(): string {
		return 'account';
	}

	#[\Override]
	public function getPriority(): int {
		return 0;
	}

	private function getProperty(
		IAccount $account,
		string $name,
	): array {
		$property = $account->getProperty($name);

		return [
			'name' => $property->getName(),
			'value' => $property->getValue(),
			'scope' => $property->getScope(),
			'verified' => $property->getVerified(),
		];
	}

	private function getEmailMap(IAccount $account): array {
		$primaryEmail = $this->getProperty(
			$account,
			IAccountManager::PROPERTY_EMAIL,
		);

		$additionalEmails = array_map(
			static function (IAccountProperty $property): array {
				return [
					'name' => $property->getName(),
					'value' => $property->getValue(),
					'scope' => $property->getScope(),
					'verified' => $property->getVerified(),
					'locallyVerified'
						=> $property->getLocallyVerified(),
				];
			},
			$account->getPropertyCollection(
				IAccountManager::COLLECTION_EMAIL,
			)->getProperties(),
		);

		return [
			'primaryEmail' => $primaryEmail,
			'additionalEmails' => $additionalEmails,
			'notificationEmail'
				=> (string)$account->getUser()->getPrimaryEMailAddress(),
		];
	}

	private function getLanguageMap(IUser $user): array {
		$isEditable = $this->config->getSystemValue(
			'force_language',
			false,
		) === false;

		$userLanguage = $isEditable
			? $this->userConfig->getValueString(
				$user->getUID(),
				'core',
				'lang',
				$this->l10nFactory->findLanguage(),
			)
			: $this->l10nFactory->findLanguage();

		$languages = $this->l10nFactory->getLanguages();

		$activeLanguage = [
			'code' => $userLanguage,
			'name' => $userLanguage,
		];

		foreach ($languages['commonLanguages'] as $language) {
			if ($language['code'] === $userLanguage) {
				$activeLanguage = $language;
				break;
			}
		}

		foreach ($languages['otherLanguages'] as $language) {
			if ($language['code'] === $userLanguage) {
				$activeLanguage = $language;
				break;
			}
		}

		return [
			'activeLanguage' => $activeLanguage,
			'editable' => $isEditable,
		] + $languages;
	}
}
