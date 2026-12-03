<?php
// 全局中间件。think\Http 从本文件加载全局中间件；
// 缺少 SessionInit 时请求上没有会话实例，$request->session() 会抛
// "Call to a member function get() on null"。
return [
    \think\middleware\SessionInit::class,
];
