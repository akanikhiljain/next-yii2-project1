<?php
namespace app\controllers;

use app\models\User;
use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\filters\Cors;
use Firebase\JWT\JWT;

class AuthController extends Controller
{
    public $enableCsrfValidation = false;
    private $secretKey;
    public function __construct($id, $module, $config = [])
    {
        parent::__construct($id, $module, $config);
        $this->secretKey = 'my_secret_key_jkhcjkdshfjkdshfkjhdfjkhdjfghdsjghjdsgkjjkn';
    }

    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['corsFilter'] = [
            'class' => Cors::class,
            'cors' => [
                'Origin' => ['http://localhost:3000'],
                'Access-Control-Request-Method' => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'],
                'Access-Control-Request-Headers' => ['Content-Type',
                    'Authorization',
                    'X-Requested-With'], // IMPORTANT
                'Access-Control-Allow-Credentials' => true,
                'Access-Control-Max-Age' => 3600,
            ],
        ];

        return $behaviors;
    }

    public function beforeAction($action)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        return parent::beforeAction($action);
    }

    public function actionLogin()
    {
        $data = \Yii::$app->request->bodyParams;
        $username = $data['username'] ?? null;
        $password = $data['password'] ?? null;

        if (!$username || !$password) {
            Yii::$app->response->statusCode = 400;
            return [
                'status' => '400',
                'message' => 'username and password are required',
            ];
        }

        $user = User::findOne(['username' => $username]);
        if ($user && $user->password === $password) {
            $accessToken = JWT::encode(['id' => $user->id, 'username' => $user->username], $this->secretKey, 'HS256');
            $refreshToken = JWT::encode(['id' => $user->id, 'username' => $user->username], $this->secretKey, 'HS256');
            $isSecure = Yii::$app->request->isSecureConnection;

            Yii::$app->response->cookies->add(new \yii\web\Cookie([
                'name' => 'refresh_token',
                'value' => $refreshToken,
                'httpOnly' => true,
                'secure' => $isSecure,
                'sameSite' => \yii\web\Cookie::SAME_SITE_LAX,
                'path' => '/',
            ]));
            Yii::$app->response->cookies->add(new \yii\web\Cookie([
                'name' => 'access_token',
                'value' => $accessToken,
                'httpOnly' => true,
                'secure' => $isSecure,
                'sameSite' => \yii\web\Cookie::SAME_SITE_LAX,
                'path' => '/',
            ]));
            return [
                'status' => '200',
                'message' => 'Login successful',
                'user' => $user,
                'access_token' => $accessToken,
                'refresh_token' => $refreshToken,
            ];
        } else {
            Yii::$app->response->statusCode = 401;
            return [
                'status' => '401',
                'message' => 'Invalid username or password',
            ];
        }
    }
}