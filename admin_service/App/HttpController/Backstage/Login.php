<?php


namespace App\HttpController\Backstage;


use App\Helper\Backstage\BackstageErrorCode;
use App\Helper\RedisHelper;
use App\Models\Backstage\AdminRole;
use App\Models\Backstage\AdminUser;
use EasySwoole\Http\AbstractInterface\Controller;
use EasySwoole\Jwt\Jwt;

class Login extends Controller
{
    public function index()
    {
        $this->writeJson(0,['aaa'=>11],"Success");
    }

    private function writeJsonSuccess($result = null, $msg = 'Success',$statusCode=0)
    {
        if (!$this->response()->isEndResponse()) {
            $data = Array(
                "code" => $statusCode,
                "data" => $result,
                "msg" => $msg
            );
            $this->response()->write(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $this->response()->withHeader('Content-type', 'application/json;charset=utf-8');
            $this->response()->withStatus($statusCode);
            return true;
        } else {
            return false;
        }
    }

    public function login()
    {
        $getData = $this->json();
        $username = $getData['username'];
        $password = $getData['password'];
        if(empty($username)||empty($password)){
            $this->writeJson(BackstageErrorCode::ParamError,[],'参数为空');
            return;
        }
        $info = AdminUser::create()->infoByName($username);
        if(empty($info))
        {
            $this->writeJson(BackstageErrorCode::UserEmptyError,[],'用户不存在');
            return;
        }
        // Verify password: hash the input the same way as registration
        $hashedInput = md5(md5($password) . $info['salt']);
        if($hashedInput !== $info['password'])
        {
            $this->writeJson(BackstageErrorCode::ParamError,[],'密码错误');
            return;
        }
        $roleInfo =  AdminRole::create()->infoById($info['role_id']);
        $role_key = $roleInfo['key'];
        $token = $this->makeUserJwt($info['id'],$role_key);
        RedisHelper::getInstance()->redisSet('admin_login_status:'.$info['id'],md5($token),60*60*12);
        $this->writeJsonSuccess(['token' => $token]);
    }


    /**
     * 生成token
     * @return mixed
     */
    private function makeUserJwt($uid,$key)
    {
        $secretKey = \EasySwoole\EasySwoole\Config::getInstance()->getConf('JWT_SECRET_KEY') ?: 'CHANGE_ME_IN_PRODUCTION';
        $jwtObject = Jwt::getInstance()
            ->setSecretKey($secretKey)
            ->publish();

        $jwtObject->setAlg('HMACSHA256'); // 加密方式
        $jwtObject->setAud('pubGamingAdminUser'); // 用户
        $jwtObject->setExp(time()+3600*24); // 过期时间
        $jwtObject->setIat(time()); // 发布时间
        $jwtObject->setIss('pubgamingAdmin'); // 发行人
        $jwtObject->setJti(md5(time())); // jwt id 用于标识该jwt
        $jwtObject->setNbf(time()); // 在此之前不可用
        $jwtObject->setSub('userTokenAdmin'); // 主题

        // 自定义数据
        $jwtObject->setData([
            'uid'=>$uid,
            'role'=>$key
        ]);

        // 最终生成的token
        return $jwtObject->__toString();
    }


    /**
     * 退出登录
     * Note: This endpoint requires a valid X-Token header.
     * The user ID is derived from the token to prevent arbitrary session invalidation.
     */
    public function logout() {
        $header = $this->request()->getHeaders();
        if(!isset($header['x-token'])){
            $this->writeJson(BackstageErrorCode::UserNotLoginError,[],'User not login');
            return;
        }
        try {
            $token = $header['x-token'][0];
            $secretKey = \EasySwoole\EasySwoole\Config::getInstance()->getConf('JWT_SECRET_KEY') ?: 'CHANGE_ME_IN_PRODUCTION';
            $jwtObject = Jwt::getInstance()->setSecretKey($secretKey)->decode($token);
            if($jwtObject->getStatus() !== 1){
                $this->writeJson(BackstageErrorCode::TokenError,[],'Token Error');
                return;
            }
            $data = $jwtObject->getData();
            $uid = $data['uid'];
            RedisHelper::getInstance()->redisDel('admin_login_status:'.$uid);
            $this->writeJsonSuccess([]);
        } catch (\EasySwoole\Jwt\Exception $e) {
            $this->writeJson(BackstageErrorCode::TokenError,[],'Token Error');
        }
    }
}
