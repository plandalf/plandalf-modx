<?php
use Plandalf\Markup;
require __DIR__ . '/../plandalf/Markup.php';

$count = 0;
function check($result, $message)
{
    global $count;
    if (!$result) {
        throw new RuntimeException($message);
    }
    ++$count;
}

foreach (['Checkout', 'Embed', 'Timer'] as $type) {
    check(Markup::render($type, ['slug' => ' '], 'live') === '', 'Missing slug');
    $element = Markup::render($type, ['slug' => 'a"b', 'frame' => 'bad', 'mode' => 'bad'], 'test');
    check(strpos($element, 'a&quot;b') !== false, 'Attribute escaping');
    if ($type !== 'Timer') {
        check(strpos($element, 'mode="test"') !== false, 'Default mode');
    }
    $page = '<body>' . $element . $element . '</body>';
    $out = Markup::inject($page, 'shop.plandalf.dev', false);
    check(substr_count($out, '<script async src="https://shop.plandalf.dev/js/plandalf-sdk.js"></script></body>') === 1, 'SDK');
    check(Markup::inject($out, 'shop.plandalf.dev', true) === $out, 'Duplicate');
    check(Markup::inject('<!--' . $page . '-->', 'shop.plandalf.dev', false) === '<!--' . $page . '-->', 'Comment');
}
foreach (['', 'plandalf.dev', 'a.b.plandalf.dev', '-bad.plandalf.dev', 'x.plandalf.dev.evil', 'x.plandalf.dev:80', 'x.plandalf.dev/"'] as $host) {
    check(Markup::inject('plain', $host, true) === 'plain', 'Host ' . $host);
}
check(Markup::inject('plain', 'admin.plandalf.dev', false) === 'plain', 'Opt in');
check(strpos(Markup::inject('plain', 'admin.plandalf.dev', true), '<script async') !== false, 'Sitewide');
check(Markup::render('Checkout', ['slug' => 'a', 'label' => '<b>[[x]]', 'class' => ''], 'live') ===
    '<button type="button" data-plandalf-present="a" data-plandalf-mode="live" data-plandalf-frame="modal">&lt;b&gt;&#91;&#91;x&#93;&#93;</button>', 'Literal text');
foreach (['Checkout' => ['modal','slideout','bottom','fullscreen'], 'Timer' => ['inline','bar','banner']] as $type => $frames) {
    foreach ($frames as $frame) {
        check(strpos(Markup::render($type, ['slug' => 'a', 'frame' => $frame], 'live'), 'frame="' . $frame . '"') !== false, $frame);
    }
}
echo "$count checks passed\n";
