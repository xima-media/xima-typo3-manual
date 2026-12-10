<?php

declare(strict_types=1);

namespace Xima\XimaTypo3Manual\Tests\Functional\Controller;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;
use Xima\XimaTypo3Manual\Controller\ManualController;
use Xima\XimaTypo3Manual\Tests\Functional\AbstractFunctionalTestCase;

final class ManualControllerTest extends AbstractFunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->importCSVDataSet(__DIR__ . '/../../Fixtures/pages.csv');
    }

    #[Test]
    public function hasManualRootPageReturnsTrueForManualRoot(): void
    {
        $result = ManualController::hasManualRootPage(3);
        self::assertTrue($result);
    }

    #[Test]
    public function hasManualRootPageReturnsFalseForRegularPage(): void
    {
        $result = ManualController::hasManualRootPage(1);
        self::assertFalse($result);
    }

    #[Test]
    public function getRootPageUidReturnsRootOfPageInManual(): void
    {
        $result = ManualController::getRootPageUid(4);
        self::assertSame(3, $result);
    }

    #[Test]
    public function getRootPageUidReturnsPageItselfForRoot(): void
    {
        $result = ManualController::getRootPageUid(3);
        self::assertSame(3, $result);
    }

    #[Test]
    public function aRequestedLanguageIsStoredAsPreviewLanguage(): void
    {
        $backendUser = $this->setUpAdmin();

        self::assertSame(1, $this->getCurrentLanguage(4, 1));
        self::assertSame(1, $backendUser->uc['moduleData']['web_view']['States']['languageSelectorValue']);
    }

    #[Test]
    public function aStoredLanguageUnavailableOnThePageFallsBackToTheDefaultLanguage(): void
    {
        $backendUser = $this->setUpAdmin();
        $backendUser->uc['moduleData']['web_view']['States']['languageSelectorValue'] = 1;

        self::assertSame(0, $this->getCurrentLanguage(4, null));
        self::assertSame(1, $backendUser->uc['moduleData']['web_view']['States']['languageSelectorValue']);
    }

    private function setUpAdmin(): BackendUserAuthentication
    {
        $this->importCSVDataSet(__DIR__ . '/../../Fixtures/be_users.csv');

        return $this->setUpBackendUser(1);
    }

    private function getCurrentLanguage(int $pageId, ?int $requestedLanguageId): int
    {
        $request = (new ServerRequest('https://example.com/typo3/module/help/manual'))
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE);
        $this->get(ConfigurationManagerInterface::class)->setRequest($request);
        $controller = $this->get(ManualController::class);

        return (new \ReflectionMethod($controller, 'getCurrentLanguage'))->invoke($controller, $pageId, $requestedLanguageId);
    }
}
