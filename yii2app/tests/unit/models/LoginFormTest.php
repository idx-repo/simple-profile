<?php

namespace tests\unit\models;

use app\models\LoginForm;

class LoginFormTest extends \Codeception\Test\Unit
{
    private $model;

    protected function _after()
    {
        \Yii::$app->user->logout();
    }

    public function testLoginNoUser()
    {
        $this->model = new LoginForm([
            'username' => 'not_existing_username',
            'password' => 'not_existing_password',
        ]);

        $this->assertFalse($this->model->login());
        $this->assertTrue(\Yii::$app->user->isGuest);
    }

    public function testLoginWrongPassword()
    {
        $this->model = new LoginForm([
            'username' => 'demo',
            'password' => 'wrong_password',
        ]);

        $this->assertFalse($this->model->login());
        $this->assertTrue(\Yii::$app->user->isGuest);
        $this->assertArrayHasKey('password', $this->model->errors);
    }

    public function testLoginCorrect()
    {
        $this->model = new LoginForm([
            'username' => 'demo',
            'password' => 'demo',
        ]);

        $this->assertTrue($this->model->login());
        $this->assertFalse(\Yii::$app->user->isGuest);
        $this->assertArrayNotHasKey('password', $this->model->errors);
    }

}
