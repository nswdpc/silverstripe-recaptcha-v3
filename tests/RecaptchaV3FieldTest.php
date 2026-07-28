<?php

namespace NSWDPC\SpamProtection\Tests;

use NSWDPC\SpamProtection\RecaptchaV3SpamProtector;
use NSWDPC\SpamProtection\RecaptchaV3Field;
use NSWDPC\SpamProtection\Verifier;
use SilverStripe\Core\Environment;
use SilverStripe\Dev\SapphireTest;

/**
 * Test the RecaptchaV3Field
 * @author James
 */
class RecaptchaV3FieldTest extends SapphireTest
{
    /**
     * @inheritdoc
     */
    protected $usesDatabase = false;

    /**
     * @inheritdoc
     */
    #[\Override]
    public function setUp(): void
    {
        parent::setUp();
    }

    /**
     * Get a test field from the RecaptchaV3SpamProtector
     */
    public function testField(): void
    {
        $protector = new RecaptchaV3SpamProtector();
        $executeAction = 'prefix/testaction';
        $threshold = 55;
        $fieldMapping = [];
        $fieldMapping['recaptchav3_options']['threshold'] = $threshold;
        $fieldMapping['recaptchav3_options']['action'] = $executeAction;
        $protector->setFieldMapping($fieldMapping);
        $field = $protector->getFormField('Test', 'Test');

        $this->assertInstanceOf(RecaptchaV3Field::class, $field, 'Field is a RecaptchaV3Field');
        $this->assertEquals($executeAction, $field->getRecaptchaAction(), 'Execute action is correct');
        $this->assertEquals(round($threshold / 100, 2), $field->getScore(), "Score is correct");
    }

    public function testMinRefreshTime(): void
    {
        $field = RecaptchaV3Field::create('TestMinRefreshTime', 'Min Refresh Time Test');
        $expected = 2000;
        $field->setMinRefreshTime($expected);
        $this->assertEquals($expected, $field->getMinRefreshTime());
    }

    public function testInvalidMinRefreshTime(): void
    {
        $field = RecaptchaV3Field::create('TestInvalidMinRefreshTime', 'Invalid Min Refresh Time Test');
        $expected = $field->getMinRefreshTime();
        $field->setMinRefreshTime(-1000);
        $this->assertEquals($expected, $field->getMinRefreshTime());
    }

    /**
     * Test the execute action handling on the field, with/without prefix
     */
    public function testExecuteAction(): void
    {
        $expectedAction = "test/action";
        $field = RecaptchaV3Field::create('TestExecuteAction', 'Execute action test');
        $field->setExecuteAction($expectedAction, true);

        $executeAction = $field->getExecuteAction();
        $this->assertEquals($expectedAction, $executeAction);

        $recaptchaAction = $field->getRecaptchaAction();
        $this->assertEquals($expectedAction, $recaptchaAction);

        $expectedAction = "unprefixedaction";
        $field = RecaptchaV3Field::create('TestExecuteAction', 'Execute action test without prefix');
        $field->setExecuteAction($expectedAction, false);

        $executeAction = $field->getExecuteAction();
        $this->assertEquals($expectedAction, $executeAction);

        $recaptchaAction = $field->getRecaptchaAction();

        $this->assertEquals($field->ID() . "/" . $expectedAction, $recaptchaAction);
    }

    public function testUniqueID(): void
    {
        $field = RecaptchaV3Field::create('TestUniqID', 'UniqID test');
        $this->assertEquals("recaptcha_execute_TestUniqID", $field->getUniqueId());
    }

    public function testSetScore(): void
    {
        $field = RecaptchaV3Field::create('TestSetScore', 'Set score test');
        $field->setScore(0.7);

        $score = $field->getScore();
        $this->assertEquals(0.7, $score);

        try {
            $field->setScore(2.3);
        } catch (\Exception $exception) {
            $this->assertEquals("Score should not be > 1", $exception->getMessage());
        }

        try {
            $field->setScore(-0.1);
        } catch (\Exception $exception) {
            $this->assertEquals("Score should not be < 0", $exception->getMessage());
        }

    }

    public function testVerifier(): void
    {
        $field = RecaptchaV3Field::create('TestVerifier', 'Test verifier');
        $this->assertEquals(Verifier::class, $field->getVerifier()::class);
    }

    public function testRemoteAddr(): void
    {
        $request = \SilverStripe\Control\Controller::curr()->getRequest();
        $request->setIp('127.0.0.127');

        $testVerifier = TestVerifier::create();
        $ip = $testVerifier->getTestRemoteAddr();
        $this->assertEquals('127.0.0.127', $ip);
    }


    public function testGetSiteKey(): void
    {
        Environment::setEnv('NSWDPC_RECAPTCHA_SITE_KEY', 'test1');
        $field = RecaptchaV3Field::create('TestField1', 'Test field');
        $this->assertEquals('test1', $field->getSiteKey());

        Environment::setEnv('NSWDPC_RECAPTCHA_SITE_KEY', '');
        RecaptchaV3Field::config()->set('site_key', 'test2');
        $this->assertEquals('test2', $field->getSiteKey());

    }

    public function testGetSecretKey(): void
    {
        Environment::setEnv('NSWDPC_RECAPTCHA_SECRET_KEY', 'test1');
        $testVerifier = TestVerifier::create();
        $this->assertEquals('test1', $testVerifier->getSecretKey());

        Environment::setEnv('NSWDPC_RECAPTCHA_SECRET_KEY', '');
        TestVerifier::config()->set('secret_key', 'test2');
        $this->assertEquals('test2', $testVerifier->getSecretKey());

    }
}
