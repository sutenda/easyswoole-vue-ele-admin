<?php


namespace App\HttpController\Backstage;


use App\Helper\Backstage\BackstageCommonHelper;
use App\Helper\Backstage\BackstageErrorCode;
use App\Models\Backstage\AdminUser;

class User extends AdminBase
{
    public function getAll()
    {
        $result = AdminUser::create()->getWithRole();
        if(!$result)
        {
            $this->writeJsonError(BackstageErrorCode::ListError,'获取列表失败');
            return;
        }
        $this->writeJsonSuccess($result);
    }


    public function add()
    {
        $param = $this->json();
        // Whitelist allowed fields to prevent mass assignment
        $data = [
            'username' => $param['username'] ?? '',
            'password' => $param['password'] ?? '',
            'role_id'  => $param['role_id'] ?? 0,
            'status'   => $param['status'] ?? 1,
            'create_time' => time(),
            'update_time' => time(),
        ];
        if(empty($data['username']) || empty($data['password'])){
            $this->writeJsonError(BackstageErrorCode::AddAdminUserError,'用户名或密码不能为空');
            return;
        }
        $data['avatar'] = 'https://wpimg.wallstcn.com/f778738c-e4f8-4870-b634-56703b4acafe.gif';
        $data['salt'] = BackstageCommonHelper::alnum();
        $data['password'] = md5(md5($data['password']) . $data['salt']);
        $result = AdminUser::create()->addUser($data);
        if(!$result)
        {
            $this->writeJsonError(BackstageErrorCode::AddAdminUserError,'新增失败');
            return;
        }
        $this->writeJsonSuccess();
    }

    public function update()
    {
        $param = $this->json();
        $uid = $param['id'] ?? '';
        if(empty($uid)){
            $this->writeJsonError(BackstageErrorCode::AddAdminUserError,'缺少用户ID');
            return;
        }
        $info = AdminUser::create()->infoById($uid);
        if(empty($info)){
            $this->writeJsonError(BackstageErrorCode::AddAdminUserError,'用户不存在');
            return;
        }
        // Whitelist allowed fields to prevent mass assignment
        $data = [];
        if(isset($param['username'])) $data['username'] = $param['username'];
        if(isset($param['role_id'])) $data['role_id'] = $param['role_id'];
        if(isset($param['status'])) $data['status'] = $param['status'];
        if(!empty($param['password'])){
            $data['password'] = md5(md5($param['password']) . $info['salt']);
        }
        $data['update_time'] = time();
        $result = AdminUser::create()->updateUser($uid,$data);
        if(!$result)
        {
            $this->writeJsonError(BackstageErrorCode::AddAdminUserError,'更新失败');
            return;
        }
        $this->writeJsonSuccess([]);
    }

    public function userInfo()
    {
        $param = $this->json();
        $uid = $this->admin_token_uid;
        $role = $this->admin_token_key;
        $info = AdminUser::create()->infoById($uid);
        if(!$info){
            $this->writeJsonError(BackstageErrorCode::AddAdminUserError,'获取用户信息失败');
            return;
        }
        $info['roles'] = [$role];
        $this->writeJsonSuccess($info);
    }

    public function delete()
    {
        $param = $this->request()->getRequestParam();
        $id = $param['id'];
        $result = AdminUser::create()->deleteUser($id);
        if(!$result)
        {
            $this->writeJsonError(BackstageErrorCode::AddAdminUserError,'删除失败');
            return;
        }
        $this->writeJsonSuccess([]);
    }


    public function multiDelete()
    {
        $param = $this->json();
        $result = AdminUser::create()->multiDelete($param);
        if(!$result)
        {
            $this->writeJsonError(BackstageErrorCode::AddAdminUserError,'删除失败');
            return;
        }
        $this->writeJsonSuccess([]);
    }

}
