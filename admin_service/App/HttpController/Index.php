<?php


namespace App\HttpController;


use EasySwoole\HttpAnnotation\AnnotationController;

class Index extends AnnotationController
{

    public function index()
    {
        $file = EASYSWOOLE_ROOT.'/App/View/Index/index.html';
        $this->response()->write(file_get_contents($file));
    }


    protected function actionNotFound(?string $action)
    {
        $file = EASYSWOOLE_ROOT.'/App/View/Index/index.html';
        $this->response()->write(file_get_contents($file));
    }

}
