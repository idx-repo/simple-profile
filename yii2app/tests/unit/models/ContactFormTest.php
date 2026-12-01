<?php

namespace tests\unit\models;

use app\models\ContactForm;
use yii\mail\MessageInterface;

class ContactFormTest extends \Codeception\Test\Unit
{
    /**
     * @var \UnitTester
     */
    public $tester;

    public function testEmailIsSentOnContact()
    {
        $model = new ContactForm();

        $model->attributes = [
            'name' => 'Tester',
            'email' => 'tester@example.com',
            'subject' => 'very important letter subject',
            'body' => 'body of current message',
            'verifyCode' => 'testme',
        ];

        $this->assertTrue($model->contact('admin@example.com'));

        // using Yii2 module actions to check email was sent
        $this->tester->seeEmailIsSent();

        /** @var MessageInterface $emailMessage */
        $emailMessage = $this->tester->grabLastSentEmail();
        $this->assertInstanceOf('yii\mail\MessageInterface', $emailMessage, 'valid email is sent');
        $this->assertArrayHasKey('admin@example.com', $emailMessage->getTo());
        $this->assertArrayHasKey('noreply@example.com', $emailMessage->getFrom());
        $this->assertArrayHasKey('tester@example.com', $emailMessage->getReplyTo());
        $this->assertEquals('very important letter subject', $emailMessage->getSubject());
        $this->assertStringContainsString('body of current message', $emailMessage->toString());
    }
}
