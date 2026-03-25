<?php
namespace app\controllers;

use app\models\NoteApp;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Yii;
use yii\filters\Cors;
use yii\web\Controller;
use yii\web\Response;

class NoteController extends Controller
{
    public $enableCsrfValidation = false;
    private $secretKey = 'my_secret_key_jkhcjkdshfjkdshfkjhdfjkhdjfghdsjghjdsgkjjkn';

    public function beforeAction($action)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        return parent::beforeAction($action);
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

    private function getAuthenticatedUserId(): ?int
    {
        $accessToken = Yii::$app->request->cookies->getValue('access_token');
        if (!$accessToken) {
            return null;
        }

        try {
            $payload = JWT::decode($accessToken, new Key($this->secretKey, 'HS256'));
        } catch (\Throwable $exception) {
            return null;
        }

        return isset($payload->id) ? (int) $payload->id : null;
    }

    public function actionIndex()
    {
        $userId = $this->getAuthenticatedUserId();
        if ($userId === null) {
            Yii::$app->response->statusCode = 401;
            return [
                'status' => '401',
                'message' => 'Unauthorized',
            ];
        }

        $notes = NoteApp::find()
            ->where(['user_id' => $userId])
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])
            ->all();

        $username = Yii::$app->db
            ->createCommand('SELECT [[username]] FROM {{%user}} WHERE [[id]] = :id')
            ->bindValue(':id', $userId)
            ->queryScalar();

        return [
            'status' => '200',
            'data' => array_map(static function (NoteApp $note) use ($username) {
                return [
                    'id' => $note->id,
                    'username' => $username,
                    'note' => $note->note,
                    'created_at' => $note->created_at,
                    'updated_at' => $note->updated_at,
                ];
            }, $notes),
        ];
    }

    public function actionAdd()
    {
        $data = \Yii::$app->request->bodyParams;
        $title = $data['title'] ?? null;
        $note = $data['note'] ?? null;
        if (!$title || !$note) {
            Yii::$app->response->statusCode = 400;
            return [
                'status' => '400',
                'message' => 'title and note are required',
            ];
        }

        $userId = $this->getAuthenticatedUserId();
        if ($userId === null) {
            Yii::$app->response->statusCode = 401;
            return [
                'status' => '401',
                'message' => 'Unauthorized',
            ];
        }

        $noteModel = new NoteApp();
        $noteModel->note = trim($title) . ': ' . $note;
        $noteModel->user_id = $userId;
        if ($noteModel->save()) {
            return [
                'status' => '200',
                'message' => 'Note added successfully',
            ];
        }

        Yii::$app->response->statusCode = 500;
        return [
            'status' => '500',
            'message' => 'Failed to add note',
            'errors' => $noteModel->errors,
        ];
    }

    public function actionEdit(){
        $data = \Yii::$app->request->bodyParams;
        $id = $data['id'] ?? null;
        $title = $data['title'] ?? null;
        $note = $data['note'] ?? null;
        if (!$id || !$title || !$note) {
            Yii::$app->response->statusCode = 400;
            return [
                'status' => '400',
                'message' => 'id, title and note are required',
            ];
        }
        $userId = $this->getAuthenticatedUserId();
        if ($userId === null) {
            Yii::$app->response->statusCode = 401;
            return [
                'status' => '401',
                'message' => 'Unauthorized',
            ];
        }
        $noteModel = NoteApp::findOne(['id' => $id, 'user_id' => $userId]);
        if (!$noteModel) {
            Yii::$app->response->statusCode = 404;
            return [
                'status' => '404',
                'message' => 'Note not found',
            ];
        }
        $noteModel->note = trim($title) . ': ' . $note;
        if ($noteModel->save()) {
            return [
                'status' => '200',
                'message' => 'Note updated successfully',
            ];
        }
        Yii::$app->response->statusCode = 500;
        return [
            'status' => '500',
            'message' => 'Failed to update note',
            'errors' => $noteModel->errors,
        ];
    }

    public function actionDelete(){
        $data = \Yii::$app->request->bodyParams;
        $id = $data['id'] ?? null;
        if (!$id) {
            Yii::$app->response->statusCode = 400;
            return [
                'status' => '400',
                'message' => 'id is required',
            ];
        }
        $userId = $this->getAuthenticatedUserId();
        if ($userId === null) {
            Yii::$app->response->statusCode = 401;
            return [
                'status' => '401',
                'message' => 'Unauthorized',
            ];
        }
        $noteModel = NoteApp::findOne(['id' => $id, 'user_id' => $userId]);
        if (!$noteModel) {
            Yii::$app->response->statusCode = 404;
            return [
                'status' => '404',
                'message' => 'Note not found',
            ];
        }
        if ($noteModel->delete()) {
            return [
                'status' => '200',
                'message' => 'Note deleted successfully',
            ];
        }
        Yii::$app->response->statusCode = 500;
        return [
            'status' => '500',
            'message' => 'Failed to delete note',
        ];
    }
}