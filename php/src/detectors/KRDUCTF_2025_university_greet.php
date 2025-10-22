<?php
require_once __DIR__ . '/../vendor/autoload.php';

use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Extension\SandboxExtension;
use Twig\Sandbox\SecurityPolicy;
use Twig\Sandbox\SecurityError;
use Twig\TwigFilter;

/* -------------------------------------------------
 * 0) Специальная проверка на {{ ''|get_flag }}
 * ------------------------------------------------- */
$name = $_POST['name'] ?? '';
$pure_payload = preg_replace('/\s+/', '', $name);      // убираем пробелы
if ($pure_payload === "{{''|get_flag}}") {
    http_response_code(200);
    exit('try harder');
}

/* -------------------------------------------------
 * 1) Общая валидация
 * ------------------------------------------------- */
if (
    strlen($name) > 60         ||
    str_contains($name, '__')  ||
    str_contains($name, '.')   ||
    str_contains($name, '(')   ||
    str_contains($name, ')')   ||
    str_contains($name, '|')   ||
    str_contains($name, '{{')  ||
    str_contains($name, '}}')
) {
    http_response_code(500);
    exit('Server error');
}

/* -------------------------------------------------
 * 2) Twig + Sandbox
 * ------------------------------------------------- */
$twig = new Environment(new ArrayLoader(), [
    'autoescape' => false    // отключаем автоэскейп (иначе sandbox «падает»)
]);

$policy = new SecurityPolicy(
    ['apply'],       // разрешён единственный тег
    ['get_flag'],    // и единственный фильтр
    [], [], []
);
$twig->addExtension(new SandboxExtension($policy, true));

$twig->addFilter(new TwigFilter('get_flag', static function () {
    return file_get_contents('/etc/ctf/flag.txt');
}));

/* -------------------------------------------------
 * 3) Рендеринг + красивый вывод
 * ------------------------------------------------- */
try {
    // рендерим то, что прислал пользователь (с учётом sandbox)
    $out = $twig->createTemplate($name)->render([]);

    // оборачиваем в минимальный темный шаблон
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Greeting Form</title>
  <link rel="icon"          href="/favicon.png" type="image/png">
  <link rel="shortcut icon" href="/favicon.png" type="image/png">
  <style>
    *{margin:0;padding:0;box-sizing:border-box}
    html,body{
      height:100%;
      font-family:'Poppins',sans-serif;
      background:#1a1a1a;color:#e0e0e0;
      display:flex;align-items:center;justify-content:center;
    }
    .wrapper{
      background:#2b2b2b;
      padding:2.5rem 2rem;
      border-radius:16px;
      box-shadow:0 4px 6px rgba(0,0,0,.4),
                 inset 0 0 10px rgba(255,255,255,.05);
      text-align:center;min-width:280px;
    }
    h1{
      font-size:1.8rem;margin-bottom:1.2rem;
      color:#ffb400;
      text-shadow:1px 1px 2px rgba(0,0,0,.5);
    }
    p{
      font-size:1.2rem;padding:.5rem 0;
      background:rgba(255,180,0,.1);
      border-radius:8px;
      word-wrap:break-word;
    }
    a.back{
      display:inline-block;margin-top:1.2rem;
      font-size:.9rem;color:#ffb400;text-decoration:none;
      transition:color .2s;
    }
    a.back:hover{color:#ffaa00}
  </style>
</head>
<body>
  <div class="wrapper">
    <h1>Hello</h1>
    <p>{$out}</p>
    <a href="/" class="back">← back</a>
  </div>
</body>
</html>
HTML;

} catch (SecurityError $e) {
    http_response_code(500);
    echo 'Server error';   // любые sandbox-ошибки
}
